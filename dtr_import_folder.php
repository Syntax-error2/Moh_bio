<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/admin_access.php';
requireHrisAdministrator($conn);
requireHrisAdminForm();
require_once __DIR__ . '/dtr_sync_lib.php';

$specificFile = $_POST['file'] ?? '';
if (!is_string($specificFile) || ($specificFile !== '' && !preg_match('/\A[A-Za-z0-9_.-]+\.dtr\z/i', $specificFile))) {
    http_response_code(400);
    exit('Select a valid DTR package.');
}

ensureDtrFoldersExist();

if (!empty($specificFile)) {
    $targetPath = DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . $specificFile;
    if (!file_exists($targetPath)) {
        $_SESSION['dtr_sync_flash'] = [
            'type' => 'danger',
            'title' => 'File Not Found',
            'message' => "The file '$specificFile' does not exist in the spare folder."
        ];
        header('Location: dtr_sync_manager.php');
        exit;
    }
    $filesToProcess = [$targetPath];
} else {
    // Process all pending .dtr files in dtr_exports/
    $filesToProcess = glob(DTR_EXPORTS_DIR . DIRECTORY_SEPARATOR . '*.dtr');
}

if (empty($filesToProcess)) {
    $_SESSION['dtr_sync_flash'] = [
        'type' => 'info',
        'title' => 'No Files to Import',
        'message' => 'No pending .dtr packages found in the spare folder (dtr_exports/).'
    ];
    header('Location: dtr_sync_manager.php');
    exit;
}

$totalBioInserted = 0;
$totalBioUpdated = 0;
$totalBioSkipped = 0;
$totalLogsInserted = 0;
$totalLogsSkipped = 0;
$processedCount = 0;
$allUnmatched = [];
$fileErrors = [];

// Pre-load maps once for maximum performance across multiple files
$maps = loadPersonnelResolutionMaps($conn);

try {
    foreach ($filesToProcess as $filePath) {
        $name = basename($filePath);
        try {
            $content = @file_get_contents($filePath);
            if ($content === false || $content === '') {
                throw new RuntimeException('The file is unreadable or empty.');
            }
            $res = processDtrImportPackage($conn, $content, $maps);
        } catch (Throwable $e) {
            $fileErrors[] = $name . ' — ' . $e->getMessage();
            continue;
        }

        $totalBioInserted += $res['bio_inserted'];
        $totalBioUpdated += $res['bio_updated'];
        $totalBioSkipped += $res['bio_skipped'];
        $totalLogsInserted += $res['logs_inserted'];
        $totalLogsSkipped += $res['logs_skipped'];
        if (!empty($res['unmatched'])) {
            $allUnmatched = array_merge($allUnmatched, $res['unmatched']);
        }

        // Move processed file into imported archive subfolder
        $destArchive = DTR_IMPORTED_DIR . DIRECTORY_SEPARATOR . date('Ymd_His') . '_' . $name;
        if (!@rename($filePath, $destArchive)) {
            $fileErrors[] = $name . ' — Imported successfully, but the file could not be moved to the archive.';
        }
        $processedCount++;
    }

    $_SESSION['dtr_sync_flash'] = [
        'type' => ($fileErrors || $allUnmatched) ? 'warning' : 'success',
        'title' => "Spare Folder Import ($processedCount file(s) processed)",
        'file_errors' => $fileErrors,
        'details' => [
            'file_name' => "$processedCount package(s) from spare folder",
            'exported_at' => date('Y-m-d H:i:s'),
            'source_host' => 'Spare Folder',
            'bio_inserted' => $totalBioInserted,
            'bio_updated' => $totalBioUpdated,
            'bio_skipped' => $totalBioSkipped,
            'logs_inserted' => $totalLogsInserted,
            'logs_skipped' => $totalLogsSkipped,
            'unmatched' => $allUnmatched
        ]
    ];

} catch (Exception $e) {
    $_SESSION['dtr_sync_flash'] = [
        'type' => 'danger',
        'title' => 'Import Error',
        'message' => 'Error importing from spare folder: ' . $e->getMessage()
    ];
}

header('Location: dtr_sync_manager.php');
exit;
