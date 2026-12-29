<?php
if (!defined('LANSHARE_ENTRY')) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * 极简 WebRTC 阅后即焚信令与动态 TURN 凭证接口（安全加固版）
 * 仅暂存几百字节 SDP/ICE 握手数据（60秒自动销毁）及按需签发短期 TURN 凭证，绝不中转聊天内容或文件。
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function out($arr, $code = 200) {
    http_response_code($code);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'msg' => 'Method not allowed'], 405);
}

// 严格同源校验：拒绝跨站请求、异常 Sec-Fetch-Site 及无 Origin/Referer 探测请求
if (!empty($_SERVER['HTTP_SEC_FETCH_SITE']) && strtolower((string)$_SERVER['HTTP_SEC_FETCH_SITE']) !== 'same-origin') {
    out(['ok' => false, 'msg' => 'Forbidden cross-site request'], 403);
}
$reqHostFull = isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '';
$reqHostNoDefaultPort = preg_replace('/:(80|443)$/', '', $reqHostFull);
$sameOriginHeader = '';
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $sameOriginHeader = (string)$_SERVER['HTTP_ORIGIN'];
} elseif (!empty($_SERVER['HTTP_REFERER'])) {
    $sameOriginHeader = (string)$_SERVER['HTTP_REFERER'];
}
if ($sameOriginHeader === '' || $reqHostFull === '') {
    out(['ok' => false, 'msg' => 'Missing origin header'], 403);
}
$originScheme = strtolower((string)parse_url($sameOriginHeader, PHP_URL_SCHEME));
$originHost = (string)parse_url($sameOriginHeader, PHP_URL_HOST);
$originPort = parse_url($sameOriginHeader, PHP_URL_PORT);
$isDefaultOriginPort = ($originScheme === 'http' && $originPort === 80) || ($originScheme === 'https' && $originPort === 443);
$originAuthority = $originHost . ($originPort && !$isDefaultOriginPort ? ':' . $originPort : '');
if ($originHost === '' || (strcasecmp($originAuthority, $reqHostFull) !== 0 && strcasecmp($originAuthority, $reqHostNoDefaultPort) !== 0)) {
    out(['ok' => false, 'msg' => 'Forbidden origin'], 403);
}

$sigDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'onenav_lanshare_sig_' . substr(hash('sha256', __DIR__), 0, 12);
if (is_link($sigDir)) {
    out(['ok' => false, 'msg' => 'Invalid signaling directory'], 500);
}
if (!is_dir($sigDir)) {
    @mkdir($sigDir, 0700, true);
}

// 校验页面签发的短期 HMAC 会话令牌（防无页面会话直接脚本调用 action=ice 盗用 TURN 凭证）
$now = time();
$hmacFile = $sigDir . DIRECTORY_SEPARATOR . '.hmac_secret';
$hmacSecret = is_file($hmacFile) && !is_link($hmacFile) ? (string)@file_get_contents($hmacFile) : '';
$tokHeader = isset($_SERVER['HTTP_X_LANSHARE_TOKEN']) ? trim((string)$_SERVER['HTTP_X_LANSHARE_TOKEN']) : '';
$tokValid = false;
if ($hmacSecret !== '' && strlen($hmacSecret) >= 32 && preg_match('/^(\d{10})\.([0-9a-f]{64})$/', $tokHeader, $tm)) {
    $tokTs = (int)$tm[1];
    $tokSig = $tm[2];
    $age = $now - $tokTs;
    if ($age >= -60 && $age <= 3600) {
        $expect = hash_hmac('sha256', $tokTs . '|' . strtolower($reqHostFull), $hmacSecret);
        if (hash_equals($expect, $tokSig)) {
            $tokValid = true;
        }
    }
}
if (!$tokValid) {
    out(['ok' => false, 'msg' => '会话令牌无效或已过期，请刷新页面后重试'], 403);
}

