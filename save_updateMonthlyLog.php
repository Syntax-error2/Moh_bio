<?php include('session.php'); ?>
<?php require_once('official_duty.php'); ?>
<?php require_once __DIR__ . '/dtr_day_status.php'; ?>
 
<?php 

    if(isset($_POST['updateDailyLog'])){
        
    $logDate=$_POST['logDate'];
    $parsedLogDate = DateTime::createFromFormat('!Y-m-d', $logDate);
    if (!$parsedLogDate || $parsedLogDate->format('Y-m-d') !== $logDate) {
        http_response_code(400);
        exit('Invalid log date.');
    }
    $shift_id=$_POST['shift_id'];
    $dept_id = (int)($_GET['dept'] ?? 0);
    
    $studData_query = $conn->prepare('SELECT * FROM personnels WHERE personnel_id = :personnel_id');
    $studData_query->execute(['personnel_id' => $_GET['personnel_id']]);
    $sd_row = $studData_query->fetch();
    if (!$sd_row || (empty($sd_row['RFTag_id']) && empty($sd_row['biometric_id']))) {
        http_response_code(400);
        exit('This employee needs an RFID or biometric ID before a daily log can be saved.');
    }
    $RFTag_id = !empty($sd_row['RFTag_id']) ? $sd_row['RFTag_id'] : $sd_row['biometric_id'];
    $legacyLogDate = $parsedLogDate->format('m/d/Y');
    $legacyLogDateShort = $parsedLogDate->format('n/j/Y');

    // Preserve the dated biometric OUT used to identify work that ended the next morning.
    $editableFlow = "RFTag_id = ? AND logDate IN (?, ?, ?) AND logFlow = ? AND COALESCE(remarks, '') <> ?";
    $delFlowStmt = $conn->prepare("DELETE FROM personnel_logs WHERE $editableFlow");
    $chkFlowStmt = $conn->prepare("SELECT log_id FROM personnel_logs WHERE $editableFlow LIMIT 1");
    $updFlowStmt = $conn->prepare("UPDATE personnel_logs SET do_id = ?, shift_id = ?, logTime = ?, logTime_sec = ?, late_status = ?, remarks = 'Updated', is_exported = 0, exported_at = NULL WHERE $editableFlow");
    $insFlowStmt = $conn->prepare("INSERT INTO personnel_logs (RFTag_id, img, captured_img, lname, fname, mname, suffix, do_id, shift_id, logDate, logTime, logTime_sec, logFlow, late_status, remarks) VALUES (?, ?, '', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Inserted')");

    $saveFlowSlot = static function (string $flow, string $hr, string $min, string $ampm, string $lateStatus) use (
        $delFlowStmt, $chkFlowStmt, $updFlowStmt, $insFlowStmt,
        $RFTag_id, $logDate, $legacyLogDate, $legacyLogDateShort, $dept_id, $shift_id, $sd_row
    ): string {
        $hr = trim($hr);
        $min = trim($min);
        $ampm = strtoupper(trim($ampm));
        $timeStr = $hr . ':' . $min . ' ' . $ampm;
        $flowParams = [$RFTag_id, $logDate, $legacyLogDate, $legacyLogDateShort, $flow, DTR_OVERNIGHT_OUT_REMARK];

        if ($hr === '-' || $hr === '' || $hr === '00' || $min === '-' || $min === '' || $ampm === '-' || $ampm === '' || !dtrIsValidPunchTime($timeStr)) {
            $delFlowStmt->execute($flowParams);
            return ($delFlowStmt->rowCount() > 0) ? 'Deleted' : 'No Log';
        }

        $parsedTs = strtotime($timeStr);
        $formattedTime = date('h:i A', $parsedTs);
        $timeSec = $parsedTs - strtotime('today');

        $chkFlowStmt->execute($flowParams);
        if ($chkFlowStmt->fetchColumn()) {
            $updFlowStmt->execute(array_merge([$dept_id, $shift_id, $formattedTime, $timeSec, $lateStatus], $flowParams));
        } else {
            $insFlowStmt->execute([
                $RFTag_id,
                (string)($sd_row['img'] ?? ''),
                (string)($sd_row['lname'] ?? ''),
                (string)($sd_row['fname'] ?? ''),
                (string)($sd_row['mname'] ?? ''),
                (string)($sd_row['suffix'] ?? ''),
                $dept_id,
                $shift_id,
                $logDate,
                $formattedTime,
                $timeSec,
                $flow,
                $lateStatus
            ]);
        }
        return 'Updated';
    };

    try {
        $conn->beginTransaction();
        $late_status1 = !isset($_POST['am_in_late']) ? 'off' : 'on';
        $am_in_stat = $saveFlowSlot('AM IN', (string)($_POST['am_in_hr'] ?? '-'), (string)($_POST['am_in_min'] ?? '-'), (string)($_POST['am_in_ampm'] ?? '-'), $late_status1);

        $late_status2 = !isset($_POST['am_out_undertime']) ? 'off' : 'on';
        $am_out_stat = $saveFlowSlot('AM OUT', (string)($_POST['am_out_hr'] ?? '-'), (string)($_POST['am_out_min'] ?? '-'), (string)($_POST['am_out_ampm'] ?? '-'), $late_status2);

        $late_status3 = !isset($_POST['pm_in_late']) ? 'off' : 'on';
        $pm_in_stat = $saveFlowSlot('PM IN', (string)($_POST['pm_in_hr'] ?? '-'), (string)($_POST['pm_in_min'] ?? '-'), (string)($_POST['pm_in_ampm'] ?? '-'), $late_status3);

        $late_status4 = !isset($_POST['pm_out_undertime']) ? 'off' : 'on';
        $pm_out_stat = $saveFlowSlot('PM OUT', (string)($_POST['pm_out_hr'] ?? '-'), (string)($_POST['pm_out_min'] ?? '-'), (string)($_POST['pm_out_ampm'] ?? '-'), $late_status4);
        $conn->commit();
    } catch (PDOException $error) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        error_log('Daily DTR correction failed: ' . $error->getMessage());
        http_response_code(500);
        exit('The daily DTR correction could not be saved.');
    }
    
    
    ?>
    
    <script>
    window.alert('AM IN: <?php echo $am_in_stat.' | AM OUT: '.$am_out_stat.' | PM IN: '.$pm_in_stat.' | PM OUT: '.$pm_out_stat; ?> successfully logged for date: <?php echo $logDate; ?>');
    window.location='list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>';
    </script>
    
    <?php } ?>
    
    
