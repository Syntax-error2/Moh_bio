<?php
/**
 * Export Payroll Run details to Excel-compatible CSV.
 */
include('session.php');

$run_id = isset($_GET['run_id']) ? intval($_GET['run_id']) : 0;
if ($run_id <= 0) {
    die('Invalid payroll run ID.');
}

$runStmt = $conn->prepare("SELECT * FROM pr_tbl_payroll_runs WHERE run_id = ?");
$runStmt->execute([$run_id]);
$run = $runStmt->fetch(PDO::FETCH_ASSOC);

if (!$run) {
    die('Payroll run not found.');
}

$detailsStmt = $conn->prepare("
    SELECT prd.*,
           p.personnel_id_code, p.lname, p.fname, p.mname, p.suffix,
           d.dept_office_name,
           des.des_name
    FROM pr_tbl_payroll_run_details prd
    LEFT JOIN personnels p ON prd.personnel_id = p.personnel_id
    LEFT JOIN dept_offices d ON p.do_id = d.do_id
    LEFT JOIN designation des ON p.des_id = des.des_id
    WHERE prd.run_id = ?
    ORDER BY p.lname ASC, p.fname ASC
");
$detailsStmt->execute([$run_id]);
$rows = $detailsStmt->fetchAll(PDO::FETCH_ASSOC);

$safeName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', (string)($run['run_name'] ?? ('payroll_run_' . $run_id)));
$filename = $safeName . '_' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
// UTF-8 BOM for Excel
fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($out, ['Payroll Run', $run['run_name'] ?? '', 'Period', ($run['pay_period_start'] ?? '') . ' to ' . ($run['pay_period_end'] ?? ''), 'Status', $run['run_status'] ?? '']);
fputcsv($out, []);
fputcsv($out, ['ID Code', 'Full Name', 'Department / Office', 'Designation', 'Gross Pay', 'Total Deductions', 'Employer Share', 'Net Pay', 'Payment Status']);

foreach ($rows as $r) {
    $fullName = trim(($r['lname'] ?? '') . ', ' . ($r['fname'] ?? '') . ' ' . ($r['mname'] ?? ''));
    if (!empty($r['suffix']) && $r['suffix'] !== '-') {
        $fullName .= ' ' . $r['suffix'];
    }
    fputcsv($out, [
        $r['personnel_id_code'] ?? '',
        $fullName,
        $r['dept_office_name'] ?? '',
        $r['des_name'] ?? '',
        number_format((float)($r['gross_pay'] ?? 0), 2, '.', ''),
        number_format((float)($r['total_deductions'] ?? 0), 2, '.', ''),
        number_format((float)($r['total_employer_share'] ?? 0), 2, '.', ''),
        number_format((float)($r['net_pay'] ?? 0), 2, '.', ''),
        $r['payment_status'] ?? ''
    ]);
}

fclose($out);
exit();
