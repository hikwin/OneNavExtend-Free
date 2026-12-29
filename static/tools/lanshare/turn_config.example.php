<?php
if (!defined('LANSHARE_ENTRY')) { http_response_code(403); exit('Forbidden'); }
/**
 * ============================================================================
 *  Lanshare (局域网 / 跨网直传) —— ICE / TURN 时效凭证配置模板与向导
 * ============================================================================
 *
 * 【一、快速开始】
 *  1. 复制本文件为同目录下的 `turn_config.php`（已在根目录 .gitignore 中忽略，
 *     不会被提交到 Git，放心填写真实密钥）。
 *  2. 仅局域网或普通宽带直连：直接保持下方默认配置即可使用（仅启用 STUN）。
 *  3. 需要跨公网穿透公司内网 / 手机 4G·5G / 对称型 NAT：
 *     在下方【方式 A（自建 coturn）】或【方式 B（第三方 TURN REST API）】中
 *     **二选一**填写即可（无需同时填写）。
 *
 * 【二、生效优先级（由高到低）】
 *  1. 方式 A：自建 coturn（当 `coturn.urls` 非空 且 `coturn.secret` 非空 时生效）
 *  2. 方式 B：第三方 TURN REST API（当方式 A 未启用 且 `rest_api.url` 非空 时生效）
 *  3. 仅 STUN 模式（当方式 A、B 均未填写时，仅使用 `stun` 列表做 P2P 打洞）
 *  * 若服务器配置了环境变量（LANSHARE_TURN_URLS / LANSHARE_TURN_SECRET /
 *    LANSHARE_TURN_API_URL / LANSHARE_TURN_API_AUTH），环境变量会覆盖本文件对应项。
 *
 * 【三、安全提示】
 *  - 本文件仅在服务端 PHP 内部读取，浏览器前端永远看不到你的 `secret` 或 API Key。
 *  - 建议在 Nginx / Apache 中禁止外部直接访问 `turn_config.php`（即使访问也只返回空页）。
 * ============================================================================
 */

return [
    /* ------------------------------------------------------------------------
     * 1. STUN 服务器列表【可选，建议保留默认】
     *    作用：帮助两端探测公网映射地址，实现 P2P 直连；不中转任何聊天或文件流量。
     *    格式：字符串数组，每项必须以 `stun:` 开头。
     *    说明：如果用户前端勾选了「仅纯局域网（零公网）」，本列表不会被使用。
     * ------------------------------------------------------------------------ */
    'stun' => [
        'stun:stun.cloudflare.com:3478',
        'stun:stun.l.google.com:19302',
        'stun:stun.miwifi.com:3478', // 国内公共 STUN 加速兜底（小米路由器官方）
        // 如需额外国内节点可取消注释：
        // 'stun:stun.qq.com:3478',
    ],

    /* ------------------------------------------------------------------------
     * 2. 方式 A：自建 coturn 时效性凭证【可选；与方式 B 二选一】
     *    适用：自己有公网服务器并部署了 coturn（推荐，稳定且无第三方配额限制）。
     *    原理：服务端使用 HMAC-SHA1 动态签发带过期时间的临时 username / credential，
     *         不会暴露长期静态密码。
     *
     *    coturn 服务端 `/etc/turnserver.conf` 对应配置示例：
     *      listening-port=3478
     *      tls-listening-port=443
     *      use-auth-secret
     *      static-auth-secret=你的高强度随机密钥
     *      realm=turn.example.com
     * ------------------------------------------------------------------------ */
    'coturn' => [
        // 【必填（启用方式 A 时）】TURN 服务地址数组，支持 turn: / turns:
        'urls' => [
            // 'turn:turn.example.com:3478?transport=udp',
            // 'turn:turn.example.com:3478?transport=tcp',
            // 'turns:turn.example.com:443?transport=tcp',
        ],

        // 【必填（启用方式 A 时）】与 coturn 配置中 static-auth-secret 完全一致的密钥
        'secret' => '',

        // 【可选】临时凭证有效期（单位：秒），允许范围 60 ~ 3600，默认 600（10 分钟）
        'ttl' => 600,
    ],

    /* ------------------------------------------------------------------------
     * 3. 方式 B：第三方 TURN REST API 代理【可选；与方式 A 二选一】
     *    适用：没有公网服务器，希望零运维白嫖或使用云厂商 TURN 服务。
     *    原理：由本机 PHP 服务端代为调用第三方 API 获取临时凭证并短期缓存，
     *         API Key / Token 仅保存在服务端，绝不下发到浏览器。
     *
     *    ▶ 常见服务商填写示例（选一个复制覆盖下方字段即可）：
     *
     *    【示例 B1：Metered.ca（免费版每月 500MB~50GB，注册最简单）】
     *      注册地址：https://www.metered.ca/tools/openrelay/
     *      'url'         => 'https://<你的应用名>.metered.live/api/v1/turn/credentials?apiKey=<你的API_KEY>',
     *      'auth_header' => '',
     *      'method'      => 'GET',
     *      'post_body'   => '',
     *      'cache_ttl'   => 180,
     *
     *    【示例 B2：Cloudflare Calls（免费额度高，国内连通性较好）】
     *      申请路径：Cloudflare 后台 → Calls → TURN Keys → 创建 Key
     *      'url'         => 'https://rtc.live.cloudflare.com/v1/turn/keys/<TURN_TOKEN_ID>/credentials/generate-ice-servers',
     *      'auth_header' => 'Authorization: Bearer <API_TOKEN>',
     *      'method'      => 'POST',
     *      'post_body'   => '{"ttl":600}',
     *      'cache_ttl'   => 180,
     * ------------------------------------------------------------------------ */
    'rest_api' => [
        // 【必填（启用方式 B 时）】第三方 TURN 临时凭证接口完整 URL（必须是 https://）
        'url' => '',

        // 【可选】鉴权请求头；Metered 留空即可，Cloudflare Calls 填 'Authorization: Bearer <API_TOKEN>'
        'auth_header' => '',

        // 【可选】HTTP 请求方法：'GET'（Metered 等）或 'POST'（Cloudflare Calls 等），默认 'GET'
        'method' => 'GET',

        // 【可选】当 method 为 'POST' 时发送的 JSON 请求体，例如 '{"ttl":600}'；GET 时留空
        'post_body' => '',

        // 【可选】服务端缓存第三方返回结果的秒数，允许范围 30 ~ 300，默认 180 秒（减少外部 API 调用）
        'cache_ttl' => 180,
    ],
];
