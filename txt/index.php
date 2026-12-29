<?php
require_once 'config.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = $_POST['content'] ?? '';
    $maxViews = intval($_POST['max_views'] ?? 1);
    $expireHours = intval($_POST['expire_hours'] ?? 24);
    
    if (empty($content)) {
        $error = '请输入文本内容';
    } elseif ($expireHours > 72 || $expireHours < 1) {
        $error = '过期时间必须在1-72小时之间';
    } elseif ($maxViews < 1) {
        $error = '访问次数必须大于0';
    } else {
        if (isset($_SESSION['captcha_lock_until']) && time() < $_SESSION['captcha_lock_until']) {
            $error = '功能已锁定，请稍后重试';
        } elseif (empty($_POST['captcha_token']) || empty($_POST['captcha_input'])) {
            $error = '请完成验证码验证';
        } elseif (!isset($_SESSION['captcha_token']) || $_POST['captcha_token'] !== $_SESSION['captcha_token']) {
            $error = '验证码已失效，请刷新后重试';
        } elseif (!isset($_SESSION['captcha_expires']) || time() > $_SESSION['captcha_expires']) {
            $error = '验证码已过期，请刷新后重试';
        } elseif (!isset($_SESSION['captcha_code']) || strcasecmp(trim($_POST['captcha_input']), $_SESSION['captcha_code']) !== 0) {
            $_SESSION['captcha_attempts'] = ($_SESSION['captcha_attempts'] ?? 0) + 1;
            if ($_SESSION['captcha_attempts'] >= 5) { $_SESSION['captcha_lock_until'] = time() + 60; }
            $error = '验证码错误';
        } else {
            $_SESSION['captcha_attempts'] = 0;
            unset($_SESSION['captcha_code']);
            unset($_SESSION['captcha_expires']);
            unset($_SESSION['captcha_token']);
        }

        if (!empty($error)) {
            // 验证失败不继续创建
        } else {
        $db = initDatabase();

        // 检查是否使用短提取码
        $useShortCode = isset($_POST['use_short_code']) && $_POST['use_short_code'] === '1';
        $codeLength = $useShortCode ? 4 : 8; // 默认8位，短码4位

        // 生成唯一提取码
        do {
            $code = generateCode($codeLength);
            $stmt = $db->prepare("SELECT id FROM messages WHERE code = ?");
            $stmt->bindValue(1, $code, SQLITE3_TEXT);
            $result = $stmt->execute();
            $exists = $result->fetchArray();
        } while ($exists);
        
        // 加密内容
        $encryptedContent = encrypt($content);
        
        // 计算过期时间
        $expiresAt = date('Y-m-d H:i:s', time() + ($expireHours * 3600));
        
        // 插入数据库
        $stmt = $db->prepare("INSERT INTO messages (code, encrypted_content, max_views, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->bindValue(1, $code, SQLITE3_TEXT);
        $stmt->bindValue(2, $encryptedContent, SQLITE3_TEXT);
        $stmt->bindValue(3, $maxViews, SQLITE3_INTEGER);
        $stmt->bindValue(4, $expiresAt, SQLITE3_TEXT);
        
        if ($stmt->execute()) {
            $isHttps = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || 
                       (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
                       (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on');
            $baseUrl = ($isHttps ? 'https' : 'http') . 
                       '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['PHP_SELF']), '/\\');
            $viewUrl = $baseUrl . '/view.php?code=' . $code;
            $message = "消息创建成功！";
            $hostHeader = $_SERVER['HTTP_HOST'];
            $schemePrefix = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'ssl://' : '';
            $hostOnly = strpos($hostHeader, ':') !== false ? substr($hostHeader, 0, strpos($hostHeader, ':')) : $hostHeader;
            $port = strpos($hostHeader, ':') !== false ? intval(substr($hostHeader, strpos($hostHeader, ':')+1)) : ($schemePrefix ? 443 : 80);
            $path = rtrim(dirname($_SERVER['PHP_SELF']), '/\\') . '/cleanup.php';
            $fp = @fsockopen($schemePrefix.$hostOnly, $port, $errno, $errstr, 1);
            if ($fp) {
                stream_set_timeout($fp, 1);
                $out = "GET " . $path . "?ts=" . time() . " HTTP/1.1\r\n" .
                       "Host: " . $hostHeader . "\r\n" .
                       "Connection: Close\r\n\r\n";
                fwrite($fp, $out);
                fclose($fp);
            }
        } else {
            $error = '创建失败，请重试';
        }
        
        $db->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>阅后即焚 - 加密安全消息传输 · 实用工具箱</title>
    <meta name="description" content="免费在线阅后即焚加密消息工具，支持自定义访问次数与过期时间、4位/8位提取码与二维码分享，到期或阅后自动永久物理销毁。" />
    <meta name="robots" content="index, follow" />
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
            --accent-hover: #d9303b;
            --accent-soft: rgba(241, 64, 75, 0.09);
            --shadow-sm: 0 2px 12px rgba(24, 34, 51, 0.04);
            --shadow-md: 0 10px 28px rgba(24, 34, 51, 0.08);
            --ok-bg: #ecfdf5;
            --ok-text: #065f46;
            --ok-border: #bbf7d0;
            --err-bg: #fef2f2;
            --err-text: #b91c1c;
            --err-border: #fecaca;
            --info-bg: #eff6ff;
            --info-text: #1d4ed8;
            --info-border: #dbeafe;
            --warn-bg: #fffbeb;
            --warn-text: #b45309;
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
            --shadow-sm: 0 2px 12px rgba(0, 0, 0, 0.25);
            --shadow-md: 0 12px 30px rgba(0, 0, 0, 0.42);
            --ok-bg: rgba(16, 185, 129, 0.14);
            --ok-text: #6ee7b7;
            --ok-border: rgba(16, 185, 129, 0.35);
            --err-bg: rgba(239, 68, 68, 0.15);
            --err-text: #fca5a5;
            --err-border: rgba(239, 68, 68, 0.35);
            --info-bg: rgba(59, 130, 246, 0.14);
            --info-text: #93c5fd;
            --info-border: rgba(59, 130, 246, 0.32);
            --warn-bg: rgba(245, 158, 11, 0.15);
            --warn-text: #fde68a;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "PingFang SC", "Helvetica Neue", "Microsoft YaHei", sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            line-height: 1.6;
            transition: background-color 0.25s, color 0.25s;
        }
        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; }

        /* 统一顶部导航栏 */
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
        body.dark-mode .topbar { background: rgba(30, 33, 38, 0.88); }
        .topbar-inner {
            max-width: 1080px;
            height: 100%;
            margin: 0 auto;
            padding: 0 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .brand {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            font-weight: 700;
            color: var(--text);
            white-space: nowrap;
        }
        .brand-badge {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            background: linear-gradient(135deg, #f1404b 0%, #ff6b4a 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            flex-shrink: 0;
        }
        .topbar-right {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .top-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            height: 34px;
            padding: 0 14px;
            border-radius: 18px;
            background: var(--surface-soft);
            border: 1px solid var(--border);
            color: var(--text-sec);
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .top-btn:hover {
            color: var(--accent);
            border-color: var(--accent);
            background: var(--accent-soft);
        }
        .top-btn.icon-btn { width: 34px; padding: 0; }

        /* 主容器 */
        .main {
            flex: 1;
            width: 100%;
            max-width: 680px;
            margin: 0 auto;
            padding: 28px 18px 24px;
        }
        .page-head {
            margin-bottom: 20px;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }
        .page-head h1 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
            line-height: 1.3;
        }
        .page-head p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }
        .quick-link {
            font-size: 13px;
            font-weight: 600;
            color: var(--accent);
            padding: 6px 14px;
            border-radius: 99px;
            background: var(--accent-soft);
            transition: opacity 0.2s;
        }
        .quick-link:hover { opacity: 0.85; }

        .card {
            background: var(--surface);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            padding: 26px;
            border: 1px solid var(--border);
        }

        /* 表单元素 */
        .form-group { margin-bottom: 18px; }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            font-size: 13.5px;
            color: var(--text);
        }
        textarea, input[type="number"], input[type="text"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            background: var(--surface-soft);
            color: var(--text);
            transition: all 0.2s;
        }
        textarea {
            resize: vertical;
            min-height: 150px;
            line-height: 1.65;
        }
        textarea:focus, input[type="number"]:focus, input[type="text"]:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--surface);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }
        textarea::placeholder, input::placeholder { color: var(--text-muted); }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }

        /* 按钮 */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            width: 100%;
            height: 42px;
            padding: 0 22px;
            background: var(--accent);
            color: #fff;
            border: 1px solid transparent;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn:hover {
            background: var(--accent-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(241, 64, 75, 0.25);
        }
        .btn:active { transform: translateY(0); }

        .btn-secondary {
            background: var(--surface-soft);
            color: var(--text-sec);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            color: var(--accent);
            border-color: var(--accent);
            background: var(--accent-soft);
            box-shadow: none;
        }

        .btn-row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 12px;
            margin-top: 20px;
        }
        .btn-sm {
            height: 36px;
            padding: 0 16px;
            font-size: 13px;
            width: auto;
        }

        /* 提示条 */
        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            line-height: 1.6;
        }
        .alert-success {
            background: var(--ok-bg);
            color: var(--ok-text);
            border: 1px solid var(--ok-border);
            text-align: center;
        }
        .alert-error {
            background: var(--err-bg);
            color: var(--err-text);
            border: 1px solid var(--err-border);
        }
        .alert-info {
            background: var(--info-bg);
            color: var(--info-text);
            border: 1px solid var(--info-border);
            margin-top: 20px;
            margin-bottom: 0;
            font-size: 12.5px;
        }

        /* 创建结果框 */
        .result-box {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            margin: 14px 0;
            padding: 12px 14px;
            font-family: Consolas, Monaco, "SFMono-Regular", monospace;
            font-size: 13px;
            word-break: break-all;
            color: var(--accent);
            text-align: left;
        }
        .actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .code-line {
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed var(--ok-border);
            font-size: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .code-copy-link {
            border: none;
            background: transparent;
            color: var(--accent);
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        #qrcode-container {
            margin-top: 16px;
            display: none;
            justify-content: center;
        }
        #qrcode-container img, #qrcode-container canvas {
            padding: 10px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        /* 验证码弹窗 */
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(15, 20, 28, 0.62);
            backdrop-filter: blur(4px);
            z-index: 200;
            display: none;
            justify-content: center;
            align-items: center;
            padding: 16px;
            opacity: 0;
            transition: opacity 0.2s ease;
        }
        .modal-overlay.active { opacity: 1; }
        .modal {
            background: var(--surface);
            color: var(--text);
            border: 1px solid var(--border);
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            padding: 24px;
            box-shadow: var(--shadow-md);
            transform: scale(0.96);
            transition: transform 0.2s ease;
        }
        .modal-overlay.active .modal { transform: scale(1); }
        .modal-header {
            font-size: 17px;
            font-weight: 700;
            margin-bottom: 18px;
            text-align: center;
        }
        .captcha-row {
            display: flex;
            gap: 10px;
            margin-bottom: 14px;
        }
        .captcha-img-container {
            flex: 1;
            height: 76px;
            background: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .captcha-img-container img { max-width: 100%; max-height: 100%; }

        .switch-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 13px;
            background: var(--surface-soft);
            border-radius: 10px;
            border: 1px solid var(--border);
            margin-bottom: 14px;
        }
        .switch { position: relative; display: inline-block; width: 42px; height: 22px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider {
            position: absolute; cursor: pointer; inset: 0;
            background-color: #cbd5e1; transition: 0.25s; border-radius: 34px;
        }
        body.dark-mode .slider { background-color: #475569; }
        .slider:before {
            position: absolute; content: ""; height: 16px; width: 16px;
            left: 3px; bottom: 3px; background-color: #fff;
            transition: 0.25s; border-radius: 50%;
        }
        input:checked + .slider { background-color: var(--accent); }
        input:checked + .slider:before { transform: translateX(20px); }

        #shortCodeWarning {
            display: none;
            color: var(--warn-text);
            background: var(--warn-bg);
            padding: 10px 12px;
            font-size: 12px;
            margin-bottom: 14px;
            border-radius: 8px;
        }

        @media (max-width: 640px) {
            .topbar-inner { padding: 0 12px; }
            .top-btn { padding: 0 10px; font-size: 12px; height: 32px; }
            .top-btn.icon-btn { width: 32px; }
            .main { padding: 18px 12px 20px; }
            .card { padding: 20px 16px; }
            .form-row, .btn-row { grid-template-columns: 1fr; }
        }
    </style>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
</head>
<body>
<script>
    (function() {
        function getCookie(n) {
            var m = document.cookie.match(new RegExp('(?:^|;\\s*)' + n + '=([^;]*)'));
            return m ? decodeURIComponent(m[1]) : '';
        }
        var dark = false;
        try {
            var m1 = localStorage.getItem('baisulight_mode');
            var m2 = localStorage.getItem('onenav_theme_mode');
            if (m1 === 'dark' || m1 === 'light') dark = m1 === 'dark';
            else if (m2 === 'dark' || m2 === 'light') dark = m2 === 'dark';
            else if (getCookie('theme') === 'dark') dark = true;
            else dark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
        } catch (e) {}
        if (dark) document.body.classList.add('dark-mode');
    })();
</script>

<header class="topbar">
    <div class="topbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-badge" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2c.5 3.5-2 5.5-2 8.5a4 4 0 0 0 8 0c0-2.5-1.5-4.5-3-6.5"/>
                    <path d="M12 22a7 7 0 0 1-7-7c0-3.2 2-5.8 4-8"/>
                </svg>
            </span>
            <span>阅后即焚</span>
        </a>
        <div class="topbar-right">
            <a href="../static/tools/index.html" class="top-btn">← 工具箱</a>
            <a href="../" class="top-btn">返回主页</a>
            <button type="button" class="top-btn icon-btn" id="themeToggle" title="切换日间/夜间模式" aria-label="切换日间/夜间模式"></button>
        </div>
    </div>
</header>

<main class="main">
    <div class="page-head">
        <div>
            <h1>阅后即焚 · 加密消息传输</h1>
            <p>创建带访问次数与过期时间限制的加密密文，阅后自动永久销毁</p>
        </div>
        <a href="view.php" class="quick-link">我有提取码 →</a>
    </div>

    <div class="card">
        <?php if ($message): ?>
            <div class="alert alert-success">
                <div style="font-size: 16px; font-weight: 700; margin-bottom: 4px;">🎉 <?php echo htmlspecialchars($message); ?></div>
                <div style="font-size: 13px; opacity: 0.85;">请将下方链接或提取码分享给接收人</div>

                <?php if (isset($viewUrl)): ?>
                    <div class="result-box" id="result-url"><?php echo htmlspecialchars($viewUrl); ?></div>

                    <div class="actions">
                        <button type="button" class="btn btn-sm" id="btn-copy-url">复制链接</button>
                        <button type="button" class="btn btn-sm btn-secondary" id="btn-show-qr">显示二维码</button>
                    </div>

                    <div class="code-line">
                        <span style="color: var(--text-sec);">提取码：</span>
                        <strong id="result-code" style="color: var(--text); font-family: Consolas, monospace; font-size: 16px; letter-spacing: 1px;"><?php echo htmlspecialchars($code); ?></strong>
                        <button type="button" class="code-copy-link" id="btn-copy-code">复制</button>
                    </div>

                    <div id="qrcode-container"></div>
                <?php endif; ?>
            </div>

            <div style="text-align: center;">
                <a href="index.php" class="btn btn-secondary" style="width: auto; padding: 0 26px;">创建新消息</a>
            </div>

            <script>
                function copyText(text, btn) {
                    if (navigator.clipboard) {
                        navigator.clipboard.writeText(text).then(function() { showCopied(btn); });
                    } else {
                        var el = document.createElement('textarea');
                        el.value = text;
                        document.body.appendChild(el);
                        el.select();
                        document.execCommand('copy');
                        document.body.removeChild(el);
                        showCopied(btn);
                    }
                }
                function showCopied(btn) {
                    if (!btn.dataset.originalText) btn.dataset.originalText = btn.innerText;
                    btn.innerText = '已复制 ✓';
                    if (btn.dataset.timer) clearTimeout(btn.dataset.timer);
                    btn.dataset.timer = setTimeout(function() {
                        btn.innerText = btn.dataset.originalText;
                        delete btn.dataset.timer;
                    }, 2000);
                }

                document.getElementById('btn-copy-url').onclick = function() {
                    copyText(document.getElementById('result-url').innerText, this);
                };
                document.getElementById('btn-copy-code').onclick = function() {
                    copyText(document.getElementById('result-code').innerText, this);
                };
                document.getElementById('btn-show-qr').onclick = function() {
                    var qr = document.getElementById('qrcode-container');
                    if (qr.style.display === 'flex') {
                        qr.style.display = 'none';
                    } else {
                        qr.style.display = 'flex';
                        if (qr.innerHTML === '') {
                            new QRCode(qr, {
                                text: '<?php echo htmlspecialchars($viewUrl ?? '', ENT_QUOTES); ?>',
                                width: 168,
                                height: 168
                            });
                        }
                    }
                };
            </script>

        <?php else: ?>

            <?php if ($error): ?>
                <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="content">消息内容</label>
                    <textarea id="content" name="content" required placeholder="在此输入需要安全传输的文本、密码或临时密文..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="max_views">允许访问次数</label>
                        <input type="number" id="max_views" name="max_views" value="<?php echo isset($_POST['max_views']) ? htmlspecialchars($_POST['max_views']) : '1'; ?>" min="1" required>
                    </div>

                    <div class="form-group">
                        <label for="expire_hours">过期时间 (1 ~ 72 小时)</label>
                        <input type="number" id="expire_hours" name="expire_hours" value="<?php echo isset($_POST['expire_hours']) ? htmlspecialchars($_POST['expire_hours']) : '24'; ?>" min="1" max="72" required>
                    </div>
                </div>

                <div class="btn-row">
                    <button type="button" class="btn" id="create-init-btn">创建加密消息</button>
                    <a href="view.php" class="btn btn-secondary">提取消息</a>
                </div>
            </form>

            <div class="alert alert-info">
                🔒 <strong>安全说明：</strong> 消息内容加密存储，一旦达到最大访问次数或超过设定时间，数据将被永久物理删除，无法恢复。
            </div>

        <?php endif; ?>
    </div>
</main>

<!-- 安全验证弹窗 -->
<div class="modal-overlay" id="captchaModal">
    <div class="modal">
        <div class="modal-header">安全验证</div>

        <div class="switch-row">
            <span style="font-size: 13.5px; font-weight: 500;">使用短提取码（4 位）</span>
            <label class="switch">
                <input type="checkbox" id="shortCodeSwitch">
                <span class="slider"></span>
            </label>
        </div>
        <div id="shortCodeWarning">
            ⚠️ 短提取码（4 位）安全性较低，仅建议用于非敏感内容快速分享。
        </div>

        <div class="captcha-row">
            <div class="captcha-img-container" id="captchaImgBox" title="点击刷新验证码" onclick="loadCaptcha()">
                <img id="captchaImage" src="" alt="验证码">
            </div>
            <button type="button" class="btn btn-secondary" style="width: auto; padding: 0 16px; height: auto;" onclick="loadCaptcha()">刷新</button>
        </div>

        <div class="form-group">
            <input type="text" id="captchaInput" placeholder="输入上图验证码" autocomplete="off" maxlength="6" style="text-align: center; font-weight: 700; letter-spacing: 3px;">
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px;">
            <button type="button" class="btn btn-secondary" id="modal-cancel">取消</button>
            <button type="button" class="btn" id="modal-confirm">确认创建</button>
        </div>
    </div>
</div>

<footer class="site-copyright" style="width:100%;text-align:center;padding:12px 16px 16px;font-size:12px;line-height:1.5;color:inherit;opacity:0.65;flex-shrink:0;">© 2026 <a href="https://hik.win" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;">hik.win</a> · 版权所有</footer>

<script>
    // 主题切换同步
    (function() {
        var btn = document.getElementById('themeToggle');
        var sunIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
        var moonIcon = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
        function renderIcon() { btn.innerHTML = document.body.classList.contains('dark-mode') ? sunIcon : moonIcon; }
        renderIcon();
        btn.addEventListener('click', function() {
            var isDark = document.body.classList.toggle('dark-mode');
            renderIcon();
            try {
                localStorage.setItem('onenav_theme_mode', isDark ? 'dark' : 'light');
                localStorage.setItem('baisulight_mode', isDark ? 'dark' : 'light');
            } catch (e) {}
        });
    })();

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(^| )' + name + '=([^;]+)'));
        return m ? decodeURIComponent(m[2]) : '';
    }

    function loadCaptcha() {
        document.getElementById('captchaImage').src = 'captcha.php?ts=' + Date.now();
    }

    var modal = document.getElementById('captchaModal');
    var createInitBtn = document.getElementById('create-init-btn');
    var cancelBtn = document.getElementById('modal-cancel');
    var confirmBtn = document.getElementById('modal-confirm');
    var switchEl = document.getElementById('shortCodeSwitch');

    if (createInitBtn) {
        createInitBtn.addEventListener('click', function() {
            var content = document.getElementById('content').value.trim();
            if (!content) {
                alert('请输入文本内容');
                return;
            }
            modal.style.display = 'flex';
            setTimeout(function() { modal.classList.add('active'); }, 10);
            loadCaptcha();
            document.getElementById('captchaInput').value = '';
            document.getElementById('captchaInput').focus();
        });
    }

    if (cancelBtn) {
        cancelBtn.addEventListener('click', function() {
            modal.classList.remove('active');
            setTimeout(function() { modal.style.display = 'none'; }, 200);
        });
    }

    if (switchEl) {
        switchEl.addEventListener('change', function() {
            document.getElementById('shortCodeWarning').style.display = this.checked ? 'block' : 'none';
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            var token = getCookie('captcha_t');
            var input = document.getElementById('captchaInput').value;
            var useShortCode = switchEl.checked ? '1' : '0';

            if (!token || !input) {
                alert('请输入验证码');
                return;
            }

            var form = document.querySelector('form[method="POST"]');
            var t = document.createElement('input'); t.type = 'hidden'; t.name = 'captcha_token'; t.value = token;
            var i = document.createElement('input'); i.type = 'hidden'; i.name = 'captcha_input'; i.value = input;
            var s = document.createElement('input'); s.type = 'hidden'; s.name = 'use_short_code'; s.value = useShortCode;

            form.appendChild(t);
            form.appendChild(i);
            form.appendChild(s);
            form.submit();
        });
    }

    modal.addEventListener('click', function(e) {
        if (e.target === modal) cancelBtn.click();
    });

    var capInput = document.getElementById('captchaInput');
    if (capInput) {
        capInput.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') confirmBtn.click();
        });
    }
</script>
</body>
</html>
