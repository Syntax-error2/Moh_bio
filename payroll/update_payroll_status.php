<?php
/**
 * Update Payroll Run workflow status (submit, approve, reject).
 */
include('session.php');

$run_id = isset($_REQUEST['run_id']) ? intval($_REQUEST['run_id']) : 0;
$action = trim((string)($_REQUEST['action'] ?? ''));
$reason = trim((string)($_REQUEST['reason'] ?? ''));

if ($run_id <= 0) {
    header('Location: list_payroll_history.php?error=' . urlencode('Invalid payroll run ID'));
    exit();
}

try {
    switch ($action) {
        case 'submit':
            $stmt = $conn->prepare("UPDATE pr_tbl_payroll_runs SET run_status = 'for_approval', updated_at = NOW() WHERE run_id = ?");
            $stmt->execute([$run_id]);
            $msg = 'Payroll run submitted for approval.';
            break;

        case 'approve':
            $stmt = $conn->prepare("UPDATE pr_tbl_payroll_runs SET run_status = 'approved', approved_by = ?, approved_at = NOW(), updated_at = NOW() WHERE run_id = ?");
            $stmt->execute([$session_id, $run_id]);
            $msg = 'Payroll run approved successfully.';
            break;

        case 'reject':
            $noteAppend = $reason !== '' ? ("\n[Rejected " . date('Y-m-d H:i') . "]: " . $reason) : '';
            $stmt = $conn->prepare("UPDATE pr_tbl_payroll_runs SET run_status = 'draft', notes = CONCAT(COALESCE(notes, ''), ?), updated_at = NOW() WHERE run_id = ?");
            $stmt->execute([$noteAppend, $run_id]);
            $msg = 'Payroll run returned to draft.';
            break;

        default:
            throw new Exception('Unsupported status action.');
    }

    header('Location: view_payroll_run.php?run_id=' . $run_id . '&success=' . urlencode($msg));
    exit();
} catch (Throwable $e) {
    header('Location: view_payroll_run.php?run_id=' . $run_id . '&error=' . urlencode($e->getMessage()));
    exit();
}
