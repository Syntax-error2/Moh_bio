<?php
/**
 * Save inline payment_status changes for a payroll run.
 */
include('session.php');

header('Content-Type: application/json');

try {
    $run_id = isset($_POST['run_id']) ? intval($_POST['run_id']) : 0;
    $changesRaw = $_POST['changes'] ?? '[]';
    $changes = is_string($changesRaw) ? json_decode($changesRaw, true) : $changesRaw;

    if ($run_id <= 0 || !is_array($changes)) {
        throw new Exception('Invalid request payload');
    }

    $allowed = ['pending', 'paid', 'on_hold', 'cancelled'];
    $conn->beginTransaction();

    $stmt = $conn->prepare("
        UPDATE pr_tbl_payroll_run_details
        SET payment_status = ?, updated_at = NOW()
        WHERE detail_id = ? AND run_id = ?
    ");

    $updated = 0;
    foreach ($changes as $c) {
        $detail_id = isset($c['detail_id']) ? intval($c['detail_id']) : 0;
        $status = trim((string)($c['payment_status'] ?? ''));
        if ($detail_id > 0 && in_array($status, $allowed, true)) {
            $stmt->execute([$status, $detail_id, $run_id]);
            $updated += $stmt->rowCount();
        }
    }

    $conn->prepare("UPDATE pr_tbl_payroll_runs SET updated_at = NOW() WHERE run_id = ?")->execute([$run_id]);
    $conn->commit();

    echo json_encode(['success' => true, 'updated' => $updated]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
