<?php
/**
 * Update Payroll Profile Filter handler.
 */
include('session.php');

header('Content-Type: application/json');

try {
    $filter_id = isset($_POST['filter_id']) ? intval($_POST['filter_id']) : 0;
    $profile_id = isset($_POST['profile_id']) ? intval($_POST['profile_id']) : 0;
    $description = trim((string)($_POST['filter_description'] ?? ''));
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if ($filter_id <= 0) {
        throw new Exception('Invalid filter ID');
    }

    // Ensure optional columns exist if schema only has base filter columns
    $cols = $conn->query("SHOW COLUMNS FROM pr_tbl_payroll_profile_filters")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('filter_description', $cols, true)) {
        $conn->exec("ALTER TABLE pr_tbl_payroll_profile_filters ADD COLUMN filter_description VARCHAR(255) DEFAULT NULL");
    }
    if (!in_array('is_active', $cols, true)) {
        $conn->exec("ALTER TABLE pr_tbl_payroll_profile_filters ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
    }

    if ($profile_id > 0) {
        $stmt = $conn->prepare("UPDATE pr_tbl_payroll_profile_filters SET filter_description = ?, is_active = ? WHERE filter_id = ? AND profile_id = ?");
        $stmt->execute([$description, $is_active, $filter_id, $profile_id]);
    } else {
        $stmt = $conn->prepare("UPDATE pr_tbl_payroll_profile_filters SET filter_description = ?, is_active = ? WHERE filter_id = ?");
        $stmt->execute([$description, $is_active, $filter_id]);
    }

    echo json_encode(['success' => true, 'message' => 'Filter updated successfully']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
