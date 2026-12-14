<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/admin_access.php';
requireHrisAdministrator($conn);
require_once __DIR__ . '/dtr_sync_lib.php';

$file = $_GET['file'] ?? '';
if (!is_string($file) || !preg_match('/\A[A-Za-z0-9_.-]+\.dtr\z/i', $file)) {
    http_response_code(400);
    exit('Select a valid DTR package.');
}

$targetPath = realpath(DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . $file);
if ($targetPath === false || dirname($targetPath) !== realpath(DTR_EXPORTS_DIR) || !is_file($targetPath)) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . $file . '"');
header('Content-Length: ' . filesize($targetPath));
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

readfile($targetPath);
exit;
