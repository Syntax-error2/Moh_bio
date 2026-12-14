<?php
/**
 * Recalculate all personnel gross/deductions/net pay and run totals for a payroll run.
 */
include('session.php');

header('Content-Type: application/json');

try {
    $run_id = isset($_POST['run_id']) ? intval($_POST['run_id']) : 0;
    if ($run_id <= 0) {
        throw new Exception('Invalid payroll run ID');
    }

    $conn->beginTransaction();

    $detailsStmt = $conn->prepare("SELECT detail_id FROM pr_tbl_payroll_run_details WHERE run_id = ?");
    $detailsStmt->execute([$run_id]);
    $detailIds = $detailsStmt->fetchAll(PDO::FETCH_COLUMN);

    $incSumStmt = $conn->prepare("SELECT COALESCE(SUM(amount), 0) FROM pr_tbl_payroll_run_income WHERE detail_id = ?");
    $dedSumStmt = $conn->prepare("SELECT COALESCE(SUM(employee_amount), 0) AS emp, COALESCE(SUM(employer_amount), 0) AS er FROM pr_tbl_payroll_run_deductions WHERE detail_id = ?");
    $updDetail = $conn->prepare("
        UPDATE pr_tbl_payroll_run_details
        SET gross_pay = ?, total_deductions = ?, total_employer_share = ?, net_pay = ?, updated_at = NOW()
        WHERE detail_id = ? AND run_id = ?
    ");

    foreach ($detailIds as $did) {
        $incSumStmt->execute([$did]);
        $gross = (float)$incSumStmt->fetchColumn();

        $dedSumStmt->execute([$did]);
        $ded = $dedSumStmt->fetch(PDO::FETCH_ASSOC);
        $empDed = (float)($ded['emp'] ?? 0);
        $erShare = (float)($ded['er'] ?? 0);
        $net = $gross - $empDed;

        $updDetail->execute([$gross, $empDed, $erShare, $net, $did, $run_id]);
    }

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

    $conn->prepare("
        UPDATE pr_tbl_payroll_runs
        SET total_personnel = ?,
            total_gross = ?,
            total_deductions = ?,
            total_employer_share = ?,
            total_net_pay = ?,
            updated_at = NOW()
        WHERE run_id = ?
    ")->execute([
        (int)($totals['total_personnel'] ?? 0),
        (float)($totals['total_gross'] ?? 0),
        (float)($totals['total_deductions'] ?? 0),
        (float)($totals['total_employer_share'] ?? 0),
        (float)($totals['total_net_pay'] ?? 0),
        $run_id
    ]);

    $conn->commit();
    echo json_encode(['success' => true, 'recalculated' => count($detailIds)]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