// 清理超过 60 秒的过期信令与限流文件（保留短期 TURN API 缓存文件），并统计活跃房间数
$activeFiles = 0;
foreach (glob($sigDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $f) {
    $base = basename($f);
    if ($base === 'turn_cache.json') {
        if ($now - @filemtime($f) > 600) @unlink($f);
        continue;
    }
    if ($now - @filemtime($f) > 60) {
        @unlink($f);
    } elseif (strpos($base, 'rl_') !== 0) {
        $activeFiles++;
    }
}

function bumpRateLimitField($rlFile, $field, $maxPerMin, $now, $errMsg) {
    $fp = @fopen($rlFile, 'c+');
    if (!$fp) return;
    if (flock($fp, LOCK_EX)) {
        $parsed = json_decode((string)stream_get_contents($fp), true);
        $cur = (is_array($parsed) && isset($parsed['ts']) && ($now - (int)$parsed['ts'] < 60))
            ? $parsed
            : ['ts' => $now, 'total' => 1, 'create' => 0, 'ice' => 0, 'join_miss' => 0];
        $cur[$field] = (int)($cur[$field] ?? 0) + 1;
        if ($cur[$field] > $maxPerMin) {
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($cur));
            fflush($fp);
            flock($fp, LOCK_UN);
            fclose($fp);
            out(['ok' => false, 'msg' => $errMsg], 429);
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($cur));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    @chmod($rlFile, 0600);
}

// 单 IP 频率限制（防单机占满 100 房间槽位 DoS 与暴力枚举）
$remoteIp = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'unknown';
$rlFile = $sigDir . DIRECTORY_SEPARATOR . 'rl_' . substr(hash('sha256', $remoteIp), 0, 16) . '.json';
$rlData = ['ts' => $now, 'total' => 0, 'create' => 0, 'ice' => 0, 'join_miss' => 0];
$rlFp = @fopen($rlFile, 'c+');
if ($rlFp) {
    if (flock($rlFp, LOCK_EX)) {
        $rlRaw = stream_get_contents($rlFp);
        $parsed = json_decode($rlRaw, true);
        if (is_array($parsed) && isset($parsed['ts']) && ($now - (int)$parsed['ts'] < 60)) {
            $rlData = $parsed;
        }
        $rlData['total'] = (int)($rlData['total'] ?? 0) + 1;
        if ($rlData['total'] > 180) {
            flock($rlFp, LOCK_UN);
            fclose($rlFp);
            out(['ok' => false, 'msg' => '请求过于频繁，请稍后再试'], 429);
        }
        ftruncate($rlFp, 0);
        rewind($rlFp);
        fwrite($rlFp, json_encode($rlData));
        fflush($rlFp);
        flock($rlFp, LOCK_UN);
    }
    fclose($rlFp);
    @chmod($rlFile, 0600);
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 24576) {
    out(['ok' => false, 'msg' => 'Payload too large'], 413);
}

$req = json_decode($raw, true);
if (!is_array($req)) {
    out(['ok' => false, 'msg' => 'Invalid JSON'], 400);
}

$action = isset($req['action']) ? (string)$req['action'] : '';
$client = isset($req['client']) ? strtolower((string)$req['client']) : '';

if (!preg_match('/^[a-z0-9]{8,32}$/', $client)) {
    out(['ok' => false, 'msg' => '客户端标识无效'], 400);
}

/**
 * 动态生成时效性 ICE/TURN 配置（零硬编码公共泄露凭证）
 * 优先顺序：
 *  1) turn_config.php 或环境变量中的自建 coturn HMAC-SHA1 时效性凭证
 *  2) turn_config.php 或环境变量中的第三方 TURN REST API 服务端代理（短期缓存）
 *  3) 仅公共 STUN（无泄露风险）
 */
function buildDynamicIceServers($client, $sigDir, $now) {
    $cfg = [
        'stun' => [
            'stun:stun.cloudflare.com:3478',
            'stun:stun.l.google.com:19302',
        ],
        'coturn'   => ['urls' => [], 'secret' => '', 'ttl' => 600],
        'rest_api' => ['url' => '', 'auth_header' => '', 'method' => 'GET', 'post_body' => '', 'cache_ttl' => 180],
    ];

    $localCfgFile = __DIR__ . '/turn_config.php';
    if (is_file($localCfgFile) && !is_link($localCfgFile)) {
        $loaded = @include $localCfgFile;
        if (is_array($loaded)) {
            if (!empty($loaded['stun']) && is_array($loaded['stun'])) $cfg['stun'] = $loaded['stun'];
            if (!empty($loaded['coturn']) && is_array($loaded['coturn'])) $cfg['coturn'] = array_merge($cfg['coturn'], $loaded['coturn']);
            if (!empty($loaded['rest_api']) && is_array($loaded['rest_api'])) $cfg['rest_api'] = array_merge($cfg['rest_api'], $loaded['rest_api']);
        }
    }

    // 环境变量覆盖（方便 Docker / 云托管无文件部署）
    $envUrls = getenv('LANSHARE_TURN_URLS');
    $envSecret = getenv('LANSHARE_TURN_SECRET');
    if ($envUrls && $envSecret) {
        $cfg['coturn']['urls'] = array_values(array_filter(array_map('trim', explode(',', $envUrls))));
        $cfg['coturn']['secret'] = trim($envSecret);
        $envTtl = (int)getenv('LANSHARE_TURN_TTL');
        if ($envTtl >= 60 && $envTtl <= 86400) $cfg['coturn']['ttl'] = $envTtl;
    }
    $envApiUrl = getenv('LANSHARE_TURN_API_URL');
    if ($envApiUrl) {
        $cfg['rest_api']['url'] = trim($envApiUrl);
        $envAuth = getenv('LANSHARE_TURN_API_AUTH');
        if ($envAuth) $cfg['rest_api']['auth_header'] = trim($envAuth);
    }

    $servers = [];
    foreach ($cfg['stun'] as $stunUrl) {
        if (is_string($stunUrl) && stripos($stunUrl, 'stun:') === 0) {
            $servers[] = ['urls' => $stunUrl];
        }
    }
    $hasTurn = false;

    // 方式 A：自建 coturn TURN REST API (HMAC-SHA1 短期凭证)
    if (!empty($cfg['coturn']['urls']) && !empty($cfg['coturn']['secret'])) {
        $ttl = max(60, min(3600, (int)$cfg['coturn']['ttl']));
        $username = ($now + $ttl) . ':' . substr($client, 0, 12);
        $credential = base64_encode(hash_hmac('sha1', $username, (string)$cfg['coturn']['secret'], true));
        $servers[] = [
            'urls'       => array_values($cfg['coturn']['urls']),
            'username'   => $username,
            'credential' => $credential,
        ];
        $hasTurn = true;
    } elseif (!empty($cfg['rest_api']['url']) && stripos(trim((string)$cfg['rest_api']['url']), 'https://') === 0) {
        $apiUrl = trim((string)$cfg['rest_api']['url']);
        // 方式 B：第三方 TURN REST API 服务端代理（短期文件缓存 + 临期提前刷新，API Key 不下发给前端）
        $cacheFile = $sigDir . DIRECTORY_SEPARATOR . 'turn_cache.json';
        $cacheTtl = max(30, min(180, (int)$cfg['rest_api']['cache_ttl']));
        $turnList = null;
        if (is_file($cacheFile) && ($now - @filemtime($cacheFile) < $cacheTtl)) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($cached) && !empty($cached)) {
                $expiringSoon = false;
                foreach ($cached as $cEntry) {
                    if (is_array($cEntry) && isset($cEntry['username']) && is_string($cEntry['username']) && preg_match('/^(\d{10}):/', $cEntry['username'], $um)) {
                        if ((int)$um[1] - $now < 60) {
                            $expiringSoon = true;
                            break;
                        }
                    }
                }
                if (!$expiringSoon) {
                    $turnList = $cached;
                }
            }
        }
        if ($turnList === null) {
            $headers = ["Accept: application/json\r\n"];
            if (!empty($cfg['rest_api']['auth_header'])) {
                $headers[] = trim($cfg['rest_api']['auth_header']) . "\r\n";
            }
            $method = strtoupper((string)$cfg['rest_api']['method']) === 'POST' ? 'POST' : 'GET';
            $opts = [
                'http' => [
                    'method'  => $method,
                    'timeout' => 3,
                    'header'  => implode('', $headers) . ($method === 'POST' ? "Content-Type: application/json\r\n" : ''),
                    'content' => $method === 'POST' ? (string)$cfg['rest_api']['post_body'] : '',
                ],
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ];
            $respRaw = @file_get_contents($apiUrl, false, stream_context_create($opts));
            if (is_string($respRaw) && $respRaw !== '') {
                $parsed = json_decode($respRaw, true);
                if (is_array($parsed)) {
                    // 兼容 Metered（直接返回数组）与 Cloudflare Calls（返回 { iceServers: [...] }）
                    $candList = isset($parsed['iceServers'])
                        ? (isset($parsed['iceServers'][0]) ? $parsed['iceServers'] : [$parsed['iceServers']])
                        : $parsed;
                    if (is_array($candList) && !empty($candList)) {
                        $validTurn = [];
                        foreach ($candList as $entry) {
                            if (is_array($entry) && !empty($entry['urls'])) {
                                $validTurn[] = $entry;
                            }
                        }
                        if (!empty($validTurn)) {
                            $turnList = $validTurn;
                            @file_put_contents($cacheFile, json_encode($validTurn), LOCK_EX);
                            @chmod($cacheFile, 0600);
                        }
                    }
                }
            }
        }
        if (is_array($turnList)) {
            foreach ($turnList as $entry) {
                $servers[] = $entry;
                $urlsStr = is_array($entry['urls']) ? implode(',', $entry['urls']) : (string)$entry['urls'];
                if (stripos($urlsStr, 'turn:') !== false || stripos($urlsStr, 'turns:') !== false) {
                    $hasTurn = true;
                }
            }
        }
    }

    return ['iceServers' => $servers, 'hasTurn' => $hasTurn];
}

