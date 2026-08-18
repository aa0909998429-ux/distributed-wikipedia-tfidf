<?php
date_default_timezone_set('Asia/Taipei');
// Validate upload
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['urlfile'])) {
    header('Location: upload.php');
    exit;
}

$file = $_FILES['urlfile'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    die('Upload error: ' . $file['error']);
}
if ($file['size'] > 1024 * 1024) {
    die('Uploaded file is too large (maximum 1 MB).');
}

$content = file_get_contents($file['tmp_name']);
if ($content === false || trim($content) === '') {
    die('Uploaded file is empty or unreadable.');
}

// Accept only Wikipedia URLs because workers are designed for Wikipedia analysis.
$rawLines = array_filter(
    array_map('trim', explode("\n", str_replace("\r\n", "\n", $content))),
    fn($l) => $l !== ''
);
$lines = [];
foreach ($rawLines as $url) {
    $parts = parse_url($url);
    $host = strtolower($parts['host'] ?? '');
    if (($parts['scheme'] ?? '') !== 'https' ||
        !preg_match('/(^|\.)wikipedia\.org$/', $host)) {
        die('Only HTTPS Wikipedia URLs are allowed: ' . htmlspecialchars($url));
    }
    $lines[] = $url;
}
if (empty($lines)) {
    die('No valid Wikipedia URLs found in the uploaded file.');
}

// Milliseconds plus random suffix prevents same-second upload collisions.
$jobId = (string) round(microtime(true) * 1000) . random_int(100, 999);
$jobDir = '/share/' . $jobId;

// Create job directory
if (!mkdir($jobDir, 0777, true)) {
    die('Failed to create job directory: ' . $jobDir);
}
chmod($jobDir, 0777);

// Write input.txt into job directory
$inputPath = $jobDir . '/input.txt';
file_put_contents($inputPath, implode("\n", $lines) . "\n");
chmod($inputPath, 0666);

// Redirect to view page
header('Location: view.php?jobId=' . $jobId);
exit;
