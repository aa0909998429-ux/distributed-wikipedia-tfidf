<?php date_default_timezone_set('Asia/Taipei'); ?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>系統儀表板 — 分散式爬蟲分析系統</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 50%, #0f3460 100%);
            min-height: 100vh;
            color: #e0e0e0;
            padding: 24px 20px 48px;
        }
        a { text-decoration: none; }

        /* ── Header ── */
        .page-header {
            max-width: 1100px; margin: 0 auto 20px;
            display: flex; align-items: center;
            justify-content: space-between; flex-wrap: wrap; gap: 12px;
        }
        .page-header h1 { font-size: 1.4rem; font-weight: 700; }
        .page-header h1 span { color: #64b5f6; }
        .header-right { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        .live-badge {
            display: flex; align-items: center; gap: 6px;
            font-size: 0.75rem; color: #546e7a;
        }
        .dot-live {
            width: 8px; height: 8px; background: #4caf50;
            border-radius: 50%; animation: pulse 1.5s infinite;
        }
        @keyframes pulse  { 0%,100%{opacity:1} 50%{opacity:.35} }
        @keyframes spin   { to{transform:rotate(360deg)} }
        @keyframes fadeIn { from{opacity:0;transform:translateY(-6px)} to{opacity:1;transform:none} }

        .btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 8px 18px; border-radius: 8px; font-size: 0.85rem;
            font-weight: 600; cursor: pointer; transition: all .2s; border: none;
        }
        .btn-primary {
            background: linear-gradient(135deg,#1565c0,#0d47a1);
            color: #fff; box-shadow: 0 3px 10px rgba(21,101,192,.4);
        }
        .btn-primary:hover { box-shadow: 0 5px 16px rgba(21,101,192,.6); transform: translateY(-1px); }

        /* ── Summary ── */
        .summary-row {
            max-width: 1100px; margin: 0 auto 22px;
            display: flex; gap: 10px; flex-wrap: wrap; align-items: center;
        }
        .chip {
            padding: 5px 14px; border-radius: 20px;
            font-size: 0.78rem; font-weight: 600;
        }
        .chip-total   { background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15); color:#b0bec5; }
        .chip-queuing { background:rgba(255,193,7,.1);  border:1px solid rgba(255,193,7,.3);   color:#ffd54f; }
        .chip-running { background:rgba(33,150,243,.1); border:1px solid rgba(33,150,243,.3);  color:#64b5f6; }
        .chip-done    { background:rgba(76,175,80,.1);  border:1px solid rgba(76,175,80,.3);   color:#81c784; }
        .update-ts    { font-size:.72rem; color:#37474f; margin-left: auto; }

        /* ── Section title ── */
        .section-title {
            max-width: 1100px; margin: 0 auto 12px;
            font-size: .72rem; text-transform: uppercase;
            letter-spacing: 1px; color: #455a64; font-weight: 600;
            display: flex; align-items: center; gap: 8px;
        }
        .section-title::after { content:''; flex:1; height:1px; background:rgba(255,255,255,.06); }

        /* ── Worker cards ── */
        .workers-grid {
            max-width: 1100px; margin: 0 auto 28px;
            display: grid; grid-template-columns: repeat(3,1fr); gap: 16px;
        }
        @media(max-width:700px){ .workers-grid{ grid-template-columns:1fr; } }
        .worker-card {
            background: rgba(255,255,255,.05);
            border: 1px solid rgba(255,255,255,.1);
            border-radius: 14px; padding: 22px 24px;
            transition: border-color .3s;
        }
        .worker-card.is-offline { opacity: .55; }
        .wc-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
        .wc-name { font-size:1rem; font-weight:700; }
        .wc-badge {
            font-size:.7rem; padding:3px 10px; border-radius:12px; font-weight:600;
        }
        .wc-badge.online  { background:rgba(76,175,80,.15);  color:#81c784; border:1px solid rgba(76,175,80,.3); }
        .wc-badge.offline { background:rgba(120,120,120,.15); color:#78909c; border:1px solid rgba(120,120,120,.3); }
        .metric { margin-bottom:14px; }
        .metric:last-of-type { margin-bottom:0; }
        .m-head { display:flex; justify-content:space-between; margin-bottom:6px; }
        .m-label { font-size:.72rem; color:#78909c; text-transform:uppercase; letter-spacing:.5px; }
        .m-val   { font-size:.85rem; font-weight:700; transition:color .3s; }
        .bar-track { height:6px; background:rgba(255,255,255,.07); border-radius:3px; overflow:hidden; }
        .bar-fill  { height:100%; border-radius:3px; transition:width .6s ease, background .4s; }
        .bar-green  { background:linear-gradient(90deg,#1b5e20,#4caf50); }
        .bar-yellow { background:linear-gradient(90deg,#e65100,#ffc107); }
        .bar-red    { background:linear-gradient(90deg,#b71c1c,#f44336); }
        .wc-updated { font-size:.68rem; color:#37474f; margin-top:14px; }

        /* ── Jobs table ── */
        .table-wrap {
            max-width:1100px; margin:0 auto 28px;
            background:rgba(255,255,255,.035);
            border:1px solid rgba(255,255,255,.08);
            border-radius:14px; overflow:hidden;
        }
        table { width:100%; border-collapse:collapse; }
        thead tr { background:rgba(100,181,246,.09); }
        th {
            padding:12px 16px; text-align:left;
            font-size:.7rem; text-transform:uppercase;
            letter-spacing:.7px; color:#78909c; font-weight:600;
        }
        td {
            padding:13px 16px; font-size:.88rem;
            border-bottom:1px solid rgba(255,255,255,.04);
            vertical-align:middle; transition:background .4s;
        }
        tr:last-child td { border-bottom:none; }
        tr:hover td { background:rgba(255,255,255,.025); }

        .status-badge {
            display:inline-flex; align-items:center; gap:6px;
            padding:4px 12px; border-radius:20px; font-size:.78rem; font-weight:600;
        }
        .s-queuing { background:rgba(255,193,7,.1);  border:1px solid rgba(255,193,7,.3);   color:#ffd54f; }
        .s-running { background:rgba(33,150,243,.1); border:1px solid rgba(33,150,243,.3);  color:#64b5f6; }
        .s-done    { background:rgba(76,175,80,.1);  border:1px solid rgba(76,175,80,.3);   color:#81c784; }
        .spin-icon { display:inline-block; animation:spin 1.2s linear infinite; }

        .job-id  { font-family:monospace; color:#64b5f6; font-size:.85rem; }
        .ts-cell { color:#78909c; font-size:.82rem; }

        .action-btn {
            display:inline-flex; align-items:center; gap:5px;
            padding:5px 14px; border-radius:6px; font-size:.78rem;
            font-weight:600; cursor:pointer; transition:all .2s; border:none;
        }
        .act-view   { background:rgba(100,181,246,.12); border:1px solid rgba(100,181,246,.3); color:#64b5f6; }
        .act-view:hover { background:rgba(100,181,246,.22); }
        .act-cancel { background:rgba(244,67,54,.12); border:1px solid rgba(244,67,54,.35);   color:#ef5350; }
        .act-cancel:hover { background:rgba(244,67,54,.22); }
        .act-cancel:disabled { opacity:.5; cursor:not-allowed; }

        .empty-state { text-align:center; padding:56px 20px; color:#37474f; }
        .empty-state .icon { font-size:2.4rem; margin-bottom:10px; }

        /* ── Log terminal ── */
        .log-terminal {
            max-width:1100px; margin:0 auto 12px;
            background:#080c12; border:1px solid #1a2332;
            border-radius:12px; overflow:hidden;
        }
        .log-head {
            background:#0e1620;
            padding:10px 18px;
            display:flex; align-items:center; justify-content:space-between;
            border-bottom:1px solid #1a2332;
        }
        .log-head-left { display:flex; align-items:center; gap:10px; }
        .log-dots span {
            display:inline-block; width:10px; height:10px;
            border-radius:50%; margin-right:4px;
        }
        .log-dots .d-r { background:#ff5f57; }
        .log-dots .d-y { background:#febc2e; }
        .log-dots .d-g { background:#28c840; }
        .log-title { font-family:'Courier New',monospace; font-size:.78rem; color:#546e7a; }
        .log-count { font-size:.72rem; color:#263238; font-family:monospace; }
        .log-body {
            padding:14px 18px; max-height:280px; overflow-y:auto;
            display:flex; flex-direction:column; gap:2px;
            font-family:'Courier New',Courier,monospace;
        }
        .log-body::-webkit-scrollbar { width:4px; }
        .log-body::-webkit-scrollbar-thumb { background:#1a2332; border-radius:2px; }
        .log-line { font-size:.76rem; line-height:1.5; word-break:break-all; animation:fadeIn .25s ease; }
        .log-info     { color:#546e7a; }
        .log-done     { color:#4caf50; }
        .log-watchdog { color:#ff9800; font-weight:600; }
        .log-error    { color:#f44336; }
        .log-empty    { color:#1e2d3a; font-style:italic; font-size:.75rem; }
    </style>
</head>
<body>

<!-- ── Header ── -->
<div class="page-header">
    <h1>系統儀表板 <span>/ Dashboard</span></h1>
    <div class="header-right">
        <span class="live-badge"><span class="dot-live"></span> AJAX 即時更新 (2s)</span>
        <a href="upload.php" class="btn btn-primary">+ 提交新任務</a>
    </div>
</div>

<!-- ── Summary ── -->
<div class="summary-row">
    <span id="cnt-total"   class="chip chip-total">全部 — 筆</span>
    <span id="cnt-queuing" class="chip chip-queuing">排隊中 —</span>
    <span id="cnt-running" class="chip chip-running">執行中 —</span>
    <span id="cnt-done"    class="chip chip-done">已完成 —</span>
    <span class="update-ts">最後更新：<span id="last-update">—</span></span>
</div>

<!-- ── Worker cards ── -->
<div class="section-title">Worker 硬體資源監控</div>
<div class="workers-grid">
    <?php for ($i = 1; $i <= 3; $i++): ?>
    <div class="worker-card is-offline" id="wc-<?= $i ?>">
        <div class="wc-head">
            <span class="wc-name">Worker <?= $i ?></span>
            <span class="wc-badge offline">讀取中</span>
        </div>
        <div class="metric">
            <div class="m-head">
                <span class="m-label">CPU</span>
                <span class="m-val cpu-val" style="color:#546e7a">—</span>
            </div>
            <div class="bar-track"><div class="bar-fill bar-green cpu-bar" style="width:0%"></div></div>
        </div>
        <div class="metric">
            <div class="m-head">
                <span class="m-label">記憶體</span>
                <span class="m-val mem-val" style="color:#546e7a">—</span>
            </div>
            <div class="bar-track"><div class="bar-fill bar-green mem-bar" style="width:0%"></div></div>
        </div>
        <div class="wc-updated">最後更新：—</div>
    </div>
    <?php endfor; ?>
</div>

<!-- ── Jobs table ── -->
<div class="section-title">任務列表</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Job ID</th>
                <th>提交時間</th>
                <th>URL 數量</th>
                <th>狀態</th>
                <th>負責 Worker</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody id="jobs-tbody">
            <tr id="empty-state">
                <td colspan="6">
                    <div class="empty-state">
                        <div class="icon">📭</div>
                        <p>目前沒有任何任務，點擊「提交新任務」開始分析。</p>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<!-- ── System Event Log ── -->
<div class="section-title">系統事件日誌 (Watchdog / Self-Healing Log)</div>
<div class="log-terminal">
    <div class="log-head">
        <div class="log-head-left">
            <div class="log-dots">
                <span class="d-r"></span><span class="d-y"></span><span class="d-g"></span>
            </div>
            <span class="log-title">system.log — 即時事件串流</span>
        </div>
        <span class="log-count" id="log-count">0 events</span>
    </div>
    <div class="log-body" id="log-container">
        <div class="log-empty">等待系統事件… Worker 啟動後將在此顯示日誌。</div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const POLL_MS    = 2000;
    const deletingSet = new Set();
    let   prevLogLen  = -1;

    /* ─── Polling ─────────────────────────────────────────────── */
    async function poll() {
        try {
            const r = await fetch('api.php?_=' + Date.now(), { cache: 'no-store' });
            if (!r.ok) throw new Error('HTTP ' + r.status);
            const d = await r.json();
            renderSummary(d.jobs);
            renderWorkers(d.sysinfos);
            renderJobs(d.jobs);
            renderLog(d.logs);
            document.getElementById('last-update').textContent =
                new Date().toLocaleTimeString('zh-TW');
        } catch (e) {
            console.warn('[dashboard] poll error:', e);
        }
    }

    /* ─── Summary ─────────────────────────────────────────────── */
    function renderSummary(jobs) {
        const c = { queuing: 0, running: 0, done: 0 };
        jobs.forEach(j => c[j.status]++);
        setText('cnt-total',   `全部 ${jobs.length} 筆`);
        setText('cnt-queuing', `排隊中 ${c.queuing}`);
        setText('cnt-running', `執行中 ${c.running}`);
        setText('cnt-done',    `已完成 ${c.done}`);
    }

    /* ─── Worker cards ─────────────────────────────────────────── */
    function renderWorkers(infos) {
        for (let i = 1; i <= 3; i++) {
            const si   = infos[i];
            const card = document.getElementById('wc-' + i);
            if (!card) continue;
            const online = si && !si.offline;

            card.classList.toggle('is-offline', !online);

            const badge = card.querySelector('.wc-badge');
            badge.textContent = online ? '運行中' : '離線';
            badge.className   = 'wc-badge ' + (online ? 'online' : 'offline');

            const cpu = online ? si.cpu_pct : 0;
            const mem = online ? si.mem_pct : 0;

            const cpuVal = card.querySelector('.cpu-val');
            const memVal = card.querySelector('.mem-val');
            cpuVal.textContent = online ? cpu + '%' : '—';
            memVal.textContent = online ? mem + '%' : '—';
            cpuVal.style.color = online ? gauge(cpu) : '#546e7a';
            memVal.style.color = online ? gauge(mem) : '#546e7a';

            setBar(card, '.cpu-bar', cpu);
            setBar(card, '.mem-bar', mem);

            const ts = (si && si.timestamp)
                ? new Date(si.timestamp * 1000).toLocaleTimeString('zh-TW')
                : '—';
            card.querySelector('.wc-updated').textContent = '最後更新：' + ts;
        }
    }

    function gauge(v) { return v >= 80 ? '#f44336' : v >= 60 ? '#ffc107' : '#4caf50'; }
    function barCls(v) { return v >= 80 ? 'bar-red' : v >= 60 ? 'bar-yellow' : 'bar-green'; }
    function setBar(card, sel, pct) {
        const el = card.querySelector(sel);
        if (!el) return;
        el.style.width = Math.max(0, Math.min(pct, 100)) + '%';
        el.className   = 'bar-fill ' + barCls(pct);
    }

    /* ─── Job table ────────────────────────────────────────────── */
    function renderJobs(jobs) {
        const tbody    = document.getElementById('jobs-tbody');
        const emptyRow = document.getElementById('empty-state');

        if (jobs.length === 0) {
            tbody.querySelectorAll('tr[data-jobid]').forEach(r => r.remove());
            if (emptyRow) emptyRow.style.display = '';
            return;
        }
        if (emptyRow) emptyRow.style.display = 'none';

        const currentIds = new Set(jobs.map(j => j.jobId));

        // Remove rows that no longer exist (e.g. deleted)
        tbody.querySelectorAll('tr[data-jobid]').forEach(row => {
            if (!currentIds.has(row.dataset.jobid) && !deletingSet.has(row.dataset.jobid)) {
                fadeRemove(row);
            }
        });

        // Update or insert
        jobs.forEach(job => {
            let row = tbody.querySelector(`tr[data-jobid="${job.jobId}"]`);
            if (row) {
                const changed =
                    row.dataset.status !== job.status ||
                    row.dataset.worker !== String(job.workerId ?? '');
                if (changed) {
                    row.dataset.status = job.status;
                    row.dataset.worker = job.workerId ?? '';
                    row.querySelector('.cell-status').innerHTML = statusHtml(job);
                    row.querySelector('.cell-worker').innerHTML = workerHtml(job);
                    row.querySelector('.cell-action').innerHTML = actionHtml(job);
                    flashRow(row);
                }
            } else {
                row = makeRow(job);
                const rows    = Array.from(tbody.querySelectorAll('tr[data-jobid]'));
                const before  = rows.find(r => r.dataset.jobid < job.jobId);
                tbody.insertBefore(row, before || emptyRow || null);
                requestAnimationFrame(() => { row.style.opacity = '1'; });
            }
        });
    }

    function makeRow(job) {
        const tr = document.createElement('tr');
        tr.dataset.jobid  = job.jobId;
        tr.dataset.status = job.status;
        tr.dataset.worker = job.workerId ?? '';
        tr.style.opacity  = '0';
        tr.style.transition = 'opacity .3s';
        const ts = new Date(parseInt(String(job.jobId).slice(0, 13), 10)).toLocaleString('zh-TW');
        tr.innerHTML = `
            <td><span class="job-id">#${esc(job.jobId)}</span></td>
            <td><span class="ts-cell">${ts}</span></td>
            <td>${job.urlCount} 筆</td>
            <td class="cell-status">${statusHtml(job)}</td>
            <td class="cell-worker">${workerHtml(job)}</td>
            <td class="cell-action">${actionHtml(job)}</td>`;
        return tr;
    }

    function statusHtml(j) {
        if (j.status === 'done')
            return '<span class="status-badge s-done">✅ 執行完成</span>';
        if (j.status === 'running')
            return '<span class="status-badge s-running"><span class="spin-icon">⚙️</span> 執行中</span>';
        return '<span class="status-badge s-queuing">⏳ 排隊中</span>';
    }

    function workerHtml(j) {
        const id = j.workerId !== null && j.workerId !== undefined && j.workerId !== ''
            ? j.workerId : null;
        return id
            ? `<span style="color:#64b5f6;font-size:.85rem">Worker_${esc(String(id))}</span>`
            : '<span style="color:#263238">—</span>';
    }

    function actionHtml(j) {
        if (j.status === 'done')
            return `<a href="view.php?jobId=${esc(j.jobId)}" class="action-btn act-view">查看結果</a>`;
        if (j.status === 'queuing')
            return `<button class="action-btn act-cancel btn-cancel" data-jobid="${esc(j.jobId)}">取消任務</button>`;
        return '<span style="color:#263238;font-size:.8rem">處理中…</span>';
    }

    // Event delegation for cancel buttons
    document.getElementById('jobs-tbody').addEventListener('click', async function (e) {
        const btn = e.target.closest('.btn-cancel');
        if (!btn || btn.disabled) return;
        const jobId = btn.dataset.jobid;
        if (!confirm(`確定要取消任務 #${jobId} 嗎？\n此操作無法復原。`)) return;

        btn.disabled    = true;
        btn.textContent = '取消中…';

        try {
            const r = await fetch(`delete.php?jobId=${jobId}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await r.json();
            if (data.success) {
                deletingSet.add(jobId);
                const row = document.querySelector(`tr[data-jobid="${jobId}"]`);
                if (row) {
                    row.style.transition = 'opacity .4s, transform .4s';
                    row.style.opacity    = '0';
                    row.style.transform  = 'translateX(-28px)';
                    setTimeout(() => { row.remove(); deletingSet.delete(jobId); }, 420);
                }
            } else {
                alert('取消失敗：' + (data.error || '任務可能已被 Worker 接手'));
                btn.disabled    = false;
                btn.textContent = '取消任務';
            }
        } catch {
            alert('請求失敗，請稍後再試');
            btn.disabled    = false;
            btn.textContent = '取消任務';
        }
    });

    /* ─── System log ───────────────────────────────────────────── */
    function renderLog(lines) {
        if (lines.length === prevLogLen) return;
        prevLogLen = lines.length;

        const container = document.getElementById('log-container');
        const countEl   = document.getElementById('log-count');
        if (countEl) countEl.textContent = lines.length + ' events';

        if (!lines.length) {
            container.innerHTML = '<div class="log-empty">等待系統事件… Worker 啟動後將在此顯示日誌。</div>';
            return;
        }

        // Newest first — last 60 lines
        const display = lines.slice(-60).reverse();
        container.innerHTML = display.map(line => {
            let cls = 'log-line log-info';
            if      (line.includes('[WATCHDOG]')) cls = 'log-line log-watchdog';
            else if (line.includes('[DONE]'))     cls = 'log-line log-done';
            else if (line.includes('[ERROR]'))    cls = 'log-line log-error';
            return `<div class="${cls}">${esc(line)}</div>`;
        }).join('');
    }

    /* ─── Helpers ──────────────────────────────────────────────── */
    function setText(id, text) {
        const el = document.getElementById(id);
        if (el) el.textContent = text;
    }
    function flashRow(row) {
        row.style.transition = 'background .6s';
        row.style.background = 'rgba(100,181,246,.09)';
        setTimeout(() => { row.style.background = ''; }, 700);
    }
    function fadeRemove(el) {
        el.style.transition = 'opacity .3s';
        el.style.opacity    = '0';
        setTimeout(() => el.remove(), 310);
    }
    function esc(s) {
        return String(s)
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // Kick off immediately, then every 2 s
    poll();
    setInterval(poll, POLL_MS);
})();
</script>
</body>
</html>