// 动态按需下发 ICE 配置（需同源 POST + 会话 HMAC 令牌 + 独立严格限流 ≤10 次/分钟）
if ($action === 'ice') {
    bumpRateLimitField($rlFile, 'ice', 10, $now, '获取连接配置过于频繁，请 1 分钟后再试');
    $res = buildDynamicIceServers($client, $sigDir, $now);
    out(['ok' => true, 'iceServers' => $res['iceServers'], 'hasTurn' => $res['hasTurn']]);
}

$room = isset($req['room']) ? strtoupper((string)$req['room']) : '';
if (!preg_match('/^[A-Z0-9]{6}$/', $room)) {
    out(['ok' => false, 'msg' => '配对码格式无效（需 6 位字母/数字）'], 400);
}

$file = $sigDir . DIRECTORY_SEPARATOR . $room . '.json';

if ($action === 'close') {
    if (is_file($file)) {
        $fp = @fopen($file, 'r+');
        if ($fp) {
            if (flock($fp, LOCK_EX)) {
                $data = json_decode(stream_get_contents($fp), true);
                if (is_array($data) && ($data['host'] === $client || $data['guest'] === $client)) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                    @unlink($file);
                    out(['ok' => true]);
                }
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }
    }
    out(['ok' => true]);
}

if ($action === 'create') {
    // 限制单 IP 每分钟最多创建 10 个房间
    if ($rlFp = @fopen($rlFile, 'c+')) {
        if (flock($rlFp, LOCK_EX)) {
            $parsed = json_decode(stream_get_contents($rlFp), true);
            $cur = (is_array($parsed) && isset($parsed['ts']) && ($now - (int)$parsed['ts'] < 60))
                ? $parsed
                : ['ts' => $now, 'total' => 1, 'create' => 0];
            $cur['create'] = (int)($cur['create'] ?? 0) + 1;
            if ($cur['create'] > 10) {
                flock($rlFp, LOCK_UN);
                fclose($rlFp);
                out(['ok' => false, 'msg' => '创建房间过于频繁，请 1 分钟后再试'], 429);
            }
            ftruncate($rlFp, 0);
            rewind($rlFp);
            fwrite($rlFp, json_encode($cur));
            fflush($rlFp);
            flock($rlFp, LOCK_UN);
        }
        fclose($rlFp);
    }
    if ($activeFiles >= 100) {
        out(['ok' => false, 'msg' => '当前活跃房间过多，请稍后再试'], 429);
    }
    if (is_file($file) && ($now - @filemtime($file) <= 60)) {
        // 幂等兼容：若同一客户端因网络抖动重试创建同一房间，直接返回成功
        $existing = json_decode((string)@file_get_contents($file), true);
        if (is_array($existing) && ($existing['host'] ?? '') === $client) {
            out(['ok' => true, 'room' => $room]);
        }
        out(['ok' => false, 'msg' => '该配对码已被占用，请重试'], 409);
    }
    $data = [
        'created'  => $now,
        'host'     => $client,
        'guest'    => '',
        'offer'    => null,
        'answer'   => null,
        'hostIce'  => [],
        'guestIce' => []
    ];
    $fp = @fopen($file, 'c+');
    if (!$fp) out(['ok' => false, 'msg' => '无法创建信令文件'], 500);
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    @chmod($file, 0600);
    out(['ok' => true, 'room' => $room]);
}

