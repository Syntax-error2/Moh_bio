<?php
/**
 * MOB BIO - Dedicated DTR Auto-Export Script
 * Automatically packages unexported DTR records and saves them to the spare folder (dtr_exports/)
 * Can be run via:
 *   1. Web UI (clicking 'Auto-Export to Spare Folder' button in dtr_sync_manager.php)
 *   2. Windows Task Scheduler / CLI: `php.exe c:\xampp\htdocs\moh_bio\auto_export_dtr.php`
 *   3. Scheduled HTTP POST with the configured DTR_AUTO_EXPORT_TOKEN
 */

$isCli = PHP_SAPI === 'cli';
$isInteractive = false;
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/admin_access.php';

if (!$isCli) {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Use POST to request a DTR export.');
    }

    $token = $_POST['token'] ?? '';
    $configuredToken = getenv('DTR_AUTO_EXPORT_TOKEN');
    $hasValidToken = is_string($configuredToken) && $configuredToken !== ''
        && is_string($token) && hash_equals($configuredToken, $token);
    if (!$hasValidToken) {
        $account = requireHrisAdministrator($conn);
        requireHrisAdminForm();
        $isInteractive = true;
    }
}

require_once('dtr_sync_lib.php');

$limit = isset($_REQUEST['limit']) ? (int)$_REQUEST['limit'] : 0;

$filterType = $_REQUEST['filter_type'] ?? 'unexported';
$forceIncludeExported = !empty($_REQUEST['force_include_exported']);
$onlyUnexported = $forceIncludeExported ? false : (isset($_REQUEST['only_unexported']) ? !empty($_REQUEST['only_unexported']) : ($filterType === 'unexported'));

$options = [
    'filter_type' => $filterType,
    'only_unexported' => $onlyUnexported,
    'force_include_exported' => $forceIncludeExported,
    'username' => $account['username'] ?? 'auto_scheduler',
    'selected_month' => $_REQUEST['selected_month'] ?? date('m'),
    'selected_year' => $_REQUEST['selected_year'] ?? date('Y'),
    'date_from' => $_REQUEST['date_from'] ?? '',
    'date_to' => $_REQUEST['date_to'] ?? '',
    'limit' => $limit
];

try {
    $result = buildDtrExportPackage($conn, $options);

    if (!empty($result['is_empty'])) {
        $msg = 'No attendance records match the selected export filters.';
        if ($isInteractive) {
            $_SESSION['dtr_sync_flash'] = [
                'type' => 'info',
                'title' => 'Auto-Export Status',
                'message' => $msg
            ];
            header('Location: dtr_sync_manager.php');
            exit;
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'count' => 0,
                'message' => $msg
            ], JSON_PRETTY_PRINT);
            exit;
        }
    }

    $savedPath = $result['spare_path'];

    $successMsg = "Successfully exported " . ($result['bio_count'] + $result['logs_count']) . " attendance records (" . $result['bio_count'] . " bio sessions, " . $result['logs_count'] . " punches) to spare folder: " . $result['filename'];

    if ($isInteractive) {
        $_SESSION['dtr_sync_flash'] = [
            'type' => 'success',
            'title' => '⚡ Auto-Export to Spare Folder Successful!',
            'message' => $successMsg,
            'details' => [
                'file_name' => $result['filename'],
                'exported_at' => $result['exported_at'],
                'bio_count' => $result['bio_count'],
                'logs_count' => $result['logs_count']
            ]
        ];
        header('Location: dtr_sync_manager.php');
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => $successMsg,
            'filename' => $result['filename'],
            'filepath' => $savedPath,
            'bio_count' => $result['bio_count'],
            'logs_count' => $result['logs_count'],
            'exported_at' => $result['exported_at']
        ], JSON_PRETTY_PRINT);
        exit;
    }

} catch (Throwable $e) {
    $errMsg = "Auto-export failed: " . $e->getMessage();
    if ($isInteractive) {
        $_SESSION['dtr_sync_flash'] = [
            'type' => 'danger',
            'title' => 'Auto-Export Error',
            'message' => $errMsg
        ];
        header('Location: dtr_sync_manager.php');
        exit;
    } else {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $errMsg
        ], JSON_PRETTY_PRINT);
        exit($isCli ? 1 : 0);
    }
}
