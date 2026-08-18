<?php
date_default_timezone_set('Asia/Taipei');
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

$jobId = isset($_GET['jobId']) ? preg_replace('/[^0-9]/', '', $_GET['jobId']) : '';

function jsonError(string $msg, int $code = 400): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'error' => $msg]);
    exit;
}

function jsonOk(): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true]);
    exit;
}

if ($jobId === '') {
    if ($isAjax) jsonError('Missing jobId');
    header('Location: dashboard.php');
    exit;
}

$jobDir     = '/share/' . $jobId;
$lockFile   = $jobDir . '/output.lock';
$outputFile = $jobDir . '/output.txt';

if (!is_dir($jobDir) || file_exists($lockFile) || file_exists($outputFile)) {
    if ($isAjax) jsonError('任務不存在或已不在排隊狀態（可能已被 Worker 接手）');
    header('Location: dashboard.php?err=not_queuing');
    exit;
}

function rrmdir(string $path): void {
    if (!is_dir($path)) { @unlink($path); return; }
    foreach (array_diff(scandir($path), ['.', '..']) as $item) {
        rrmdir($path . '/' . $item);
    }
    rmdir($path);
}

rrmdir($jobDir);

if ($isAjax) jsonOk();
header('Location: dashboard.php');
exit;