if (!is_file($file)) {
    if ($action === 'join') {
        bumpRateLimitField($rlFile, 'join_miss', 15, $now, '配对码尝试过于频繁，请 1 分钟后再试');
    }
    out(['ok' => false, 'msg' => '房间不存在或已过期'], 404);
}

$fp = @fopen($file, 'r+');
if (!$fp) {
    out(['ok' => false, 'msg' => '无法读取信令状态'], 500);
}
flock($fp, LOCK_EX);
$content = stream_get_contents($fp);
$data = json_decode($content, true);
if (!is_array($data) || (isset($data['created']) && ($now - (int)$data['created'] > 60))) {
    flock($fp, LOCK_UN);
    fclose($fp);
    @unlink($file);
    if ($action === 'join') {
        bumpRateLimitField($rlFile, 'join_miss', 15, $now, '配对码尝试过于频繁，请 1 分钟后再试');
    }
    out(['ok' => false, 'msg' => '房间不存在或已过期'], 404);
}

$save = function($d) use ($fp) {
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($d));
    fflush($fp);
};

if ($action === 'join') {
    if ($data['host'] === $client) {
        flock($fp, LOCK_UN); fclose($fp);
        out(['ok' => false, 'msg' => '不能加入自己创建的房间'], 400);
    }
    if ($data['guest'] !== '' && $data['guest'] !== $client) {
        flock($fp, LOCK_UN); fclose($fp);
        out(['ok' => false, 'msg' => '房间已满（仅限 2 台设备直连）'], 403);
    }
    $data['guest'] = $client;
    $save($data);
    flock($fp, LOCK_UN); fclose($fp);
    out(['ok' => true, 'offer' => $data['offer'], 'hostIce' => $data['hostIce']]);
}

