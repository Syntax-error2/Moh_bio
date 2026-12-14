<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Monthly Daily Time Record (DTR) Bulk Preview - Municipality of Hinoba-an HRMS">
    <meta name="robots" content="noindex, nofollow">
    <title>Monthly DTR Preview (All)</title>
</head>

<?php
include('session.php');
@set_time_limit(300);
require_once __DIR__ . '/dtr_day_status.php';
require_once __DIR__ . '/overtime_dtr.php';

$selectedMM = substr($_GET['dateFrom'], 5, 2);
$selectedYYYY = substr($_GET['dateFrom'], 0, 4);

if ($selectedMM == "01") {
    $mmWords = "January";
    $MMmaxDay = 32;
} else if ($selectedMM == "02") {
    $mmWords = "February";
    $leap = date('L', mktime(0, 0, 0, 1, 1, $selectedYYYY));
    $MMmaxDay = ($leap == 0) ? 29 : 30;
} else if ($selectedMM == "03") {
    $mmWords = "March";
    $MMmaxDay = 32;
} else if ($selectedMM == "04") {
    $mmWords = "April";
    $MMmaxDay = 31;
} else if ($selectedMM == "05") {
    $mmWords = "May";
    $MMmaxDay = 32;
} else if ($selectedMM == "06") {
    $mmWords = "June";
    $MMmaxDay = 31;
} else if ($selectedMM == "07") {
    $mmWords = "July";
    $MMmaxDay = 32;
} else if ($selectedMM == "08") {
    $mmWords = "August";
    $MMmaxDay = 32;
} else if ($selectedMM == "09") {
    $mmWords = "September";
    $MMmaxDay = 31;
} else if ($selectedMM == "10") {
    $mmWords = "October";
    $MMmaxDay = 32;
} else if ($selectedMM == "11") {
    $mmWords = "November";
    $MMmaxDay = 31;
} else if ($selectedMM == "12") {
    $mmWords = "December";
    $MMmaxDay = 32;
}

include('header_print.php');
?>

