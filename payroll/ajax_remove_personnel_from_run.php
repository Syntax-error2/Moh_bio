<?php
/**
 * Remove a personnel row from a payroll run and recalculate run totals.
 */
include('session.php');

header('Content-Type: application/json');

try {
    $detail_id = isset($_POST['detail_id']) ? intval($_POST['detail_id']) : 0;
    $run_id = isset($_POST['run_id']) ? intval($_POST['run_id']) : 0;

    if ($detail_id <= 0 || $run_id <= 0) {
        throw new Exception('Invalid detail_id or run_id');
    }

    $conn->beginTransaction();

    $check = $conn->prepare("SELECT detail_id FROM pr_tbl_payroll_run_details WHERE detail_id = ? AND run_id = ?");
    $check->execute([$detail_id, $run_id]);
    if (!$check->fetch()) {
        throw new Exception('Payroll detail record not found in this run');
    }

    $conn->prepare("DELETE FROM pr_tbl_payroll_run_income WHERE detail_id = ? AND run_id = ?")->execute([$detail_id, $run_id]);
    $conn->prepare("DELETE FROM pr_tbl_payroll_run_deductions WHERE detail_id = ? AND run_id = ?")->execute([$detail_id, $run_id]);
    $conn->prepare("DELETE FROM pr_tbl_payroll_run_details WHERE detail_id = ? AND run_id = ?")->execute([$detail_id, $run_id]);

    $totalsStmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_personnel,
            COALESCE(SUM(gross_pay), 0) AS total_gross,
            COALESCE(SUM(total_deductions), 0) AS total_deductions,
            COALESCE(SUM(total_employer_share), 0) AS total_employer_share,
            COALESCE(SUM(net_pay), 0) AS total_net_pay
        FROM pr_tbl_payroll_run_details
        WHERE run_id = ?
    ");
    $totalsStmt->execute([$run_id]);
    $totals = $totalsStmt->fetch(PDO::FETCH_ASSOC);

    $updRun = $conn->prepare("
        UPDATE pr_tbl_payroll_runs
        SET total_personnel = ?,
            total_gross = ?,
            total_deductions = ?,
            total_employer_share = ?,
            total_net_pay = ?,
            updated_at = NOW()
        WHERE run_id = ?
    ");
    $updRun->execute([
        (int)($totals['total_personnel'] ?? 0),
        (float)($totals['total_gross'] ?? 0),
        (float)($totals['total_deductions'] ?? 0),
        (float)($totals['total_employer_share'] ?? 0),
        (float)($totals['total_net_pay'] ?? 0),
        $run_id
    ]);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Personnel removed from payroll run']);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
