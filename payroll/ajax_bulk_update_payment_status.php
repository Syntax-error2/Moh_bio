<?php
/**
 * Bulk update payment_status for selected personnel in a payroll run.
 */
include('session.php');

header('Content-Type: application/json');

try {
    $run_id = isset($_POST['run_id']) ? intval($_POST['run_id']) : 0;
    $status = trim((string)($_POST['status'] ?? ''));
    $detail_ids = $_POST['detail_ids'] ?? [];

    $allowed = ['pending', 'paid', 'on_hold', 'cancelled'];
    if ($run_id <= 0 || !in_array($status, $allowed, true)) {
        throw new Exception('Invalid run ID or payment status');
    }
    if (!is_array($detail_ids) || count($detail_ids) === 0) {
        throw new Exception('No personnel selected');
    }

    $ids = array_values(array_filter(array_map('intval', $detail_ids), fn($v) => $v > 0));
    if (count($ids) === 0) {
        throw new Exception('No valid personnel IDs provided');
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([$status, $run_id], $ids);

    $stmt = $conn->prepare("
        UPDATE pr_tbl_payroll_run_details
        SET payment_status = ?, updated_at = NOW()
        WHERE run_id = ? AND detail_id IN ($placeholders)
    ");
    $stmt->execute($params);

    echo json_encode(['success' => true, 'updated' => $stmt->rowCount()]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
