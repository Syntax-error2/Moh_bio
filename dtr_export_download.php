<?php
require_once __DIR__ . '/dbcon.php';
require_once __DIR__ . '/admin_access.php';
$adminAccount = requireHrisAdministrator($conn);
requireHrisAdminForm();
require_once __DIR__ . '/dtr_sync_lib.php';

$options = $_POST;
$options['username'] = $adminAccount['username'];

try {
    $result = buildDtrExportPackage($conn, $options);

    if (!empty($result['is_empty'])) {
        $_SESSION['dtr_sync_flash'] = [
            'type' => 'warning',
            'title' => 'No Records Found',
            'message' => 'No attendance records found matching the selected export criteria.'
        ];
        header('Location: dtr_sync_manager.php');
        exit;
    }

    // Stream download directly to client's browser/USB
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $result['filename'] . '"');
    header('Content-Length: ' . strlen($result['json']));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Expires: 0');

    echo $result['json'];
    exit;

} catch (Exception $e) {
    $_SESSION['dtr_sync_flash'] = [
        'type' => 'danger',
        'title' => 'Export Error',
        'message' => 'Failed to export attendance records: ' . $e->getMessage()
    ];
    header('Location: dtr_sync_manager.php');
    exit;
}
