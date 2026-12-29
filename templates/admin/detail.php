<?php
$link_title = htmlspecialchars($link['title'], ENT_QUOTES, 'UTF-8', false);
$desc_parsed = render_link_description($link['description'], '站长暂未填写该站点的详细介绍，点击“链接直达”即可访问官网了解更多内容。');
$link_desc = htmlspecialchars($desc_parsed['plain'], ENT_QUOTES, 'UTF-8');
$link_desc_html = $desc_parsed['html'];
$link_url = htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8');
$link_standby = !empty($link['url_standby']) ? htmlspecialchars($link['url_standby'], ENT_QUOTES, 'UTF-8') : '';
$parsed = parse_url($link['url']);
$link_host = !empty($parsed['host']) ? htmlspecialchars($parsed['host'], ENT_QUOTES, 'UTF-8') : $link_url;
$is_https = isset($parsed['scheme']) && strtolower($parsed['scheme']) === 'https';
$icon_src = htmlspecialchars(geticourl($IconAPI, $link), ENT_QUOTES, 'UTF-8');
$home_url = './?u=' . urlencode($u);
$site_title_safe = htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8', false);
$cat_name = !empty($category['name']) ? htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8', false) : '未分类';
$fcat_name = !empty($fcategory['name']) ? htmlspecialchars($fcategory['name'], ENT_QUOTES, 'UTF-8', false) : '';
$add_date = !empty($link['add_time']) ? date('Y-m-d', intval($link['add_time'])) : '';
$up_date = !empty($link['up_time']) ? date('Y-m-d', intval($link['up_time'])) : '';
$base_href = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
	<meta charset="utf-8" />
	<base href="<?php echo htmlspecialchars($base_href, ENT_QUOTES, 'UTF-8'); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
	<title><?php echo $link_title; ?> - 站点详情 - <?php echo $site_title_safe; ?></title>
	<meta name="keywords" content="<?php echo $link_title; ?>" />
	<meta name="description" content="<?php echo $link_desc; ?>" />
	<link rel="stylesheet" href="<?php echo $libs; ?>/Font-awesome/4.7.0/css/font-awesome.css">
	<style>
		:root {
			--bg: #f4f6f9;
			--surface: #ffffff;
			--surface-soft: #f7f8fb;
			--border: #eaedf2;
			--text: #1f2329;
			--text-sec: #4e5969;
			--text-muted: #86909c;
			--accent: #f1404b;
			--accent-2: #ff6b4a;
			--accent-grad: linear-gradient(135deg, #f1404b 0%, #ff6b4a 100%);
			--accent-soft: rgba(241, 64, 75, 0.09);
			--blue: #3b75fb;
			--blue-soft: rgba(59, 117, 251, 0.09);
			--safe: #00b42a;
			--safe-soft: rgba(0, 180, 42, 0.1);
			--shadow-sm: 0 2px 12px rgba(24, 34, 51, 0.04);
			--shadow-md: 0 10px 30px rgba(24, 34, 51, 0.07);
			--shadow-hover: 0 12px 28px rgba(24, 34, 51, 0.11);
		}
		body.dark-mode {
			--bg: #141619;
			--surface: #1e2126;
			--surface-soft: #262a30;
			--border: #2e333b;
			--text: #eceff4;
			--text-sec: #c2c8d1;
			--text-muted: #868f9c;
			--accent-soft: rgba(241, 64, 75, 0.18);
			--blue-soft: rgba(59, 117, 251, 0.18);
			--safe-soft: rgba(0, 180, 42, 0.18);
			--shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.24);
			--shadow-md: 0 10px 30px rgba(0, 0, 0, 0.35);
			--shadow-hover: 0 12px 28px rgba(0, 0, 0, 0.5);
		}
		* { margin: 0; padding: 0; box-sizing: border-box; }
		body {
			font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Helvetica Neue", "Microsoft YaHei", sans-serif;
			background: var(--bg);
			color: var(--text);
			line-height: 1.6;
			min-height: 100vh;
			display: flex;
			flex-direction: column;
			transition: background-color 0.25s, color 0.25s;
		}
		a { color: inherit; text-decoration: none; }

		/* 顶部导航 */
		.topbar {
			position: sticky;
			top: 0;
			z-index: 100;
			height: 60px;
			background: rgba(255, 255, 255, 0.88);
			backdrop-filter: blur(12px);
			-webkit-backdrop-filter: blur(12px);
			border-bottom: 1px solid var(--border);
		}
		body.dark-mode .topbar {
			background: rgba(30, 33, 38, 0.88);
		}
		.topbar-inner {
			max-width: 1180px;
			height: 100%;
			margin: 0 auto;
			padding: 0 24px;
			display: flex;
			align-items: center;
			justify-content: space-between;
			gap: 16px;
		}
		.brand {
			display: inline-flex;
			align-items: center;
			gap: 8px;
			font-size: 16px;
			font-weight: 700;
			color: var(--text);
			white-space: nowrap;
		}
		.brand i {
			color: var(--accent);
			font-size: 19px;
		}
		.topbar-actions {
			display: flex;
			align-items: center;
			gap: 10px;
		}
		.top-pill {
			display: inline-flex;
			align-items: center;
			gap: 6px;
			height: 34px;
			padding: 0 14px;
			border-radius: 18px;
			background: var(--surface-soft);
			border: 1px solid var(--border);
			font-size: 13px;
			color: var(--text-sec);
			transition: all 0.2s;
		}
		.top-pill:hover {
			color: var(--accent);
			border-color: var(--accent);
		}
		.icon-circle {
			width: 34px;
			height: 34px;
			border-radius: 50%;
			border: 1px solid var(--border);
			background: var(--surface-soft);
			color: var(--text-sec);
			cursor: pointer;
			display: inline-flex;
			align-items: center;
			justify-content: center;
			font-size: 15px;
			transition: all 0.2s;
		}
		.icon-circle:hover {
			color: var(--accent);
			border-color: var(--accent);
		}

		/* Hero 顶部氛围区 (参考 AI工具集 / AI星踪岛) */
		.hero-band {
			position: relative;
			overflow: hidden;
			background:
				radial-gradient(640px 260px at 14% 0%, rgba(241, 64, 75, 0.12), transparent 70%),
				radial-gradient(680px 280px at 88% 10%, rgba(59, 117, 251, 0.12), transparent 70%),
				var(--surface);
			border-bottom: 1px solid var(--border);
			padding: 26px 0 36px;
		}
		body.dark-mode .hero-band {
			background:
				radial-gradient(640px 260px at 14% 0%, rgba(241, 64, 75, 0.18), transparent 70%),
				radial-gradient(680px 280px at 88% 10%, rgba(59, 117, 251, 0.18), transparent 70%),
				var(--surface);
		}
		.hero-inner {
			max-width: 1180px;
			margin: 0 auto;
			padding: 0 24px;
		}
		.breadcrumb {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
			gap: 6px;
			font-size: 13px;
			color: var(--text-muted);
			margin-bottom: 20px;
		}
		.breadcrumb a:hover { color: var(--accent); }
		.breadcrumb .sep { opacity: 0.45; }

		.hero-grid {
			display: grid;
			grid-template-columns: 320px minmax(0, 1fr);
			gap: 36px;
			align-items: center;
		}

		/* 左侧浏览器窗口风格预览卡 */
		.preview-frame {
			display: block;
			border-radius: 14px;
			background: var(--surface);
			border: 1px solid var(--border);
			box-shadow: var(--shadow-md);
			overflow: hidden;
			transition: transform 0.25s, box-shadow 0.25s;
		}
		.preview-frame:hover {
			transform: translateY(-4px);
			box-shadow: var(--shadow-hover);
		}
		.preview-bar {
			height: 32px;
			padding: 0 12px;
			background: var(--surface-soft);
			border-bottom: 1px solid var(--border);
			display: flex;
			align-items: center;
			gap: 6px;
		}
		.preview-bar .dot {
			width: 8px;
			height: 8px;
			border-radius: 50%;
		}
		.preview-bar .dot.r { background: #ff5f56; }
		.preview-bar .dot.y { background: #ffbd2e; }
		.preview-bar .dot.g { background: #27c93f; }
		.preview-bar .addr {
			margin-left: 6px;
			flex: 1;
			min-width: 0;
			font-size: 11px;
			color: var(--text-muted);
			background: var(--surface);
			border-radius: 10px;
			padding: 2px 10px;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.preview-stage {
			position: relative;
			height: 186px;
			background:
				radial-gradient(circle at 50% 42%, rgba(241, 64, 75, 0.12), transparent 64%),
				linear-gradient(155deg, var(--surface-soft) 0%, var(--bg) 100%);
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 20px;
		}
		.preview-logo {
			width: 84px;
			height: 84px;
			border-radius: 22px;
			background: var(--surface);
			box-shadow: 0 12px 26px rgba(0, 0, 0, 0.1);
			display: flex;
			align-items: center;
			justify-content: center;
			margin-bottom: 14px;
			overflow: hidden;
		}
		.preview-logo img {
			width: 52px;
			height: 52px;
			object-fit: contain;
			border-radius: 10px;
		}
		.site-icon-fallback {
			width: 100%;
			height: 100%;
			display: flex;
			align-items: center;
			justify-content: center;
			background: var(--accent-soft);
			color: var(--accent);
			font-size: 34px;
			font-weight: 700;
		}
		.preview-host {
			font-size: 13px;
			font-weight: 500;
			color: var(--text-sec);
			max-width: 100%;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.preview-overlay {
			position: absolute;
			inset: 0;
			background: rgba(20, 24, 31, 0.56);
			color: #ffffff;
			display: flex;
			align-items: center;
			justify-content: center;
			gap: 6px;
			font-size: 14px;
			font-weight: 600;
			opacity: 0;
			transition: opacity 0.25s;
		}
		.preview-frame:hover .preview-overlay { opacity: 1; }

		/* 右侧主信息区 */
		.hero-info { min-width: 0; }
		.badge-row {
			display: flex;
			align-items: center;
			flex-wrap: wrap;
			gap: 8px;
			margin-bottom: 10px;
		}
		.badge {
			display: inline-flex;
			align-items: center;
			gap: 4px;
			font-size: 12px;
			padding: 3px 10px;
			border-radius: 20px;
			font-weight: 500;
		}
		.badge.cat { background: var(--accent-soft); color: var(--accent); }
		.badge.safe { background: var(--safe-soft); color: var(--safe); }
		.badge.http { background: rgba(245, 158, 11, 0.14); color: #d97706; }
		.badge.tag { background: var(--blue-soft); color: var(--blue); }
		.badge.priv { background: var(--surface-soft); color: var(--text-sec); border: 1px solid var(--border); }

		.hero-title {
			font-size: 30px;
			font-weight: 700;
			line-height: 1.3;
			color: var(--text);
			margin-bottom: 10px;
			word-break: break-word;
		}
		.hero-tagline {
			font-size: 15px;
			color: var(--text-sec);
			line-height: 1.7;
			margin-bottom: 18px;
			display: -webkit-box;
			-webkit-line-clamp: 2;
			-webkit-box-orient: vertical;
			overflow: hidden;
		}

		.hero-stats {
			display: flex;
			flex-wrap: wrap;
			gap: 18px;
			font-size: 13px;
			color: var(--text-muted);
			margin-bottom: 22px;
		}
		.hero-stats span {
			display: inline-flex;
			align-items: center;
			gap: 6px;
		}
		.hero-stats strong {
			color: var(--text);
			font-weight: 600;
		}

		.hero-actions {
			display: flex;
			flex-wrap: wrap;
			gap: 12px;
			align-items: center;
		}
		.btn-go {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 8px;
			height: 44px;
			padding: 0 28px;
			border-radius: 22px;
			background: var(--accent-grad);
			color: #ffffff;
			font-size: 15px;
			font-weight: 600;
			box-shadow: 0 8px 20px rgba(241, 64, 75, 0.3);
			transition: transform 0.2s, box-shadow 0.2s;
		}
		.btn-go:hover {
			transform: translateY(-2px);
			box-shadow: 0 12px 24px rgba(241, 64, 75, 0.4);
		}
		.btn-ghost {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			gap: 6px;
			height: 44px;
			padding: 0 20px;
			border-radius: 22px;
			background: var(--surface);
			color: var(--text);
			border: 1px solid var(--border);
			font-size: 14px;
			font-weight: 500;
			cursor: pointer;
			transition: all 0.2s;
		}
		.btn-ghost:hover {
			border-color: var(--accent);
			color: var(--accent);
			background: var(--accent-soft);
		}

		/* 下方双栏主体 */
		.content-wrap {
			flex: 1;
			max-width: 1180px;
			width: 100%;
			margin: 26px auto 20px;
			padding: 0 24px;
			display: grid;
			grid-template-columns: minmax(0, 1fr) 310px;
			gap: 24px;
			align-items: start;
			align-content: start;
		}
		.main-col {
			display: flex;
			flex-direction: column;
			gap: 20px;
			min-width: 0;
		}
		.side-col {
			display: flex;
			flex-direction: column;
			gap: 20px;
			position: sticky;
			top: 80px;
		}
		.detail-footer-slot {
			grid-column: 1 / -1;
			text-align: center;
			overflow: hidden;
		}
		.panel {
			background: var(--surface);
			border: 1px solid var(--border);
			border-radius: 14px;
			box-shadow: var(--shadow-sm);
			padding: 22px 24px;
		}
		.panel-title {
			font-size: 16px;
			font-weight: 700;
			color: var(--text);
			display: flex;
			align-items: center;
			gap: 8px;
			margin-bottom: 16px;
			padding-left: 10px;
			border-left: 3.5px solid var(--accent);
			line-height: 1.2;
		}
		.intro-body {
			font-size: 15px;
			color: var(--text-sec);
			line-height: 1.85;
			word-break: break-word;
		}
		/* Markdown 排版样式 */
		.md-body h1, .md-body h2, .md-body h3, .md-body h4, .md-body h5, .md-body h6 {
			color: var(--text);
			font-weight: 700;
			line-height: 1.4;
			margin: 16px 0 8px;
		}
		.md-body h1:first-child, .md-body h2:first-child, .md-body h3:first-child, .md-body p:first-child { margin-top: 0; }
		.md-body h1 { font-size: 20px; }
		.md-body h2 { font-size: 18px; }
		.md-body h3 { font-size: 16px; }
		.md-body p { margin: 8px 0; }
		.md-body p:last-child { margin-bottom: 0; }
		.md-body ul, .md-body ol { margin: 8px 0 8px 22px; }
		.md-body li { margin: 4px 0; }
		.md-body blockquote {
			margin: 10px 0;
			padding: 10px 14px;
			border-left: 3px solid var(--accent);
			background: var(--surface-soft);
			border-radius: 0 8px 8px 0;
			color: var(--text-sec);
		}
		.md-body code {
			font-family: Consolas, Menlo, monospace;
			font-size: 13px;
			padding: 2px 6px;
			border-radius: 4px;
			background: var(--surface-soft);
			color: var(--accent);
		}
		.md-body pre {
			margin: 10px 0;
			padding: 12px 14px;
			border-radius: 8px;
			background: var(--surface-soft);
			border: 1px solid var(--border);
			overflow-x: auto;
		}
		.md-body pre code {
			padding: 0;
			background: transparent;
			color: var(--text);
			font-size: 13px;
			line-height: 1.6;
		}
		.md-body a {
			color: var(--blue);
			text-decoration: underline;
		}
		.md-body a:hover { color: var(--accent); }
		.md-body img {
			max-width: 100%;
			border-radius: 8px;
			margin: 8px 0;
			display: block;
		}
		.md-body hr {
			border: none;
			border-top: 1px solid var(--border);
			margin: 14px 0;
		}

		/* 站点档案表 */
		.spec-list {
			margin-top: 18px;
			padding-top: 16px;
			border-top: 1px dashed var(--border);
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 12px 20px;
		}
		.spec-item {
			display: flex;
			align-items: baseline;
			gap: 10px;
			font-size: 13px;
			min-width: 0;
		}
		.spec-item .k {
			color: var(--text-muted);
			flex-shrink: 0;
			width: 64px;
		}
		.spec-item .v {
			color: var(--text);
			font-weight: 500;
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.spec-item .v a { color: var(--blue); }
		.spec-item .v a:hover { text-decoration: underline; }

		.notice-box {
			margin-top: 18px;
			padding: 12px 14px;
			border-radius: 10px;
			background: var(--surface-soft);
			font-size: 12px;
			color: var(--text-muted);
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.notice-box i { color: var(--accent); font-size: 14px; }

		/* 同类推荐网格 */
		.related-grid {
			display: grid;
			grid-template-columns: repeat(2, minmax(0, 1fr));
			gap: 14px;
		}
		.rel-card {
			display: flex;
			align-items: center;
			gap: 12px;
			padding: 13px 14px;
			border-radius: 10px;
			background: var(--surface-soft);
			border: 1px solid transparent;
			transition: all 0.2s;
		}
		.rel-card:hover {
			background: var(--surface);
			border-color: rgba(241, 64, 75, 0.28);
			box-shadow: var(--shadow-sm);
			transform: translateY(-2px);
		}
		.rel-ico {
			width: 40px;
			height: 40px;
			border-radius: 10px;
			background: var(--surface);
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
			overflow: hidden;
			box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
		}
		.rel-ico img { width: 24px; height: 24px; object-fit: contain; }
		.rel-info { flex: 1; min-width: 0; }
		.rel-title {
			font-size: 14px;
			font-weight: 600;
			color: var(--text);
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.rel-card:hover .rel-title { color: var(--accent); }
		.rel-desc {
			font-size: 12px;
			color: var(--text-muted);
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
			margin-top: 2px;
		}

		/* 右侧栏: 热门排行 */
		.hot-list {
			display: flex;
			flex-direction: column;
			gap: 10px;
		}
		.hot-item {
			display: flex;
			align-items: center;
			gap: 10px;
			padding: 8px 10px;
			border-radius: 10px;
			transition: background-color 0.2s;
		}
		.hot-item:hover {
			background: var(--surface-soft);
		}
		.hot-rank {
			width: 20px;
			height: 20px;
			border-radius: 6px;
			background: var(--surface-soft);
			color: var(--text-muted);
			font-size: 11px;
			font-weight: 700;
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}
		.hot-item:nth-child(1) .hot-rank { background: #f1404b; color: #fff; }
		.hot-item:nth-child(2) .hot-rank { background: #ff7a29; color: #fff; }
		.hot-item:nth-child(3) .hot-rank { background: #ffb020; color: #fff; }
		.hot-ico {
			width: 28px;
			height: 28px;
			border-radius: 7px;
			background: var(--surface-soft);
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
			overflow: hidden;
		}
		.hot-ico img { width: 18px; height: 18px; object-fit: contain; }
		.hot-name {
			flex: 1;
			min-width: 0;
			font-size: 13px;
			font-weight: 500;
			color: var(--text);
			white-space: nowrap;
			overflow: hidden;
			text-overflow: ellipsis;
		}
		.hot-item:hover .hot-name { color: var(--accent); }
		.hot-clicks {
			font-size: 11px;
			color: var(--text-muted);
			flex-shrink: 0;
		}

		/* 右侧栏: 快捷分类 */
		.cat-cloud {
			display: flex;
			flex-wrap: wrap;
			gap: 8px;
		}
		.cat-chip {
			display: inline-flex;
			align-items: center;
			gap: 5px;
			padding: 5px 12px;
			border-radius: 16px;
			background: var(--surface-soft);
			font-size: 12px;
			color: var(--text-sec);
			border: 1px solid transparent;
			transition: all 0.2s;
		}
		.cat-chip:hover {
			color: var(--accent);
			background: var(--accent-soft);
			border-color: rgba(241, 64, 75, 0.24);
		}

		/* 底部 */
		.footer {
			text-align: center;
			padding: 20px;
			font-size: 12px;
			color: var(--text-muted);
			border-top: 1px solid var(--border);
			background: var(--surface);
		}
		.footer a { color: var(--text-sec); }
		.footer a:hover { color: var(--accent); }

		/* Toast */
		.toast {
			position: fixed;
			left: 50%;
			bottom: 36px;
			transform: translateX(-50%) translateY(16px);
			background: rgba(24, 28, 36, 0.92);
			color: #fff;
			padding: 9px 20px;
			border-radius: 22px;
			font-size: 13px;
			opacity: 0;
			pointer-events: none;
			transition: all 0.25s;
			z-index: 999;
		}
		.toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }

		/* 响应式 */
		@media (max-width: 960px) {
			.hero-grid { grid-template-columns: 260px minmax(0, 1fr); gap: 24px; }
			.content-wrap { grid-template-columns: 1fr; }
			.side-col { position: static; }
		}
		@media (max-width: 720px) {
			.topbar-inner, .hero-inner, .content-wrap { padding-left: 14px; padding-right: 14px; }
			.hero-band { padding: 18px 0 26px; }
			.hero-grid { grid-template-columns: 1fr; gap: 20px; }
			.preview-stage { height: 150px; }
			.hero-title { font-size: 23px; }
			.spec-list, .related-grid { grid-template-columns: 1fr; }
			.hero-actions .btn-go, .hero-actions .btn-ghost { flex: 1; min-width: 130px; }
			.panel { padding: 18px 16px; }
		}
	</style>
</head>
<body>
	<script>
		try {
			if (localStorage.getItem('baisulight_mode') === 'dark' || localStorage.getItem('onenav_theme_mode') === 'dark') {
				document.body.classList.add('dark-mode');
			}
		} catch (e) {}
	</script>

	<!-- 顶部导航 -->
	<header class="topbar">
		<div class="topbar-inner">
			<a href="<?php echo $home_url; ?>" class="brand">
				<i class="fa fa-compass"></i>
				<span><?php echo $site_title_safe; ?></span>
			</a>
			<div class="topbar-actions">
				<a href="<?php echo $home_url; ?>" class="top-pill"><i class="fa fa-home"></i> 返回主页</a>
				<?php if ($is_login) { ?>
				<a href="./index.php?c=admin&page=edit_link&id=<?php echo intval($link['id']); ?>&u=<?php echo urlencode($u); ?>" target="_blank" class="top-pill"><i class="fa fa-pencil"></i> 编辑</a>
				<?php } ?>
				<button type="button" class="icon-circle" id="themeToggle" title="切换日间/夜间模式">
					<i class="fa fa-moon-o" id="themeIcon"></i>
				</button>
			</div>
		</div>
	</header>

	<!-- 顶部 Hero 展示区 -->
	<section class="hero-band">
		<div class="hero-inner">
			<nav class="breadcrumb">
				<a href="<?php echo $home_url; ?>"><i class="fa fa-home"></i> 首页</a>
				<?php if ($fcat_name !== '') { ?>
				<span class="sep">›</span><a href="<?php echo $home_url . '#category-' . intval($fcategory['id']); ?>"><?php echo $fcat_name; ?></a>
				<?php } ?>
				<span class="sep">›</span><a href="<?php echo $home_url . '#category-' . intval($category['id']); ?>"><?php echo $cat_name; ?></a>
				<span class="sep">›</span><span><?php echo $link_title; ?></span>
			</nav>

			<div class="hero-grid">
				<!-- 左: 浏览器风格预览卡 -->
				<a href="<?php echo $link_url; ?>" class="preview-frame" rel="noopener noreferrer nofollow">
					<div class="preview-bar">
						<span class="dot r"></span>
						<span class="dot y"></span>
						<span class="dot g"></span>
						<span class="addr"><?php echo $link_host; ?></span>
					</div>
					<div class="preview-stage">
						<div class="preview-logo">
							<img src="<?php echo $icon_src; ?>" alt="<?php echo $link_title; ?>" onerror="showFallback(this)" />
						</div>
						<div class="preview-host"><?php echo $link_host; ?></div>
						<div class="preview-overlay">
							<i class="fa fa-external-link"></i><span>直达官网</span>
						</div>
					</div>
				</a>

				<!-- 右: 核心信息与直达按钮 -->
				<div class="hero-info">
					<div class="badge-row">
						<span class="badge cat"><i class="fa fa-folder-open-o"></i> <?php echo $cat_name; ?></span>
						<span class="badge <?php echo $is_https ? 'safe' : 'http'; ?>">
							<i class="fa <?php echo $is_https ? 'fa-shield' : 'fa-globe'; ?>"></i>
							<?php echo $is_https ? 'HTTPS 安全' : 'HTTP 链接'; ?>
						</span>
						<?php if (!empty($tag_name)) { ?>
						<span class="badge tag"><i class="fa fa-tag"></i> <?php echo htmlspecialchars($tag_name, ENT_QUOTES, 'UTF-8'); ?></span>
						<?php } ?>
						<?php if ($link['property'] == 1) { ?>
						<span class="badge priv"><i class="fa fa-lock"></i> 私有</span>
						<?php } ?>
					</div>

					<h1 class="hero-title"><?php echo $link_title; ?></h1>
					<p class="hero-tagline"><?php echo $link_desc; ?></p>

					<div class="hero-stats">
						<span><i class="fa fa-fire" style="color:var(--accent);"></i> 热度 <strong><?php echo intval($click); ?></strong></span>
						<span><i class="fa fa-link"></i> 域名 <strong><?php echo $link_host; ?></strong></span>
						<?php if ($add_date !== '') { ?>
						<span><i class="fa fa-calendar-o"></i> 收录于 <strong><?php echo $add_date; ?></strong></span>
						<?php } ?>
					</div>

					<div class="hero-actions">
						<a href="<?php echo $link_url; ?>" class="btn-go" rel="noopener noreferrer nofollow">
							<span>链接直达</span>
							<i class="fa fa-arrow-right"></i>
						</a>
						<?php if ($link_standby !== '') { ?>
						<a href="<?php echo $link_standby; ?>" class="btn-ghost" rel="noopener noreferrer nofollow">
							<i class="fa fa-random"></i><span>备用链接</span>
						</a>
						<?php } ?>
						<button type="button" class="btn-ghost" id="copyUrlBtn">
							<i class="fa fa-copy"></i><span>复制网址</span>
						</button>
					</div>
				</div>
			</div>
		</div>
	</section>

	<!-- 下方双栏详情与推荐 -->
	<main class="content-wrap">
		<div class="main-col">
			<!-- 站点详细介绍 -->
			<section class="panel">
				<h2 class="panel-title">站点介绍</h2>
				<div class="intro-body"><?php echo $link_desc_html; ?></div>

				<div class="spec-list">
					<div class="spec-item">
						<span class="k">官网地址</span>
						<span class="v"><a href="<?php echo $link_url; ?>" rel="noopener noreferrer nofollow" id="targetUrlText"><?php echo $link_url; ?></a></span>
					</div>
					<div class="spec-item">
						<span class="k">累计访问</span>
						<span class="v"><?php echo intval($click); ?> 次</span>
					</div>
					<?php if ($up_date !== '') { ?>
					<div class="spec-item">
						<span class="k">最近更新</span>
						<span class="v"><?php echo $up_date; ?></span>
					</div>
					<?php } ?>
					<?php if ($link_standby !== '') { ?>
					<div class="spec-item" style="grid-column: 1 / -1;">
						<span class="k">备用地址</span>
						<span class="v"><a href="<?php echo $link_standby; ?>" rel="noopener noreferrer nofollow"><?php echo $link_standby; ?></a></span>
					</div>
					<?php } ?>
				</div>

				<div class="notice-box">
					<i class="fa fa-info-circle"></i>
					<span>温馨提示：本站仅提供网址导航收录与跳转服务，点击“链接直达”将前往第三方网站，请注意辨别并保护个人隐私与财产安全。</span>
				</div>
			</section>

			<!-- 同类推荐 -->
			<?php if (!empty($related_links)) { ?>
			<section class="panel">
				<h2 class="panel-title">同类推荐</h2>
				<div class="related-grid">
					<?php foreach ($related_links as $rel) {
						$r_title = htmlspecialchars($rel['title'], ENT_QUOTES, 'UTF-8', false);
						$r_desc = format_card_description($rel['description'], '暂无站点描述');
						$r_ico = htmlspecialchars(geticourl($IconAPI, $rel), ENT_QUOTES, 'UTF-8');
						$r_href = htmlspecialchars(geturl($rel), ENT_QUOTES, 'UTF-8');
					?>
					<a href="<?php echo $r_href; ?>" class="rel-card">
						<div class="rel-ico">
							<img src="<?php echo $r_ico; ?>" loading="lazy" alt="<?php echo $r_title; ?>" onerror="showFallback(this, true)" />
						</div>
						<div class="rel-info">
							<div class="rel-title"><?php echo $r_title; ?></div>
							<div class="rel-desc"><?php echo $r_desc; ?></div>
						</div>
					</a>
					<?php } ?>
				</div>
			</section>
			<?php } ?>
		</div>

		<!-- 右侧边栏 -->
		<aside class="side-col">
			<?php if (!empty($hot_links)) { ?>
			<section class="panel">
				<h2 class="panel-title">站内热门</h2>
				<div class="hot-list">
					<?php $rank = 1; foreach ($hot_links as $hot) {
						$h_title = htmlspecialchars($hot['title'], ENT_QUOTES, 'UTF-8', false);
						$h_ico = htmlspecialchars(geticourl($IconAPI, $hot), ENT_QUOTES, 'UTF-8');
						$h_href = htmlspecialchars(geturl($hot), ENT_QUOTES, 'UTF-8');
					?>
					<a href="<?php echo $h_href; ?>" class="hot-item">
						<span class="hot-rank"><?php echo $rank++; ?></span>
						<span class="hot-ico">
							<img src="<?php echo $h_ico; ?>" loading="lazy" alt="<?php echo $h_title; ?>" onerror="showFallback(this, true)" />
						</span>
						<span class="hot-name"><?php echo $h_title; ?></span>
						<span class="hot-clicks"><?php echo intval($hot['click']); ?></span>
					</a>
					<?php } ?>
				</div>
			</section>
			<?php } ?>

			<?php if (!empty($nav_categories)) { ?>
			<section class="panel">
				<h2 class="panel-title">快捷分类</h2>
				<div class="cat-cloud">
					<?php foreach ($nav_categories as $nc) { ?>
					<a href="<?php echo $home_url . '#category-' . intval($nc['id']); ?>" class="cat-chip">
						<?php echo geticon($nc['Icon']); ?>
						<span><?php echo htmlspecialchars($nc['name'], ENT_QUOTES, 'UTF-8', false); ?></span>
					</a>
					<?php } ?>
				</div>
			</section>
			<?php } ?>
		</aside>

		<?php
		$click_footer = getconfig("click_footer");
		if ($click_footer != '' && ($Diy === '1' || $userdb['Level'] == '999')) {
			echo '<div class="detail-footer-slot">' . htmlspecialchars_decode(base64_decode($click_footer)) . '</div>';
		}
		?>
	</main>

	<footer class="footer">
		<?php if ($ICP != '') { echo '<a href="https://beian.miit.gov.cn" target="_blank">' . $ICP . '</a> · '; } ?>
		Powered by <a href="https://github.com/hikwin/OneNavExtend-Free" rel="nofollow" target="_blank">OneNav Extend</a>
		<?php $footer = getconfig("footer"); if ($footer != '' && ($Diy === '1' || $userdb['Level'] == '999')) { echo ' · ' . htmlspecialchars_decode(base64_decode($footer)); } ?>
		<?php if ($Ofooter != '') { echo ' · ' . $Ofooter; } ?>
	</footer>

	<div class="toast" id="toast">已复制目标网址</div>

	<script>
		function showFallback(img, mini) {
			var ch = (img.alt || '?').trim().charAt(0).toUpperCase() || '?';
			var span = document.createElement('span');
			span.className = 'site-icon-fallback';
			if (mini) { span.style.fontSize = '14px'; }
			span.textContent = ch;
			img.parentNode.replaceChild(span, img);
		}

		(function() {
			var btn = document.getElementById('themeToggle');
			var icon = document.getElementById('themeIcon');
			function syncIcon() {
				var dark = document.body.classList.contains('dark-mode');
				icon.className = dark ? 'fa fa-sun-o' : 'fa fa-moon-o';
			}
			syncIcon();
			btn.addEventListener('click', function() {
				var dark = document.body.classList.toggle('dark-mode');
				syncIcon();
				try {
					localStorage.setItem('baisulight_mode', dark ? 'dark' : 'light');
					localStorage.setItem('onenav_theme_mode', dark ? 'dark' : 'light');
				} catch (e) {}
			});

			var toast = document.getElementById('toast');
			var toastTimer = null;
			function showToast(msg) {
				toast.textContent = msg;
				toast.classList.add('show');
				clearTimeout(toastTimer);
				toastTimer = setTimeout(function() { toast.classList.remove('show'); }, 1800);
			}

			var copyBtn = document.getElementById('copyUrlBtn');
			var urlText = document.getElementById('targetUrlText').textContent;
			copyBtn.addEventListener('click', function() {
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(urlText).then(function() {
						showToast('已复制目标网址');
					}, fallbackCopy);
				} else {
					fallbackCopy();
				}
			});
			function fallbackCopy() {
				var ta = document.createElement('textarea');
				ta.value = urlText;
				ta.style.position = 'fixed';
				ta.style.opacity = '0';
				document.body.appendChild(ta);
				ta.select();
				try { document.execCommand('copy'); showToast('已复制目标网址'); } catch (e) { showToast('复制失败，请手动复制'); }
				document.body.removeChild(ta);
			}
		})();
	</script>
</body>
</html>
