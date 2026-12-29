<?php
/**
 * 局域网/跨网直传 TURN 时效凭证配置文件模板
 * 使用方法：复制本文件为 turn_config.php（已在 .gitignore 中忽略，不会提交到 Git），
 * 并任选「方式 A（推荐，自建 coturn HMAC 临时凭证）」或「方式 B（第三方 TURN REST API 代理）」填写。
 */
return [
    // 默认公共 STUN 服务器（仅用于 NAT 地址探测，不经过中继流量）
    'stun' => [
        'stun:stun.cloudflare.com:3478',
        'stun:stun.l.google.com:19302',
    ],

    // 方式 A（推荐）：自建 coturn + use-auth-secret 时效性凭证（RFC TURN REST API）
    // coturn 配置示例：
    //   use-auth-secret
    //   static-auth-secret=你的高强度随机密钥
    //   realm=turn.example.com
    'coturn' => [
        'urls' => [
            // 'turn:turn.example.com:3478?transport=udp',
            // 'turn:turn.example.com:3478?transport=tcp',
            // 'turns:turn.example.com:443?transport=tcp',
        ],
        'secret' => '', // 填写与 coturn static-auth-secret 一致的密钥
        'ttl'    => 600, // 临时凭证有效期（秒），默认 10 分钟
    ],

    // 方式 B：第三方 TURN REST API 代理（如 Metered / Cloudflare Calls）
    // 服务端代为拉取时效凭证并短期缓存，API Key 绝不暴露给浏览器前端
    'rest_api' => [
        // 示例（Metered）: 'https://<your-app>.metered.live/api/v1/turn/credentials?apiKey=<YOUR_API_KEY>'
        'url'        => '',
        'auth_header'=> '', // 可选，如 'Authorization: Bearer <TOKEN>'（Cloudflare Calls 等）
        'method'     => 'GET', // GET 或 POST
        'post_body'  => '', // POST 时的 JSON 字符串，如 '{"ttl":600}'
        'cache_ttl'  => 180, // 服务端缓存秒数
    ],
];
