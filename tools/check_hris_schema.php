<?php
// Only load the connection. dbcon.php performs unrelated schema updates.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if ($argc > 2 || !in_array($argv[1] ?? '--check', ['--check', '--apply'], true)) {
    fwrite(STDERR, "Usage: php tools/check_hris_schema.php [--check|--apply]\n");
    exit(1);
}
// Run from the project root, including when checking a release before a Git merge.
$root = getcwd();
if (!is_file($root . '/ess/connection.php')) {
    fwrite(STDERR, "Run from the moh_bio project root.\n");
    exit(1);
}
require $root . '/ess/connection.php';
if ($conn->query('SELECT DATABASE()')->fetchColumn() !== 'moh_bio') {
    throw new RuntimeException('Unexpected database. No changes made.');
}

// The base columns identify the supported schema. Never guess missing keys or rewrite data.
$required = [
    'personnels' => 'personnel_id RFTag_id biometric_id lname fname mname do_id des_id empStat_id shift_id vl_balance sl_balance monthly_salary',
    'ess_accounts' => 'personnel_id username password_hash token_hash expires suspended version reviewer email activated',
    'ess_attempts' => 'bucket attempts started',
    'ess_events' => 'id request_id actor target action note created',
    'ess_files' => 'id owner request_id title mime content created withdrawn',
    'ess_notices' => 'id recipient request_id message seen created',
    'ess_requests' => 'id owner department kind details route state revision created updated receipt hours',
    'ess_routes' => 'kind endorse validate_hr approver',
    'shifts' => 'shift_id do_id shift_name type',
    'time_schedules' => 'schedule_id day do_id shift_id type am_IN am_OUT pm_IN pm_OUT',
    'emp_status' => 'empStat_id emp_stat_name status',
    'client_computer' => 'ipAddress RFID_tag display_time announcement_img',
    'leave_credit_logs' => 'log_id personnel_id vl_amount sl_amount vl_w_pay sl_w_pay vl_wout_pay sl_wout_pay',
    'leave_accrual_history' => 'id accrual_month date_processed',
    'leave_card' => 'id personnel_id period_from period_to vl_earned sl_earned vl_with_pay sl_with_pay',
    'lap_dates' => 'lap_code leave_date_mm leave_date_dd leave_date_yyyy',
    'pr_tbl_payroll_runs' => 'run_id run_status total_personnel total_gross total_net_pay',
    'pr_tbl_payroll_run_details' => 'detail_id run_id personnel_id gross_pay total_deductions net_pay payment_status',
    'service_record' => 'sr_id personnel_id serv_date_from serv_date_to',
    'institution_preferences' => 'institution_name logo',
    'dept_offices' => 'do_id dept_office_name',
    'designation' => 'des_id des_name',
    'useraccount' => 'user_id fname lname email password',
    'personnel_seminars' => 'ps_id personnel_id event_date entry_type',
    'personnel_logs' => 'log_id RFTag_id logDate logTime logFlow client_ip',
    'bio_dtr' => 'bio_id personnel_id biometric_id log_date',
    'leave_applicants' => 'lap_id applicant_id leave_code leave_date approved_by',
    'leave_applications' => 'id personnel_id application_date leave_type',
    'personnel_overtime_requests' => 'ot_id status reviewed_at reviewed_by',
    'personnel_official_travel_logs' => 'travel_code personnel_id time_in time_out',
    'pr_tbl_payroll_audit_log' => 'run_id new_value performed_at performed_by',
    'pr_tbl_payroll_profile_filters' => 'filter_id profile_id filter_type filter_value',
    'pr_tbl_signatory_items' => 'template_id role_title person_name display_order',
    'pr_tbl_deductions' => 'deduction_id is_deleted',
    'pr_tbl_income' => 'income_id is_deleted',
];
$timestamps = ['updated_at' => 'DATETIME NULL', 'deleted_at' => 'DATETIME NULL'];
$additions = [
    'personnel_seminars' => ['event_date_to' => 'VARCHAR(10) NULL'],
    'personnel_logs' => ['log_source' => 'VARCHAR(20) NULL'],
    'useraccount' => ['contact_num' => 'VARCHAR(32) NULL'],
    'leave_applicants' => ['application_date' => 'VARCHAR(10) NULL', 'noted_by_id' => 'INT NULL'],
    'pr_tbl_deductions' => $timestamps,
    'pr_tbl_income' => $timestamps,
    'pr_tbl_signatory_items' => ['person_title' => 'VARCHAR(255) NULL'],
    'pr_tbl_payroll_profile_filters' => [
        'filter_description' => 'VARCHAR(255) NULL',
        'is_active' => 'TINYINT(1) NOT NULL DEFAULT 1',
    ],
];
$plan = [];
$blocked = false;
$available = $conn->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($required as $table => $base) {
    if (!in_array($table, $available, true)) {
        fwrite(STDERR, "Missing table: $table\n");
        $blocked = true;
        continue;
    }
    $columns = $conn->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff(explode(' ', $base), $columns);
    if ($table === 'service_record' && !array_intersect(['salary', 'monthly_salary', 'annual_salary'], $columns)) {
        $missing[] = 'salary / monthly_salary / annual_salary';
    }
    if ($missing) {
        fwrite(STDERR, "Review $table: " . implode(', ', $missing) . PHP_EOL);
        $blocked = true;
    }
    foreach ($additions[$table] ?? [] as $name => $type) {
        if (!in_array($name, $columns, true)) {
            echo "Missing $table.$name\n";
            $plan[$table][$name] = "ADD COLUMN `$name` $type";
        }
    }
}
if ($blocked) {
    fwrite(STDERR, "Unsupported schema. No changes made.\n");
    exit(1);
}
if ($plan && ($argv[1] ?? '') !== '--apply') {
    echo "Check only. Back up moh_bio before running --apply.\n";
    exit(2);
}
foreach ($plan as $table => $changes) {
    $conn->exec("ALTER TABLE `$table` " . implode(', ', $changes));
    $columns = $conn->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
    if (array_diff(array_keys($changes), $columns)) {
        throw new RuntimeException("Verification failed for $table");
    }
    echo "Verified $table\n";
}
echo "Required HRIS columns verified.\n";