<body>

    <?php
    // Pre-fetch activity calendar holidays for the month
    $startDate = sprintf("%04d-%02d-01", $selectedYYYY, $selectedMM);
    $endDate = sprintf("%04d-%02d-%02d", $selectedYYYY, $selectedMM, $MMmaxDay - 1);
    $legacyMonth = sprintf('%02d/%%/%04d', $selectedMM, $selectedYYYY);
    $legacyMonthShort = (int)$selectedMM . '/%/' . $selectedYYYY;

    $allHolidays = [];
    $hol_stmt = $conn->prepare("SELECT completeDate, event_title, act_type, status FROM activity_calendar WHERE completeDate BETWEEN ? AND ?");
    $hol_stmt->execute([$startDate, $endDate]);
    while ($r = $hol_stmt->fetch(PDO::FETCH_ASSOC)) {
        $allHolidays[$r['completeDate']][] = $r;
    }

    $printAll_Data_query = $conn->query("SELECT p.* FROM personnels p LEFT JOIN emp_status es ON es.empStat_id = p.empStat_id WHERE (es.status IS NULL OR TRIM(es.status) = 'Active' OR TRIM(es.status) = '') AND (p.separation_date IS NULL OR p.separation_date = '' OR p.separation_date = '  /  /    ' OR p.separation_date NOT REGEXP '[0-9]{4}') ORDER BY p.lname, p.fname ASC");
    $__dtrRenderedCount = 0;
    while ($studData_row = $printAll_Data_query->fetch()) {
        $__dtrRenderedCount++;

        include('header_print_letterHead.php');
    ?>
        <hr />

        <table style="width: 100%;">
            <tr style="font-size: large; border: none;">
                <td style="width: 40%; border: none;" colspan="2">
                    <small>Employment Status</small><br />
                    <strong><?php
                            $emp_stat_query = $conn->prepare("SELECT * FROM emp_status WHERE empStat_id = :esid");
                            $emp_stat_query->execute(['esid' => $studData_row['empStat_id'] ?? 0]);
                            $es_row = $emp_stat_query->fetch();
                            echo htmlspecialchars(strtoupper($es_row ? $es_row['emp_stat_name'] : ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                </td>
                <td style="width: 40%; border: none;" colspan="2">
                    <small>Department / Office</small><br />
                    <strong style="font-size: small;"><?php
                                                        $emp_stat_query = $conn->prepare("SELECT * FROM dept_offices WHERE do_id = :doid");
                                                        $emp_stat_query->execute(['doid' => $studData_row['do_id'] ?? 0]);
                                                        $es_row = $emp_stat_query->fetch();
                                                        echo htmlspecialchars(strtoupper($es_row ? $es_row['dept_office_name'] : ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                </td>
            </tr>
            <tr>
                <td style="width: 70%; border: none;" colspan="2">
                    <small>Employee</small><br />
                    <strong><?php
                            $mname = $studData_row['mname'];
                            $suffix = $studData_row['suffix'];
                            if ($suffix === '-') {
                                $suffix = '';
                            } else {
                                $suffix = $suffix . ' ';
                            }
                            if ($mname == '') {
                                $finalMName = $suffix;
                                echo strtoupper($studData_row['lname'] . ", " . $studData_row['fname'] . " " . $finalMName);
                            } else {
                                $finalMName = $suffix . substr($mname, 0, 1) . '.';
                                echo strtoupper($studData_row['lname'] . ", " . $studData_row['fname'] . " " . $finalMName);
                            }
                            ?></strong>
                </td>
                <td style="width: 30%; border: none;">
                    <small>Month Covered</small><br />
                    <strong><?php echo strtoupper($mmWords); ?></strong>
                </td>
            </tr>
        </table>
        <hr />

        <table id="myTable">
            <tr style="font-weight: light; font-size: 14px">
                <td style="width:8%;">
                    <center><strong>DATE</strong></center>
                </td>
                <td style="width:15%;">
                    <center><strong>AM IN</strong></center>
                </td>
                <td style="width:15%;">
                    <center><strong>AM OUT</strong></center>
                </td>
                <td style="width:15%;">
                    <center><strong>PM IN</strong></center>
                </td>
                <td style="width:15%;">
                    <center><strong>PM OUT</strong></center>
                </td>
                <td style="width:10%;">
                    <center><strong>TARDINESS</strong></center>
                </td>
                <td style="width:10%;">
                    <center><strong>UNDERTIME</strong></center>
                </td>
                <td style="width:10%;">
                    <center><strong>OVERTIME</strong></center>
                </td>
                <td style="width:10%;">
                    <center><strong>HOURS WORKED</strong></center>
                </td>
            </tr>

            <?php
            $RFTag_id = !empty($studData_row['RFTag_id']) ? $studData_row['RFTag_id'] : $studData_row['biometric_id'];

            $amPresentCtr = 0;
            $pmPresentCtr = 0;
            $amLateCtr = 0;
            $pmLateCtr = 0;
            $amUTimeCtr = 0;
            $pmUTimeCtr = 0;
            $amAbsentCtr = 0;
            $pmAbsentCtr = 0;
            $leaveCtr = 0;

            $grandTotalamLateMin = 0;
            $grandTotalpmLateMin = 0;
            $grandTotalamUTimeMin = 0;
            $grandTotalpmUTimeMin = 0;
            $grandTotalLateMin = 0;
            $grandTotalUTimeMin = 0;
            $grandTotalOvertimeMin = 0;
            $grandTotalWorkedSec = 0;

            // --- BULK FETCH OPTIMIZATION FOR THIS EMPLOYEE ---
            $allBioLogs = [];
            if (!empty($studData_row['biometric_id'])) {
                $bio_stmt = $conn->prepare("SELECT log_date, time_in, time_out FROM bio_dtr WHERE personnel_id = ? AND log_date BETWEEN ? AND ? ORDER BY time_in ASC");
                $bio_stmt->execute([$studData_row['personnel_id'], $startDate, $endDate]);
                while ($r = $bio_stmt->fetch(PDO::FETCH_ASSOC)) {
                    $allBioLogs[$r['log_date']][] = $r;
                }
            }

            // Fetch schedule
            $allSchedules = [];
            $sched_stmt = $conn->prepare("SELECT * FROM time_schedules WHERE do_id = ? AND shift_id = ?");
            $sched_stmt->execute([$studData_row['do_id'], $studData_row['shift_id']]);
            while ($r = $sched_stmt->fetch(PDO::FETCH_ASSOC)) {
                $allSchedules[ucfirst(strtolower(trim($r['day'])))] = $r;
            }
            $currentScheduleKey = $studData_row['do_id'] . ':' . $studData_row['shift_id'];
            $schedulesByAssignment = [$currentScheduleKey => $allSchedules];

            $overtimeData = overtimeDtrLoad($conn, $studData_row['personnel_id'], $RFTag_id, $startDate, $endDate);

            // Leave and travel recorded as dated personnel log remarks
            $allLeaves = [];
            $allLeaveCodes = [];
            $leave_stmt = $conn->prepare("SELECT logDate, remarks, travel_leave_code FROM personnel_logs WHERE RFTag_id = ? AND (logDate BETWEEN ? AND ? OR logDate LIKE ? OR logDate LIKE ?) AND (COALESCE(travel_leave_code, '') != '' OR (COALESCE(remarks, '') != '' AND remarks NOT IN ('Updated', 'Inserted', '24hrs', 'Biometric Overnight Out'))) ORDER BY log_id ASC");
            $leave_stmt->execute([$RFTag_id, $startDate, $endDate, $legacyMonth, $legacyMonthShort]);
            while ($r = $leave_stmt->fetch(PDO::FETCH_ASSOC)) {
                $logDateTime = strtotime($r['logDate']);
                if ($logDateTime === false) continue;
                $normalizedDate = date('Y-m-d', $logDateTime);
                if ($normalizedDate < $startDate || $normalizedDate > $endDate) continue;
                $remarks = trim($r['remarks'] ?? '');
                $allLeaves[$normalizedDate] = $remarks !== '' ? $remarks : 'Leave/Travel Record';
                $allLeaveCodes[$normalizedDate] = $r['travel_leave_code'] ?? '';
            }

            // Fetch personnel_logs
            $allPersonnelLogs = [];
            $p_stmt = $conn->prepare("SELECT logFlow, logTime, late_status, logDate, do_id, shift_id FROM personnel_logs WHERE RFTag_id = ? AND (logDate BETWEEN ? AND ? OR logDate LIKE ? OR logDate LIKE ?) ORDER BY log_id ASC");
            $p_stmt->execute([$RFTag_id, $startDate, $endDate, $legacyMonth, $legacyMonthShort]);
            while ($r = $p_stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($r['logFlow']) && !dtrIsValidPunchTime($r['logTime'] ?? '')) continue;
                $logDateTime = strtotime($r['logDate']);
                if ($logDateTime === false) continue;
                $normalizedDate = date('Y-m-d', $logDateTime);
                if ($normalizedDate < $startDate || $normalizedDate > $endDate) continue;
                $allPersonnelLogs[$normalizedDate][$r['logFlow']] = $r;
            }

            $isShiftingEmployee = dtrIsShiftingPersonnel($conn, (int)($studData_row['do_id'] ?? 0), (int)($studData_row['shift_id'] ?? 0));
            $shiftingDaysMeta = [];
            if ($isShiftingEmployee) {
                $normShift = dtrNormalizeShiftingEmployeeMonth(
                    $conn,
                    (int)$studData_row['personnel_id'],
                    (string)($studData_row['RFTag_id'] ?? ''),
                    (string)($studData_row['biometric_id'] ?? ''),
                    sprintf('%04d-%02d', (int)$selectedYYYY, (int)$selectedMM),
                    (int)($studData_row['do_id'] ?? 0),
                    (int)($studData_row['shift_id'] ?? 0)
                );
                $allBioLogs = $normShift['bio_logs'];
                $allPersonnelLogs = $normShift['personnel_logs'];
                $shiftingDaysMeta = $normShift['days'];
            }

            for ($d = 1; $d < $MMmaxDay; $d++) {

                $dailyLate = 0;
                $dailyUTime = 0;
                $dailyOvertime = 0;
                $dailyOvertimeLabel = '';
                $dayPad = str_pad($d, 2, '0', STR_PAD_LEFT);
                $logDateCtr = $selectedYYYY . '-' . $selectedMM . '-' . $dayPad;
                $displayDateCtr = $selectedMM . '/' . $dayPad . '/' . substr($selectedYYYY, 2, 2);

                $scheduleAssignment = null;
                foreach (['PM OUT', 'PM IN', 'AM OUT', 'AM IN'] as $flowForSchedule) {
                    $candidate = $allPersonnelLogs[$logDateCtr][$flowForSchedule] ?? null;
                    if ($candidate && !empty($candidate['do_id']) && !empty($candidate['shift_id'])) {
                        $scheduleAssignment = $candidate;
                        break;
                    }
                }
                $scheduleOfficeId = $scheduleAssignment['do_id'] ?? $studData_row['do_id'];
                $scheduleShiftId = $scheduleAssignment['shift_id'] ?? $studData_row['shift_id'];
                $scheduleKey = $scheduleOfficeId . ':' . $scheduleShiftId;
                if (!array_key_exists($scheduleKey, $schedulesByAssignment)) {
                    $dayScheduleStmt = $conn->prepare('SELECT * FROM time_schedules WHERE do_id = ? AND shift_id = ?');
                    $dayScheduleStmt->execute([$scheduleOfficeId, $scheduleShiftId]);
                    $schedulesByAssignment[$scheduleKey] = [];
                    while ($scheduleRow = $dayScheduleStmt->fetch(PDO::FETCH_ASSOC)) {
                        $schedulesByAssignment[$scheduleKey][ucfirst(strtolower(trim($scheduleRow['day'])))] = $scheduleRow;
                    }
                }
                $allSchedules = $isShiftingEmployee ? [] : $schedulesByAssignment[$scheduleKey];
                $shiftingDay = $shiftingDaysMeta[$logDateCtr] ?? [];
                $punchReview = dtrShiftingReviewLabel($shiftingDay);
                $isCompleteShiftingDay = $isShiftingEmployee && !empty($shiftingDaysMeta[$logDateCtr]['has_complete_shift']);

                $is_biometric = !empty($studData_row['biometric_id']);
                $bio_am_in = false;
                $bio_am_out = false;
                $bio_pm_in = false;
                $bio_pm_out = false;
                $has_overnight_bio_out = false;

                $bio_logs = $is_biometric ? ($allBioLogs[$logDateCtr] ?? []) : [];
                if ($is_biometric && !$isShiftingEmployee) {

                    foreach ($bio_logs as $log) {
                        if (!empty($log['time_in']) && $log['time_in'] != '00:00:00') {
                            if ($log['time_in'] < '12:00:00' && !$bio_am_in) {
                                $bio_am_in = ['logTime' => $log['time_in'], 'late_status' => 'on'];
                            } else if ($log['time_in'] >= '12:00:00' && !$bio_pm_in) {
                                $bio_pm_in = ['logTime' => $log['time_in'], 'late_status' => 'on'];
                            }
                        }
                    }
                    foreach ($bio_logs as $log) {
                        if (!empty($log['time_out']) && $log['time_out'] != '00:00:00') {
                            $tOut = $log['time_out'];
                            $tIn = $log['time_in'] ?? '';
                            if (!empty($tIn) && $tIn != '00:00:00' && $tIn < '12:00:00' && $tOut >= $tIn) {
                                if ($tOut < '14:00:00' || ($bio_pm_in && $tOut <= $bio_pm_in['logTime'])) {
                                    if (!$bio_am_out) {
                                        $bio_am_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                    }
                                } else if ($tOut >= '15:00:00') {
                                    if (!$bio_pm_out) {
                                        $bio_pm_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                    }
                                } else {
                                    if (!$bio_am_out && !$bio_pm_in) {
                                        $bio_am_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                    } else if (!$bio_pm_out) {
                                        $bio_pm_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                    }
                                }
                            } else if (!empty($tIn) && $tIn != '00:00:00' && $tOut < $tIn) {
                                if (!$bio_pm_out) {
                                    $bio_pm_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                    $has_overnight_bio_out = true;
                                }
                            } else {
                                if ($tOut < '14:00:00' && (!$bio_pm_in || $tOut <= $bio_pm_in['logTime']) && !$bio_am_out) {
                                    $bio_am_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                } else if (!$bio_pm_out) {
                                    $bio_pm_out = ['logTime' => $tOut, 'late_status' => 'on'];
                                }
                            }
                        }
                    }
                    // Safeguards: PM OUT must be after PM IN (unless overnight shift), and cannot duplicate AM OUT
                    if (!$has_overnight_bio_out && $bio_pm_out && $bio_pm_in && strtotime($bio_pm_out['logTime']) <= strtotime($bio_pm_in['logTime'])) {
                        $bio_pm_out = false;
                    }
                    if ($bio_pm_out && $bio_am_out && abs(strtotime($bio_pm_out['logTime']) - strtotime($bio_am_out['logTime'])) < 120) {
                        $bio_pm_out = false;
                    }
                }
                $hasAnyLogs = !empty($bio_am_in) || !empty($bio_am_out) || !empty($bio_pm_in) || !empty($bio_pm_out);
                foreach (['AM IN', 'AM OUT', 'PM IN', 'PM OUT'] as $attendanceFlow) {
                    if (!empty($allPersonnelLogs[$logDateCtr][$attendanceFlow])) {
                        $hasAnyLogs = true;
                        break;
                    }
                }
                $holidayEvent = dtrHolidayForDate($conn, $logDateCtr);
                $isNonWorkingHoliday = dtrIsNonWorkingHoliday($holidayEvent);
                if ($isNonWorkingHoliday) {
                    $allSchedules = [];
                }
            ?>

                <tr>

                    <?php
                    $isWorkingDayHoliday = false;
                    $sc_row3 = null;
                    if (isset($allHolidays[$logDateCtr])) {
                        foreach ($allHolidays[$logDateCtr] as $hol) {
                            if (!$isNonWorkingHoliday && $hol['status'] == 'Add as working day') {
                                $isWorkingDayHoliday = true;
                                $sc_row3 = $hol;
                                break;
                            }
                        }
                    }

                    $timestamp = strtotime($logDateCtr);
                    $dayName = date('l', $timestamp);
                    $dayName2 = substr($dayName, 0, 3);
                    $isRestDay = $dayName2 == 'Sat' || $dayName2 == 'Sun' || $dayName2 == 'Fri';
                    $hasLeave = isset($allLeaves[$logDateCtr]);
                    $leaveRemarks = $hasLeave ? $allLeaves[$logDateCtr] : '';
                    $leaveCode = $allLeaveCodes[$logDateCtr] ?? null;
                    $isLeaveRemark = $hasLeave && (stripos($leaveRemarks, 'leave') !== false || stripos($leaveRemarks, 'vacation') !== false || stripos($leaveRemarks, 'sick') !== false || stripos($leaveCode ?? '', 'LV') !== false);
                    $isWeekendLeave = $isRestDay && $isLeaveRemark;
                    if ($hasLeave && !$isRestDay && !$isNonWorkingHoliday) {
                        $leaveCtr++;
                    }
                    $ps_info = $hasLeave ? dtrCheckPassSlip($conn, $leaveRemarks, $leaveCode) : ['is_pass_slip' => false, 'time_info' => ''];
                    $isPassSlip = $ps_info['is_pass_slip'];
                    $passSlipTimes = $ps_info['time_info'];

                    if ($isWorkingDayHoliday) {
                    ?>
                        <td rowspan="2" <?php if ($isWeekendLeave) { ?>style="background-color: #b8ffd9; font-weight: bold;" <?php } ?> <?php if ($isWeekendLeave && $leaveRemarks !== '') { ?>title="<?php echo htmlspecialchars($leaveRemarks, ENT_QUOTES, 'UTF-8'); ?>" <?php } ?>>
                            <?php
                            echo $displayDateCtr . " <sup>" . $dayName2 . "</sup>";
                            if ($punchReview !== '') {
                                echo '<br><small style="color: #8a4b08; font-weight: bold;">' . htmlspecialchars($punchReview, ENT_QUOTES, 'UTF-8') . '</small>';
                            }
                            if ($holidayEvent && (!$isNonWorkingHoliday || $hasAnyLogs)) {
                                echo '<br>' . dtrHolidayMarker(dtrHolidayLabel($holidayEvent));
                            }
                            if ($isWeekendLeave) {
                                echo '<br><small style="color: #0b6623; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;">LEAVE</small>';
                            }
                            if ($isPassSlip) {
                                $ps_tip = $leaveRemarks !== '' ? $leaveRemarks : 'PASS SLIP';
                                if (!empty($passSlipTimes)) {
                                    $ps_tip .= ' (' . $passSlipTimes . ')';
                                }
                                echo '<br><small style="color: #0056b3; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;" title="' . htmlspecialchars($ps_tip, ENT_QUOTES, 'UTF-8') . '">PASS SLIP' . (!empty($passSlipTimes) ? '<br>' . $passSlipTimes : '') . '</small>';
                            }
                            ?>
                        </td>
                    <?php } else { ?>

                        <td <?php if ($isWeekendLeave) { ?>style="background-color: #b8ffd9; font-weight: bold;" <?php } ?> <?php if ($isWeekendLeave && $leaveRemarks !== '') { ?>title="<?php echo htmlspecialchars($leaveRemarks, ENT_QUOTES, 'UTF-8'); ?>" <?php } ?>>
                            <?php
                            echo $displayDateCtr . " <sup>" . $dayName2 . "</sup>";
                            if ($punchReview !== '') {
                                echo '<br><small style="color: #8a4b08; font-weight: bold;">' . htmlspecialchars($punchReview, ENT_QUOTES, 'UTF-8') . '</small>';
                            }
                            if ($holidayEvent && (!$isNonWorkingHoliday || $hasAnyLogs)) {
                                echo '<br>' . dtrHolidayMarker(dtrHolidayLabel($holidayEvent));
                            }
                            if ($isWeekendLeave) {
                                echo '<br><small style="color: #0b6623; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;">LEAVE</small>';
                            }
                            if ($isPassSlip) {
                                $ps_tip = $leaveRemarks !== '' ? $leaveRemarks : 'PASS SLIP';
                                if (!empty($passSlipTimes)) {
                                    $ps_tip .= ' (' . $passSlipTimes . ')';
                                }
                                echo '<br><small style="color: #0056b3; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;" title="' . htmlspecialchars($ps_tip, ENT_QUOTES, 'UTF-8') . '">PASS SLIP' . (!empty($passSlipTimes) ? '<br>' . $passSlipTimes : '') . '</small>';
                            }
                            ?>
                        </td>

                    <?php } ?>

                    <?php
                    if ($isNonWorkingHoliday && !$hasAnyLogs) { ?>
                        <td colspan="8" style="background-color: #dcfce7; text-align: center;">
                            <?php echo dtrHolidayMarker(dtrHolidayLabel($holidayEvent)); ?>
                        </td>
                    <?php } elseif (!$hasAnyLogs && $isRestDay && (!$hasLeave || $isLeaveRemark)) { ?>
                        <td colspan="8" style="background-color: #ececec;">
                            <center><strong><?php echo strtoupper(implode(' ', str_split($dayName))); ?></strong></center>
                        </td>
                    <?php } else if (!$isNonWorkingHoliday && $hasLeave && (!$isRestDay || !$isLeaveRemark) && !($isPassSlip && $hasAnyLogs)) {
                        $leaveCtr = $leaveCtr + 1;
                    ?>
                        <td colspan="8" style="background-color: #b8ffd9;">
                            <center><strong><?php echo htmlspecialchars($leaveRemarks, ENT_QUOTES, 'UTF-8'); ?></strong></center>
                        </td>
                        <?php } else {
                        $isRegularHoliday = false;
                        $sc_row = null;
                        if (isset($allHolidays[$logDateCtr])) {
                            foreach ($allHolidays[$logDateCtr] as $hol) {
                                if (
                                    $hol['status'] != 'Add as working day'
                                    && stripos($hol['act_type'] ?? '', 'holiday') === false
                                    && stripos($hol['event_title'] ?? '', 'holiday') === false
                                ) {
                                    $isRegularHoliday = true;
                                    $sc_row = $hol;
                                    break;
                                }
                            }
                        }

                        if (!$holidayEvent && $isRegularHoliday && !$hasAnyLogs) {
                        ?>
                            <td colspan="8" style="background-color: #ffbac5;">
                                <center><strong><?php echo htmlspecialchars($sc_row['event_title'], ENT_QUOTES, 'UTF-8'); ?></strong></center>
                            </td>
                        <?php } else if (!$hasAnyLogs && $logDateCtr < date('Y-m-d') && !$isRestDay) {
                            $amAbsentCtr++;
                            $pmAbsentCtr++;
                        ?>
                            <td colspan="8" style="background-color: #ffe6e6;">
                                <center><strong>ABSENT</strong></center>
                            </td>
                        <?php } else { ?>

                            <!-- AM IN -->
                            <td>
                                <?php
                                $studLogs_AM_IN_row = $allPersonnelLogs[$logDateCtr]['AM IN'] ?? null;
                                $has_am_in = !empty($studLogs_AM_IN_row);
                                if (!$has_am_in && $is_biometric && !empty($bio_am_in)) {
                                    $studLogs_AM_IN_row = $bio_am_in;
                                    $has_am_in = true;
                                }
                                ?>

                                <?php
                                if ($has_am_in) {
                                    $str_time_am_in = date("H:i:s", strtotime($studLogs_AM_IN_row['logTime']));
                                    $str_time_am_in = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_am_in);
                                    sscanf($str_time_am_in, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_am_in = ($hours * 3600) + $minutes * 60 + $seconds;
                                ?>

                                    <?php
                                    if (!$isRestDay && $studLogs_AM_IN_row['late_status'] === 'on' && !empty($allSchedules[$dayName]['am_IN']) && strtotime($allSchedules[$dayName]['am_IN']) !== false) {
                                        $sq_row = $allSchedules[$dayName] ?? null;
                                        $str_time_sched_am_in_late = date("H:i:s", strtotime($sq_row['am_IN']));
                                        $str_time_sched_am_in_late = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_am_in_late);
                                        sscanf($str_time_sched_am_in_late, "%d:%d:%d", $hours, $minutes, $seconds);
                                        $time_seconds_time_am_in_late = ($hours * 3600) + $minutes * 60 + $seconds;

                                        $am_in_late_min = ($time_seconds_time_am_in - $time_seconds_time_am_in_late) / 60;

                                        if ($am_in_late_min <= 15) {
                                            $dailyLate = $dailyLate + 0;
                                            $amPresentCtr = $amPresentCtr + 1;
                                    ?>
                                            <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_AM_IN_row['logTime'])); ?> ]</p>
                                        <?php
                                        } else {
                                            $grandTotalamLateMin = $grandTotalamLateMin + $am_in_late_min;
                                            $amLateCtr = $amLateCtr + 1;
                                            $amPresentCtr = $amPresentCtr + 1;
                                            $dailyLate = $dailyLate + $am_in_late_min;
                                        ?>
                                            <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Late [ <?php echo date('h:i:s A', strtotime($studLogs_AM_IN_row['logTime'])); ?> ]</p>
                                        <?php } ?>
                                    <?php } else {
                                        $dailyLate = $dailyLate + 0;
                                        $amPresentCtr = $amPresentCtr + 1;
                                    ?>
                                        <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_AM_IN_row['logTime'])); ?> ]</p>
                                    <?php } ?>

                                <?php } else {
                                    $time_seconds_time_am_in = 0;
                                    if ($isCompleteShiftingDay) {
                                        $amPresentCtr = $amPresentCtr + 1;
                                    ?>
                                        <p style="margin: 0px;">--:--</p>
                                    <?php } else {
                                        if (!$isRestDay && empty($shiftingDay['missing_in'])) $amAbsentCtr = $amAbsentCtr + 1; ?>
                                        <p style="margin: 0px;"><?php echo (!$isNonWorkingHoliday && $logDateCtr < date('Y-m-d') && !$isRestDay && !$isShiftingEmployee && empty($allPersonnelLogs[$logDateCtr]['AM OUT']) && empty($bio_am_out)) ? 'ABSENT' : '--:--'; ?></p>
                                    <?php }
                                } ?>
                            </td>

                            <!-- AM OUT -->
                            <td>
                                <?php
                                $studLogs_AM_OUT_row = $allPersonnelLogs[$logDateCtr]['AM OUT'] ?? null;
                                $has_am_out = !empty($studLogs_AM_OUT_row);
                                if (!$has_am_out && $is_biometric && !empty($bio_am_out)) {
                                    $studLogs_AM_OUT_row = $bio_am_out;
                                    $has_am_out = true;
                                }
                                ?>

                                <?php
                                if ($has_am_out) {
                                    $str_time_am_out = date("H:i:s", strtotime($studLogs_AM_OUT_row['logTime']));
                                    $str_time_am_out = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_am_out);
                                    sscanf($str_time_am_out, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_am_out = ($hours * 3600) + $minutes * 60 + $seconds;
                                ?>

                                    <?php
                                    if (!$isRestDay && $studLogs_AM_OUT_row['late_status'] === 'on' && !empty($allSchedules[$dayName]['am_OUT']) && strtotime($allSchedules[$dayName]['am_OUT']) !== false) {
                                        $sq_row = $allSchedules[$dayName] ?? null;
                                        $str_time_sched_am_out_utime = date("H:i:s", strtotime($sq_row['am_OUT']));
                                        $str_time_sched_am_out_utime = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_am_out_utime);
                                        sscanf($str_time_sched_am_out_utime, "%d:%d:%d", $hours, $minutes, $seconds);
                                        $time_seconds_time_am_out_utime = ($hours * 3600) + $minutes * 60 + $seconds;

                                        $am_out_utime_min = ($time_seconds_time_am_out_utime - $time_seconds_time_am_out) / 60;
                                        $grandTotalamUTimeMin = $grandTotalamUTimeMin + $am_out_utime_min;
                                        $amUTimeCtr = $amUTimeCtr + 1;
                                        $dailyUTime = $dailyUTime + $am_out_utime_min;
                                    ?>
                                        <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Undertime [ <?php echo date('h:i:s A', strtotime($studLogs_AM_OUT_row['logTime'])); ?> ]</p>
                                    <?php } else {
                                        $dailyUTime = $dailyUTime + 0; ?>
                                        <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_AM_OUT_row['logTime'])); ?> ]</p>
                                    <?php } ?>

                                    <?php } else {
                                    $time_seconds_time_am_out = 0;
                                    $chk_has_pm_out = !empty($bio_pm_out) || isset($allPersonnelLogs[$logDateCtr]['PM OUT']);
                                    if ($chk_has_pm_out and $has_am_in) {
                                    } else if (!$isRestDay && !$isNonWorkingHoliday && $logDateCtr < date('Y-m-d') && !$isPassSlip && $has_am_in && !$chk_has_pm_out) {
                                        $grandTotalamUTimeMin += 240;
                                        $amUTimeCtr += 1;
                                        $dailyUTime += 240;
                                    ?>
                                        <p style="background-color: #ffe57e; margin: 0px;">No Out (4h UT)</p>
                                    <?php } else { ?>
                                        <p style="margin: 0px;">--:--</p>
                                <?php }
                                } ?>
                            </td>

                            <!-- PM IN -->
                            <td>
                                <?php
                                $studLogs_PM_IN_row = $allPersonnelLogs[$logDateCtr]['PM IN'] ?? null;
                                $has_pm_in = !empty($studLogs_PM_IN_row);
                                if (!$has_pm_in && $is_biometric && !empty($bio_pm_in)) {
                                    $studLogs_PM_IN_row = $bio_pm_in;
                                    $has_pm_in = true;
                                }
                                ?>

                                <?php
                                if ($has_pm_in) {
                                    $str_time_pm_in = date("H:i:s", strtotime($studLogs_PM_IN_row['logTime']));
                                    $str_time_pm_in = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_pm_in);
                                    sscanf($str_time_pm_in, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_pm_in = ($hours * 3600) + $minutes * 60 + $seconds;
                                ?>

                                    <?php
                                    if (!$isRestDay && $studLogs_PM_IN_row['late_status'] === 'on' && !empty($allSchedules[$dayName]['pm_IN']) && strtotime($allSchedules[$dayName]['pm_IN']) !== false) {
                                        $sq_row = $allSchedules[$dayName] ?? null;
                                        $str_time_sched_pm_in_late = date("H:i:s", strtotime($sq_row['pm_IN']));
                                        $str_time_sched_pm_in_late = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_pm_in_late);
                                        sscanf($str_time_sched_pm_in_late, "%d:%d:%d", $hours, $minutes, $seconds);
                                        $time_seconds_time_pm_in_late = ($hours * 3600) + $minutes * 60 + $seconds;

                                        $pm_in_late_min = ($time_seconds_time_pm_in - $time_seconds_time_pm_in_late) / 60;

                                        if ($pm_in_late_min <= 15) {
                                            $dailyLate = $dailyLate + 0;
                                            $pmPresentCtr = $pmPresentCtr + 1;
                                    ?>
                                            <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_PM_IN_row['logTime'])); ?> ]</p>
                                        <?php
                                        } else {
                                            $grandTotalpmLateMin = $grandTotalpmLateMin + $pm_in_late_min;
                                            $pmLateCtr = $pmLateCtr + 1;
                                            $pmPresentCtr = $pmPresentCtr + 1;
                                            $dailyLate = $dailyLate + $pm_in_late_min;
                                        ?>
                                            <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Late [ <?php echo date('h:i:s A', strtotime($studLogs_PM_IN_row['logTime'])); ?> ]</p>
                                        <?php } ?>
                                    <?php } else {
                                        $dailyLate = $dailyLate + 0;
                                        $pmPresentCtr = $pmPresentCtr + 1;
                                    ?>
                                        <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_PM_IN_row['logTime'])); ?> ]</p>
                                    <?php } ?>

                                    <?php } else {
                                    $time_seconds_time_pm_in = 0;
                                    $chk_has_pm_out = !empty($bio_pm_out) || isset($allPersonnelLogs[$logDateCtr]['PM OUT']);
                                    if (($chk_has_pm_out and $has_am_in) || $isCompleteShiftingDay) {
                                        $pmPresentCtr = $pmPresentCtr + 1;
                                        if ($isCompleteShiftingDay && !($chk_has_pm_out && $has_am_in)) {
                                            echo '<p style="margin: 0px;">--:--</p>';
                                        }
                                    } else {
                                        if (!$isRestDay && empty($shiftingDay['missing_in'])) $pmAbsentCtr = $pmAbsentCtr + 1;
                                    ?>
                                        <p style="margin: 0px;"><?php echo (!$isNonWorkingHoliday && $logDateCtr < date('Y-m-d') && !$isRestDay && !$isShiftingEmployee && !$chk_has_pm_out) ? 'ABSENT' : '--:--'; ?></p>
                                <?php }
                                } ?>
                            </td>

                            <!-- PM OUT -->
                            <td>
                                <?php
                                $studLogs_PM_OUT_row = $allPersonnelLogs[$logDateCtr]['PM OUT'] ?? null;
                                $has_pm_out = !empty($studLogs_PM_OUT_row);
                                if (!$has_pm_out && $is_biometric && !empty($bio_pm_out)) {
                                    $studLogs_PM_OUT_row = $bio_pm_out;
                                    $has_pm_out = true;
                                }
                                ?>

                                <?php
                                if ($has_pm_out) {
                                    $str_time_pm_out = date("H:i:s", strtotime($studLogs_PM_OUT_row['logTime']));
                                    $str_time_pm_out = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_pm_out);
                                    sscanf($str_time_pm_out, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_pm_out = ($hours * 3600) + $minutes * 60 + $seconds;

                                    $sq_row = $allSchedules[$dayName] ?? null;
                                    $hasPmOutSchedule = !empty($sq_row['pm_OUT']) && strtotime($sq_row['pm_OUT']) !== false;
                                    $time_seconds_time_pm_out_utime = null;
                                    if ($hasPmOutSchedule) {
                                        $str_time_sched_pm_out_utime = date("H:i:s", strtotime($sq_row['pm_OUT']));
                                        sscanf($str_time_sched_pm_out_utime, "%d:%d:%d", $hours, $minutes, $seconds);
                                        $time_seconds_time_pm_out_utime = ($hours * 3600) + $minutes * 60 + $seconds;
                                    }

                                    // Check for Overtime (Direct Credit for Rest Days / Weekends & Post-Shift Weekday Overtime)
                                    $overtime_sec = computeDayOvertimeSeconds(
                                        $isRestDay,
                                        $hasAnyLogs ?? false,
                                        $time_seconds_time_pm_out_utime,
                                        $time_seconds_time_pm_out,
                                        $time_seconds_time_am_in ?? null,
                                        $time_seconds_time_am_out ?? null,
                                        $time_seconds_time_pm_in ?? null,
                                        $bio_logs ?? [],
                                        $is_biometric ?? false
                                    );
                                    $overtimeState = overtimeDtrDay($overtimeData, $logDateCtr, max(0, $overtime_sec / 60), $isRestDay);
                                    $dailyOvertime = $overtimeState['minutes'];
                                    $dailyOvertimeLabel = $overtimeState['label'];
                                    $grandTotalOvertimeMin += $dailyOvertime;

                                    if (!$isRestDay && $studLogs_PM_OUT_row['late_status'] == "on" && $hasPmOutSchedule) {
                                        $pm_out_utime_min = ($time_seconds_time_pm_out_utime - $time_seconds_time_pm_out) / 60;
                                        $grandTotalpmUTimeMin = $grandTotalpmUTimeMin + $pm_out_utime_min;
                                        $pmUTimeCtr = $pmUTimeCtr + 1;
                                        $dailyUTime = $dailyUTime + $pm_out_utime_min;
                                ?>
                                        <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Undertime [ <?php echo date('h:i:s A', strtotime($studLogs_PM_OUT_row['logTime'])); ?> ]</p>
                                    <?php } else {
                                        $dailyUTime = $dailyUTime + 0;
                                    ?>
                                        <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo date('h:i:s A', strtotime($studLogs_PM_OUT_row['logTime'])); ?> ]</p>
                                    <?php } ?>

                                <?php } else {
                                    $time_seconds_time_pm_out = 0;
                                    if (!$isRestDay && !$isNonWorkingHoliday && $logDateCtr < date('Y-m-d') && !$isPassSlip && $has_pm_in) {
                                        $grandTotalpmUTimeMin += 240;
                                        $pmUTimeCtr += 1;
                                        $dailyUTime += 240;
                                ?>
                                        <p style="background-color: #ffe57e; margin: 0px;">No Out (4h UT)</p>
                                <?php } else { ?>
                                    <p style="margin: 0px;">--:--</p>
                                <?php }
                                } ?>
                            </td>

                            <?php
                            $dailyWorkedSec = $shiftingDay['worked_seconds'] ?? computeDetailedDtrDayWorkedSeconds(
                                !empty($has_am_in),
                                (int)($time_seconds_time_am_in ?? 0),
                                !empty($has_am_out),
                                (int)($time_seconds_time_am_out ?? 0),
                                !empty($has_pm_in),
                                (int)($time_seconds_time_pm_in ?? 0),
                                !empty($has_pm_out),
                                (int)($time_seconds_time_pm_out ?? 0) + (!empty($shiftingDaysMeta[$logDateCtr]['pm_out_extra_day']) ? 86400 : 0),
                                $isShiftingEmployee
                            );
                            $grandTotalWorkedSec += $dailyWorkedSec;

                            if ($isWorkingDayHoliday) {
                            ?>
                                <!-- Late -->
                                <td rowspan="2">
                                    <?php echo round($dailyLate) . ' minute(s)'; ?>
                                </td>

                                <!-- Undertime -->
                                <td rowspan="2">
                                    <?php echo round($dailyUTime) . ' minute(s)'; ?>
                                </td>

                                <!-- Overtime -->
                                <td rowspan="2">
                                    <?php echo (isset($dailyOvertime) ? $dailyOvertime : 0) . ' minute(s)'; ?>
                                    <?php if ($dailyOvertimeLabel !== '') echo '<br><strong>' . htmlspecialchars($dailyOvertimeLabel, ENT_QUOTES, 'UTF-8') . '</strong>'; ?>
                                </td>

                                <!-- Hours Worked -->
                                <td rowspan="2">
                                    <?php echo formatWorkedSecondsHm($dailyWorkedSec, true); ?>
                                </td>
                            <?php } else { ?>
                                <!-- Late -->
                                <td>
                                    <?php echo round($dailyLate) . ' minute(s)'; ?>
                                </td>

                                <!-- Undertime -->
                                <td>
                                    <?php echo round($dailyUTime) . ' minute(s)'; ?>
                                </td>

                                <!-- Overtime -->
                                <td>
                                    <?php echo (isset($dailyOvertime) ? $dailyOvertime : 0) . ' minute(s)'; ?>
                                    <?php if ($dailyOvertimeLabel !== '') echo '<br><strong>' . htmlspecialchars($dailyOvertimeLabel, ENT_QUOTES, 'UTF-8') . '</strong>'; ?>
                                </td>

                                <!-- Hours Worked -->
                                <td>
                                    <?php echo formatWorkedSecondsHm($dailyWorkedSec, true); ?>
                                </td>
                            <?php } ?>

                    <?php }
                    } ?>
                </tr>

                <?php
                if ($isWorkingDayHoliday) {
                ?>
                    <tr>
                        <td colspan="4" style="background-color: #b8ffd9;">
                            <center><small><?php echo htmlspecialchars(strtoupper($sc_row3['event_title']), ENT_QUOTES, 'UTF-8'); ?></small></center>
                        </td>
                    </tr>
                <?php } ?>
            <?php } ?>

            <?php
            $amLate = isset($grandTotalamLateMin) ? (float)$grandTotalamLateMin : 0;
            $pmLate = isset($grandTotalpmLateMin) ? (float)$grandTotalpmLateMin : 0;
            $grandTotalLateMin = $amLate + $pmLate;
            $final_lateHr = floor($grandTotalLateMin / 60);
            $final_lateMin = round(fmod($grandTotalLateMin, 60));

            $amUTime = isset($grandTotalamUTimeMin) ? (float)$grandTotalamUTimeMin : 0;
            $pmUTime = isset($grandTotalpmUTimeMin) ? (float)$grandTotalpmUTimeMin : 0;
            $grandTotalUTimeMin = $amUTime + $pmUTime;
            $final_uTimeHr = floor($grandTotalUTimeMin / 60);
            $final_uTimeMin = round(fmod($grandTotalUTimeMin, 60));
            ?>

            <tr>
                <td colspan="5"><strong class="pull-right">TOTAL</strong></td>
                <td style="background-color: lightgoldenrodyellow;"><strong><?php echo round($grandTotalLateMin); ?> minute(s)</strong></td>
                <td style="background-color: lightgoldenrodyellow;"><strong><?php echo round($grandTotalUTimeMin); ?> minute(s)</strong></td>
                <td style="background-color: lightgoldenrodyellow;"><strong><?php echo (isset($grandTotalOvertimeMin) ? $grandTotalOvertimeMin : 0); ?> minute(s)</strong></td>
                <td style="background-color: lightgoldenrodyellow;"><strong><?php echo formatWorkedSecondsHm($grandTotalWorkedSec); ?></strong></td>
            </tr>
        </table>

        <table id="myTable" style="margin-top: 12px;">
            <thead>
                <tr>
                    <th colspan="16">
                        <center>M O N T H L Y &nbsp;&nbsp;&nbsp; S U M M A R Y</center>
                    </th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td colspan="3"><strong>Days Present</strong></td>
                    <td colspan="4"><strong>Late</strong></td>
                    <td colspan="4"><strong>Undertime</strong></td>
                    <td colspan="3"><strong>Days Absent</strong></td>
                    <td><strong>
                            <center>Leave / OB / RD</center>
                        </strong></td>
                    <td><strong>
                            <center>Total Hours</center>
                        </strong></td>
                </tr>

                <tr>
                    <td style="width: 6%; font-size: small;">AM</td>
                    <td style="width: 6%; font-size: small;">PM</td>
                    <td style="width: 6%; font-size: small;">Total</td>

                    <td style="width: 4%; font-size: small;">AM</td>
                    <td style="width: 4%; font-size: small;">PM</td>
                    <td style="width: 4%; font-size: small;">Total #</td>
                    <td style="width: 11%; font-size: small;">Total Time</td>

                    <td style="width: 4%; font-size: small;">AM</td>
                    <td style="width: 4%; font-size: small;">PM</td>
                    <td style="width: 4%; font-size: small;">Total #</td>
                    <td style="width: 11%; font-size: small;">Total Time</td>

                    <td style="width: 6%; font-size: small;">AM</td>
                    <td style="width: 6%; font-size: small;">PM</td>
                    <td style="width: 6%; font-size: small;">Total</td>

                    <td rowspan="2" style="width: 9%; font-size: 22px;">
                        <center><strong><?php if ($leaveCtr <= 1) {
                                            echo $leaveCtr . ' <small style="font-size: 12px;">day</small>';
                                        } else {
                                            echo $leaveCtr . ' <small style="font-size: 12px;">days</small>';
                                        } ?> </strong></center>
                    </td>
                    <td rowspan="2" style="width: 9%; font-size: 16px;">
                        <center><strong><?php echo formatWorkedSecondsHm($grandTotalWorkedSec); ?></strong></center>
                    </td>
                </tr>

                <tr>
                    <td><?php echo $amPresentCtr; ?></td>
                    <td><?php echo $pmPresentCtr; ?></td>
                    <td><?php echo ($amPresentCtr + $pmPresentCtr) / 2 ?></td>

                    <td><?php echo $amLateCtr; ?></td>
                    <td><?php echo $pmLateCtr; ?></td>
                    <td><?php echo ($amLateCtr + $pmLateCtr); ?></td>
                    <td><small><?php echo  round($grandTotalLateMin) . ' min(s) | ' . $final_lateHr . ':' . str_pad($final_lateMin, 2, '0', STR_PAD_LEFT); ?> hr(s)</small></td>

                    <td><?php echo $amUTimeCtr; ?></td>
                    <td><?php echo $pmUTimeCtr; ?></td>
                    <td><?php echo ($amUTimeCtr + $pmUTimeCtr); ?></td>
                    <td><small><?php echo  round($grandTotalUTimeMin) . ' min(s) | ' . $final_uTimeHr . ':' . str_pad($final_uTimeMin, 2, '0', STR_PAD_LEFT); ?> hr(s)</small></td>

                    <td><?php echo $amAbsentCtr; ?></td>
                    <td><?php echo $pmAbsentCtr; ?></td>
                    <td><?php echo ($amAbsentCtr + $pmAbsentCtr) / 2; ?></td>
                </tr>

                <tr>
                    <td colspan="16">
                        <br />
                        <center>***THIS IS A SYSTEM GENERATED REPORT***</center>
                        <br />
                    </td>
                </tr>
            </tbody>
        </table>

        <?php include('footer_print.php'); ?>

        <h1 class="pb"></h1>

    <?php } ?>

<?php if (isset($__dtrRenderedCount) && $__dtrRenderedCount === 0): ?>
<div style="max-width:640px;margin:60px auto;padding:28px 32px;border:1px solid #d1d5db;border-radius:8px;background:#fff;font-family:Arial,sans-serif;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 10px;color:#1f2937;">No Active Personnel Found</h3>
    <p style="margin:0 0 16px;color:#4b5563;line-height:1.5;">
        No active personnel matched the selected office and period. Personnel with a recorded <strong>Separation Date</strong> or <strong>Separated/Inactive</strong> employment status are automatically excluded from DTR printouts.
    </p>
    <button type="button" onclick="window.close();" style="padding:8px 18px;border:none;border-radius:4px;background:#0d6efd;color:#fff;cursor:pointer;font-size:14px;">Close Preview</button>
</div>
<?php endif; ?>
</body>

</html>