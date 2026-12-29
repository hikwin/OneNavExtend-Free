<?php
/**
 * 极简局域网 WebRTC 阅后即焚信令中转接口（安全加固版）
 * 仅暂存几百字节 SDP/ICE 握手数据（60秒自动销毁），绝不中转聊天内容或文件。
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function out($arr, $code = 200) {
    http_response_code($code);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    out(['ok' => false, 'msg' => 'Method not allowed'], 405);
}

// 严格同源校验：主机与端口必须完全一致，拒绝跨站/跨端口调用
if (!empty($_SERVER['HTTP_ORIGIN']) && !empty($_SERVER['HTTP_HOST'])) {
    $originScheme = strtolower((string)parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_SCHEME));
    $originHost = (string)parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $originPort = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_PORT);
    $isDefaultOriginPort = ($originScheme === 'http' && $originPort === 80) || ($originScheme === 'https' && $originPort === 443);
    $originAuthority = $originHost . ($originPort && !$isDefaultOriginPort ? ':' . $originPort : '');

    $reqHost = preg_replace('/:(80|443)$/', '', $_SERVER['HTTP_HOST']);
    if (strcasecmp($originAuthority, $_SERVER['HTTP_HOST']) !== 0 && strcasecmp($originAuthority, $reqHost) !== 0) {
        out(['ok' => false, 'msg' => 'Forbidden origin'], 403);
    }
}

$sigDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'onenav_lanshare_sig_' . substr(hash('sha256', __DIR__), 0, 12);
if (is_link($sigDir)) {
    out(['ok' => false, 'msg' => 'Invalid signaling directory'], 500);
}
if (!is_dir($sigDir)) {
    @mkdir($sigDir, 0700, true);
}

// 清理超过 60 秒的过期信令与限流文件，并统计活跃房间数
$now = time();
$activeFiles = 0;
foreach (glob($sigDir . DIRECTORY_SEPARATOR . '*.json') ?: [] as $f) {
    $base = basename($f);
    if ($now - @filemtime($f) > 60) {
        @unlink($f);
    } elseif (strpos($base, 'rl_') !== 0) {
        $activeFiles++;
    }
}

// 单 IP 频率限制（防单机占满 100 房间槽位 DoS 与暴力枚举）
$remoteIp = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : 'unknown';
$rlFile = $sigDir . DIRECTORY_SEPARATOR . 'rl_' . substr(hash('sha256', $remoteIp), 0, 16) . '.json';
$rlFp = @fopen($rlFile, 'c+');
$rlData = ['ts' => $now, 'total' => 0, 'create' => 0];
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
$room   = isset($req['room']) ? strtoupper((string)$req['room']) : '';
$client = isset($req['client']) ? strtolower((string)$req['client']) : '';

if (!preg_match('/^[A-Z0-9]{6}$/', $room)) {
    out(['ok' => false, 'msg' => '配对码格式无效（需 6 位字母/数字）'], 400);
}
if (!preg_match('/^[a-z0-9]{8,32}$/', $client)) {
    out(['ok' => false, 'msg' => '客户端标识无效'], 400);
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

function isLanCandidate($candStr) {
    if (!is_string($candStr) || !preg_match('/\btyp\s+host\b/i', $candStr)) return false;
    $parts = preg_split('/\s+/', trim($candStr));
    $ip = isset($parts[4]) ? $parts[4] : '';
    if ($ip === '') return false;
    if (preg_match('/^[a-z0-9-]+\.local$/i', $ip)) return true;
    if (preg_match('/^(10\.\d{1,3}\.\d{1,3}\.\d{1,3}|192\.168\.\d{1,3}\.\d{1,3}|127\.\d{1,3}\.\d{1,3}|169\.254\.\d{1,3}\.\d{1,3}|172\.(1[6-9]|2\d|3[01])\.\d{1,3}\.\d{1,3})$/', $ip)) return true;
    if (preg_match('/^(::1|(fe80|fc[0-9a-f]{2}|fd[0-9a-f]{2}):[0-9a-f:]+)$/i', $ip)) return true;
    return false;
}

function sanitizeSdpText($sdp) {
    $lines = preg_split('/\r?\n/', $sdp);
    $out = [];
    foreach ($lines as $line) {
        if (stripos($line, 'a=candidate:') === 0 && !isLanCandidate(substr($line, 2))) {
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
        && isLanCandidate($obj['candidate']);
}

if ($action === 'signal') {
    if ($isHost) {
        if (isset($req['offer']) && validSdp($req['offer'], 'offer')) {
            $data['offer'] = ['type' => 'offer', 'sdp' => sanitizeSdpText($req['offer']['sdp'])];
        }
        if (isset($req['ice']) && validIce($req['ice']) && count($data['hostIce']) < 40) {
            $data['hostIce'][] = [
                'candidate'     => $req['ice']['candidate'],
                'sdpMid'        => isset($req['ice']['sdpMid']) ? (string)$req['ice']['sdpMid'] : null,
                'sdpMLineIndex' => isset($req['ice']['sdpMLineIndex']) ? (int)$req['ice']['sdpMLineIndex'] : null
            ];
        }
    } else {
        if (isset($req['answer']) && validSdp($req['answer'], 'answer')) {
            $data['answer'] = ['type' => 'answer', 'sdp' => sanitizeSdpText($req['answer']['sdp'])];
        }
        if (isset($req['ice']) && validIce($req['ice']) && count($data['guestIce']) < 40) {
            $data['guestIce'][] = [
                'candidate'     => $req['ice']['candidate'],
                'sdpMid'        => isset($req['ice']['sdpMid']) ? (string)$req['ice']['sdpMid'] : null,
                'sdpMLineIndex' => isset($req['ice']['sdpMLineIndex']) ? (int)$req['ice']['sdpMLineIndex'] : null
            ];
        }
    }
    $save($data);
    flock($fp, LOCK_UN); fclose($fp);
    out(['ok' => true]);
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
