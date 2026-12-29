<?php
require_once 'config.php';

$code = $_GET['code'] ?? '';
$error = '';
$content = '';
$expired = false;
$maxViewsReached = false;
// 动态提示信息所需变量
$maxViewsInfo = null;
$currentViewsInfo = null;
$expiresAtInfo = null;
$remainingViewsInfo = null;

if (!empty($code)) {
    $db = initDatabase();
    
    $stmt = $db->prepare("SELECT encrypted_content, max_views, current_views, expires_at FROM messages WHERE code = ?");
    $stmt->bindValue(1, $code, SQLITE3_TEXT);
    $result = $stmt->execute();
    $row = $result->fetchArray(SQLITE3_ASSOC);
    
    if (!$row) {
        $error = '提取码无效或消息不存在';
    } else {
        // 检查是否过期
        $expiresAt = strtotime($row['expires_at']);
        if (time() > $expiresAt) {
            $expired = true;
            $error = '消息已过期';
            // 删除过期消息
            $stmt = $db->prepare("DELETE FROM messages WHERE code = ?");
            $stmt->bindValue(1, $code, SQLITE3_TEXT);
            $stmt->execute();
        } elseif ($row['current_views'] >= $row['max_views']) {
            $maxViewsReached = true;
            $error = '消息访问次数已达上限';
            // 删除消息
            $stmt = $db->prepare("DELETE FROM messages WHERE code = ?");
            $stmt->bindValue(1, $code, SQLITE3_TEXT);
            $stmt->execute();
        } else {
            // 解密内容
            try {
                $content = decrypt($row['encrypted_content']);
                
                // 增加访问次数
                $newViews = $row['current_views'] + 1;
                $stmt = $db->prepare("UPDATE messages SET current_views = ? WHERE code = ?");
                $stmt->bindValue(1, $newViews, SQLITE3_INTEGER);
                $stmt->bindValue(2, $code, SQLITE3_TEXT);
                $stmt->execute();
                
                // 如果达到最大访问次数，删除消息
                if ($newViews >= $row['max_views']) {
                    $stmt = $db->prepare("DELETE FROM messages WHERE code = ?");
                    $stmt->bindValue(1, $code, SQLITE3_TEXT);
                    $stmt->execute();
                }

                // 供前端展示的动态信息
                $maxViewsInfo = (int)$row['max_views'];
                $currentViewsInfo = (int)$newViews;
                $expiresAtInfo = $row['expires_at'];
                $remainingViewsInfo = max(0, $maxViewsInfo - $currentViewsInfo);
            } catch (Exception $e) {
                $error = '解密失败';
            }
        }
    }
    
    $db->close();
}

// 清理过期消息（后台任务）
function cleanupExpiredMessages() {
    $db = initDatabase();
    $db->exec("DELETE FROM messages WHERE expires_at < datetime('now') OR current_views >= max_views");
    $db->close();
}

