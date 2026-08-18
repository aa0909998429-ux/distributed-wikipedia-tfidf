<?php
date_default_timezone_set('Asia/Taipei');
$jobId = isset($_GET['jobId']) ? preg_replace('/[^0-9]/', '', $_GET['jobId']) : '';
if ($jobId === '') {
    header('Location: upload.php');
    exit;
}

$jobDir    = '/share/' . $jobId;
$jobTimestamp = (int) floor(((int) substr($jobId, 0, 13)) / 1000);
$inputFile = $jobDir . '/input.txt';
$outputFile = $jobDir . '/output.txt';
$lockFile  = $jobDir . '/output.lock';

$isDone    = file_exists($outputFile);
$isLocked  = file_exists($lockFile);
$urls      = file_exists($inputFile) ? array_filter(array_map('trim', file($inputFile))) : [];

// Parse output if done
$results = [];
if ($isDone) {
    $raw = file_get_contents($outputFile);
    $data = json_decode($raw, true);
    if (is_array($data)) {
        $results = $data;
    }
}

// Status
$status = 'queuing';
if ($isDone)    $status = 'done';
elseif ($isLocked) $status = 'processing';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>任務 #<?= htmlspecialchars($jobId) ?> — 分析結果</title>
    <?php if (!$isDone): ?>
    <meta http-equiv="refresh" content="3">
    <?php endif; ?>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            padding: 30px 20px;
            color: #e0e0e0;
        }
        .header {
            max-width: 900px;
            margin: 0 auto 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .header h1 { font-size: 1.3rem; color: #e0e0e0; }
        .header h1 span { color: #64b5f6; }
        .back-btn {
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.15);
            color: #b0bec5;
            padding: 8px 16px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .back-btn:hover { background: rgba(255,255,255,0.15); color: #e0e0e0; }

        .card {
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 14px;
            max-width: 900px;
            margin: 0 auto 20px;
            padding: 28px 32px;
        }

        /* Status section */
        .status-bar {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 24px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .status-bar.queuing  { background: rgba(255,193,7,0.1);  border: 1px solid rgba(255,193,7,0.3); }
        .status-bar.processing { background: rgba(33,150,243,0.1); border: 1px solid rgba(33,150,243,0.3); }
        .status-bar.done     { background: rgba(76,175,80,0.1);  border: 1px solid rgba(76,175,80,0.3); }

        .status-icon { font-size: 1.8rem; }
        .status-text h2 { font-size: 1.1rem; font-weight: 700; }
        .status-text p  { font-size: 0.82rem; margin-top: 3px; color: #90a4ae; }
        .status-bar.queuing   .status-text h2 { color: #ffd54f; }
        .status-bar.processing .status-text h2 { color: #64b5f6; }
        .status-bar.done      .status-text h2 { color: #81c784; }

        .spin { display: inline-block; animation: spin 1s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* Meta info */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }
        .meta-item {
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            padding: 12px 16px;
        }
        .meta-item .label { font-size: 0.72rem; color: #546e7a; text-transform: uppercase; letter-spacing: 0.5px; }
        .meta-item .value { font-size: 1rem; font-weight: 700; color: #64b5f6; margin-top: 4px; }

        /* URL list */
        .url-list { margin-bottom: 0; }
        .url-list h3 { font-size: 0.85rem; color: #90a4ae; margin-bottom: 10px; text-transform: uppercase; letter-spacing: 0.5px; }
        .url-list ul { list-style: none; display: flex; flex-direction: column; gap: 6px; }
        .url-list li {
            background: rgba(255,255,255,0.03);
            border-radius: 6px;
            padding: 7px 12px;
            font-size: 0.82rem;
            color: #64b5f6;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            border: 1px solid rgba(255,255,255,0.06);
        }

        /* Results table */
        .results-section h2 {
            font-size: 1rem;
            color: #e0e0e0;
            margin-bottom: 16px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead tr {
            background: rgba(100,181,246,0.12);
        }
        th {
            padding: 11px 16px;
            text-align: left;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #90a4ae;
            font-weight: 600;
        }
        th:last-child { text-align: right; }
        td {
            padding: 12px 16px;
            font-size: 0.9rem;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            vertical-align: middle;
        }
        td:last-child { text-align: right; font-family: monospace; }
        tr:hover td { background: rgba(255,255,255,0.03); }

        .rank-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 26px; height: 26px;
            border-radius: 50%;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .rank-1 { background: #ffd700; color: #000; }
        .rank-2 { background: #c0c0c0; color: #000; }
        .rank-3 { background: #cd7f32; color: #fff; }
        .rank-other { background: rgba(255,255,255,0.1); color: #b0bec5; }

        .score-bar-wrap { display: flex; align-items: center; justify-content: flex-end; gap: 10px; }
        .score-bar {
            width: 80px; height: 6px;
            background: rgba(255,255,255,0.08);
            border-radius: 3px;
            overflow: hidden;
        }
        .score-bar-fill {
            height: 100%;
            border-radius: 3px;
            background: linear-gradient(90deg, #1565c0, #64b5f6);
        }

        .keyword-chip {
            display: inline-block;
            background: rgba(100,181,246,0.12);
            border: 1px solid rgba(100,181,246,0.25);
            border-radius: 20px;
            padding: 3px 12px;
            font-size: 0.88rem;
            color: #e0e0e0;
        }

        .refresh-note {
            text-align: center;
            font-size: 0.78rem;
            color: #546e7a;
            margin-top: 18px;
        }
    </style>
</head>
<body>

<div class="header">
    <h1>任務 <span>#<?= htmlspecialchars($jobId) ?></span> — 分析進度</h1>
    <a href="dashboard.php" class="back-btn">← 返回儀表板</a>
</div>

<!-- Status bar -->
<div class="card" style="padding:20px 28px;">
    <div class="status-bar <?= $status ?>">
        <div class="status-icon">
            <?php if ($status === 'queuing'): ?>⏳
            <?php elseif ($status === 'processing'): ?><span class="spin">⚙️</span>
            <?php else: ?>✅<?php endif; ?>
        </div>
        <div class="status-text">
            <?php if ($status === 'queuing'): ?>
                <h2>排隊等候中 (Queuing...)</h2>
                <p>任務已進入 /share 佇列，等待 Worker 領取</p>
            <?php elseif ($status === 'processing'): ?>
                <h2>Worker 處理中 (Processing...)</h2>
                <p>已被 Worker 鎖定，正在爬取與分析</p>
            <?php else: ?>
                <h2>分析完成！</h2>
                <p>TF-IDF 計算完畢，結果如下</p>
            <?php endif; ?>
        </div>
    </div>

    <div class="meta-grid">
        <div class="meta-item">
            <div class="label">Job ID</div>
            <div class="value"><?= htmlspecialchars($jobId) ?></div>
        </div>
        <div class="meta-item">
            <div class="label">提交時間</div>
            <div class="value" style="font-size:0.85rem;"><?= date('H:i:s', $jobTimestamp) ?></div>
        </div>
        <div class="meta-item">
            <div class="label">網址數量</div>
            <div class="value"><?= count($urls) ?> 筆</div>
        </div>
        <div class="meta-item">
            <div class="label">狀態</div>
            <div class="value" style="color:<?= $status==='done'?'#81c784':($status==='processing'?'#64b5f6':'#ffd54f') ?>">
                <?= strtoupper($status) ?>
            </div>
        </div>
    </div>

    <?php if (!empty($urls)): ?>
    <div class="url-list">
        <h3>待分析網址清單</h3>
        <ul>
            <?php foreach ($urls as $url): ?>
            <li title="<?= htmlspecialchars($url) ?>"><?= htmlspecialchars($url) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<!-- Results -->
<?php if ($isDone && !empty($results)): ?>
<div class="card results-section">
    <h2>Top 10 關鍵字 TF-IDF 分析結果</h2>
    <?php
    $maxScore = !empty($results) ? max(array_column($results, 'score')) : 1;
    ?>
    <table>
        <thead>
            <tr>
                <th style="width:50px">排名</th>
                <th>關鍵字</th>
                <th style="text-align:right">TF-IDF 分數</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($results as $i => $item):
                $rank = $i + 1;
                $rankClass = $rank <= 3 ? "rank-$rank" : "rank-other";
                $pct = $maxScore > 0 ? ($item['score'] / $maxScore * 100) : 0;
            ?>
            <tr>
                <td><span class="rank-badge <?= $rankClass ?>"><?= $rank ?></span></td>
                <td><span class="keyword-chip"><?= htmlspecialchars($item['keyword']) ?></span></td>
                <td>
                    <div class="score-bar-wrap">
                        <div class="score-bar">
                            <div class="score-bar-fill" style="width:<?= round($pct) ?>%"></div>
                        </div>
                        <?= number_format($item['score'], 6) ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php elseif ($isDone && empty($results)): ?>
<div class="card">
    <p style="color:#ef9a9a;text-align:center;">output.txt 格式異常，無法解析結果。</p>
</div>
<?php endif; ?>

<?php if (!$isDone): ?>
<p class="refresh-note">頁面每 3 秒自動重新整理 &bull; 請勿關閉此視窗</p>
<?php endif; ?>

</body>
</html>
