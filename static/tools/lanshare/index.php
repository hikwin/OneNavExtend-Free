<?php
define('LANSHARE_ENTRY', true);
/**
 * 页面入口：由 PHP 输出，同时兼任信令与动态 TURN 凭证接口（POST ./?_signal=1）
 * ICE / TURN 凭证不再硬编码在 HTML 源码中，而是在握手前由 signal.php (action=ice)
 * 按需通过自建 coturn HMAC-SHA1 或 TURN REST API 代理动态签发时效性凭证。
 * 详见同目录 turn_config.example.php。
 */
if (isset($_GET['_signal']) && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/signal.php';
    exit;
}

// 生成每页 CSP nonce 与短期 HMAC 会话令牌（防无页面直接脚本调用接口盗用 TURN 凭证）
$cspNonce = base64_encode(random_bytes(16));
$sigDir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'onenav_lanshare_sig_' . substr(hash('sha256', __DIR__), 0, 12);
if (!is_dir($sigDir) && !is_link($sigDir)) {
    @mkdir($sigDir, 0700, true);
}
$hmacFile = $sigDir . DIRECTORY_SEPARATOR . '.hmac_secret';
$hmacSecret = '';
if (is_file($hmacFile) && !is_link($hmacFile)) {
    $hmacSecret = (string)@file_get_contents($hmacFile);
}
if (strlen($hmacSecret) < 32 && is_dir($sigDir) && !is_link($sigDir)) {
    $hfp = @fopen($hmacFile, 'c+');
    if ($hfp) {
        if (flock($hfp, LOCK_EX)) {
            $cur = (string)stream_get_contents($hfp);
            if (strlen($cur) >= 32) {
                $hmacSecret = $cur;
            } else {
                $hmacSecret = bin2hex(random_bytes(32));
                ftruncate($hfp, 0);
                rewind($hfp);
                fwrite($hfp, $hmacSecret);
                fflush($hfp);
            }
            flock($hfp, LOCK_UN);
        }
        fclose($hfp);
        @chmod($hmacFile, 0600);
    }
}
$nowTs = time();
$hostKey = strtolower(isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '');
$pageToken = ($hmacSecret !== '' && $hostKey !== '')
    ? ($nowTs . '.' . hash_hmac('sha256', $nowTs . '|' . $hostKey, $hmacSecret))
    : '';

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; script-src 'self' 'nonce-{$cspNonce}'; style-src 'unsafe-inline'; img-src 'self' blob: data:; connect-src 'self'; base-uri 'self'; form-action 'none'; frame-ancestors 'none';");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8" />
	<meta name="referrer" content="no-referrer" />
	<meta name="ls-token" content="<?php echo htmlspecialchars($pageToken, ENT_QUOTES, 'UTF-8'); ?>" />
	<meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'self' 'nonce-<?php echo $cspNonce; ?>'; style-src 'unsafe-inline'; img-src 'self' blob: data:; connect-src 'self'; base-uri 'self'; form-action 'none';" />
	<script nonce="<?php echo $cspNonce; ?>">if (!/\/$|\.(?:html?|php)$/i.test(location.pathname)) location.replace(location.pathname + '/' + location.search + location.hash);</script>
	<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
	<title>局域网直传与加密通信 - WebRTC P2P 文件传输与文字互发 - 实用工具箱</title>
	<meta name="description" content="免费点对点（WebRTC P2P）加密文字通信与大文件直传工具，6 位配对码秒连、阅后即焚信令、自动穿透 NAT；直连失败时经 TURN 中继转发。" />
	<meta name="keywords" content="局域网传文件,WebRTC文件传输,内网互传,局域网聊天,P2P直传,点对点传输,实用工具箱" />
	<meta name="robots" content="index, follow" />
	<meta property="og:type" content="website" />
	<meta property="og:locale" content="zh_CN" />
	<meta property="og:title" content="局域网直传与加密通信 - 实用工具箱" />
	<meta property="og:description" content="WebRTC P2P 加密通信与高速文件直传，优先点对点直达，直连失败时经 TURN 中继。" />
	<meta name="twitter:card" content="summary" />
	<meta name="twitter:title" content="局域网直传与加密通信 - 实用工具箱" />
	<meta name="twitter:description" content="WebRTC P2P 加密文字与文件直传工具，优先直连，必要时经 TURN 中继。" />
	<script type="application/ld+json">
	{
		"@context": "https://schema.org",
		"@type": "WebApplication",
		"name": "局域网直传与加密通信",
		"description": "WebRTC P2P 端到端加密文字聊天与大文件直传工具，优先点对点直达，直连失败时经 TURN 中继转发。",
		"applicationCategory": "UtilitiesApplication",
		"operatingSystem": "Any",
		"offers": { "@type": "Offer", "price": "0", "priceCurrency": "CNY" }
	}
	</script>
	<style>
		:root {
			--bg: #f3f5f9;
			--surface: #ffffff;
			--surface-soft: #f7f8fc;
			--surface-hover: #eef1f7;
			--border: #e6e9f0;
			--text: #181c24;
			--text-sec: #4e5969;
			--text-muted: #86909c;
			--accent: #f1404b;
			--accent-2: #ff6b57;
			--accent-soft: rgba(241, 64, 75, 0.1);
			--ok: #10b981;
			--ok-soft: rgba(16, 185, 129, 0.12);
			--warn: #f59e0b;
			--warn-soft: rgba(245, 158, 11, 0.12);
			--shadow-sm: 0 2px 10px rgba(15, 23, 42, 0.04);
			--shadow-md: 0 8px 28px rgba(15, 23, 42, 0.06);
			--radius-lg: 18px;
			--radius-md: 12px;
		}
		body.dark-mode {
			--bg: #111317;
			--surface: #1a1d24;
			--surface-soft: #222630;
			--surface-hover: #2a2f3c;
			--border: #2c313d;
			--text: #eef1f6;
			--text-sec: #b8c0ce;
			--text-muted: #7c8596;
			--accent-soft: rgba(241, 64, 75, 0.18);
			--ok: #34d399;
			--ok-soft: rgba(52, 211, 153, 0.15);
			--warn: #fbbf24;
			--warn-soft: rgba(251, 191, 36, 0.15);
			--shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.25);
			--shadow-md: 0 10px 30px rgba(0, 0, 0, 0.35);
		}
		* { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
		body {
			font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Helvetica Neue", "Microsoft YaHei", sans-serif;
			background: var(--bg); color: var(--text); min-height: 100vh; min-height: 100dvh;
			display: flex; flex-direction: column; line-height: 1.55;
			transition: background-color 0.25s, color 0.25s;
		}
		a { color: inherit; text-decoration: none; }
		button, input, textarea { font-family: inherit; }

		/* 顶部导航栏 */
		.topbar {
			position: sticky; top: 0; z-index: 100; height: 56px;
			background: rgba(255, 255, 255, 0.82); backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
			border-bottom: 1px solid var(--border);
		}
		body.dark-mode .topbar { background: rgba(26, 29, 36, 0.82); }
		.topbar-inner {
			max-width: 1120px; height: 100%; margin: 0 auto; padding: 0 20px;
			display: flex; align-items: center; justify-content: space-between; gap: 10px;
		}
		h1.brand {
			font-size: 15.5px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;
			white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
		}
		.brand-dot {
			width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0;
			background: linear-gradient(135deg, var(--accent), var(--accent-2));
			box-shadow: 0 0 0 3px var(--accent-soft);
		}
		.topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
		.top-btn {
			display: inline-flex; align-items: center; justify-content: center; gap: 5px;
			height: 34px; padding: 0 13px; border-radius: 99px; font-size: 13px; font-weight: 500;
			background: var(--surface-soft); border: 1px solid var(--border); color: var(--text-sec);
			cursor: pointer; transition: all 0.2s;
		}
		.top-btn:hover { color: var(--accent); border-color: var(--accent); background: var(--accent-soft); }
		.top-btn.icon { width: 34px; padding: 0; }

		/* 主容器 */
		.wrap {
			flex: 1; max-width: 1120px; width: 100%; margin: 20px auto 32px; padding: 0 20px;
			display: flex; flex-direction: column; gap: 16px;
		}

		/* 安全徽章条（仅大厅显示） */
		.hero-badge-row {
			display: flex; align-items: center; justify-content: center;
		}
		.security-pill {
			display: inline-flex; align-items: center; gap: 7px;
			padding: 6px 14px; border-radius: 99px;
			background: var(--ok-soft); color: var(--ok);
			font-size: 12.5px; font-weight: 600; letter-spacing: 0.2px;
		}

		/* 卡片 */
		.panel {
			background: var(--surface); border: 1px solid var(--border);
			border-radius: var(--radius-lg); padding: 22px; box-shadow: var(--shadow-md);
			display: flex; flex-direction: column;
		}
		.card-head {
			display: flex; align-items: center; justify-content: space-between; gap: 10px;
			margin-bottom: 14px;
		}
		.card-title {
			font-size: 15px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;
		}
		.card-icon {
			width: 30px; height: 30px; border-radius: 9px;
			background: var(--accent-soft); color: var(--accent);
			display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
		}
		.card-hint { font-size: 12px; color: var(--text-muted); }

		/* 配对大厅 */
		.pair-grid {
			display: grid; grid-template-columns: 1fr 1fr; gap: 18px;
			max-width: 880px; width: 100%; margin: 4px auto 0;
		}
		.pair-desc { font-size: 13px; color: var(--text-sec); margin-bottom: 14px; }
		.code-box {
			font-family: ui-monospace, SFMono-Regular, Consolas, Menlo, monospace;
			font-size: 34px; font-weight: 800; letter-spacing: 8px; text-align: center;
			padding: 16px 12px 16px 20px; border-radius: 14px;
			background: var(--surface-soft); border: 1.5px dashed var(--border);
			color: var(--text-muted); margin-bottom: 14px; transition: all 0.25s;
			user-select: all;
		}
		.code-box.active {
			border-color: var(--accent); background: var(--accent-soft); color: var(--accent);
			cursor: pointer;
		}
		.qr-wrap {
			display: none; flex-direction: column; align-items: center; gap: 6px;
			margin: 12px 0 4px; padding: 12px; border-radius: 14px;
			background: var(--surface-soft); border: 1px solid var(--border);
		}
		.qr-wrap.show { display: flex; }
		.qr-wrap canvas {
			width: 156px; height: 156px; border-radius: 10px;
			background: #fff; padding: 6px; box-shadow: var(--shadow-sm);
		}
		.qr-wrap span { font-size: 12px; color: var(--text-muted); }
		.conn-acts { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
		.btn.icon-pill { padding: 0 11px; }
		.btn.muted { opacity: 0.65; }
		.inp {
			width: 100%; height: 48px; padding: 0 14px; border-radius: 12px;
			border: 1.5px solid var(--border); background: var(--surface-soft); color: var(--text);
			font-size: 16px; outline: none; transition: border-color 0.2s, box-shadow 0.2s;
		}
		.inp:focus { border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft); background: var(--surface); }
		.inp.code-inp {
			height: 64px; font-family: ui-monospace, SFMono-Regular, Consolas, Menlo, monospace;
			font-size: 24px; font-weight: 700; letter-spacing: 6px; text-transform: uppercase; text-align: center;
			margin-bottom: 14px;
		}
		.inp.code-inp::placeholder { font-size: 15px; letter-spacing: 1px; font-weight: 500; color: var(--text-muted); }

		.btn-primary {
			width: 100%; height: 44px; border: none; border-radius: 12px; cursor: pointer;
			background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
			color: #fff; font-size: 14.5px; font-weight: 600;
			display: inline-flex; align-items: center; justify-content: center; gap: 6px;
			box-shadow: 0 4px 14px rgba(241, 64, 75, 0.25); transition: transform 0.15s, opacity 0.2s, box-shadow 0.2s;
		}
		.btn-primary:hover { opacity: 0.94; box-shadow: 0 6px 18px rgba(241, 64, 75, 0.32); }
		.btn-primary:active { transform: scale(0.985); }
		.btn-primary:disabled { opacity: 0.45; cursor: not-allowed; box-shadow: none; transform: none; }

		.btn {
			height: 36px; padding: 0 14px; border-radius: 10px; border: 1px solid var(--border);
			background: var(--surface-soft); color: var(--text-sec); font-size: 13px; font-weight: 500;
			display: inline-flex; align-items: center; justify-content: center; gap: 5px;
			cursor: pointer; transition: all 0.2s;
		}
		.btn:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
		.btn-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
		.status-tip { margin-top: 10px; font-size: 12.5px; color: var(--text-muted); min-height: 19px; }

		/* 已连接工作台 */
		#workView { display: none; flex-direction: column; gap: 14px; flex: 1; }
		#workView.show { display: flex; }

		.conn-bar {
			display: flex; align-items: center; justify-content: space-between; gap: 12px;
			padding: 12px 18px; border-radius: 14px;
			background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm);
		}
		.conn-left { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; min-width: 0; }
		.conn-dot {
			width: 9px; height: 9px; border-radius: 50%; background: var(--ok); flex-shrink: 0;
			box-shadow: 0 0 0 3px var(--ok-soft); animation: pulse 2s infinite;
		}
		.conn-bar.offline .conn-dot { background: var(--text-muted); box-shadow: none; animation: none; }
		@keyframes pulse {
			0%, 100% { box-shadow: 0 0 0 3px var(--ok-soft); }
			50% { box-shadow: 0 0 0 6px transparent; }
		}
		.room-chip {
			font-family: ui-monospace, SFMono-Regular, Consolas, Menlo, monospace;
			font-size: 13px; font-weight: 700; letter-spacing: 1.5px;
			padding: 2px 9px; border-radius: 7px; background: var(--surface-soft); border: 1px solid var(--border);
		}
		.conn-state { font-size: 14px; font-weight: 600; }
		.conn-sub {
			font-size: 11.5px; font-weight: 600; padding: 2px 9px; border-radius: 99px;
			background: var(--ok-soft); color: var(--ok);
		}
		.conn-bar.offline .conn-sub { background: var(--surface-soft); color: var(--text-muted); }
		.conn-state.relay { color: #b45309; }
		.conn-bar.relay .conn-sub { background: #fef3c7; color: #b45309; }

		/* 移动端切换栏（桌面隐藏） */
		.mob-tabs {
			display: none; background: var(--surface); border: 1px solid var(--border);
			border-radius: 12px; padding: 4px; gap: 4px; box-shadow: var(--shadow-sm);
		}
		.mob-tab {
			flex: 1; height: 36px; border: none; border-radius: 9px; background: transparent;
			color: var(--text-sec); font-size: 13.5px; font-weight: 600; cursor: pointer;
			display: inline-flex; align-items: center; justify-content: center; gap: 6px;
			transition: all 0.2s;
		}
		.mob-tab.active {
			background: var(--accent); color: #fff; box-shadow: 0 2px 8px rgba(241, 64, 75, 0.25);
		}
		.tab-badge {
			display: none; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 99px;
			background: var(--accent); color: #fff; font-size: 11px; font-weight: 700; line-height: 18px;
		}
		.mob-tab.active .tab-badge { background: rgba(255, 255, 255, 0.25); }
		.tab-badge.show { display: inline-block; }

		.work-grid {
			display: grid; grid-template-columns: 1.25fr 1fr; gap: 16px; align-items: stretch;
		}

		/* 聊天区 */
		.chat-panel { padding: 18px; }
		.chat-box {
			height: 410px; overflow-y: auto; padding: 14px; border-radius: 14px;
			background: var(--surface-soft); border: 1px solid var(--border);
			display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px;
			scroll-behavior: smooth;
		}
		.chat-box::-webkit-scrollbar, .xfer-list::-webkit-scrollbar { width: 5px; }
		.chat-box::-webkit-scrollbar-thumb, .xfer-list::-webkit-scrollbar-thumb {
			background: var(--border); border-radius: 99px;
		}
		@keyframes msgIn {
			from { opacity: 0; transform: translateY(6px); }
			to { opacity: 1; transform: translateY(0); }
		}
		.msg {
			max-width: 82%; padding: 9px 13px; border-radius: 16px; font-size: 14px; line-height: 1.5;
			word-break: break-word; white-space: pre-wrap; animation: msgIn 0.18s ease-out;
		}
		.msg.me {
			align-self: flex-end;
			background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
			color: #fff; border-bottom-right-radius: 4px;
			box-shadow: 0 3px 10px rgba(241, 64, 75, 0.2);
		}
		.msg.peer {
			align-self: flex-start; background: var(--surface); border: 1px solid var(--border);
			border-bottom-left-radius: 4px; box-shadow: var(--shadow-sm);
			cursor: pointer; transition: border-color 0.2s;
		}
		.msg.peer:hover { border-color: var(--accent); }
		.msg.sys {
			align-self: center; font-size: 12px; color: var(--text-muted);
			background: var(--surface); border: 1px solid var(--border);
			padding: 3px 12px; border-radius: 99px; max-width: 92%; text-align: center;
		}
		.msg-meta {
			font-size: 11px; opacity: 0.72; margin-top: 4px;
			display: flex; justify-content: flex-end; gap: 8px;
		}
		.msg.img-msg { padding: 6px; }
		.msg.img-msg .msg-meta { padding: 0 4px 2px; }
		.chat-img-wrap {
			position: relative; border-radius: 11px; overflow: hidden;
			background: rgba(0, 0, 0, 0.06); min-width: 120px; min-height: 80px;
			display: flex; align-items: center; justify-content: center;
		}
		.chat-img {
			display: block; max-width: min(260px, 64vw); max-height: 260px;
			width: auto; height: auto; object-fit: cover; cursor: zoom-in;
			border-radius: 11px; transition: opacity 0.2s;
		}
		.chat-img-status {
			position: absolute; inset: 0; background: rgba(0, 0, 0, 0.45);
			color: #fff; font-size: 12px; font-weight: 600;
			display: flex; align-items: center; justify-content: center;
			backdrop-filter: blur(2px);
		}
		.chat-img-placeholder {
			padding: 22px 18px; font-size: 12.5px; color: var(--text-muted);
			white-space: nowrap;
		}

		/* 图片灯箱预览 */
		.lightbox {
			position: fixed; inset: 0; z-index: 1000; display: none;
			align-items: center; justify-content: center; flex-direction: column; gap: 14px;
			background: rgba(10, 12, 16, 0.86); backdrop-filter: blur(8px);
			padding: 20px;
		}
		.lightbox.show { display: flex; }
		.lightbox img {
			max-width: 92vw; max-height: 78vh; border-radius: 12px;
			box-shadow: 0 12px 40px rgba(0, 0, 0, 0.45); object-fit: contain;
		}
		.lightbox-acts { display: flex; gap: 10px; }
		.lightbox-btn {
			height: 36px; padding: 0 16px; border-radius: 99px; border: 1px solid rgba(255,255,255,0.22);
			background: rgba(255,255,255,0.12); color: #fff; font-size: 13px; font-weight: 600;
			cursor: pointer; display: inline-flex; align-items: center; gap: 6px;
			transition: background 0.2s;
		}
		.lightbox-btn:hover { background: rgba(255,255,255,0.22); }
		.lightbox-btn.primary { background: var(--accent); border-color: var(--accent); }

		/* 胶囊式消息输入框 */
		.composer {
			display: flex; align-items: flex-end; gap: 6px;
			padding: 6px 6px 6px 8px; border-radius: 16px;
			background: var(--surface-soft); border: 1.5px solid var(--border);
			transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
		}
		.composer-icon-btn {
			width: 36px; height: 36px; border: none; border-radius: 10px; flex-shrink: 0;
			background: transparent; color: var(--text-sec); cursor: pointer;
			display: inline-flex; align-items: center; justify-content: center;
			transition: background 0.2s, color 0.2s;
		}
		.composer-icon-btn:hover { background: var(--surface-hover); color: var(--accent); }
		.composer-icon-btn:disabled { opacity: 0.4; cursor: not-allowed; }
		.composer:focus-within {
			border-color: var(--accent); box-shadow: 0 0 0 3px var(--accent-soft);
			background: var(--surface);
		}
		.composer textarea {
			flex: 1; border: none; background: transparent; color: var(--text);
			font-size: 14.5px; line-height: 22px; min-height: 36px; max-height: 110px;
			padding: 7px 0; resize: none; outline: none; overflow-y: auto;
		}
		.composer textarea::placeholder { color: var(--text-muted); }
		.send-btn {
			height: 36px; padding: 0 16px; border: none; border-radius: 11px; flex-shrink: 0;
			background: linear-gradient(135deg, var(--accent) 0%, var(--accent-2) 100%);
			color: #fff; font-size: 13.5px; font-weight: 600; cursor: pointer;
			display: inline-flex; align-items: center; justify-content: center; gap: 5px;
			transition: opacity 0.2s, transform 0.15s;
		}
		.send-btn:hover { opacity: 0.92; }
		.send-btn:active { transform: scale(0.96); }
		.send-btn:disabled { opacity: 0.4; cursor: not-allowed; transform: none; }

		/* 文件传输区 */
		.file-panel { padding: 18px; }
		.file-drop {
			border: 1.5px dashed var(--border); border-radius: 14px; padding: 26px 16px;
			text-align: center; cursor: pointer; background: var(--surface-soft);
			margin-bottom: 14px; transition: all 0.2s;
			display: flex; flex-direction: column; align-items: center; gap: 6px;
		}
		.file-drop:hover, .file-drop.drag {
			border-color: var(--accent); background: var(--accent-soft);
		}
		.drop-icon {
			width: 44px; height: 44px; border-radius: 12px;
			background: var(--surface); border: 1px solid var(--border); color: var(--accent);
			display: inline-flex; align-items: center; justify-content: center; margin-bottom: 2px;
			box-shadow: var(--shadow-sm);
		}
		.file-drop p { font-size: 14px; font-weight: 600; }
		.file-drop span { font-size: 12px; color: var(--text-muted); }

		.xfer-list {
			display: flex; flex-direction: column; gap: 10px;
			max-height: 300px; overflow-y: auto; flex: 1;
		}
		.xfer-empty {
			text-align: center; padding: 28px 12px; font-size: 12.5px; color: var(--text-muted);
		}
		.xfer-item {
			padding: 12px 14px; border-radius: 12px; background: var(--surface-soft);
			border: 1px solid var(--border); display: flex; flex-direction: column; gap: 7px;
			animation: msgIn 0.18s ease-out;
		}
		.xfer-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 13px; }
		.xfer-dir {
			width: 22px; height: 22px; border-radius: 6px; flex-shrink: 0;
			display: inline-flex; align-items: center; justify-content: center;
			font-size: 12px; font-weight: 700; background: var(--accent-soft); color: var(--accent);
		}
		.xfer-dir.recv { background: var(--ok-soft); color: var(--ok); }
		.xfer-name { font-weight: 600; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
		.xfer-act { font-size: 12px; font-weight: 600; flex-shrink: 0; }
		.xfer-dl {
			display: inline-flex; align-items: center; gap: 4px;
			padding: 3px 10px; border-radius: 99px;
			background: var(--accent); color: #fff; font-size: 12px; font-weight: 600;
		}
		.xfer-dl:hover { opacity: 0.9; }
		.xfer-cancel {
			height: 22px; padding: 0 8px; border-radius: 99px; border: 1px solid var(--border);
			background: var(--surface); color: var(--text-sec); font-size: 11.5px; cursor: pointer;
			transition: all 0.15s;
		}
		.xfer-cancel:hover { border-color: var(--accent); color: var(--accent); background: var(--accent-soft); }
		.xfer-act-wrap { display: inline-flex; align-items: center; gap: 6px; flex-shrink: 0; }
		.dir-bar {
			display: none; align-items: center; justify-content: space-between; gap: 8px;
			margin-bottom: 10px; padding: 8px 12px; border-radius: 10px;
			background: var(--surface-soft); border: 1px solid var(--border); font-size: 12px;
		}
		.dir-bar.show { display: flex; }
		.dir-bar-info { color: var(--text-sec); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; }
		.dir-bar-info.active { color: var(--ok); font-weight: 600; }
		.dir-btn {
			height: 26px; padding: 0 10px; border-radius: 7px; border: 1px solid var(--border);
			background: var(--surface); color: var(--text-sec); font-size: 12px; cursor: pointer; flex-shrink: 0;
		}
		.dir-btn:hover { border-color: var(--accent); color: var(--accent); }
		.xfer-bar { height: 6px; border-radius: 99px; background: var(--border); overflow: hidden; }
		.xfer-fill {
			height: 100%; border-radius: 99px;
			background: linear-gradient(90deg, var(--ok), #34d399); transition: width 0.15s;
		}
		.xfer-sub {
			display: flex; justify-content: space-between; align-items: center;
			font-size: 11.5px; color: var(--text-muted);
			font-family: ui-monospace, SFMono-Regular, Consolas, Menlo, monospace;
		}

		.toast {
			position: fixed; left: 50%; bottom: 28px; transform: translateX(-50%) translateY(16px);
			background: rgba(24, 28, 36, 0.92); backdrop-filter: blur(8px); color: #fff;
			padding: 9px 18px; border-radius: 99px; font-size: 13px; font-weight: 500;
			opacity: 0; pointer-events: none; transition: all 0.22s; z-index: 999;
			box-shadow: 0 6px 20px rgba(0, 0, 0, 0.18); white-space: nowrap;
		}
		body.dark-mode .toast { background: rgba(238, 241, 246, 0.95); color: #111317; }
		.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

		/* 移动端自适应 */
		@media (max-width: 820px) {
			.topbar-inner { padding: 0 14px; }
			.top-btn { height: 32px; padding: 0 10px; font-size: 12.5px; }
			.top-btn.icon { width: 32px; }
			.wrap { margin: 12px auto 20px; padding: 0 12px; gap: 12px; }
			.pair-grid { grid-template-columns: 1fr; gap: 12px; }
			.panel { padding: 16px; border-radius: 16px; }
			.code-box { font-size: 28px; letter-spacing: 6px; padding: 14px 10px 14px 16px; }

			.conn-bar { padding: 10px 14px; border-radius: 12px; }
			.conn-sub { display: none; }
			.mob-tabs { display: flex; }
			.work-grid { grid-template-columns: 1fr; }
			.work-grid[data-tab="chat"] .file-panel { display: none; }
			.work-grid[data-tab="file"] .chat-panel { display: none; }

			.chat-panel, .file-panel { padding: 14px; }
			.chat-box { height: calc(100dvh - 300px); min-height: 260px; max-height: 520px; padding: 12px; }
			.composer textarea { font-size: 16px; } /* 防止 iOS 自动缩放 */
			.msg { max-width: 88%; font-size: 14.5px; }
			.xfer-list { max-height: calc(100dvh - 390px); min-height: 140px; }
		}
		.lan-toggle {
			display: inline-flex; align-items: center; gap: 6px;
			padding: 5px 12px; border-radius: 99px; cursor: pointer;
			background: var(--surface); border: 1px solid var(--border);
			color: var(--text-sec); font-size: 12px; font-weight: 600;
			user-select: none; transition: all 0.18s;
		}
		.lan-toggle:hover { border-color: var(--accent); color: var(--text); }
		.lan-toggle.active { background: var(--ok-soft); border-color: rgba(16, 185, 129, 0.45); color: var(--ok); }
		.lan-toggle input { accent-color: var(--ok); cursor: pointer; }
		@media (max-width: 420px) {
			h1.brand { font-size: 14.5px; }
			.security-pill { font-size: 11.5px; padding: 5px 11px; }
			.send-btn span { display: none; }
			.send-btn { width: 38px; padding: 0; }
		}
	</style>
</head>
<body>
	<script nonce="<?php echo $cspNonce; ?>">
		(function(){
			function ck(n){var m=document.cookie.match(new RegExp('(?:^|;\\s*)'+n+'=([^;]*)'));return m?decodeURIComponent(m[1]):'';}
			var d=false;
			try{var a=localStorage.getItem('baisulight_mode'),b=localStorage.getItem('onenav_theme_mode');if(a==='dark'||a==='light')d=a==='dark';else if(b==='dark'||b==='light')d=b==='dark';else if(ck('theme')==='dark')d=true;else d=window.matchMedia&&window.matchMedia('(prefers-color-scheme: dark)').matches;}catch(e){}
			if(d)document.body.classList.add('dark-mode');
		})();
	</script>

	<header class="topbar">
		<div class="topbar-inner">
			<h1 class="brand"><span class="brand-dot"></span>局域网直传</h1>
			<div class="topbar-right">
				<a href="../index.html" class="top-btn">← 工具箱</a>
				<a href="../../../" class="top-btn">主页</a>
				<button type="button" class="top-btn icon" id="themeToggle" title="切换日间/夜间模式"></button>
			</div>
		</div>
	</header>

	<main class="wrap">
		<!-- 未连接：配对大厅 -->
		<div id="pairView">
			<div class="hero-badge-row" style="margin-bottom:14px;display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;">
				<div class="security-pill" id="securityPill">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
					<span id="securityPillText">P2P 优先 · DTLS 端到端加密</span>
				</div>
				<label class="lan-toggle" id="lanOnlyLabel" title="开启后禁用一切 STUN/TURN 公网服务，仅允许同一局域网内设备直连">
					<input type="checkbox" id="lanOnlyToggle" />
					<span>仅纯局域网（零公网）</span>
				</label>
			</div>

			<div class="pair-grid">
				<section class="panel">
					<div class="card-head">
						<h2 class="card-title">
							<span class="card-icon">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.55a11 11 0 0 1 14.08 0"/><path d="M1.42 9a16 16 0 0 1 21.16 0"/><path d="M8.53 16.11a6 6 0 0 1 6.95 0"/><line x1="12" y1="20" x2="12.01" y2="20"/></svg>
							</span>
							创建房间
						</h2>
						<span class="card-hint">设备 A</span>
					</div>
					<p class="pair-desc">生成 6 位配对码，直连建立后信令立即销毁。</p>
					<div class="code-box" id="hostCodeDisplay" title="点击复制">------</div>
					<button type="button" class="btn-primary" id="createRoomBtn">生成配对码</button>
					<div class="qr-wrap" id="hostQrWrap">
						<canvas id="hostQrCanvas" width="160" height="160"></canvas>
						<span>手机扫码秒连</span>
					</div>
					<div class="btn-row" id="hostShareActs" style="display:none;">
						<button type="button" class="btn" id="copyCodeBtn" style="flex:1;">复制配对码</button>
						<button type="button" class="btn" id="copyLinkBtn" style="flex:1;">复制链接</button>
						<button type="button" class="btn" id="cancelRoomBtn">取消</button>
					</div>
					<p id="hostWaitTip" class="status-tip"></p>
				</section>

				<section class="panel">
					<div class="card-head">
						<h2 class="card-title">
							<span class="card-icon">
								<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
							</span>
							加入房间
						</h2>
						<span class="card-hint">设备 B</span>
					</div>
					<p class="pair-desc">输入另一台设备的配对码，需处于同一局域网。</p>
					<input type="text" class="inp code-inp" id="joinCodeInput" maxlength="6" placeholder="6 位配对码" autocomplete="off" />
					<button type="button" class="btn-primary" id="joinRoomBtn">立即直连</button>
					<p id="joinTip" class="status-tip"></p>
				</section>
			</div>
		</div>

		<!-- 已连接：工作台 -->
		<div id="workView">
			<div class="conn-bar" id="connBar">
				<div class="conn-left">
					<span class="conn-dot"></span>
					<span class="room-chip" id="connRoomCode">------</span>
					<span class="conn-state" id="connStateText">已直连</span>
					<span class="conn-sub" id="connSubTag">LAN P2P · DTLS</span>
				</div>
				<div class="conn-acts">
					<button type="button" class="btn icon-pill" id="soundToggleBtn" title="开关新消息提示音">🔔 提示音</button>
					<button type="button" class="btn" id="disconnectBtn">断开</button>
				</div>
			</div>

			<!-- 移动端消息/文件切换 -->
			<div class="mob-tabs" id="mobTabs">
				<button type="button" class="mob-tab active" data-tab="chat">
					实时消息 <span class="tab-badge" id="chatBadge">0</span>
				</button>
				<button type="button" class="mob-tab" data-tab="file">
					文件直传 <span class="tab-badge" id="fileBadge">0</span>
				</button>
			</div>

			<div class="work-grid" id="workGrid" data-tab="chat">
				<section class="panel chat-panel">
					<div class="card-head">
						<h2 class="card-title">实时消息</h2>
						<span class="card-hint">支持粘贴图片 · 点击气泡复制</span>
					</div>
					<div class="chat-box" id="chatBox"></div>
					<div class="composer">
						<button type="button" class="composer-icon-btn" id="chatImgBtn" title="发送图片">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3" ry="3"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
						</button>
						<input type="file" id="chatImgInput" accept="image/png,image/jpeg,image/webp,image/gif,image/avif,image/bmp" multiple style="display:none;" />
						<textarea id="chatInput" rows="1" placeholder="输入消息..."></textarea>
						<button type="button" class="send-btn" id="sendMsgBtn" title="发送 (Enter)">
							<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
							<span>发送</span>
						</button>
					</div>
				</section>

				<section class="panel file-panel">
					<div class="card-head">
						<h2 class="card-title">文件直传</h2>
						<span class="card-hint">分片流控 · 直连优先</span>
					</div>
					<div class="dir-bar" id="dirBar">
						<span class="dir-bar-info" id="dirBarInfo">大文件直存：未开启（默认内存缓存）</span>
						<button type="button" class="dir-btn" id="pickDirBtn">选择保存目录</button>
					</div>
					<div class="file-drop" id="fileDrop">
						<div class="drop-icon">
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
						</div>
						<p>点击选择或拖拽文件</p>
						<span>支持多选 · 局域网高速直传</span>
						<input type="file" id="fileInput" multiple style="display:none;" />
					</div>
					<div class="xfer-list" id="xferList">
						<div class="xfer-empty" id="xferEmpty">暂无传输记录</div>
					</div>
				</section>
			</div>
		</div>
	</main>

	<div class="lightbox" id="lightbox">
		<img id="lightboxImg" alt="图片预览" />
		<div class="lightbox-acts">
			<a id="lightboxDl" class="lightbox-btn primary" download="image.png">保存图片</a>
			<button type="button" class="lightbox-btn" id="lightboxClose">关闭</button>
		</div>
	</div>

	<div class="toast" id="toast"></div>

	<script src="../qrcode/qr-core.js"></script>
	<script nonce="<?php echo $cspNonce; ?>">
		(function() {
			// 主题同步
			var toggleBtn = document.getElementById('themeToggle');
			var SUN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
			var MOON = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
			function syncThemeIcon() { toggleBtn.innerHTML = document.body.classList.contains('dark-mode') ? SUN : MOON; }
			syncThemeIcon();
			toggleBtn.addEventListener('click', function() {
				var dark = document.body.classList.toggle('dark-mode');
				syncThemeIcon();
				try { localStorage.setItem('baisulight_mode', dark ? 'dark' : 'light'); localStorage.setItem('onenav_theme_mode', dark ? 'dark' : 'light'); } catch (e) {}
			});
			window.addEventListener('storage', function(e) {
				if (e.key === 'baisulight_mode' || e.key === 'onenav_theme_mode') {
					document.body.classList.toggle('dark-mode', e.newValue === 'dark');
					syncThemeIcon();
				}
			});

			// 移动端 Tab 切换与角标
			var workGrid = document.getElementById('workGrid');
			var mobTabs = document.getElementById('mobTabs');
			var chatBadge = document.getElementById('chatBadge');
			var fileBadge = document.getElementById('fileBadge');
			var unreadChat = 0, unreadFile = 0;
			function setMobTab(tab) {
				workGrid.setAttribute('data-tab', tab);
				mobTabs.querySelectorAll('.mob-tab').forEach(function(b) {
					b.classList.toggle('active', b.getAttribute('data-tab') === tab);
				});
				if (tab === 'chat') { unreadChat = 0; chatBadge.classList.remove('show'); }
				if (tab === 'file') { unreadFile = 0; fileBadge.classList.remove('show'); }
			}
			mobTabs.addEventListener('click', function(e) {
				var btn = e.target.closest('.mob-tab');
				if (btn) setMobTab(btn.getAttribute('data-tab'));
			});
			function bumpBadge(target) {
				if (window.innerWidth > 820) return;
				if (workGrid.getAttribute('data-tab') === target) return;
				if (target === 'chat') {
					unreadChat++; chatBadge.textContent = unreadChat > 99 ? '99+' : unreadChat; chatBadge.classList.add('show');
				} else {
					unreadFile++; fileBadge.textContent = unreadFile > 99 ? '99+' : unreadFile; fileBadge.classList.add('show');
				}
			}

			var toast = document.getElementById('toast'), toastTimer = null;
			function showToast(msg) {
				toast.textContent = msg; toast.classList.add('show');
				clearTimeout(toastTimer);
				toastTimer = setTimeout(function() { toast.classList.remove('show'); }, 2000);
			}
			function copyText(txt, msg) {
				function fb() {
					var ta = document.createElement('textarea'); ta.value = txt; ta.setAttribute('readonly', '');
					ta.style.cssText = 'position:fixed;left:-9999px;opacity:0;';
					document.body.appendChild(ta); ta.select();
					try { document.execCommand('copy'); showToast(msg || '已复制'); } catch (e) {}
					document.body.removeChild(ta);
				}
				if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(txt).then(function() { showToast(msg || '已复制'); }, fb);
				else fb();
			}
			function fmtSize(b) {
				if (b < 1024) return b + ' B';
				if (b < 1048576) return (b / 1024).toFixed(1) + ' KB';
				if (b < 1073741824) return (b / 1048576).toFixed(2) + ' MB';
				return (b / 1073741824).toFixed(2) + ' GB';
			}

			// 无模偏差密码学安全随机字符串
			function secureRandInt(max) {
				var a = new Uint32Array(1);
				var lim = Math.floor(0x100000000 / max) * max;
				do { crypto.getRandomValues(a); } while (a[0] >= lim);
				return a[0] % max;
			}
			function randStr(len, chars) {
				var out = '';
				for (var i = 0; i < len; i++) out += chars[secureRandInt(chars.length)];
				return out;
			}

			// 动态时效 ICE 配置（按需向服务端 action=ice 请求，页面源码不硬编码任何 TURN 凭证）
			var ICE_SERVERS = [];
			var hasServerTurn = false;
			var LAN_ONLY_KEY = 'onenav_lanshare_lan_only';
			var lanOnly = false;
			try { lanOnly = localStorage.getItem(LAN_ONLY_KEY) === '1'; } catch (e) {}
			var lanOnlyToggle = document.getElementById('lanOnlyToggle');
			var lanOnlyLabel = document.getElementById('lanOnlyLabel');
			var securityPillText = document.getElementById('securityPillText');

			function syncLanModeUI() {
				if (lanOnlyToggle) lanOnlyToggle.checked = lanOnly;
				if (lanOnlyLabel) lanOnlyLabel.classList.toggle('active', lanOnly);
				if (securityPillText) {
					securityPillText.textContent = lanOnly
						? '纯局域网直连 · DTLS 加密 · 零公网探测'
						: (hasServerTurn ? 'P2P 优先 · DTLS 加密 · 时效 TURN 兜底' : 'P2P 优先 · DTLS 端到端加密');
				}
			}
			syncLanModeUI();
			if (lanOnlyToggle) {
				lanOnlyToggle.addEventListener('change', function() {
					lanOnly = !!this.checked;
					try { localStorage.setItem(LAN_ONLY_KEY, lanOnly ? '1' : '0'); } catch (e) {}
					syncLanModeUI();
					showToast(lanOnly ? '已开启纯局域网模式（禁用 STUN/TURN）' : '已开启跨网/内网自动穿透模式');
				});
			}

			// 校验候选地址合法性：拒绝任意外部域名、回环、未指定、链路本地与组播地址
			function isPrivateLanAddress(addr) {
				if (/^[a-z0-9-]{1,63}\.local$/i.test(addr)) return true;
				var m = addr.match(/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/);
				if (m) {
					var a = +m[1], b = +m[2], c = +m[3], d = +m[4];
					if (a > 255 || b > 255 || c > 255 || d > 255) return false;
					if (a === 10) return true;
					if (a === 172 && b >= 16 && b <= 31) return true;
					if (a === 192 && b === 168) return true;
					return false;
				}
				if (/^(?:fc|fd)[0-9a-f]{2}:/i.test(addr)) return true;
				return false;
			}
			function isSafeIpv4(a, b, c, d) {
				if (a > 255 || b > 255 || c > 255 || d > 255) return false;
				if (a === 0 || a === 127 || (a === 169 && b === 254) || a >= 224) return false;
				return true;
			}
			function isSafeAddress(addr) {
				if (!addr) return false;
				if (/^[a-z0-9-]{1,63}\.local$/i.test(addr)) return true;
				var m = addr.match(/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/);
				if (m) {
					return isSafeIpv4(+m[1], +m[2], +m[3], +m[4]);
				}
				if (addr.indexOf(':') !== -1 && /^[0-9a-f:.]+$/i.test(addr)) {
					var low = addr.toLowerCase();
					if (low === '::' || low === '::1' || low.indexOf('ff') === 0 || /^fe[89ab][0-9a-f]:/.test(low)) return false;
					// 拦截 IPv4-mapped IPv6（::ffff:127.0.0.1 / ::ffff:169.254.169.254 及十六进制形式）
					var m4 = low.match(/^(?:0{1,4}:){0,5}ffff:(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/)
						|| low.match(/^::ffff:(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/);
					if (m4) return isSafeIpv4(+m4[1], +m4[2], +m4[3], +m4[4]);
					var mh = low.match(/^::ffff:([0-9a-f]{1,4}):([0-9a-f]{1,4})$/);
					if (mh) {
						var hi = parseInt(mh[1], 16), lo = parseInt(mh[2], 16);
						return isSafeIpv4((hi >> 8) & 0xff, hi & 0xff, (lo >> 8) & 0xff, lo & 0xff);
					}
					return true;
				}
				return false;
			}
			function isUsableCandidate(candStr) {
				if (!candStr || typeof candStr !== 'string' || candStr.length > 1024) return false;
				var parts = candStr.trim().split(/\s+/);
				if (parts.length < 8 || !/^candidate:/i.test(parts[0])) return false;
				var proto = (parts[2] || '').toLowerCase();
				if (proto !== 'udp' && proto !== 'tcp') return false;
				var port = Number(parts[5]);
				if (!Number.isInteger(port) || port < 1 || port > 65535) return false;
				var typIdx = parts.indexOf('typ');
				if (typIdx < 0 || typIdx + 1 >= parts.length) return false;
				var typ = parts[typIdx + 1].toLowerCase();
				if (lanOnly) {
					return typ === 'host' && isPrivateLanAddress(parts[4]);
				}
				if (typ !== 'host' && typ !== 'srflx' && typ !== 'prflx' && typ !== 'relay') return false;
				return isSafeAddress(parts[4]);
			}
			// 剥离 SDP 中格式异常的 candidate 行
			function sanitizeSdp(sdpObj) {
				if (!sdpObj || typeof sdpObj.sdp !== 'string') return sdpObj;
				var clean = sdpObj.sdp.split(/\r?\n/).filter(function(line) {
					if (/^a=candidate:/i.test(line)) return isUsableCandidate(line.slice(2));
					return true;
				}).join('\r\n');
				return { type: sdpObj.type, sdp: clean };
			}

			var clientId = randStr(16, 'abcdefghijklmnopqrstuvwxyz0123456789');
			var pc = null, dc = null, curRoom = '', pollTimer = null, expireTimer = null, appliedIce = 0;
			var iceBuf = [], iceFlushTimer = null;
			var sendQueue = [], isSendingFile = false;
			var currentSend = null, activeSendAbort = null;
			var recvState = null;
			var saveDirHandle = null;
			var activeBlobUrls = [];
			var peerDisconnected = false;
			var MAX_INLINE_IMG_BYTES = 25 * 1024 * 1024;
			var MAX_MEM_FILE_BYTES = 512 * 1024 * 1024;
			var MAX_CHAT_TEXT_BYTES = 32768;
			var PAGE_TOKEN = (document.querySelector('meta[name="ls-token"]') || {}).content || '';

			// 超大文件流式落盘（仅支持 File System Access API 的桌面浏览器显示）
			var dirBar = document.getElementById('dirBar');
			var dirBarInfo = document.getElementById('dirBarInfo');
			var pickDirBtn = document.getElementById('pickDirBtn');
			if (typeof window.showDirectoryPicker === 'function') {
				dirBar.classList.add('show');
				pickDirBtn.addEventListener('click', async function() {
					if (saveDirHandle) {
						saveDirHandle = null;
						dirBarInfo.textContent = '大文件直存：未开启（默认内存缓存）';
						dirBarInfo.classList.remove('active');
						pickDirBtn.textContent = '选择保存目录';
						showToast('已关闭流式直存');
						return;
					}
					try {
						saveDirHandle = await window.showDirectoryPicker({ mode: 'readwrite' });
						dirBarInfo.textContent = '流式直存已开启：' + saveDirHandle.name + '/（不占内存）';
						dirBarInfo.classList.add('active');
						pickDirBtn.textContent = '关闭直存';
						showToast('已开启大文件流式直存');
					} catch (e) {
						if (e && e.name !== 'AbortError') showToast('无法获取目录写入权限');
					}
				});
			}

			var connBar = document.getElementById('connBar');
			var connRoomCode = document.getElementById('connRoomCode');
			var connStateText = document.getElementById('connStateText');
			var connSubTag = document.getElementById('connSubTag');
			var disconnectBtn = document.getElementById('disconnectBtn');
			var soundToggleBtn = document.getElementById('soundToggleBtn');
			var sendMsgBtn = document.getElementById('sendMsgBtn');
			var chatImgBtn = document.getElementById('chatImgBtn');
			var chatImgInput = document.getElementById('chatImgInput');
			var hostCodeDisplay = document.getElementById('hostCodeDisplay');
			var hostQrWrap = document.getElementById('hostQrWrap');
			var hostQrCanvas = document.getElementById('hostQrCanvas');
			var lightbox = document.getElementById('lightbox');
			var lightboxImg = document.getElementById('lightboxImg');
			var lightboxDl = document.getElementById('lightboxDl');

			// 后台新消息标题提醒 + Web Audio 轻提示音
			var BASE_TITLE = document.title;
			var bgUnread = 0;
			var soundEnabled = true;
			try { soundEnabled = localStorage.getItem('lanshare_sound') !== '0'; } catch (e) {}
			var audioCtx = null;
			function syncSoundBtn() {
				soundToggleBtn.textContent = soundEnabled ? '🔔 提示音' : '🔕 静音';
				soundToggleBtn.classList.toggle('muted', !soundEnabled);
			}
			syncSoundBtn();
			soundToggleBtn.addEventListener('click', function() {
				soundEnabled = !soundEnabled;
				try { localStorage.setItem('lanshare_sound', soundEnabled ? '1' : '0'); } catch (e) {}
				syncSoundBtn();
				if (soundEnabled) playChime();
				showToast(soundEnabled ? '已开启提示音' : '已静音');
			});
			function playChime() {
				if (!soundEnabled) return;
				try {
					var AC = window.AudioContext || window.webkitAudioContext;
					if (!AC) return;
					if (!audioCtx) audioCtx = new AC();
					if (audioCtx.state === 'suspended') audioCtx.resume();
					var now = audioCtx.currentTime;
					var osc = audioCtx.createOscillator();
					var gain = audioCtx.createGain();
					osc.type = 'sine';
					osc.frequency.setValueAtTime(660, now);
					osc.frequency.exponentialRampToValueAtTime(880, now + 0.09);
					gain.gain.setValueAtTime(0.0001, now);
					gain.gain.exponentialRampToValueAtTime(0.08, now + 0.02);
					gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.22);
					osc.connect(gain);
					gain.connect(audioCtx.destination);
					osc.start(now);
					osc.stop(now + 0.24);
				} catch (e) {}
			}
			function notifyIncoming() {
				playChime();
				if (document.hidden) {
					bgUnread++;
					document.title = '[' + bgUnread + '条新消息] 局域网直传';
				}
			}
			function clearBgUnread() {
				if (!document.hidden && bgUnread > 0) {
					bgUnread = 0;
					document.title = BASE_TITLE;
				}
			}
			document.addEventListener('visibilitychange', clearBgUnread);
			window.addEventListener('focus', clearBgUnread);

			// 离线绘制配对二维码
			function renderPairQr(roomCode) {
				if (typeof window.createQRMatrix !== 'function' || !roomCode) {
					hostQrWrap.classList.remove('show');
					return;
				}
				try {
					var url = location.origin + location.pathname + '?room=' + roomCode + '&auto=1';
					var mat = window.createQRMatrix(url, 0);
					var n = mat.length, quiet = 2, total = n + quiet * 2;
					var size = 160;
					hostQrCanvas.width = size;
					hostQrCanvas.height = size;
					var ctx = hostQrCanvas.getContext('2d');
					ctx.fillStyle = '#ffffff';
					ctx.fillRect(0, 0, size, size);
					var cell = size / total;
					ctx.fillStyle = '#181c24';
					for (var r = 0; r < n; r++) {
						for (var c = 0; c < n; c++) {
							if (mat[r][c]) {
								ctx.fillRect(Math.floor((c + quiet) * cell), Math.floor((r + quiet) * cell), Math.ceil(cell), Math.ceil(cell));
							}
						}
					}
					hostQrWrap.classList.add('show');
				} catch (e) {
					hostQrWrap.classList.remove('show');
				}
			}
			var SAFE_IMG_MIMES = {
				'image/png': 'png',
				'image/jpeg': 'jpg',
				'image/webp': 'webp',
				'image/gif': 'gif',
				'image/avif': 'avif',
				'image/bmp': 'bmp'
			};

			function openLightbox(url, name) {
				lightboxImg.src = url;
				lightboxDl.href = url;
				lightboxDl.download = name || 'image.png';
				lightbox.classList.add('show');
			}
			document.getElementById('lightboxClose').addEventListener('click', function() { lightbox.classList.remove('show'); });
			lightbox.addEventListener('click', function(e) { if (e.target === lightbox) lightbox.classList.remove('show'); });
			document.addEventListener('keydown', function(e) { if (e.key === 'Escape') lightbox.classList.remove('show'); });

			// 信令接口走页面自身入口（目录形式与 index.php 形式都能命中），避免 static 下的独立 .php 被站点路由接管
			var SIGNAL_URL = location.pathname + '?_signal=1';
			// 自适应轮询参数：起始 2 秒，无状态变化时逐步放慢到 5 秒，并叠加 0~500ms 随机抖动；
			// 单设备等待期间每分钟约 12~20 次请求，避免触发主机 WAF/CC 防护，也降低高并发时的服务端压力
			var POLL_FAST = 2000;
			var POLL_STEP = 1500;
			var POLL_MAX = 5000;

			function sleep(ms) {
				return new Promise(function(r) { setTimeout(r, ms); });
			}

			// noRetry=true 表示已经重试过，不再重试，避免死循环
			// 所有允许重试的 action（poll / signal / ice / join / create）在后端均已做幂等保护
			var RETRYABLE_ACTIONS = { poll: 1, signal: 1, ice: 1, join: 1, create: 1 };
			async function apiSignal(payload, noRetry) {
				var res;
				try {
					res = await fetch(SIGNAL_URL, {
						method: 'POST',
						headers: {
							'Content-Type': 'application/json',
							'Accept': 'application/json',
							//带上 XHR 标识与页面短期 HMAC 令牌
							'X-Requested-With': 'XMLHttpRequest',
							'X-Lanshare-Token': PAGE_TOKEN
						},
						cache: 'no-store',
						credentials: 'same-origin',
						body: JSON.stringify(Object.assign({ client: clientId, room: curRoom }, payload))
					});
				} catch (e) {
					//网络中断/跨域被拦时 fetch 本身就会失败, 不进入下面的解析流程
					if (!noRetry && RETRYABLE_ACTIONS[payload.action]) {
						await sleep(1000);
						return apiSignal(payload, true);
					}
					var netErr = new Error('无法连接信令服务，请检查网络或站点是否可访问');
					netErr.status = 0;
					throw netErr;
				}
				var raw = await res.text();
				var data = null;
				try { data = JSON.parse(raw); } catch (e) {}
				if (!data || typeof data !== 'object') {
					//返回的不是 JSON，通常是被站点 WAF/CC 防护挑战（返回了拦截页）。幂等请求稍等后重试一次
					if (!noRetry && RETRYABLE_ACTIONS[payload.action]) {
						await sleep(1500);
						return apiSignal(payload, true);
					}
					var hint = 'HTTP ' + res.status;
					if (/^\s*<\?php/.test(raw)) hint += ' 服务器未执行 PHP';
					else if (/^\s*</.test(raw)) hint += ' 被站点防护拦截或返回了网页';
					var badErr = new Error('信令服务不可用（' + hint + '），请稍后重试；若持续出现请让主机方将本页加入防护白名单');
					badErr.status = res.status;
					badErr.raw = raw;
					throw badErr;
				}
				if (!data.ok) {
					var err = new Error(data.msg || '信令服务异常');
					err.status = res.status;
					throw err;
				}
				return data;
			}

			function markDisconnected() {
				if (peerDisconnected) return;
				peerDisconnected = true;
				connBar.classList.add('offline');
				connBar.classList.remove('relay');
				connStateText.classList.remove('relay');
				connStateText.textContent = '连接已断开';
				connSubTag.textContent = '通道已关闭';
				disconnectBtn.textContent = '返回大厅';
				sendMsgBtn.disabled = true;
				chatImgBtn.disabled = true;
				sendQueue = [];
				if (currentSend) { currentSend.aborted = true; currentSend.reason = '连接已断开'; }
				if (activeSendAbort) activeSendAbort();
				abortPendingRecv();
				appendMsg('sys', '对方已断开连接');
			}

			function cleanupConn(notifyClose) {
				clearTimeout(pollTimer); pollTimer = null;
				clearInterval(expireTimer); expireTimer = null;
				clearTimeout(iceFlushTimer); iceFlushTimer = null; iceBuf = [];
				if (notifyClose && curRoom) apiSignal({ action: 'close' }).catch(function() {});
				if (currentSend) { currentSend.aborted = true; currentSend.reason = '连接已断开'; }
				if (activeSendAbort) activeSendAbort();
				abortPendingRecv();
				if (dc) { try { dc.close(); } catch (e) {} dc = null; }
				if (pc) { try { pc.close(); } catch (e) {} pc = null; }
				activeBlobUrls.forEach(function(u) { URL.revokeObjectURL(u); });
				activeBlobUrls = [];
				lightbox.classList.remove('show');
				lightboxImg.removeAttribute('src');
				appliedIce = 0; sendQueue = []; isSendingFile = false; currentSend = null; recvState = null;
				peerDisconnected = false;
			}

			// 等待 DataChannel 缓冲区回落，若期间通道关闭或用户取消则立即 reject，避免 Promise 永久挂起
			function waitBufferedLow(channel) {
				return new Promise(function(resolve, reject) {
					if (!channel || channel.readyState !== 'open') { reject(new Error('连接已断开')); return; }
					if (channel.bufferedAmount <= 1048576) { resolve(); return; }
					function cleanup() {
						channel.removeEventListener('bufferedamountlow', onLow);
						channel.removeEventListener('close', onClose);
						channel.removeEventListener('error', onClose);
						if (activeSendAbort === onCancel) activeSendAbort = null;
					}
					function onLow() { cleanup(); resolve(); }
					function onClose() { cleanup(); reject(new Error('连接已断开')); }
					function onCancel() { cleanup(); reject(new Error('CANCELLED')); }
					activeSendAbort = onCancel;
					channel.addEventListener('bufferedamountlow', onLow);
					channel.addEventListener('close', onClose);
					channel.addEventListener('error', onClose);
				});
			}

			// 批量上报 ICE 候选：逐个上报会在握手瞬间产生十几个请求，容易触发主机 CC 防护
			function queueIce(cand) {
				if (!cand || !curRoom) return;
				iceBuf.push(cand);
				if (iceFlushTimer) return;
				iceFlushTimer = setTimeout(flushIce, 700);
			}

			function flushIce() {
				iceFlushTimer = null;
				if (!iceBuf.length) return;
				var batch = iceBuf.splice(0, iceBuf.length);
				if (!curRoom) return;
				apiSignal({ action: 'signal', ice: batch }).catch(function() {});
			}

			async function ensureIceServers() {
				if (lanOnly) {
					ICE_SERVERS = [];
					hasServerTurn = false;
					syncLanModeUI();
					return ICE_SERVERS;
				}
				try {
					var r = await apiSignal({ action: 'ice' });
					if (Array.isArray(r.iceServers)) {
						ICE_SERVERS = r.iceServers;
						hasServerTurn = !!r.hasTurn;
						syncLanModeUI();
					}
				} catch (e) {
					ICE_SERVERS = [];
				}
				return ICE_SERVERS;
			}

			function createPeerConnection() {
				if (typeof RTCPeerConnection === 'undefined') {
					throw new Error('当前浏览器不支持 WebRTC');
				}
				pc = new RTCPeerConnection({ iceServers: lanOnly ? [] : ICE_SERVERS });
				pc.onicecandidate = function(ev) {
					if (ev.candidate && curRoom && isUsableCandidate(ev.candidate.candidate)) {
						queueIce(ev.candidate.toJSON());
					}
				};
				pc.onconnectionstatechange = function() {
					if (!pc) return;
					if (pc.connectionState === 'disconnected' || pc.connectionState === 'failed' || pc.connectionState === 'closed') {
						if (document.getElementById('workView').classList.contains('show')) {
							markDisconnected();
						}
					}
				};
				return pc;
			}

			// 提取双方 DTLS SHA-256 指纹并生成 8 位端到端安全校验码（防中间人篡改信令）
			function computeSafetyCode(peerConn) {
				try {
					var s1 = peerConn && peerConn.localDescription ? peerConn.localDescription.sdp : '';
					var s2 = peerConn && peerConn.remoteDescription ? peerConn.remoteDescription.sdp : '';
					var m1 = s1.match(/a=fingerprint:sha-256\s+([0-9a-f:]+)/i);
					var m2 = s2.match(/a=fingerprint:sha-256\s+([0-9a-f:]+)/i);
					if (!m1 || !m2) return '';
					var a = m1[1].toUpperCase().split(':').map(function(h) { return parseInt(h, 16) || 0; });
					var b = m2[1].toUpperCase().split(':').map(function(h) { return parseInt(h, 16) || 0; });
					if (a.length < 4 || b.length < 4) return '';
					var out = [];
					for (var i = 0; i < 4; i++) {
						var v = (a[i] ^ b[i] ^ a[(i + 7) % a.length] ^ b[(i + 7) % b.length]) & 0xff;
						out.push(v.toString(16).toUpperCase().padStart(2, '0'));
					}
					return out.slice(0, 2).join('') + '-' + out.slice(2, 4).join('');
				} catch (e) { return ''; }
			}

			// 读取当前选中的候选对，判断数据实际走直连还是 TURN 中继
			function readConnPath() {
				if (!pc || typeof pc.getStats !== 'function') return Promise.resolve(null);
				return pc.getStats(null).then(function(report) {
					var byId = {}, pair = null, selectedId = '';
					report.forEach(function(s) {
						byId[s.id] = s;
						if (s.type === 'transport' && s.selectedCandidatePairId) selectedId = s.selectedCandidatePairId;
					});
					pair = selectedId ? (byId[selectedId] || null) : null;
					if (!pair) {
						report.forEach(function(s) {
							if (s.type === 'candidate-pair' && s.selected && s.state === 'succeeded') pair = s;
						});
					}
					if (!pair) return null;
					var local = byId[pair.localCandidateId] || {};
					var remote = byId[pair.remoteCandidateId] || {};
					return {
						relay: local.candidateType === 'relay' || remote.candidateType === 'relay',
						protocol: local.protocol || ''
					};
				}).catch(function() { return null; });
			}

			// 在工作台顶部标注实际通路；stats 可能稍晚才就绪，失败时短暂重试
			function showConnPath(safetyCode, retries) {
				readConnPath().then(function(info) {
					if (!info) {
						if (retries > 0 && pc) setTimeout(function() { showConnPath(safetyCode, retries - 1); }, 700);
						return;
					}
					var isRelay = !!info.relay;
					var tag = isRelay ? 'TURN 中继' : 'P2P 直连';
					if (info.protocol) tag += ' · ' + String(info.protocol).toUpperCase();
					if (safetyCode) tag += ' · DTLS ' + safetyCode;
					connBar.classList.toggle('relay', isRelay);
					connStateText.classList.toggle('relay', isRelay);
					connStateText.textContent = isRelay ? '经 TURN 中继' : '点对点直连';
					connStateText.title = isRelay
						? '直连未成功，数据经 TURN 服务器转发；内容仍为端到端加密，中继无法查看'
						: '两端直接通信，未经过中继服务器';
					connSubTag.textContent = tag;
					connSubTag.title = (isRelay ? '经 TURN 中继转发' : '点对点直连')
						+ (safetyCode ? '；两端校验码一致即证明无中间人劫持' : '');
					appendMsg('sys', isRelay
						? '当前经 TURN 中继转发（内容端到端加密，中继无法查看）'
						: '当前为点对点直连，数据不经过中继');
				});
			}

			function bindDataChannel(channel) {
				dc = channel;
				dc.binaryType = 'arraybuffer';
				dc.bufferedAmountLowThreshold = 262144;
				dc.onopen = function() {
					clearTimeout(pollTimer); pollTimer = null;
					clearInterval(expireTimer); expireTimer = null;
					peerDisconnected = false;
					apiSignal({ action: 'close' }).catch(function() {});
					document.getElementById('pairView').style.display = 'none';
					document.getElementById('workView').classList.add('show');
					connBar.classList.remove('offline');
					connRoomCode.textContent = curRoom;
					connStateText.textContent = '已连接';
					var safetyCode = computeSafetyCode(pc);
					connSubTag.textContent = safetyCode ? ('DTLS 校验 ' + safetyCode) : 'P2P · DTLS';
					connSubTag.title = safetyCode ? '两端显示的 DTLS 安全校验码一致，即证明无中间人劫持' : '';
					showConnPath(safetyCode, 3);
					disconnectBtn.textContent = '断开';
					sendMsgBtn.disabled = false;
					chatImgBtn.disabled = false;
					setMobTab('chat');
					document.getElementById('chatBox').innerHTML = '';
					document.getElementById('xferList').innerHTML = '<div class="xfer-empty" id="xferEmpty">暂无传输记录</div>';
					appendMsg('sys', '加密通道已建立，信令已自动销毁');
					showToast('连接成功');
				};
				dc.onclose = function() {
					if (document.getElementById('workView').classList.contains('show')) {
						markDisconnected();
					}
				};
				dc.onmessage = function(ev) {
					if (typeof ev.data === 'string') {
						var pkt;
						try { pkt = JSON.parse(ev.data); } catch (e) { return; }
						if (pkt.t === 'msg') {
							if (typeof pkt.text !== 'string') return;
							var msgTxt = pkt.text.length > MAX_CHAT_TEXT_BYTES ? pkt.text.slice(0, MAX_CHAT_TEXT_BYTES) : pkt.text;
							appendMsg('peer', msgTxt);
							bumpBadge('chat');
							notifyIncoming();
						} else if (pkt.t === 'img-start') {
							startRecvChatImg(pkt);
							bumpBadge('chat');
							notifyIncoming();
						} else if (pkt.t === 'img-end') {
							finishRecvChatImg();
						} else if (pkt.t === 'file-start') {
							startRecvFile(pkt);
							bumpBadge('file');
							notifyIncoming();
						} else if (pkt.t === 'file-end') {
							finishRecvFile();
						} else if (pkt.t === 'xfer-cancel') {
							handleRemoteCancel();
						}
					} else if (ev.data instanceof ArrayBuffer) {
						handleRecvChunk(ev.data);
					}
				};
			}

			// 设备 A：创建房间
			var createRoomBtn = document.getElementById('createRoomBtn');
			var joinRoomBtn = document.getElementById('joinRoomBtn');
			createRoomBtn.addEventListener('click', async function() {
				if (createRoomBtn.disabled) return;
				createRoomBtn.disabled = true;
				cleanupConn(true);
				curRoom = randStr(6, 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789');
				document.getElementById('hostWaitTip').textContent = '正在创建房间...';
				try {
					await apiSignal({ action: 'create' });
					hostCodeDisplay.textContent = curRoom;
					hostCodeDisplay.classList.add('active');
					renderPairQr(curRoom);
					document.getElementById('hostShareActs').style.display = 'flex';
					var remainSec = 60;
					document.getElementById('hostWaitTip').textContent = '等待对方加入（剩余 ' + remainSec + ' 秒）...';
					expireTimer = setInterval(function() {
						remainSec--;
						if (remainSec <= 0) {
							cleanupConn(false); curRoom = '';
							hostCodeDisplay.classList.remove('active');
							hostQrWrap.classList.remove('show');
							document.getElementById('hostShareActs').style.display = 'none';
							document.getElementById('hostWaitTip').textContent = '配对码已过期，请重新生成';
						} else if (curRoom && !document.getElementById('workView').classList.contains('show')) {
							document.getElementById('hostWaitTip').textContent = '等待对方加入（剩余 ' + remainSec + ' 秒）...';
						}
					}, 1000);

					await ensureIceServers();
					var myPc = createPeerConnection();
					bindDataChannel(myPc.createDataChannel('lanshare', { ordered: true }));
					var offer = await myPc.createOffer();
					if (pc !== myPc) return;
					await myPc.setLocalDescription(offer);
					await apiSignal({ action: 'signal', offer: sanitizeSdp(offer) });

					var answerSet = false;
					var pollDelay = POLL_FAST;
					async function pollHost() {
						if (pc !== myPc || !curRoom) return;
						var changed = false;
						try {
							var p = await apiSignal({ action: 'poll' });
							if (pc !== myPc) return;
							if (p.answer && !answerSet) {
								answerSet = true;
								await myPc.setRemoteDescription(new RTCSessionDescription(sanitizeSdp(p.answer)));
								document.getElementById('hostWaitTip').textContent = '对方已响应，正在建立直连...';
								changed = true;
							}
							if (Array.isArray(p.ice) && p.ice.length > appliedIce && answerSet) {
								for (var i = appliedIce; i < p.ice.length; i++) {
									if (pc !== myPc) return;
									if (p.ice[i] && isUsableCandidate(p.ice[i].candidate)) {
										await myPc.addIceCandidate(new RTCIceCandidate(p.ice[i]));
									}
								}
								appliedIce = p.ice.length;
								changed = true;
							}
						} catch (e) {
							if (pc !== myPc) return;
							if (e && e.status === 404) {
								cleanupConn(false); curRoom = '';
								hostCodeDisplay.classList.remove('active');
								hostQrWrap.classList.remove('show');
								document.getElementById('hostShareActs').style.display = 'none';
								document.getElementById('hostWaitTip').textContent = '配对码已过期，请重新生成';
								return;
							}
						}
						if (pc !== myPc || !curRoom) return;
						pollDelay = changed ? POLL_FAST : Math.min(pollDelay + POLL_STEP, POLL_MAX);
						pollTimer = setTimeout(pollHost, pollDelay + Math.floor(Math.random() * 500));
					}
					pollHost();
				} catch (e) {
					showToast(e.message || '创建失败，请确认当前环境支持 PHP');
					document.getElementById('hostWaitTip').textContent = '';
				} finally {
					createRoomBtn.disabled = false;
				}
			});

			hostCodeDisplay.addEventListener('click', function() {
				if (curRoom && hostCodeDisplay.classList.contains('active')) copyText(curRoom, '已复制配对码 ' + curRoom);
			});
			document.getElementById('copyCodeBtn').addEventListener('click', function() { copyText(curRoom, '已复制配对码 ' + curRoom); });
			document.getElementById('copyLinkBtn').addEventListener('click', function() {
				var u = location.origin + location.pathname + '?room=' + curRoom;
				copyText(u, '已复制直连链接');
			});
			document.getElementById('cancelRoomBtn').addEventListener('click', function() {
				cleanupConn(true); curRoom = '';
				hostCodeDisplay.textContent = '------';
				hostCodeDisplay.classList.remove('active');
				hostQrWrap.classList.remove('show');
				document.getElementById('hostShareActs').style.display = 'none';
				document.getElementById('hostWaitTip').textContent = '';
			});

			// 设备 B：加入房间
			async function doJoin() {
				if (joinRoomBtn.disabled) return;
				var code = document.getElementById('joinCodeInput').value.trim().toUpperCase();
				if (!/^[A-Z0-9]{6}$/.test(code)) { showToast('请输入 6 位有效配对码'); return; }
				joinRoomBtn.disabled = true;
				cleanupConn(false);
				curRoom = code;
				document.getElementById('joinTip').textContent = '正在建立局域网直连...';
				try {
					var res = await apiSignal({ action: 'join' });
					await ensureIceServers();
					var myPc = createPeerConnection();
					myPc.ondatachannel = function(ev) { if (pc === myPc) bindDataChannel(ev.channel); };

					var offerApplied = false;
					async function applyOfferAndAnswer(offerObj, iceList) {
						if (!offerObj || offerApplied || pc !== myPc) return;
						offerApplied = true;
						await myPc.setRemoteDescription(new RTCSessionDescription(sanitizeSdp(offerObj)));
						if (pc !== myPc) return;
						var ans = await myPc.createAnswer();
						if (pc !== myPc) return;
						await myPc.setLocalDescription(ans);
						await apiSignal({ action: 'signal', answer: sanitizeSdp(ans) });
						if (Array.isArray(iceList)) {
							for (var i = appliedIce; i < iceList.length; i++) {
								if (pc !== myPc) return;
								if (iceList[i] && isUsableCandidate(iceList[i].candidate)) {
									await myPc.addIceCandidate(new RTCIceCandidate(iceList[i]));
								}
							}
							appliedIce = iceList.length;
						}
					}
					if (res.offer) await applyOfferAndAnswer(res.offer, res.hostIce);

					var joinDeadline = Date.now() + 30000;
					var pollDelay = POLL_FAST;
					async function pollGuest() {
						if (pc !== myPc || !curRoom) return;
						if (Date.now() > joinDeadline && (!dc || dc.readyState !== 'open')) {
							cleanupConn(false); curRoom = '';
							document.getElementById('joinTip').textContent = '直连超时：请确认浏览器未被防火墙拦截；跨网络失败多为对称 NAT 所致，需配置 TURN 中继';
							return;
						}
						var changed = false;
						try {
							var p = await apiSignal({ action: 'poll' });
							if (pc !== myPc) return;
							if (p.offer && !offerApplied) { await applyOfferAndAnswer(p.offer, p.ice); changed = true; }
							if (offerApplied && Array.isArray(p.ice) && p.ice.length > appliedIce) {
								for (var i = appliedIce; i < p.ice.length; i++) {
									if (pc !== myPc) return;
									if (p.ice[i] && isUsableCandidate(p.ice[i].candidate)) {
										await myPc.addIceCandidate(new RTCIceCandidate(p.ice[i]));
									}
								}
								appliedIce = p.ice.length;
								changed = true;
							}
						} catch (e) {
							if (pc !== myPc) return;
							if (e && e.status === 404) {
								clearTimeout(pollTimer); pollTimer = null;
								if (!dc || dc.readyState !== 'open') {
									document.getElementById('joinTip').textContent = '房间已过期或已关闭，请重新获取配对码';
								}
								return;
							}
						}
						if (pc !== myPc || !curRoom) return;
						pollDelay = changed ? POLL_FAST : Math.min(pollDelay + POLL_STEP, POLL_MAX);
						pollTimer = setTimeout(pollGuest, pollDelay + Math.floor(Math.random() * 500));
					}
					pollGuest();
				} catch (e) {
					showToast(e.message || '加入失败');
					document.getElementById('joinTip').textContent = e.message || '加入失败';
				} finally {
					joinRoomBtn.disabled = false;
				}
			}
			joinRoomBtn.addEventListener('click', doJoin);
			document.getElementById('joinCodeInput').addEventListener('keydown', function(e) {
				if (e.key === 'Enter') { e.preventDefault(); doJoin(); }
			});

			disconnectBtn.addEventListener('click', function() {
				cleanupConn(true); curRoom = '';
				bgUnread = 0; document.title = BASE_TITLE;
				document.getElementById('workView').classList.remove('show');
				document.getElementById('pairView').style.display = 'block';
				hostCodeDisplay.textContent = '------';
				hostCodeDisplay.classList.remove('active');
				hostQrWrap.classList.remove('show');
				document.getElementById('hostShareActs').style.display = 'none';
				document.getElementById('hostWaitTip').textContent = '';
				document.getElementById('joinTip').textContent = '';
				showToast('已返回大厅');
			});

			// ==================== 聊天消息 ====================
			var chatBox = document.getElementById('chatBox');
			var chatInput = document.getElementById('chatInput');
			function autoGrow() {
				chatInput.style.height = 'auto';
				chatInput.style.height = Math.min(110, Math.max(36, chatInput.scrollHeight)) + 'px';
			}
			chatInput.addEventListener('input', autoGrow);

			function appendMsg(role, text) {
				var el = document.createElement('div');
				el.className = 'msg ' + role;
				var body = document.createElement('div');
				body.textContent = text;
				el.appendChild(body);
				if (role !== 'sys') {
					var now = new Date();
					var meta = document.createElement('div');
					meta.className = 'msg-meta';
					meta.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
					el.appendChild(meta);
					if (role === 'peer') {
						el.title = '点击复制';
						el.addEventListener('click', function() { copyText(text, '已复制'); });
					}
				}
				chatBox.appendChild(el);
				chatBox.scrollTop = chatBox.scrollHeight;
			}
			function sendChat() {
				var txt = chatInput.value.trim();
				if (!txt) return;
				if (!dc || dc.readyState !== 'open') { showToast('连接已断开'); return; }
				var payload = JSON.stringify({ t: 'msg', text: txt });
				if (new Blob([payload]).size > MAX_CHAT_TEXT_BYTES) {
					showToast('单条消息过长（超过 32KB），建议保存为文件直传');
					return;
				}
				dc.send(payload);
				appendMsg('me', txt);
				chatInput.value = '';
				autoGrow();
			}
			sendMsgBtn.addEventListener('click', sendChat);
			chatInput.addEventListener('keydown', function(e) {
				if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && e.keyCode !== 229) {
					e.preventDefault();
					sendChat();
				}
			});

			// 聊天图片发送（支持 Ctrl+V 粘贴图片 & 点击按钮选图）
			function createImgBubble(role, previewUrl, fileName) {
				var el = document.createElement('div');
				el.className = 'msg ' + role + ' img-msg';
				var wrap = document.createElement('div');
				wrap.className = 'chat-img-wrap';
				var img = null, ph = null, status = null;
				if (previewUrl) {
					img = document.createElement('img');
					img.className = 'chat-img';
					img.src = previewUrl;
					img.alt = fileName || '图片';
					img.addEventListener('click', function() { openLightbox(previewUrl, fileName); });
					wrap.appendChild(img);
					status = document.createElement('div');
					status.className = 'chat-img-status';
					status.textContent = '0%';
					wrap.appendChild(status);
				} else {
					ph = document.createElement('div');
					ph.className = 'chat-img-placeholder';
					ph.textContent = '图片接收中 0%...';
					wrap.appendChild(ph);
				}
				el.appendChild(wrap);
				var now = new Date();
				var meta = document.createElement('div');
				meta.className = 'msg-meta';
				meta.textContent = String(now.getHours()).padStart(2, '0') + ':' + String(now.getMinutes()).padStart(2, '0');
				el.appendChild(meta);
				chatBox.appendChild(el);
				chatBox.scrollTop = chatBox.scrollHeight;
				return { el: el, wrap: wrap, status: status, ph: ph };
			}

			function enqueueChatImages(files) {
				if (!dc || dc.readyState !== 'open') { showToast('连接已断开'); return; }
				var added = 0;
				Array.from(files).forEach(function(file) {
					if (!file) return;
					var mime = (file.type || '').toLowerCase();
					if (!SAFE_IMG_MIMES[mime]) {
						// 非安全位图（如 SVG 等）走普通文件直传
						sendQueue.push({ file: file, inline: false });
						added++;
						return;
					}
					if (file.size > 25 * 1024 * 1024) {
						showToast('图片超过 25MB，已转为文件直传');
						sendQueue.push({ file: file, inline: false });
						added++;
						return;
					}
					var ext = SAFE_IMG_MIMES[mime];
					var fname = safeFileName(file.name || ('image_' + Date.now() + '.' + ext));
					var localUrl = URL.createObjectURL(file);
					activeBlobUrls.push(localUrl);
					var bubble = createImgBubble('me', localUrl, fname);
					sendQueue.push({ file: file, inline: true, name: fname, mime: mime, bubble: bubble });
					added++;
				});
				if (added) processSendQueue();
			}

			chatInput.addEventListener('paste', function(e) {
				var cd = e.clipboardData;
				if (!cd || !cd.items) return;
				var imgs = [];
				for (var i = 0; i < cd.items.length; i++) {
					var it = cd.items[i];
					if (it.kind === 'file' && /^image\//i.test(it.type)) {
						var f = it.getAsFile();
						if (f) imgs.push(f);
					}
				}
				if (imgs.length) {
					e.preventDefault();
					enqueueChatImages(imgs);
				}
			});
			chatImgBtn.addEventListener('click', function() { chatImgInput.click(); });
			chatImgInput.addEventListener('change', function() {
				if (this.files.length) enqueueChatImages(this.files);
				this.value = '';
			});

			// ==================== 文件分片直传（64KB 块 + 背压流控 + 流式落盘 + 可取消） ====================
			var xferList = document.getElementById('xferList');
			function makeXferCard(dir, name, size, onCancel) {
				var emp = document.getElementById('xferEmpty');
				if (emp) emp.remove();
				var item = document.createElement('div');
				item.className = 'xfer-item';
				var top = document.createElement('div'); top.className = 'xfer-top';
				var badge = document.createElement('span');
				badge.className = 'xfer-dir' + (dir === 'recv' ? ' recv' : '');
				badge.textContent = dir === 'send' ? '↑' : '↓';
				var nm = document.createElement('span'); nm.className = 'xfer-name'; nm.textContent = name;
				var actWrap = document.createElement('span'); actWrap.className = 'xfer-act-wrap';
				var act = document.createElement('span'); act.className = 'xfer-act'; act.textContent = '0%';
				var cancelBtn = document.createElement('button');
				cancelBtn.type = 'button'; cancelBtn.className = 'xfer-cancel'; cancelBtn.textContent = '取消';
				cancelBtn.addEventListener('click', function() { if (onCancel) onCancel(); });
				actWrap.appendChild(act);
				actWrap.appendChild(cancelBtn);
				top.appendChild(badge); top.appendChild(nm); top.appendChild(actWrap);
				var bar = document.createElement('div'); bar.className = 'xfer-bar';
				var fill = document.createElement('div'); fill.className = 'xfer-fill'; fill.style.width = '0%';
				bar.appendChild(fill);
				var sub = document.createElement('div'); sub.className = 'xfer-sub';
				sub.textContent = '0 B / ' + fmtSize(size);
				item.appendChild(top); item.appendChild(bar); item.appendChild(sub);
				xferList.insertBefore(item, xferList.firstChild);
				return { item: item, act: act, cancelBtn: cancelBtn, fill: fill, sub: sub, startTime: performance.now(), size: size };
			}

			function handleRemoteCancel() {
				if (currentSend && !currentSend.aborted) {
					currentSend.aborted = true;
					currentSend.remoteCancelled = true;
					if (activeSendAbort) activeSendAbort();
				}
				if (recvState && !recvState.aborted) {
					abortPendingRecv('对方已取消');
				}
			}

			async function processSendQueue() {
				if (isSendingFile || !sendQueue.length || !dc || dc.readyState !== 'open') return;
				isSendingFile = true;
				var task = sendQueue.shift();
				var file = task.file;
				var CHUNK = 65536;
				if (task.inline) {
					var bubble = task.bubble;
					currentSend = { aborted: false, remoteCancelled: false };
					try {
						dc.send(JSON.stringify({ t: 'img-start', name: task.name, size: file.size, mime: task.mime }));
						var offset = 0, lastUi = 0;
						while (offset < file.size) {
							if (currentSend.aborted) throw new Error('CANCELLED');
							if (!dc || dc.readyState !== 'open') throw new Error('连接已断开');
							if (dc.bufferedAmount > 1048576) await waitBufferedLow(dc);
							if (currentSend.aborted) throw new Error('CANCELLED');
							var slice = file.slice(offset, offset + CHUNK);
							var buf = await slice.arrayBuffer();
							if (currentSend.aborted) throw new Error('CANCELLED');
							if (!dc || dc.readyState !== 'open') throw new Error('连接已断开');
							dc.send(buf);
							offset += buf.byteLength;
							var nowTs = performance.now();
							if (nowTs - lastUi >= 90 || offset >= file.size) {
								lastUi = nowTs;
								var pct = file.size ? Math.min(100, Math.round((offset / file.size) * 100)) : 100;
								if (bubble.status) bubble.status.textContent = pct + '%';
							}
						}
						dc.send(JSON.stringify({ t: 'img-end' }));
						if (bubble.status) bubble.status.remove();
					} catch (e) {
						if (e && e.message === 'CANCELLED') {
							if (bubble.status) bubble.status.textContent = currentSend.remoteCancelled ? '对方已取消' : '已取消';
						} else {
							if (bubble.status) bubble.status.textContent = '发送失败';
						}
					} finally {
						currentSend = null;
						isSendingFile = false;
						processSendQueue();
					}
					return;
				}
				var sendCtrl = { aborted: false, remoteCancelled: false };
				currentSend = sendCtrl;
				var card = makeXferCard('send', file.name, file.size, function() {
					if (sendCtrl.aborted) return;
					sendCtrl.aborted = true;
					if (activeSendAbort) activeSendAbort();
					if (dc && dc.readyState === 'open') {
						try { dc.send(JSON.stringify({ t: 'xfer-cancel' })); } catch (e) {}
					}
				});
				try {
					dc.send(JSON.stringify({ t: 'file-start', name: file.name, size: file.size, mime: file.type || 'application/octet-stream' }));
					var offset2 = 0, lastUi2 = 0;
					while (offset2 < file.size) {
						if (sendCtrl.aborted) throw new Error('CANCELLED');
						if (!dc || dc.readyState !== 'open') throw new Error('连接已断开');
						if (dc.bufferedAmount > 1048576) await waitBufferedLow(dc);
						if (sendCtrl.aborted) throw new Error('CANCELLED');
						var slice2 = file.slice(offset2, offset2 + CHUNK);
						var buf2 = await slice2.arrayBuffer();
						if (sendCtrl.aborted) throw new Error('CANCELLED');
						if (!dc || dc.readyState !== 'open') throw new Error('连接已断开');
						dc.send(buf2);
						offset2 += buf2.byteLength;
						var nowTs2 = performance.now();
						if (nowTs2 - lastUi2 >= 90 || offset2 >= file.size) {
							lastUi2 = nowTs2;
							var pct2 = file.size ? Math.min(100, Math.round((offset2 / file.size) * 100)) : 100;
							var spd = offset2 / Math.max(0.05, (nowTs2 - card.startTime) / 1000);
							card.fill.style.width = pct2 + '%';
							card.act.textContent = pct2 + '%';
							card.sub.textContent = fmtSize(offset2) + ' / ' + fmtSize(file.size) + ' · ' + fmtSize(spd) + '/s';
						}
					}
					dc.send(JSON.stringify({ t: 'file-end' }));
					card.fill.style.width = '100%';
					card.act.textContent = '已发送';
					card.act.style.color = 'var(--ok)';
				} catch (e) {
					if (e && e.message === 'CANCELLED') {
						card.act.textContent = sendCtrl.remoteCancelled ? '对方已取消' : '已取消';
						card.act.style.color = 'var(--warn)';
					} else {
						card.act.textContent = '失败';
						card.act.style.color = 'var(--accent)';
					}
				} finally {
					if (card.cancelBtn) card.cancelBtn.remove();
					currentSend = null;
					isSendingFile = false;
					processSendQueue();
				}
			}

			function safeFileName(name) {
				// 剥离 Unicode 双向控制字符（防 RTL 伪装后缀）、控制字符、路径非法符及开头点号
				var s = String(name || 'download')
					.replace(/[\u200E\u200F\u202A-\u202E\u2066-\u2069\uFEFF]/g, '')
					.replace(/[\x00-\x1f\x7f\\/:*?"<>|]+/g, '_')
					.replace(/^\.+/, '')
					.trim();
				if (/^(con|prn|aux|nul|com[1-9]|lpt[1-9])(\.|$)/i.test(s)) s = '_' + s;
				return s.slice(0, 180) || 'download';
			}
			async function uniqueFileHandle(dir, baseName) {
				var dot = baseName.lastIndexOf('.');
				var stem = dot > 0 ? baseName.slice(0, dot) : baseName;
				var ext = dot > 0 ? baseName.slice(dot) : '';
				var candidate = baseName;
				for (var i = 1; i <= 99; i++) {
					try {
						await dir.getFileHandle(candidate, { create: false });
						candidate = stem + '(' + i + ')' + ext;
					} catch (e) {
						break;
					}
				}
				return { name: candidate, handle: await dir.getFileHandle(candidate, { create: true }) };
			}
			function abortPendingRecv(label) {
				if (!recvState) return;
				var st = recvState;
				recvState = null;
				st.aborted = true;
				st.chunks = [];
				if (st.writeChain) {
					st.writeChain.catch(function() {}).then(function() {
						if (st.writable) st.writable.abort().catch(function() {});
					});
				}
				if (st.inline && st.bubble && st.bubble.ph) {
					st.bubble.ph.textContent = label || '图片传输中断';
				} else if (!st.inline && st.card) {
					if (st.card.cancelBtn) st.card.cancelBtn.remove();
					st.card.act.textContent = label || '已中断';
					st.card.act.style.color = label ? 'var(--warn)' : 'var(--accent)';
				}
			}
			function startRecvChatImg(meta) {
				abortPendingRecv();
				var cleanName = safeFileName(meta.name || 'image.png');
				var rawMime = String(meta.mime || '').toLowerCase();
				var safeMime = SAFE_IMG_MIMES[rawMime] ? rawMime : '';
				var bubble = createImgBubble('peer', '', cleanName);
				recvState = {
					inline: true,
					aborted: false,
					meta: { name: cleanName, size: Number(meta.size) || 0, mime: safeMime },
					chunks: [],
					received: 0,
					bubble: bubble
				};
			}
			function finishRecvChatImg() {
				if (!recvState || !recvState.inline) return;
				if (recvState.aborted) { recvState = null; return; }
				var meta = recvState.meta;
				var bubble = recvState.bubble;
				if (!meta.mime) {
					// 拒绝非白名单 MIME（防止伪造 HTML/SVG）
					var safeBlob = new Blob(recvState.chunks, { type: 'application/octet-stream' });
					var dlUrl = URL.createObjectURL(safeBlob);
					activeBlobUrls.push(dlUrl);
					bubble.wrap.innerHTML = '';
					var a = document.createElement('a');
					a.href = dlUrl; a.download = meta.name; a.className = 'xfer-dl';
					a.style.margin = '12px'; a.textContent = '下载文件：' + meta.name;
					bubble.wrap.appendChild(a);
					recvState = null;
					return;
				}
				var blob = new Blob(recvState.chunks, { type: meta.mime });
				var url = URL.createObjectURL(blob);
				activeBlobUrls.push(url);
				bubble.wrap.innerHTML = '';
				var img = document.createElement('img');
				img.className = 'chat-img';
				img.src = url;
				img.alt = meta.name;
				img.addEventListener('click', function() { openLightbox(url, meta.name); });
				img.addEventListener('load', function() { chatBox.scrollTop = chatBox.scrollHeight; });
				img.addEventListener('error', function() {
					bubble.wrap.innerHTML = '';
					var a = document.createElement('a');
					a.href = url; a.download = meta.name; a.className = 'xfer-dl';
					a.style.margin = '12px'; a.textContent = '无法预览，点击保存：' + meta.name;
					bubble.wrap.appendChild(a);
				});
				bubble.wrap.appendChild(img);
				chatBox.scrollTop = chatBox.scrollHeight;
				recvState = null;
			}
			function startRecvFile(meta) {
				abortPendingRecv();
				var cleanName = safeFileName(meta.name);
				var state = {
					inline: false,
					aborted: false,
					streaming: !!saveDirHandle,
					savedName: cleanName,
					writable: null,
					writeChain: null,
					meta: { name: cleanName, size: Number(meta.size) || 0 },
					chunks: [],
					received: 0,
					card: null
				};
				state.card = makeXferCard('recv', cleanName, state.meta.size, function() {
					if (state.aborted) return;
					abortPendingRecv('已取消');
					if (dc && dc.readyState === 'open') {
						try { dc.send(JSON.stringify({ t: 'xfer-cancel' })); } catch (e) {}
					}
				});
				if (state.streaming && saveDirHandle) {
					var dirRef = saveDirHandle;
					state.writeChain = uniqueFileHandle(dirRef, cleanName).then(function(res) {
						state.savedName = res.name;
						return res.handle.createWritable();
					}).then(function(w) {
						if (state.aborted) { w.abort().catch(function() {}); return; }
						state.writable = w;
					}).catch(function() {
						// 权限失效时自动降级回内存模式
						state.streaming = false;
						state.writable = null;
					});
				}
				recvState = state;
			}
			function handleRecvChunk(buf) {
				if (!recvState || recvState.aborted) return;
				if (recvState.inline && (recvState.received + buf.byteLength) > MAX_INLINE_IMG_BYTES) {
					recvState.aborted = true;
					recvState.chunks = [];
					if (recvState.bubble && recvState.bubble.ph) recvState.bubble.ph.textContent = '图片超过 25MB，已拒收';
					return;
				}
				if (!recvState.inline && !recvState.streaming && (recvState.received + buf.byteLength) > MAX_MEM_FILE_BYTES) {
					abortPendingRecv('超出内存上限(512MB)');
					if (dc && dc.readyState === 'open') {
						try { dc.send(JSON.stringify({ t: 'xfer-cancel' })); } catch (e) {}
					}
					showToast('非直存模式下单文件上限 512MB，请在桌面端选择「直存硬盘」目录');
					return;
				}
				if (recvState.streaming && recvState.writeChain) {
					var st = recvState;
					st.writeChain = st.writeChain.then(function() {
						if (st.aborted) return;
						if (st.writable) return st.writable.write(buf);
						st.chunks.push(buf);
					});
				} else {
					recvState.chunks.push(buf);
				}
				recvState.received += buf.byteLength;
				var nowTs = performance.now();
				var total = recvState.meta.size || recvState.received;
				if (recvState.lastUi && (nowTs - recvState.lastUi < 90) && recvState.received < total) return;
				recvState.lastUi = nowTs;
				var pct = total ? Math.min(100, Math.round((recvState.received / total) * 100)) : 100;
				if (recvState.inline) {
					if (recvState.bubble && recvState.bubble.ph) {
						recvState.bubble.ph.textContent = '图片接收中 ' + pct + '%...';
					}
					return;
				}
				var spd = recvState.received / Math.max(0.05, (nowTs - recvState.card.startTime) / 1000);
				recvState.card.fill.style.width = pct + '%';
				recvState.card.act.textContent = pct + '%';
				recvState.card.sub.textContent = fmtSize(recvState.received) + ' / ' + fmtSize(total) + ' · ' + fmtSize(spd) + '/s' + (recvState.streaming ? ' · 直存硬盘' : '');
			}
			function finishRecvFile() {
				if (!recvState || recvState.inline) return;
				var st = recvState;
				recvState = null;
				if (st.aborted) return;
				if (st.card.cancelBtn) st.card.cancelBtn.remove();
				if (st.streaming && st.writeChain) {
					st.card.act.textContent = '落盘中...';
					st.writeChain.then(function() {
						if (st.aborted) return;
						if (st.writable) {
							return st.writable.close().then(function() {
								st.card.fill.style.width = '100%';
								st.card.act.textContent = '✓ 已直存';
								st.card.act.style.color = 'var(--ok)';
								showToast('已直存到目录：' + st.savedName);
							});
						}
						// 降级为内存下载
						var fbBlob = new Blob(st.chunks, { type: 'application/octet-stream' });
						var fbUrl = URL.createObjectURL(fbBlob);
						activeBlobUrls.push(fbUrl);
						var fa = document.createElement('a');
						fa.href = fbUrl; fa.download = st.meta.name; fa.className = 'xfer-dl'; fa.textContent = '保存文件';
						st.card.fill.style.width = '100%';
						st.card.act.textContent = '';
						st.card.act.appendChild(fa);
						showToast('收到文件：' + st.meta.name);
					}).catch(function() {
						st.card.act.textContent = '写入失败';
						st.card.act.style.color = 'var(--accent)';
					});
					return;
				}
				var blob = new Blob(st.chunks, { type: 'application/octet-stream' });
				var url = URL.createObjectURL(blob);
				activeBlobUrls.push(url);
				var a = document.createElement('a');
				a.href = url; a.download = st.meta.name;
				a.className = 'xfer-dl';
				a.textContent = '保存文件';
				st.card.fill.style.width = '100%';
				st.card.act.textContent = '';
				st.card.act.appendChild(a);
				showToast('收到文件：' + st.meta.name);
			}

			var fileDrop = document.getElementById('fileDrop'), fileInput = document.getElementById('fileInput');
			function enqueueFiles(files) {
				if (!dc || dc.readyState !== 'open') { showToast('连接已断开'); return; }
				Array.from(files).forEach(function(f) { sendQueue.push({ file: f, inline: false }); });
				processSendQueue();
			}
			fileDrop.addEventListener('click', function() { fileInput.click(); });
			fileDrop.addEventListener('dragover', function(e) { e.preventDefault(); fileDrop.classList.add('drag'); });
			fileDrop.addEventListener('dragleave', function() { fileDrop.classList.remove('drag'); });
			fileDrop.addEventListener('drop', function(e) { e.preventDefault(); fileDrop.classList.remove('drag'); if (e.dataTransfer.files.length) enqueueFiles(e.dataTransfer.files); });
			fileInput.addEventListener('change', function() { if (this.files.length) enqueueFiles(this.files); this.value = ''; });

			// 防止拖拽文件到页面其他位置导致浏览器直接打开文件并断开连接；拖到聊天区自动发图/文件
			window.addEventListener('dragover', function(e) { e.preventDefault(); });
			window.addEventListener('drop', function(e) {
				e.preventDefault();
				if (e.target.closest && e.target.closest('#fileDrop')) return;
				if (!dc || dc.readyState !== 'open' || !e.dataTransfer || !e.dataTransfer.files.length) return;
				if (e.target.closest && e.target.closest('.chat-panel')) {
					enqueueChatImages(e.dataTransfer.files);
				} else {
					enqueueFiles(e.dataTransfer.files);
				}
			});

			// 支持 ?room=XXXXXX 链接自动填入配对码（扫码带 &auto=1 自动秒连），读后立即清除地址栏参数防泄露
			var qs = new URLSearchParams(location.search);
			var initRoom = (qs.get('room') || '').trim().toUpperCase();
			var autoJoin = qs.get('auto') === '1';
			if (/^[A-Z0-9]{6}$/.test(initRoom)) {
				if (window.history && history.replaceState) {
					history.replaceState(null, '', location.pathname);
				}
				document.getElementById('joinCodeInput').value = initRoom;
				if (autoJoin) {
					doJoin();
				} else {
					document.getElementById('joinTip').textContent = '已自动填入配对码，点击「立即直连」即可连接';
				}
			}
			window.addEventListener('beforeunload', function() {
				if (curRoom && navigator.sendBeacon) {
					navigator.sendBeacon(SIGNAL_URL, new Blob([JSON.stringify({ action: 'close', room: curRoom, client: clientId })], { type: 'application/json' }));
				}
				cleanupConn(false);
			});
		})();
	</script>

	<footer class="site-copyright" style="width:100%;text-align:center;padding:12px 16px 16px;font-size:12px;line-height:1.5;color:inherit;opacity:0.65;flex-shrink:0;">© 2026 <a href="https://hik.win" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;">hik.win</a> · 版权所有</footer>
</body>
</html>
