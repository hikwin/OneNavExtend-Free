<?php
$antired_app = isset($antired_app) ? htmlspecialchars($antired_app, ENT_QUOTES, 'UTF-8') : '微信';
$site_name = htmlspecialchars((string)getconfig('title', '站点导航'), ENT_QUOTES, 'UTF-8');
$is_ios = isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/iPhone|iPad|iPod/i', $_SERVER['HTTP_USER_AGENT']) === 1;
$browser_tip = $is_ios ? '在 Safari 中打开' : '在默认浏览器中打开';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
	<meta name="robots" content="noindex, nofollow">
	<title>请使用浏览器打开 - <?php echo $site_name; ?></title>
	<style>
		* { margin: 0; padding: 0; box-sizing: border-box; }
		body {
			font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Helvetica Neue", "Microsoft YaHei", sans-serif;
			background: #f5f7fa;
			color: #22262b;
			min-height: 100vh;
			padding: 20px 18px 36px;
			display: flex;
			flex-direction: column;
			align-items: center;
		}
		/* 右上角指引箭头 */
		.top-guide {
			width: 100%;
			max-width: 440px;
			display: flex;
			justify-content: flex-end;
			align-items: flex-start;
			padding: 2px 6px 14px;
			gap: 10px;
		}
		.guide-bubble {
			margin-top: 22px;
			background: #ffffff;
			color: #22262b;
			font-size: 13px;
			font-weight: 600;
			padding: 8px 14px;
			border-radius: 20px;
			box-shadow: 0 4px 16px rgba(18, 28, 45, 0.08);
			border: 1px solid #eaedf2;
		}
		.guide-bubble em {
			font-style: normal;
			color: #f1404b;
		}
		.arrow-svg {
			width: 58px;
			height: 58px;
			flex-shrink: 0;
			animation: floatArrow 1.5s ease-in-out infinite;
		}
		@keyframes floatArrow {
			0%, 100% { transform: translate(0, 0); }
			50% { transform: translate(4px, -5px); }
		}

		/* 主卡片 */
		.card {
			width: 100%;
			max-width: 440px;
			background: #ffffff;
			border-radius: 18px;
			padding: 28px 22px 24px;
			box-shadow: 0 10px 32px rgba(18, 28, 45, 0.07);
			border: 1px solid #eaedf2;
			text-align: center;
		}
		.icon-badge {
			width: 64px;
			height: 64px;
			margin: 0 auto 16px;
			border-radius: 18px;
			background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
			display: flex;
			align-items: center;
			justify-content: center;
		}
		.card h1 {
			font-size: 20px;
			font-weight: 700;
			margin-bottom: 8px;
			color: #1f2329;
		}
		.card .sub {
			font-size: 13px;
			color: #6b7280;
			line-height: 1.65;
			margin-bottom: 22px;
		}

		/* 操作步骤 */
		.steps {
			text-align: left;
			background: #f7f8fb;
			border-radius: 12px;
			padding: 14px 16px;
			margin-bottom: 18px;
			display: flex;
			flex-direction: column;
			gap: 12px;
		}
		.step {
			display: flex;
			align-items: center;
			gap: 10px;
			font-size: 14px;
			color: #374151;
		}
		.step-num {
			width: 22px;
			height: 22px;
			border-radius: 50%;
			background: #f1404b;
			color: #ffffff;
			font-size: 12px;
			font-weight: 700;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}
		.step strong {
			color: #111827;
		}
		.dots-pill {
			display: inline-block;
			padding: 0 7px;
			margin: 0 2px;
			border-radius: 5px;
			background: #1f2329;
			color: #ffffff;
			font-weight: 700;
			letter-spacing: 1px;
			line-height: 20px;
			font-size: 13px;
		}

		/* 网址复制区 */
		.url-box {
			background: #f7f8fb;
			border: 1px solid #e5e7eb;
			border-radius: 10px;
			padding: 10px 12px;
			font-family: Consolas, Menlo, monospace;
			font-size: 12px;
			color: #4b5563;
			word-break: break-all;
			margin-bottom: 14px;
			text-align: left;
		}
		.copy-btn {
			width: 100%;
			height: 44px;
			border: none;
			border-radius: 22px;
			background: linear-gradient(135deg, #f1404b 0%, #ff6b4a 100%);
			color: #ffffff;
			font-size: 15px;
			font-weight: 600;
			cursor: pointer;
			box-shadow: 0 6px 18px rgba(241, 64, 75, 0.28);
			transition: opacity 0.2s, transform 0.15s;
		}
		.copy-btn:active {
			transform: scale(0.98);
			opacity: 0.92;
		}
		.tip-note {
			margin-top: 14px;
			font-size: 12px;
			color: #9ca3af;
		}

		.toast {
			position: fixed;
			left: 50%;
			bottom: 36px;
			transform: translateX(-50%) translateY(14px);
			background: rgba(24, 28, 36, 0.9);
			color: #ffffff;
			padding: 9px 18px;
			border-radius: 20px;
			font-size: 13px;
			opacity: 0;
			pointer-events: none;
			transition: all 0.25s;
		}
		.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
	</style>
</head>
<body>
	<div class="top-guide">
		<div class="guide-bubble">点击右上角 <em>···</em> 在浏览器中打开</div>
		<svg class="arrow-svg" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
			<path d="M12 52C26 48 40 36 48 14" stroke="#f1404b" stroke-width="3.2" stroke-linecap="round" stroke-dasharray="5 5"/>
			<path d="M37 18L49 12L53 25" stroke="#f1404b" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
	</div>

	<div class="card">
		<div class="icon-badge">
			<svg width="32" height="32" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
				<circle cx="12" cy="12" r="9.5" stroke="#f1404b" stroke-width="1.8"/>
				<ellipse cx="12" cy="12" rx="4.5" ry="9.5" stroke="#f1404b" stroke-width="1.6"/>
				<path d="M3 12H21" stroke="#f1404b" stroke-width="1.6"/>
				<path d="M4.5 7.5H19.5" stroke="#f1404b" stroke-width="1.4"/>
				<path d="M4.5 16.5H19.5" stroke="#f1404b" stroke-width="1.4"/>
			</svg>
		</div>
		<h1>请在外部浏览器中访问</h1>
		<p class="sub">当前检测到您正在使用 <strong><?php echo $antired_app; ?></strong> 内置浏览器，为保障正常访问体验，请按以下步骤切换至系统浏览器打开。</p>

		<div class="steps">
			<div class="step">
				<span class="step-num">1</span>
				<span>点击页面右上角 <span class="dots-pill">···</span> 菜单按钮</span>
			</div>
			<div class="step">
				<span class="step-num">2</span>
				<span>选择 <strong>「<?php echo $browser_tip; ?>」</strong></span>
			</div>
		</div>

		<div class="url-box" id="curUrl"></div>
		<button type="button" class="copy-btn" id="copyBtn">复制当前网址，去浏览器粘贴</button>
		<p class="tip-note"><?php echo $site_name; ?> · 安全访问引导</p>
	</div>

	<div class="toast" id="toast">已复制网址，请打开浏览器粘贴访问</div>

	<script>
		(function() {
			var url = window.location.href;
			document.getElementById('curUrl').textContent = url;

			var toast = document.getElementById('toast');
			var timer = null;
			function showToast(msg) {
				toast.textContent = msg;
				toast.classList.add('show');
				clearTimeout(timer);
				timer = setTimeout(function() { toast.classList.remove('show'); }, 2200);
			}

			document.getElementById('copyBtn').addEventListener('click', function() {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(function() {
						showToast('已复制网址，请打开浏览器粘贴访问');
					}, fallbackCopy);
				} else {
					fallbackCopy();
				}
			});

			function fallbackCopy() {
				var ta = document.createElement('textarea');
				ta.value = url;
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild(ta);
				ta.select();
				try {
					document.execCommand('copy');
					showToast('已复制网址，请打开浏览器粘贴访问');
				} catch (e) {
					showToast('请长按上方网址手动复制');
				}
				document.body.removeChild(ta);
			}
		})();
	</script>
</body>
</html>