$isHost  = ($data['host'] === $client);
$isGuest = ($data['guest'] === $client);
if (!$isHost && !$isGuest) {
    flock($fp, LOCK_UN); fclose($fp);
    out(['ok' => false, 'msg' => '无权访问该房间'], 403);
}

/**
 * 严格校验 ICE 候选地址与端口：
 * - 允许标准 IPv4/IPv6 与浏览器 mDNS .local 主机名
 * - 拒绝任意外部域名、回环地址（127.0.0.0/8, ::1）、未指定地址（0.0.0.0, ::）、链路本地（169.254.x.x）与组播地址
 * - 防止恶意对端注入任意域名或回环地址诱导浏览器探测
 */
function isSafeIpv4($addr) {
    $ipLong = ip2long($addr);
    if ($ipLong === false) return false;
    $first = ($ipLong >> 24) & 0xff;
    $second = ($ipLong >> 16) & 0xff;
    // 拒绝 0.0.0.0/8, 127.0.0.0/8 (回环), 169.254.0.0/16 (链路本地/云元数据), 224.0.0.0/4+ (组播/保留)
    if ($first === 0 || $first === 127 || ($first === 169 && $second === 254) || $first >= 224) {
        return false;
    }
    return true;
}

function isSafeCandidateAddress($addr) {
    $addr = trim($addr);
    if ($addr === '') return false;
    // 允许 mDNS .local（如 uuid.local）
    if (preg_match('/^[a-z0-9-]{1,63}\.local$/i', $addr)) return true;
    // 必须是合法 IPv4 或 IPv6，拒绝任意公网域名注入
    if (filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        return isSafeIpv4($addr);
    }
    if (filter_var($addr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $bin = @inet_pton($addr);
        if ($bin === false) return false;
        // 拒绝 :: (未指定), ::1 (回环), ff00::/8 (组播), fe80::/10 (IPv6 链路本地)
        if ($bin === str_repeat("\0", 16)) return false;
        if ($bin === str_repeat("\0", 15) . "\x01") return false;
        $b0 = ord($bin[0]);
        $b1 = ord($bin[1]);
        if ($b0 === 0xff) return false;
        if ($b0 === 0xfe && ($b1 & 0xc0) === 0x80) return false;
        // 解包 IPv4-mapped IPv6（::ffff:0:0/96），复用 IPv4 黑名单防绕过 ::ffff:127.0.0.1 / ::ffff:169.254.169.254
        if (substr($bin, 0, 12) === "\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\xff\xff") {
            $mappedV4 = @inet_ntop(substr($bin, 12, 4));
            if ($mappedV4 === false || !isSafeIpv4($mappedV4)) return false;
        }
        return true;
    }
    return false;
}

function isValidCandidate($candStr) {
    if (!is_string($candStr) || $candStr === '' || strlen($candStr) > 1024) return false;
    $parts = preg_split('/\s+/', trim($candStr));
    if (count($parts) < 8) return false;
    if (stripos($parts[0], 'candidate:') !== 0) return false;
    $proto = strtolower($parts[2]);
    if ($proto !== 'udp' && $proto !== 'tcp') return false;
    if (!ctype_digit($parts[5])) return false;
    $port = (int)$parts[5];
    if ($port < 1 || $port > 65535) return false;
    if (strtolower($parts[6]) !== 'typ') return false;
    $typ = strtolower($parts[7]);
    if (!in_array($typ, ['host', 'srflx', 'prflx', 'relay'], true)) return false;
    return isSafeCandidateAddress($parts[4]);
}

function sanitizeSdpText($sdp) {
    $lines = preg_split('/\r?\n/', $sdp);
    $out = [];
    foreach ($lines as $line) {
        if (stripos($line, 'a=candidate:') === 0 && !isValidCandidate(substr($line, 2))) {
            continue;
        }
        $out[] = $line;
    }
    return implode("\r\n", $out);
}

function validSdp($obj, $expectType) {
    return is_array($obj)
        && isset($obj['type'], $obj['sdp'])
        && $obj['type'] === $expectType
        && is_string($obj['sdp'])
        && strlen($obj['sdp']) <= 16384;
}

function validIce($obj) {
    return is_array($obj)
        && isset($obj['candidate'])
        && is_string($obj['candidate'])
        && strlen($obj['candidate']) <= 1024
        && isValidCandidate($obj['candidate']);
}

/**
 * 幂等追加 ICE 候选（上限 80 条，自动去重；满载时优先保护 relay 候选不被挤掉）
 */
function appendIceCandidates(&$bucket, $iceList, $limit = 80) {
    $existing = [];
    foreach ($bucket as $item) {
        if (isset($item['candidate'])) $existing[$item['candidate']] = true;
    }
    $dropped = 0;
    foreach ($iceList as $ice) {
        if (!validIce($ice)) continue;
        $candStr = $ice['candidate'];
        // 幂等去重：重试不会重复占用配额
        if (isset($existing[$candStr])) continue;

        $entry = [
            'candidate'     => $candStr,
            'sdpMid'        => isset($ice['sdpMid']) ? (string)$ice['sdpMid'] : null,
            'sdpMLineIndex' => isset($ice['sdpMLineIndex']) ? (int)$ice['sdpMLineIndex'] : null
        ];

        if (count($bucket) < $limit) {
            $bucket[] = $entry;
            $existing[$candStr] = true;
        } else {
            // 若新候选为 relay，替换掉一条较早的非 relay 候选，确保 TURN 兜底不被静默挤掉
            $isRelay = (bool)preg_match('/\btyp\s+relay\b/i', $candStr);
            $replaced = false;
            if ($isRelay) {
                for ($k = 0; $k < count($bucket); $k++) {
                    if (!preg_match('/\btyp\s+relay\b/i', $bucket[$k]['candidate'])) {
                        unset($existing[$bucket[$k]['candidate']]);
                        $bucket[$k] = $entry;
                        $existing[$candStr] = true;
                        $replaced = true;
                        break;
                    }
                }
            }
            if (!$replaced) $dropped++;
        }
    }
    return $dropped;
}

if ($action === 'signal') {
    $iceList = [];
    if (isset($req['ice'])) {
        $iceList = (is_array($req['ice']) && isset($req['ice'][0])) ? $req['ice'] : [$req['ice']];
    }
    $dropped = 0;
    if ($isHost) {
        if (isset($req['offer']) && validSdp($req['offer'], 'offer')) {
            $data['offer'] = ['type' => 'offer', 'sdp' => sanitizeSdpText($req['offer']['sdp'])];
        }
        $dropped = appendIceCandidates($data['hostIce'], $iceList, 80);
    } else {
        if (isset($req['answer']) && validSdp($req['answer'], 'answer')) {
            $data['answer'] = ['type' => 'answer', 'sdp' => sanitizeSdpText($req['answer']['sdp'])];
        }
        $dropped = appendIceCandidates($data['guestIce'], $iceList, 80);
    }
    $save($data);
    flock($fp, LOCK_UN); fclose($fp);
    out(['ok' => true, 'dropped' => $dropped]);
}

if ($action === 'poll') {
    $resp = $isHost
        ? ['ok' => true, 'joined' => ($data['guest'] !== ''), 'answer' => $data['answer'], 'ice' => $data['guestIce']]
        : ['ok' => true, 'offer' => $data['offer'], 'ice' => $data['hostIce']];
    flock($fp, LOCK_UN); fclose($fp);
    out($resp);
}

flock($fp, LOCK_UN);
fclose($fp);
out(['ok' => false, 'msg' => '未知操作'], 400);