<?php if(isset($_POST['saveRD'])){
    
    $studData_query = $conn->query("SELECT * FROM personnels WHERE personnel_id='$_GET[personnel_id]'");
    $sd_row=$studData_query->fetch();
    $logRFTagId = !empty($sd_row['RFTag_id']) ? $sd_row['RFTag_id'] : $sd_row['biometric_id'];
 
    $logDate=$_POST['selectedMM'].'/'.$_POST['selectedDD'].'/'.$_POST['selectedYYYY'];
    
    $conn->query("INSERT INTO personnel_logs(RFTag_id, img, lname, fname, mname, suffix, do_id, shift_id, logDate, remarks)
    VALUES ('$logRFTagId', '$sd_row[img]', '$sd_row[lname]', '$sd_row[fname]', '$sd_row[mname]', '$sd_row[suffix]', '$sd_row[do_id]', '$sd_row[shift_id]', '$logDate', 'REST DAY')");
        
    ?>
    
    <script>
    window.alert('Rest day successfully logged for date: <?php echo $logDate; ?>');
    window.location='list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>';
    </script>
    
<?php } ?>


<?php if(isset($_POST['delRD'])){

    $conn->query("DELETE FROM personnel_logs WHERE log_id='$_POST[log_id]'");
        
    ?>
    
    <script>
    window.alert('Rest day successfully deleted for date: <?php echo $_GET['logDate']; ?>');
    window.location='list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>';
    </script>
    
<?php } ?>

<?php if(isset($_POST['updateDTRLog'])){

    $remarks = $_POST['remarks'];
    $personnel_id = $_GET['personnel_id'];
    
    $studData_query = $conn->query("SELECT * FROM personnels WHERE personnel_id='$personnel_id'");
    $sd_row = $studData_query->fetch();
    $logRFTagId = !empty($sd_row['RFTag_id']) ? $sd_row['RFTag_id'] : $sd_row['biometric_id'];
    
    $actual_dates_count = 0;
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'con') === 0 && !empty($value)) {
            $actual_dates_count++;
        }
    }
    $no_of_days = (int)$_POST['no_of_days'];
    if ($actual_dates_count > 0) {
        $no_of_days = max($no_of_days, $actual_dates_count);
    }

    $is_forced_leave = ($remarks === 'Mandatory/Forced Leave' || $remarks === 'Forced Leave' || $remarks === 'Force Leave' || stripos($remarks, 'forced leave') !== false || stripos($remarks, 'force leave') !== false);
    if ($is_forced_leave) {
        $remarks = 'Mandatory/Forced Leave';
        if ($no_of_days > 5 || $actual_dates_count > 5) {
            echo "<script>alert('Error: Mandatory/Forced Leave is strictly limited to a maximum of 5 days only!'); window.history.back();</script>";
            exit;
        }

        // Check cumulative Forced Leave applied in the same calendar year
        $first_input_date = isset($_POST['con1']) ? $_POST['con1'] : date('Y-m-d');
        $app_year = date('Y', strtotime($first_input_date));

        $stmt_fl = $conn->prepare("SELECT numDays, leave_date FROM leave_applicants WHERE applicant_id = ? AND (leave_type = 'Mandatory/Forced Leave' OR leave_type = 'Forced Leave' OR leave_type LIKE '%Forced Leave%')");
        $stmt_fl->execute([$personnel_id]);
        $used_fl_days = 0;
        while($fl_row = $stmt_fl->fetch(PDO::FETCH_ASSOC)) {
            $ld_parts = explode(' - ', $fl_row['leave_date']);
            $rec_year = date('Y', strtotime(trim($ld_parts[0])));
            if ($rec_year === $app_year) {
                $used_fl_days += (float)$fl_row['numDays'];
            }
        }

        if (($used_fl_days + (float)$no_of_days) > 5) {
            $remaining = max(0, 5 - $used_fl_days);
            $emp_name = trim($sd_row['fname'] . ' ' . $sd_row['lname']);
            echo "<script>alert('Error: {$emp_name} has already applied/used {$used_fl_days} day(s) of Mandatory/Forced Leave for {$app_year}. Maximum allowed is 5 days per calendar year (Remaining available: {$remaining} day(s)).'); window.history.back();</script>";
            exit;
        }
    }
    
    $leave_code = isset($_POST['add_to']) ? $_POST['travel_code'] : '';
    
    $n1 = 0;
    $first_date = '';
    $last_date = '';
    
    while($n1 < $no_of_days) {
        $n1++;
        $input_name = 'con' . $n1;
        if(isset($_POST[$input_name])) {
            $logDate = $_POST[$input_name];
            
            if($n1 == 1) {
                $first_date = $logDate;
            }
            $last_date = $logDate;
            
            $conn->query("INSERT INTO personnel_logs(RFTag_id, img, lname, fname, mname, suffix, do_id, shift_id, logDate, remarks, travel_leave_code)
            VALUES ('$logRFTagId', '$sd_row[img]', '$sd_row[lname]', '$sd_row[fname]', '$sd_row[mname]', '$sd_row[suffix]', '$sd_row[do_id]', '$sd_row[shift_id]', '$logDate', '$remarks', '$leave_code')");
        }
    }
    
    // IF Leave Type, deduct from balances (or record non-cumulative special leaves with pay)
    $leave_types = ['VACATION LEAVE', 'SICK LEAVE', 'MATERNITY LEAVE (RA 8282)', 'PATERNITY LEAVE (RA 8187)', 'PARENTAL LEAVE for SOLO PARENTS (RA 8972)', 'Mandatory/Forced Leave', 'Forced Leave', 'Force Leave', 'WELLNESS LEAVE', 'Wellness Leave', 'STUDY LEAVE', 'Study Leave', 'EMERGENCY LEAVE', 'Emergency Leave', 'TERMINAL LEAVE', 'Terminal Leave'];
    $leave_type_desc = isset($_POST['purpose_title']) ? $_POST['purpose_title'] : '';
    $is_special_leave = isNonDeductibleSpecialLeave($remarks, $leave_type_desc);
    
    if (in_array($remarks, $leave_types) || $is_special_leave) {
        
        $final_logDate = $first_date . " - " . $last_date;
        
        $conn->query("INSERT INTO leave_applicants(leave_code, leave_date, leave_type, leave_type_desc, applicant_id, do_id, numDays)
        VALUES ('$leave_code', '$final_logDate', '$remarks', '$leave_type_desc', '$personnel_id', '$sd_row[do_id]', '$no_of_days')");
        
        $numDays = (float)$no_of_days;
        $vl_deduct = 0;
        $sl_deduct = 0;
        $vl_wout_pay = 0;
        $sl_wout_pay = 0;
        $vl_w_pay = 0.000;
        $sl_w_pay = 0.000;
        
        $curr_vl = (float)$sd_row['vl_balance'];
        $curr_sl = (float)$sd_row['sl_balance'];
        
        if ($is_special_leave && !$is_forced_leave) {
            // Special non-cumulative leaves (Wellness, Maternity, Paternity, Solo Parent, Rehab, Emergency)
            // have no deduction from balances (wala buhin sa balance)
            $vl_deduct = 0;
            $sl_deduct = 0;
            $vl_wout_pay = 0;
            $sl_wout_pay = 0;
            $vl_w_pay = $numDays;
        } else if ($remarks == 'TERMINAL LEAVE' || $remarks == 'Terminal Leave' || stripos($remarks, 'terminal') !== false || stripos($remarks, 'monetization') !== false || $remarks == 'MONETIZATION' || $remarks == 'Monetization') {
            // Terminal Leave / Monetization default auto cascade: VL first, then SL (100% with pay)
            if ($curr_vl >= $numDays) {
                $vl_deduct = $numDays;
                $curr_vl -= $numDays;
                $vl_w_pay = $numDays;
                $sl_deduct = 0;
                $sl_w_pay = 0;
            } else {
                $vl_deduct = $curr_vl;
                $rem = $numDays - $curr_vl;
                $curr_vl = 0;
                $sl_deduct = $rem;
                $curr_sl -= $rem;
                $vl_w_pay = $vl_deduct;
                $sl_w_pay = $rem;
            }
            $vl_wout_pay = 0;
            $sl_wout_pay = 0;
        } else if ($remarks == 'VACATION LEAVE' || $remarks == 'Mandatory/Forced Leave' || $remarks == 'Forced Leave' || $remarks == 'Force Leave') {
            // Tanan sa Absence with pay (VL w/ pay), deducted 1:1 against VL
            $vl_deduct = $numDays;
            $curr_vl -= $numDays;
            $vl_w_pay = $numDays;
            $vl_wout_pay = 0;
            $sl_deduct = 0;
            $sl_w_pay = 0;
            $sl_wout_pay = 0;
        } else if ($remarks == 'SICK LEAVE') {
            // Tanan sa Absence with pay (SL w/ pay), deducted 1:1 against SL
            $sl_deduct = $numDays;
            $curr_sl -= $numDays;
            $sl_w_pay = $numDays;
            $sl_wout_pay = 0;
            $vl_deduct = 0;
            $vl_w_pay = 0;
            $vl_wout_pay = 0;
        } else {
            // Default / other approved leaves: Tanan sa Absence with pay
            $vl_deduct = $numDays;
            $curr_vl -= $numDays;
            $vl_w_pay = $numDays;
            $vl_wout_pay = 0;
            $sl_deduct = 0;
            $sl_w_pay = 0;
            $sl_wout_pay = 0;
        }
        
        // Approved leaves are with pay: zero absence without pay
        $vl_wout_pay = 0;
        $sl_wout_pay = 0;
        
        $update = $conn->prepare("UPDATE personnels SET vl_balance = ?, sl_balance = ? WHERE personnel_id = ?");
        $update->execute([$curr_vl, $curr_sl, $personnel_id]);
        
        $p_from = date('m-d-y', strtotime($first_date));
        $p_to = date('m-d-y', strtotime($last_date));
        $period_str = $p_from . " - " . $p_to;
        
        $particulars = $leave_type_desc;
        if(empty(trim($particulars))) {
            $particulars = $remarks;
        }
        
        if (stripos($remarks, 'terminal') !== false || stripos($particulars, 'terminal') !== false) {
            $logRemarks = "Certified Correct" . ($leave_code ? " [Code: $leave_code]" : "");
        } else {
            $logRemarks = "Encoded $remarks" . ($leave_code ? " [Code: $leave_code]" : "");
            if ($vl_wout_pay > 0 || $sl_wout_pay > 0) {
                $lwop_tot = $vl_wout_pay + $sl_wout_pay;
                $logRemarks .= " (Plus $lwop_tot LWOP)";
            }
        }
        
        $log = $conn->prepare("INSERT INTO leave_credit_logs (personnel_id, log_type, period, particulars, vl_amount, sl_amount, vl_w_pay, sl_w_pay, vl_wout_pay, sl_wout_pay, remarks) VALUES (?, 'Leave Application', ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $log->execute([$personnel_id, $period_str, $particulars, -$vl_deduct, -$sl_deduct, $vl_w_pay, $sl_w_pay, $vl_wout_pay, $sl_wout_pay, $logRemarks]);
        recalculatePersonnelLeaveBalances($conn, (int)$personnel_id);
    }
    
    if (isset($_POST['add_to'])) {
        $conn->query("UPDATE travel_num_generator SET sequence = '$_POST[new_tng_sequence]'");
    }
    
    if (isset($_POST['add_201_sr'])) {
        $dateFrom = date('m/d/Y', strtotime($first_date));
        $dateTo = date('m/d/Y', strtotime($last_date));
        
        $conn->query("INSERT INTO personnel_seminars (personnel_id, seminar_title, seminar_desc, seminar_venue, event_date, event_date_to) 
        VALUES ('$personnel_id', '$_POST[purpose_title]', '$_POST[description]', '$_POST[location_venue]', '$dateFrom', '$dateTo')");
    }
    
?>
    <script>
    window.alert('DTR Note successfully logged for selected dates.');
    window.location='list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>';
    </script>
<?php } ?>
