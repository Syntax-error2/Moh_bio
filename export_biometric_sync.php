<?php

/**
 * Utility to export Biometric Templates, Biometric IDs, RFID Tags, and Assigned Shifts
 * from Main Server for importing/updating into the Satellite/Infirmary Server.
 *
 * Supports:
 * - All enrolled personnel: export_biometric_sync.php
 * - Filtered by department: export_biometric_sync.php?dept=17
 * - Single employee by ID or code: export_biometric_sync.php?pid=1270 or ?code=03-2862
 *
 * Emits both UPDATE (for existing records) and INSERT ... WHERE NOT EXISTS (for new employees
 * not yet present on the target server), avoiding primary-key collisions.
 */
require_once 'dbcon.php';
require_once __DIR__ . '/admin_access.php';
requireHrisAdministrator($conn);

$dept_filter = isset($_GET['dept']) ? (int)$_GET['dept'] : 0;
$pid_filter  = isset($_GET['pid']) ? (int)$_GET['pid'] : 0;
$code_filter = isset($_GET['code']) ? trim($_GET['code']) : '';

$where = [
    "((fingerprint_template IS NOT NULL AND fingerprint_template != '') OR (biometric_id IS NOT NULL AND biometric_id != ''))"
];
$params = [];

if ($pid_filter > 0) {
    $where[] = "personnel_id = :pid";
    $params[':pid'] = $pid_filter;
} elseif ($code_filter !== '') {
    $where[] = "TRIM(personnel_id_code) = :code";
    $params[':code'] = $code_filter;
} elseif ($dept_filter > 0) {
    $where[] = "do_id = :dept";
    $params[':dept'] = $dept_filter;
}

$sql = "SELECT * FROM personnels WHERE " . implode(' AND ', $where) . " ORDER BY lname, fname ASC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$tag = 'all';
if ($pid_filter > 0) {
    $tag = "pid_{$pid_filter}";
} elseif ($code_filter !== '') {
    $tag = "code_" . preg_replace('/[^A-Za-z0-9_-]/', '', $code_filter);
} elseif ($dept_filter > 0) {
    $tag = "dept_{$dept_filter}";
}

$filename = "sync_biometrics_{$tag}_" . date('Ymd_His') . ".sql";

header('Content-Type: application/sql; charset=utf-8');
header('Cache-Control: private, no-store');
header('Content-Disposition: attachment; filename="' . $filename . '"');

echo "-- =============================================================\n";
echo "-- MOB BIO: Biometric & Shift Schedule Synchronization Script\n";
echo "-- Generated from Main Server on: " . date('Y-m-d H:i:s') . "\n";
echo "-- Total Enrolled Records: " . count($rows) . "\n";
echo "-- =============================================================\n\n";
echo "SET NAMES utf8mb4;\n";
echo "START TRANSACTION;\n\n";