// 随机执行清理（10%概率）
if (rand(1, 10) === 1) {
    cleanupExpiredMessages();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>查看消息 · 阅后即焚 - 实用工具箱</title>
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
            --err-bg: #fef2f2;
            --err-text: #b91c1c;
            --err-border: #fecaca;
            --warn-bg: #fffbeb;
            --warn-text: #b45309;
            --warn-border: #fde68a;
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
            --err-bg: rgba(239, 68, 68, 0.15);
            --err-text: #fca5a5;
            --err-border: rgba(239, 68, 68, 0.35);
            --warn-bg: rgba(245, 158, 11, 0.15);
            --warn-text: #fde68a;
            --warn-border: rgba(245, 158, 11, 0.35);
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
        .topbar-right { display: flex; align-items: center; gap: 8px; }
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
        .page-head h1 { font-size: 22px; font-weight: 700; color: var(--text); line-height: 1.3; }
        .page-head p { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        .quick-link {
            font-size: 13px; font-weight: 600; color: var(--accent);
            padding: 6px 14px; border-radius: 99px; background: var(--accent-soft);
        }

        .card {
            background: var(--surface);
            border-radius: 16px;
            box-shadow: var(--shadow-sm);
            padding: 26px;
            border: 1px solid var(--border);
        }

        .message-content {
            background: var(--surface-soft);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 20px;
            white-space: pre-wrap;
            word-break: break-word;
            font-size: 15px;
            line-height: 1.7;
            min-height: 120px;
            color: var(--text);
            user-select: text;
        }

        .alert {
            padding: 14px 16px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13.5px;
            text-align: center;
        }
        .alert-error { background: var(--err-bg); color: var(--err-text); border: 1px solid var(--err-border); }
        .alert-warning { background: var(--warn-bg); color: var(--warn-text); border: 1px solid var(--warn-border); }

        .form-group { margin-bottom: 18px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 13.5px; }
        input[type="text"] {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface-soft);
            color: var(--text);
            font-size: 15px;
            font-family: Consolas, Monaco, monospace;
            letter-spacing: 1px;
            transition: all 0.2s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: var(--accent);
            background: var(--surface);
            box-shadow: 0 0 0 3px var(--accent-soft);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 40px;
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
        .btn:hover { background: var(--accent-hover); transform: translateY(-1px); }
        .btn-secondary {
            background: var(--surface-soft);
            color: var(--text-sec);
            border: 1px solid var(--border);
        }
        .btn-secondary:hover {
            color: var(--accent);
            border-color: var(--accent);
            background: var(--accent-soft);
        }

        .action-bar {
            margin-top: 18px;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        #qrcode {
            margin-top: 20px;
            display: none;
            justify-content: center;
        }
        #qrcode img, #qrcode canvas {
            padding: 10px;
            background: #ffffff;
            border: 1px solid var(--border);
            border-radius: 10px;
        }

        @media (max-width: 640px) {
            .topbar-inner { padding: 0 12px; }
            .top-btn { padding: 0 10px; font-size: 12px; height: 32px; }
            .top-btn.icon-btn { width: 32px; }
            .main { padding: 18px 12px 20px; }
            .card { padding: 20px 16px; }
            .action-bar { flex-direction: column; }
            .btn { width: 100%; }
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
            <h1>提取加密消息</h1>
            <p>输入提取码解密内容，达到查看次数后将自动销毁</p>
        </div>
        <a href="index.php" class="quick-link">← 创建新消息</a>
    </div>

    <div class="card">
        <?php if ($error): ?>
            <div class="alert alert-error">⚠️ <?php echo htmlspecialchars($error); ?></div>

            <div class="form-group">
                <label for="codeInput">请输入提取码</label>
                <input type="text" id="codeInput" placeholder="例如：wXyZ1234" value="<?php echo htmlspecialchars($code); ?>">
            </div>
            <div class="action-bar">
                <button type="button" class="btn" onclick="openWithCode()">查看消息</button>
                <a href="index.php" class="btn btn-secondary">返回创建</a>
            </div>

        <?php elseif ($content): ?>

            <?php if ($maxViewsReached || $expired): ?>
                <div class="alert alert-warning">⚠️ 此消息由于达到限制已被销毁</div>
            <?php else: ?>
                <?php if ($maxViewsInfo === 1): ?>
                    <div class="alert alert-warning">⚠️ 警告：这是本消息最后一次显示，关闭或刷新页面后将永久销毁，请及时复制保存。</div>
                <?php else: ?>
                    <div class="alert alert-warning">
                        ⚠️ 剩余查看次数：<strong><?php echo htmlspecialchars($remainingViewsInfo); ?></strong> 次 · 过期时间：<?php echo htmlspecialchars($expiresAtInfo); ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <div class="message-content"><?php echo htmlspecialchars($content); ?></div>

            <div class="action-bar">
                <button type="button" class="btn" id="copyBtn" onclick="copyContent(this)">复制内容</button>
                <button type="button" class="btn btn-secondary" onclick="generateQRCode()">生成二维码</button>
                <a href="index.php" class="btn btn-secondary">创建新消息</a>
            </div>

            <div id="qrcode"></div>

        <?php else: ?>
            <div class="form-group">
                <label for="codeInput">输入提取码</label>
                <input type="text" id="codeInput" placeholder="请输入 8 位或 4 位提取码">
            </div>
            <div class="action-bar">
                <button type="button" class="btn" onclick="openWithCode()">打开消息</button>
                <a href="index.php" class="btn btn-secondary">返回创建</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<footer class="site-copyright" style="width:100%;text-align:center;padding:12px 16px 16px;font-size:12px;line-height:1.5;color:inherit;opacity:0.65;flex-shrink:0;">© 2026 <a href="https://hik.win" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;">hik.win</a> · 版权所有</footer>

<script>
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

    function generateQRCode() {
        var currentUrl = window.location.href;
        var qrcodeDiv = document.getElementById('qrcode');
        if (qrcodeDiv.style.display === 'flex') {
            qrcodeDiv.style.display = 'none';
            qrcodeDiv.innerHTML = '';
        } else {
            qrcodeDiv.style.display = 'flex';
            new QRCode(qrcodeDiv, {
                text: currentUrl,
                width: 176,
                height: 176,
                colorDark: '#1e293b',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }
    }

    function openWithCode() {
        var input = document.getElementById('codeInput');
        var code = (input && input.value || '').trim();
        if (code) {
            window.location.href = 'view.php?code=' + encodeURIComponent(code);
        }
    }

    function copyContent(btn) {
        var content = document.querySelector('.message-content').innerText;
        function done() {
            if (!btn) return;
            var old = btn.innerText;
            btn.innerText = '已复制 ✓';
            setTimeout(function() { btn.innerText = old; }, 1800);
        }
        if (navigator.clipboard) {
            navigator.clipboard.writeText(content).then(done).catch(function() {
                var ta = document.createElement('textarea');
                ta.value = content; document.body.appendChild(ta); ta.select();
                document.execCommand('copy'); document.body.removeChild(ta); done();
            });
        } else {
            var ta = document.createElement('textarea');
            ta.value = content; document.body.appendChild(ta); ta.select();
            document.execCommand('copy'); document.body.removeChild(ta); done();
        }
    }

    var codeInputEl = document.getElementById('codeInput');
    if (codeInputEl) {
        codeInputEl.addEventListener('keyup', function(e) {
            if (e.key === 'Enter') openWithCode();
        });
    }
</script>
</body>
</html>
