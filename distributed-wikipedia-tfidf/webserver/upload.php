<?php date_default_timezone_set('Asia/Taipei'); ?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>維基百科分散式爬蟲分析系統</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .container {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            backdrop-filter: blur(10px);
            border-radius: 16px;
            padding: 48px;
            width: 100%;
            max-width: 580px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.5);
        }
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .logo h1 {
            color: #e0e0e0;
            font-size: 1.6rem;
            font-weight: 700;
            line-height: 1.3;
        }
        .logo p {
            color: #64b5f6;
            font-size: 0.85rem;
            margin-top: 6px;
            letter-spacing: 0.5px;
        }
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(100,181,246,0.15);
            border: 1px solid rgba(100,181,246,0.3);
            border-radius: 20px;
            padding: 4px 12px;
            font-size: 0.75rem;
            color: #64b5f6;
            margin-bottom: 24px;
        }
        .dot { width: 8px; height: 8px; background: #4caf50; border-radius: 50%; animation: pulse 1.5s infinite; }
        @keyframes pulse { 0%,100%{opacity:1;} 50%{opacity:0.4;} }
        .form-group { margin-bottom: 24px; }
        label {
            display: block;
            color: #b0bec5;
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 10px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .file-drop {
            border: 2px dashed rgba(100,181,246,0.4);
            border-radius: 10px;
            padding: 32px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            background: rgba(255,255,255,0.02);
        }
        .file-drop:hover, .file-drop.dragover {
            border-color: #64b5f6;
            background: rgba(100,181,246,0.08);
        }
        .file-drop input[type="file"] {
            position: absolute; inset: 0; width: 100%; height: 100%;
            opacity: 0; cursor: pointer;
        }
        .file-icon { font-size: 2.5rem; margin-bottom: 10px; }
        .file-drop p { color: #78909c; font-size: 0.9rem; }
        .file-drop strong { color: #64b5f6; }
        .file-name {
            margin-top: 10px;
            color: #81c784;
            font-size: 0.85rem;
            font-weight: 600;
            display: none;
        }
        .hint {
            background: rgba(255,193,7,0.08);
            border-left: 3px solid #ffc107;
            border-radius: 0 8px 8px 0;
            padding: 12px 16px;
            margin-top: 12px;
            color: #ffe082;
            font-size: 0.82rem;
            line-height: 1.6;
        }
        .hint code {
            background: rgba(255,255,255,0.1);
            padding: 1px 6px;
            border-radius: 4px;
            font-family: monospace;
        }
        .submit-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #1565c0, #0d47a1);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(21,101,192,0.4);
        }
        .submit-btn:hover {
            background: linear-gradient(135deg, #1976d2, #1565c0);
            box-shadow: 0 6px 20px rgba(21,101,192,0.6);
            transform: translateY(-1px);
        }
        .submit-btn:active { transform: translateY(0); }
        .workers {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-top: 28px;
        }
        .worker-node {
            text-align: center;
            color: #546e7a;
            font-size: 0.75rem;
        }
        .worker-node .node-dot {
            width: 10px; height: 10px;
            background: #4caf50;
            border-radius: 50%;
            margin: 0 auto 4px;
            animation: pulse 1.5s infinite;
        }
        .worker-node:nth-child(2) .node-dot { animation-delay: 0.5s; }
        .worker-node:nth-child(3) .node-dot { animation-delay: 1s; }
    </style>
</head>
<body>
<div class="container">
    <div class="logo">
        <h1>維基百科分散式爬蟲<br>文本特徵分析系統</h1>
        <p>Distributed Wikipedia Crawler & TF-IDF Analysis</p>
    </div>

    <div style="text-align:center;">
        <div class="badge">
            <span class="dot"></span>
            3 Workers 待命中 &bull; 共享資料夾佇列機制
        </div>
        <a href="dashboard.php" style="display:inline-block;margin-top:8px;font-size:0.8rem;color:#64b5f6;text-decoration:none;opacity:0.8;">
            ← 查看全部任務儀表板
        </a>
    </div>

    <form action="exe.php" method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>上傳維基百科網址清單</label>
            <div class="file-drop" id="fileDrop">
                <input type="file" name="urlfile" id="fileInput" accept=".txt" required>
                <div class="file-icon">📄</div>
                <p><strong>點擊選取</strong>或拖曳 .txt 檔案至此</p>
                <p style="font-size:0.75rem;color:#546e7a;margin-top:4px;">僅支援 .txt 純文字格式</p>
                <div class="file-name" id="fileName"></div>
            </div>
            <div class="hint">
                <strong>檔案格式範例：</strong>每行一個維基百科網址<br>
                <code>https://zh.wikipedia.org/wiki/人工智慧</code><br>
                <code>https://zh.wikipedia.org/wiki/機器學習</code><br>
                <code>https://en.wikipedia.org/wiki/Python_(programming_language)</code>
            </div>
        </div>

        <button type="submit" class="submit-btn">送出分析任務</button>
    </form>

    <div class="workers">
        <div class="worker-node"><div class="node-dot"></div>Worker 1</div>
        <div class="worker-node"><div class="node-dot"></div>Worker 2</div>
        <div class="worker-node"><div class="node-dot"></div>Worker 3</div>
    </div>
</div>

<script>
    const input = document.getElementById('fileInput');
    const fileName = document.getElementById('fileName');
    const drop = document.getElementById('fileDrop');

    input.addEventListener('change', () => {
        if (input.files.length > 0) {
            fileName.textContent = '已選取：' + input.files[0].name;
            fileName.style.display = 'block';
        }
    });
    drop.addEventListener('dragover', e => { e.preventDefault(); drop.classList.add('dragover'); });
    drop.addEventListener('dragleave', () => drop.classList.remove('dragover'));
    drop.addEventListener('drop', e => {
        e.preventDefault();
        drop.classList.remove('dragover');
        if (e.dataTransfer.files.length > 0) {
            input.files = e.dataTransfer.files;
            fileName.textContent = '已選取：' + e.dataTransfer.files[0].name;
            fileName.style.display = 'block';
        }
    });
</script>
</body>
</html>