foreach ($rows as $r) {
    $codeRaw  = trim((string)($r['personnel_id_code'] ?? ''));
    $lnameRaw = trim((string)($r['lname'] ?? ''));
    $fnameRaw = trim((string)($r['fname'] ?? ''));
    $name     = trim($lnameRaw . ', ' . $fnameRaw);

    $codeSql  = $conn->quote($codeRaw);
    $bioRaw   = trim((string)($r['biometric_id'] ?? ''));
    $rfRaw    = trim((string)($r['RFTag_id'] ?? ''));
    $bioSql   = $conn->quote($bioRaw);
    $rfSql    = $conn->quote($rfRaw);
    $shiftId  = (int)($r['shift_id'] ?? 0);
    $doId     = (int)($r['do_id'] ?? 0);
    $empStat  = (int)($r['empStat_id'] ?? 0);
    $sepSql   = $conn->quote((string)($r['separation_date'] ?? ''));
    $fpSql    = $conn->quote((string)($r['fingerprint_template'] ?? ''));
    $lnameSql = $conn->quote($lnameRaw);
    $fnameSql = $conn->quote($fnameRaw);

    $matchParts = [];
    if ($bioRaw !== '') {
        $matchParts[] = "(TRIM(biometric_id) = {$bioSql})";
    }
    if ($codeRaw !== '') {
        $matchParts[] = "(TRIM(personnel_id_code) = {$codeSql})";
    }
    if ($rfRaw !== '') {
        $matchParts[] = "(TRIM(RFTag_id) = {$rfSql})";
    }
    $matchParts[] = "(UPPER(TRIM(lname)) = UPPER({$lnameSql}) AND UPPER(TRIM(fname)) = UPPER({$fnameSql}))";
    $matchCond = implode("\n   OR ", $matchParts);

    echo "-- Sync for: {$name} ({$codeRaw})\n";
    echo "UPDATE personnels SET\n";
    echo "    biometric_id = {$bioSql},\n";
    echo "    RFTag_id = {$rfSql},\n";
    echo "    shift_id = {$shiftId},\n";
    if ($doId > 0) {
        echo "    do_id = {$doId},\n";
    }
    if ($empStat > 0) {
        echo "    empStat_id = {$empStat},\n";
    }
    echo "    separation_date = {$sepSql},\n";
    echo "    fingerprint_template = {$fpSql}\n";
    echo "WHERE {$matchCond};\n\n";

    // Insert only universal base columns present on both Main and Satellite/Infirmary `personnels` schemas
    // (avoids Unknown Column 1054 errors when Main Server has extra CSC Plantilla columns like `pay_grade`)
    $coreInsertColumns = [
        'RFTag_id'               => '',
        'biometric_id'           => null,
        'fingerprint_template'   => null,
        'personnel_id_code'      => '',
        'shift_id'               => '0',
        'img'                    => '',
        'lname'                  => '',
        'fname'                  => '',
        'mname'                  => '',
        'suffix'                 => '-',
        'age'                    => '0',
        'sex'                    => '',
        'marital_status'         => '',
        'bdMM'                   => '',
        'bdDD'                   => '',
        'bdYYYY'                 => '',
        'birth_place'            => '',
        'address'                => '',
        'email'                  => '',
        'personal_pnum'          => '',
        'emergency_pnum'         => '',
        'conPerson_lname'        => '',
        'conPerson_fname'        => '',
        'conPerson_mname'        => '',
        'conPerson_relationship' => '',
        'do_id'                  => '0',
        'des_id'                 => '0',
        'sal_grade'              => '1',
        'sal_step'               => '1',
        'sal_level'              => '1',
        'rate_per_day'           => '0.00',
        'empStat_id'             => '3',
        'eligibility'            => '',
        'plantilla_num'          => '',
        'appointment_date'       => '',
        'separation_date'        => '  /  /    ',
        'num_of_yrs'             => '0',
        'tin_num'                => '',
        'gsis_num'               => '',
        'pagibig_num'            => '',
        'philHealth_num'         => '',
        'vl_balance'             => '0.000',
        'sl_balance'             => '0.000',
    ];
    $insertCols = [];
    $insertVals = [];
    foreach ($coreInsertColumns as $col => $fallbackDefault) {
        $insertCols[] = "`{$col}`";
        $val = array_key_exists($col, $r) ? $r[$col] : $fallbackDefault;
        if ($val === null) {
            $insertVals[] = ($fallbackDefault === null) ? 'NULL' : $conn->quote((string)$fallbackDefault);
        } else {
            $insertVals[] = $conn->quote((string)$val);
        }
    }

    echo "INSERT INTO personnels (" . implode(', ', $insertCols) . ")\n";
    echo "SELECT " . implode(', ', $insertVals) . "\n";
    echo "FROM DUAL\n";
    echo "WHERE NOT EXISTS (\n";
    echo "    SELECT 1 FROM personnels WHERE {$matchCond}\n";
    echo ");\n\n";
}

echo "COMMIT;\n";
echo "-- =============================================================\n";
echo "-- End of Sync Script\n";
echo "-- =============================================================\n";
