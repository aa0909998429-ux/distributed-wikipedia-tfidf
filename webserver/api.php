<?php
date_default_timezone_set('Asia/Taipei');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache');

$shareDir = '/share';
$jobs     = [];

// ─── Scan job directories ────────────────────────────────────────────────────
if (is_dir($shareDir)) {
    foreach (scandir($shareDir) as $entry) {
        if (!ctype_digit($entry)) continue;
        $dir = $shareDir . '/' . $entry;
        if (!is_dir($dir) || !file_exists($dir . '/input.txt')) continue;

        $hasLock   = file_exists($dir . '/output.lock');
        $hasOutput = file_exists($dir . '/output.txt');
        $hasMeta   = file_exists($dir . '/meta.json');

        $status   = 'queuing';
        $workerId = null;

        if ($hasOutput) {
            $status = 'done';
            // Prefer meta.json for authoritative completed-by info
            if ($hasMeta) {
                $m = json_decode(@file_get_contents($dir . '/meta.json'), true);
                $workerId = $m['worker_id'] ?? null;
            }
            // Fallback: parse lock file if meta.json absent
            if ($workerId === null && $hasLock) {
                $lc = @file_get_contents($dir . '/output.lock');
                if ($lc && preg_match('/^worker=(.+)$/m', $lc, $match)) {
                    $workerId = trim($match[1]);
                }
            }
        } elseif ($hasLock) {
            $status = 'running';
            $lc = @file_get_contents($dir . '/output.lock');
            if ($lc && preg_match('/^worker=(.+)$/m', $lc, $match)) {
                $workerId = trim($match[1]);
            }
        }

        $lines = @file($dir . '/input.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $jobs[] = [
            'jobId'    => $entry,
            'status'   => $status,
            'workerId' => $workerId,
            'urlCount' => $lines ? count($lines) : 0,
        ];
    }
}
usort($jobs, fn($a, $b) => strcmp($b['jobId'], $a['jobId']));

// ─── Worker sysinfo ──────────────────────────────────────────────────────────
$sysinfos = [];
for ($i = 1; $i <= 3; $i++) {
    $path = $shareDir . '/worker' . $i . '_sysinfo.json';
    if (!file_exists($path)) { $sysinfos[$i] = null; continue; }
    $data = json_decode(file_get_contents($path), true);
    if ($data && isset($data['timestamp']) && (time() - $data['timestamp']) > 15) {
        $data['offline'] = true;
    }
    $sysinfos[$i] = $data ?: null;
}

// ─── System event log (last 120 lines) ───────────────────────────────────────
$logPath = $shareDir . '/system.log';
$logs    = [];
if (file_exists($logPath)) {
    $all  = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = array_values(array_slice($all ?: [], -120));
}

echo json_encode([
    'jobs'     => $jobs,
    'sysinfos' => $sysinfos,
    'logs'     => $logs,
    'ts'       => time(),
], JSON_UNESCAPED_UNICODE);
