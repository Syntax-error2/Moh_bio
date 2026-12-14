<!DOCTYPE html>
<html>

<?php
include('session.php');
require_once __DIR__ . '/dtr_day_status.php';
//error_reporting(0);

$get_RFTag_id = $_GET['RFTag_id'] ?? '';
$selectedMM = substr($_GET['dateFrom'], 5, 2);
$selectedYYYY = substr($_GET['dateFrom'], 0, 4);
$grandTotalWorkedSec = 0;

$grandTotalamLateMin = 0;
$grandTotalpmLateMin = 0;

$grandTotalamUTimeMin = 0;
$grandTotalpmUTimeMin = 0;


if ($selectedMM == "01") {

    $mmWords = "January";
    $MMmaxDay = 32;
}

if ($selectedMM == "02") {
    $mmWords = "February";

    $leap = date('L', mktime(0, 0, 0, 1, 1, $selectedYYYY));

    if ($leap == 0) {
        $MMmaxDay = 29;
    } else {
        $MMmaxDay = 30;
    }
}


if ($selectedMM == "03") {
    $mmWords = "March";
    $MMmaxDay = 32;
}


if ($selectedMM == "04") {
    $mmWords = "April";
    $MMmaxDay = 31;
}


if ($selectedMM == "05") {
    $mmWords = "May";
    $MMmaxDay = 32;
}


if ($selectedMM == "06") {
    $mmWords = "June";
    $MMmaxDay = 31;
}



if ($selectedMM == "07") {
    $mmWords = "July";
    $MMmaxDay = 32;
}


if ($selectedMM == "08") {
    $mmWords = "August";
    $MMmaxDay = 32;
}


if ($selectedMM == "09") {
    $mmWords = "September";
    $MMmaxDay = 31;
}


if ($selectedMM == "10") {
    $mmWords = "October";
    $MMmaxDay = 32;
}


if ($selectedMM == "11") {
    $mmWords = "November";
    $MMmaxDay = 31;
}


if ($selectedMM == "12") {
    $mmWords = "December";
    $MMmaxDay = 32;
}

$classData = "<strong>Class - Type:</strong> ";

include('header_print.php');

?>

<body>

    <?php include('header_print_letterHead.php'); ?>


    <?php
    if (trim((string)($_GET['RFTag_id'] ?? '')) === '') { exit('A personnel identifier is required.'); }
    $studData_query = $conn->prepare('SELECT * FROM personnels WHERE RFTag_id = ?');
    $studData_query->execute([$get_RFTag_id]);
    $studData_row = $studData_query->fetch();
    if (!$studData_row) { exit('No matching personnel record for this DTR.'); }



    ?>

    <br />


    <table style="width: 100%;">

        <tr style="font-size: large;" style="border: none;">


            <td style="width: 40%; border: none;" colspan="2">
                <strong><?php
                        $emp_stat_query = $conn->query("select * from emp_status WHERE empStat_id='$studData_row[empStat_id]'");
                        $es_row = $emp_stat_query->fetch();
                        echo strtoupper($es_row['emp_stat_name'] ?? ''); ?></strong><br />
                <small>Employment Status</small>
            </td>

            <td style="width: 40%; border: none;" colspan="2">
                <strong><?php
                        $emp_stat_query = $conn->query("select * from dept_offices WHERE do_id='$studData_row[do_id]'");
                        $es_row = $emp_stat_query->fetch();
                        echo strtoupper($es_row['dept_office_name'] ?? ''); ?></strong><br />
                <small>Department / Office</small>
            </td>

        </tr>

        <tr>
            <td style="width: 70%; border: none;" colspan="2">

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
                        ?></strong><br />
                <small>Employee</small>

            </td>

            <td style="width: 30%; border: none;">
                <strong><?php echo strtoupper($mmWords); ?></strong><br />
                <small>Month Covered</small>

            </td>
        </tr>
    </table>


    <table id="myTable">

        <tr style="font-weight: light; font-size: 14px">

            <td style="width:8%;">
                <center><strong>DATE</strong></center>
            </td>

            <td style="width:16%;">
                <center><strong>AM IN</strong></center>
            </td>
            <td style="width:16%;">
                <center><strong>AM OUT</strong></center>
            </td>
            <td style="width:16%;">
                <center><strong>PM IN</strong></center>
            </td>
            <td style="width:16%;">
                <center><strong>PM OUT</strong></center>
            </td>
            <td style="width:6%;">
                <center><strong>Time Rendered</strong></center>
            </td>
            <td style="width:8%;">
                <center><strong>OT IN</strong></center>
            </td>
            <td style="width:8%;">
                <center><strong>OT OUT</strong></center>
            </td>
            <td style="width:6%;">
                <center><strong>OT Time Rendered</strong></center>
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


        for ($d = 1; $d < $MMmaxDay; $d++) {



            if ($d < 10) {
                $logDateCtr = $selectedMM . '/0' . $d . '/' . $selectedYYYY;
            } else {
                $logDateCtr = $selectedMM . '/' . $d . '/' . $selectedYYYY;
            }

        ?>

            <tr>


                <?php
                $SC_query3 = $conn->query("select * FROM activity_calendar WHERE completeDate='$logDateCtr' AND status='Display to DTR'");
                $timestamp = strtotime($logDateCtr);
                $dayName = date('l', $timestamp);
                $dayName2 = substr($dayName, 0, 3);
                $logDateISO = date('Y-m-d', strtotime($logDateCtr));
                $isRestDay = ($dayName2 == 'Fri' || $dayName2 == 'Sat' || $dayName2 == 'Sun');
                $holidayRow = dtrHolidayForDate($conn, date('Y-m-d', $timestamp));
                $isNonWorkingHoliday = dtrIsNonWorkingHoliday($holidayRow);
                $studLogs_sat_query = $conn->query("SELECT logTime FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND (logDate='$logDateCtr' OR logDate='$logDateISO') AND logFlow IN ('AM IN', 'AM OUT', 'PM IN', 'PM OUT')");
                $hasAttendance = false; while ($_satR = $studLogs_sat_query->fetch(PDO::FETCH_ASSOC)) { if (dtrIsValidPunchTime($_satR['logTime'] ?? '')) { $hasAttendance = true; break; } }

                $studLogs_remarks_query = $conn->query("SELECT * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND (logDate='$logDateCtr' OR logDate='$logDateISO') AND (remarks!='' AND remarks!='Updated' AND remarks!='Inserted' AND remarks!='24hrs' AND remarks!='Biometric Overnight Out')");
                $SRQ_row = $studLogs_remarks_query->fetch();
                $hasRemark = !empty($SRQ_row);
                $remarkText = $hasRemark ? trim($SRQ_row['remarks'] ?? '') : '';
                $isLeaveRemark = $hasRemark && (stripos($remarkText, 'leave') !== false || stripos($remarkText, 'vacation') !== false || stripos($remarkText, 'sick') !== false);
                $isWeekendLeave = $isRestDay && $isLeaveRemark;

                if (!$holidayRow && $SC_query3->rowCount() > 0) {
                ?>
                    <td rowspan="2" <?php if ($isWeekendLeave) { ?>style="background-color: #b8ffd9; font-weight: bold;" <?php } ?> <?php if ($isWeekendLeave && $remarkText !== '') { ?>title="<?php echo htmlspecialchars($remarkText, ENT_QUOTES, 'UTF-8'); ?>" <?php } ?>>
                        <?php
                        echo substr($logDateCtr, 0, 6) . substr($logDateCtr, 8, 2) . " <sup>" . $dayName2 . "</sup>";
                      if ($holidayRow && (!$isNonWorkingHoliday || $hasAttendance)) {
                          echo '<br>' . dtrHolidayMarker(dtrHolidayLabel($holidayRow));
                      }
                        if ($isWeekendLeave) {
                            echo '<br><small style="color: #0b6623; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;">LEAVE</small>';
                        }
                        ?>
                    </td>
                <?php } else { ?>
                    <td <?php if ($isWeekendLeave) { ?>style="background-color: #b8ffd9; font-weight: bold;" <?php } ?> <?php if ($isWeekendLeave && $remarkText !== '') { ?>title="<?php echo htmlspecialchars($remarkText, ENT_QUOTES, 'UTF-8'); ?>" <?php } ?>>
                        <?php
                        echo substr($logDateCtr, 0, 6) . substr($logDateCtr, 8, 2) . " <sup>" . $dayName2 . "</sup>";
                      if ($holidayRow && (!$isNonWorkingHoliday || $hasAttendance)) {
                          echo '<br>' . dtrHolidayMarker(dtrHolidayLabel($holidayRow));
                      }
                        if ($isWeekendLeave) {
                            echo '<br><small style="color: #0b6623; font-weight: bold; font-size: 8px; display: block; line-height: 1.1;">LEAVE</small>';
                        }
                        ?>
                    </td>
                <?php } ?>

                <?php
                if ($isNonWorkingHoliday && !$hasAttendance) { ?>
                    <td colspan="5" style="background-color: #dcfce7; text-align: center;">
                      <?php echo dtrHolidayMarker(dtrHolidayLabel($holidayRow)); ?>
                    </td>
                  <?php } elseif (!$hasAttendance && $isRestDay && (!$hasRemark || $isLeaveRemark)) { ?>

                    <td colspan="5" style="background-color: #ececec;">
                        <center><strong><?php echo strtoupper(implode(' ', str_split($dayName))); ?></strong></center>
                    </td>

                <?php } else if (!$isNonWorkingHoliday && $hasRemark && (!$isRestDay || !$isLeaveRemark)) { ?>
                    <td colspan="5" style="background-color: #b8ffd9;">
                        <center><strong><?php echo htmlspecialchars($remarkText, ENT_QUOTES, 'UTF-8'); ?></strong></center>
                    </td>

                    <?php } else {

                    $SC_query = $conn->query("select * FROM activity_calendar WHERE completeDate='$logDateCtr' AND status!='Display to DTR'");

                    if (!$holidayRow && $SC_query->rowCount() > 0) {
                        $SC_row = $SC_query->fetch();
                    ?>

                        <td colspan="5" style="background-color: #ffbac5;">
                            <center><strong><?php echo $SC_row['event_title'] . '</strong> [ ' . $SC_row['act_type'] . ' ]'; ?></strong></center>
                        </td>

                    <?php } else { ?>



                        <!-- AM IN -->
                        <td>
                            <?php
                            $studLogs_query_AM_IN = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='AM IN' AND logDate='$logDateCtr'");
                            $studLogs_AM_IN_row = $studLogs_query_AM_IN->fetch();
                            ?>

                            <?php
                            if (!empty($studLogs_AM_IN_row) && dtrIsValidPunchTime($studLogs_AM_IN_row['logTime'] ?? '')) {

                                $str_time_am_in = date("H:i:s", strtotime($studLogs_AM_IN_row['logTime']));
                                $str_time_am_in = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_am_in);
                                sscanf($str_time_am_in, "%d:%d:%d", $hours, $minutes, $seconds);
                                $time_seconds_time_am_in = ($hours * 3600) + $minutes * 60 + $seconds;

                            ?>


                                <?php
                                if (!$isNonWorkingHoliday && $studLogs_AM_IN_row['late_status'] === 'on') {

                                    $sched_query = $conn->query("SELECT am_IN_co FROM time_schedules WHERE school_id='$school_id' AND do_id='$studData_row[do_id]' AND shift_id='$studData_row[shift_id]' AND day='$dayName'");
                                    $sq_row = $sched_query->fetch();

                                    $str_time_sched_am_in_late = date("H:i:s", strtotime($sq_row['am_IN_co']));
                                    $str_time_sched_am_in_late = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_am_in_late);
                                    sscanf($str_time_sched_am_in_late, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_am_in_late = ($hours * 3600) + $minutes * 60 + $seconds;

                                    $am_in_late_min = ($time_seconds_time_am_in - $time_seconds_time_am_in_late) / 60;

                                    $grandTotalamLateMin = $grandTotalamLateMin + $am_in_late_min;

                                    $amLateCtr = $amLateCtr + 1;
                                    $amPresentCtr = $amPresentCtr + 1;

                                ?>
                                    <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Late [ <?php echo $studLogs_AM_IN_row['logTime']; ?> ]</p>
                                <?php } else {

                                    $amPresentCtr = $amPresentCtr + 1;

                                ?>
                                    <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo $studLogs_AM_IN_row['logTime']; ?> ]</p>
                                <?php } ?>

                                <!-- time in seconds AM_IN -->
                                <?php





                                ?>

                            <?php } else {
                                $time_seconds_time_am_in = 0;

                                if (!$isNonWorkingHoliday) { $amAbsentCtr++; } ?>

                                <p style="margin: 0px;">--:--</p>
                            <?php } ?>

                        </td>


                        <!-- AM OUT -->
                        <td>
                            <?php
                            $studLogs_query_AM_OUT = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='AM OUT' AND logDate='$logDateCtr'");
                            $studLogs_AM_OUT_row = $studLogs_query_AM_OUT->fetch();
                            ?>

                            <?php
                            if (!empty($studLogs_AM_OUT_row) && dtrIsValidPunchTime($studLogs_AM_OUT_row['logTime'] ?? '')) {

                                $str_time_am_out = date("H:i:s", strtotime($studLogs_AM_OUT_row['logTime']));
                                $str_time_am_out = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_am_out);
                                sscanf($str_time_am_out, "%d:%d:%d", $hours, $minutes, $seconds);
                                $time_seconds_time_am_out = ($hours * 3600) + $minutes * 60 + $seconds;

                            ?>

                                <?php
                                if (!$isNonWorkingHoliday && $studLogs_AM_OUT_row['late_status'] === 'on') {

                                    $sched_query = $conn->query("SELECT am_OUT FROM time_schedules WHERE school_id='$school_id' AND do_id='$studData_row[do_id]' AND shift_id='$studData_row[shift_id]' AND day='$dayName'");
                                    $sq_row = $sched_query->fetch();

                                    $str_time_sched_am_out_utime = date("H:i:s", strtotime($sq_row['am_OUT']));
                                    $str_time_sched_am_out_utime = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_am_out_utime);
                                    sscanf($str_time_sched_am_out_utime, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_am_out_utime = ($hours * 3600) + $minutes * 60 + $seconds;

                                    $am_out_utime_min = ($time_seconds_time_am_out_utime - $time_seconds_time_am_out) / 60;

                                    $grandTotalamUTimeMin = $grandTotalamUTimeMin + $am_out_utime_min;

                                    $amUTimeCtr = $amUTimeCtr + 1;

                                ?>
                                    <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Undertime [ <?php echo $studLogs_AM_OUT_row['logTime']; ?> ]</p>
                                <?php } else { ?>
                                    <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo $studLogs_AM_OUT_row['logTime']; ?> ]</p>
                                <?php } ?>

                                <!-- time in seconds AM_OUT -->


                                <?php } else {
                                $time_seconds_time_am_out = 0;

                                $studLogs_query_PM_OUT_chk = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='PM OUT' AND logDate='$logDateCtr'");

                                $_pmChkR = $studLogs_query_PM_OUT_chk->fetch(PDO::FETCH_ASSOC); if (!empty($_pmChkR) && dtrIsValidPunchTime($_pmChkR['logTime'] ?? '') and !empty($studLogs_AM_IN_row) && dtrIsValidPunchTime($studLogs_AM_IN_row['logTime'] ?? '')) {
                                } else { ?>

                                    <p style="margin: 0px;">--:--</p>

                            <?php }
                            } ?>


                        </td>


                        <!-- PM IN -->
                        <td>
                            <?php
                            $studLogs_query_PM_IN = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='PM IN' AND logDate='$logDateCtr'");
                            $studLogs_PM_IN_row = $studLogs_query_PM_IN->fetch();
                            ?>

                            <?php
                            if (!empty($studLogs_PM_IN_row) && dtrIsValidPunchTime($studLogs_PM_IN_row['logTime'] ?? '')) { ?>

                                <!-- time in seconds PM_IN -->
                                <?php

                                $str_time_pm_in = date("H:i:s", strtotime($studLogs_PM_IN_row['logTime']));
                                $str_time_pm_in = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_pm_in);
                                sscanf($str_time_pm_in, "%d:%d:%d", $hours, $minutes, $seconds);
                                $time_seconds_time_pm_in = ($hours * 3600) + $minutes * 60 + $seconds;

                                ?>

                                <?php
                                if (!$isNonWorkingHoliday && $studLogs_PM_IN_row['late_status'] === 'on') {

                                    $sched_query = $conn->query("SELECT pm_IN_co FROM time_schedules WHERE school_id='$school_id' AND do_id='$studData_row[do_id]' AND shift_id='$studData_row[shift_id]' AND day='$dayName'");
                                    $sq_row = $sched_query->fetch();

                                    $str_time_sched_pm_in_late = date("H:i:s", strtotime($sq_row['pm_IN_co']));
                                    $str_time_sched_pm_in_late = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_pm_in_late);
                                    sscanf($str_time_sched_pm_in_late, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_pm_in_late = ($hours * 3600) + $minutes * 60 + $seconds;

                                    $pm_in_late_min = ($time_seconds_time_pm_in - $time_seconds_time_pm_in_late) / 60;

                                    $grandTotalpmLateMin = $grandTotalpmLateMin + $pm_in_late_min;

                                    $pmLateCtr = $pmLateCtr + 1;
                                    $pmPresentCtr = $pmPresentCtr + 1;

                                ?>
                                    <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Late [ <?php echo $studLogs_PM_IN_row['logTime']; ?> ]</p>
                                <?php } else {

                                    $pmPresentCtr = $pmPresentCtr + 1;

                                ?>
                                    <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo $studLogs_PM_IN_row['logTime']; ?> ]</p>
                                <?php } ?>

                            <?php } else {
                                $time_seconds_time_pm_in = 0; ?>

                                <?php

                                $studLogs_query_PM_OUT_chk = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='PM OUT' AND logDate='$logDateCtr'");

                                $_pmChkR = $studLogs_query_PM_OUT_chk->fetch(PDO::FETCH_ASSOC); if (!empty($_pmChkR) && dtrIsValidPunchTime($_pmChkR['logTime'] ?? '') and !empty($studLogs_AM_IN_row) && dtrIsValidPunchTime($studLogs_AM_IN_row['logTime'] ?? '')) {
                                    $pmPresentCtr = $pmPresentCtr + 1;
                                } else {

                                    if (!$isNonWorkingHoliday) { $pmAbsentCtr++; }

                                ?>

                                    <p style="margin: 0px;">--:--</p>

                            <?php }
                            } ?>

                        </td>


                        <!-- PM OUT -->
                        <td>
                            <?php
                            $studLogs_query_PM_OUT = $conn->query("select * FROM personnel_logs WHERE RFTag_id='$RFTag_id' AND logFlow='PM OUT' AND logDate='$logDateCtr'");
                            $studLogs_PM_OUT_row = $studLogs_query_PM_OUT->fetch();
                            ?>

                            <?php
                            if (!empty($studLogs_PM_OUT_row) && dtrIsValidPunchTime($studLogs_PM_OUT_row['logTime'] ?? '')) {

                                $str_time_pm_out = date("H:i:s", strtotime($studLogs_PM_OUT_row['logTime']));
                                $str_time_pm_out = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_pm_out);
                                sscanf($str_time_pm_out, "%d:%d:%d", $hours, $minutes, $seconds);
                                $time_seconds_time_pm_out = ($hours * 3600) + $minutes * 60 + $seconds;

                                if (!$isNonWorkingHoliday && $studLogs_PM_OUT_row['late_status'] == "on") {

                                    $sched_query = $conn->query("SELECT pm_OUT FROM time_schedules WHERE school_id='$school_id' AND do_id='$studData_row[do_id]' AND shift_id='$studData_row[shift_id]' AND day='$dayName'");
                                    $sq_row = $sched_query->fetch();

                                    $str_time_sched_pm_out_utime = date("H:i:s", strtotime($sq_row['pm_OUT']));
                                    $str_time_sched_pm_out_utime = preg_replace("/^([\d]{1,2})\:([\d]{2})$/", "00:$1:$2", $str_time_sched_pm_out_utime);
                                    sscanf($str_time_sched_pm_out_utime, "%d:%d:%d", $hours, $minutes, $seconds);
                                    $time_seconds_time_pm_out_utime = ($hours * 3600) + $minutes * 60 + $seconds;

                                    $pm_out_utime_min = ($time_seconds_time_pm_out_utime - $time_seconds_time_pm_out) / 60;

                                    $grandTotalpmUTimeMin = $grandTotalpmUTimeMin + $pm_out_utime_min;

                                    $pmUTimeCtr = $pmUTimeCtr + 1;

                            ?>
                                    <p style="background-color: #ffe57e; margin: 0px;">&nbsp;<i class="fa fa-check"></i>&nbsp;&nbsp;Undertime [ <?php echo $studLogs_PM_OUT_row['logTime']; ?> ]</p>
                                <?php } else { ?>
                                    <p style="background-color: white; margin: 0px;"><i class="fa fa-check"></i>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ <?php echo $studLogs_PM_OUT_row['logTime']; ?> ]</p>
                                <?php } ?>


                                <!-- time in seconds PM_OUT -->
                            <?php } else {
                                $time_seconds_time_pm_out = 0; ?>

                                <p style="margin: 0px;">--:--</p>

                            <?php } ?>

                        </td>

                        <td>


                            <?php


                            $workedSeconds = computeDetailedDtrDayWorkedSeconds(
                                $time_seconds_time_am_in > 0,
                                $time_seconds_time_am_in,
                                $time_seconds_time_am_out > 0,
                                $time_seconds_time_am_out,
                                $time_seconds_time_pm_in > 0,
                                $time_seconds_time_pm_in,
                                $time_seconds_time_pm_out > 0,
                                $time_seconds_time_pm_out,
                                false
                            );
                            $grandTotalWorkedSec += $workedSeconds;
                            $workedMinutes = intdiv($workedSeconds, 60);
                            echo sprintf('%02d:%02d hrs', intdiv($workedMinutes, 60), $workedMinutes % 60);
                            ?>

                        </td>

                <?php }
                } ?>

                <?php
                $SC_query4 = $conn->query("select * FROM activity_calendar WHERE completeDate='$logDateCtr' AND status='Display to DTR'");

                if ($SC_query4->rowCount() > 0) {

                ?>
                    <td rowspan="2"></td>
                    <td rowspan="2"></td>
                    <td rowspan="2"></td>
                <?php } else { ?>
                    <td></td>
                    <td></td>
                    <td></td>
                <?php } ?>
            </tr>

            <?php
            $SC_query2 = $conn->query("select * FROM activity_calendar WHERE completeDate='$logDateCtr' AND status='Display to DTR'");

            if (!$holidayRow && $SC_query2->rowCount() > 0) {
                $SC_row2 = $SC_query2->fetch();
            ?>
                <tr>

                    <td colspan="5" style="background-color: #b8ffd9;">
                        <center><small><?php echo strtoupper($SC_row2['event_title']); ?></small></center>
                    </td>

                </tr>
            <?php } ?>
        <?php } ?>

        <tr>
            <td colspan="9">
                <h2>Attendance Summary:</h2>
                <table id="myTable">
                    <thead>
                        <tr>
                            <th colspan="2">Days Present</th>
                            <th colspan="2">Late</th>
                            <th colspan="2">Undertime</th>
                            <th colspan="2">Days Absent</th>
                            <th colspan="2">Time Rendered</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr>
                            <td style="width: 10%;">AM</td>
                            <td style="width: 10%;">PM</td>
                            <td style="width: 10%;">Late AM</td>
                            <td style="width: 10%;">Late PM</td>
                            <td style="width: 10%;">Undertime AM</td>
                            <td style="width: 10%;">Undertime PM</td>
                            <td style="width: 10%;">AM</td>
                            <td style="width: 10%;">PM</td>
                            <td style="width: 10%;">Regular Hours</td>
                            <td style="width: 10%;">Over Time</td>
                        </tr>


                        <tr>
                            <td><?php echo $amPresentCtr; ?></td>
                            <td><?php echo $pmPresentCtr; ?></td>

                            <td><?php echo $amLateCtr; ?></td>
                            <td><?php echo $pmLateCtr; ?></td>

                            <td><?php echo $amUTimeCtr; ?></td>
                            <td><?php echo $pmUTimeCtr; ?></td>

                            <td><?php echo $amAbsentCtr; ?></td>
                            <td><?php echo $pmAbsentCtr; ?></td>





                            <td>
                                <?php

                                $totalMinutes = intdiv($grandTotalWorkedSec, 60);
                                $totalWorkedLabel = sprintf('%02d:%02d hrs', intdiv($totalMinutes, 60), $totalMinutes % 60);
                                echo $totalWorkedLabel;
                                ?>
                            </td>

                            <td> </td>
                        </tr>

                        <tr>
                            <td colspan="2"><strong>Total Days Present:</strong> <?php echo ($amPresentCtr + $pmPresentCtr) / 2 ?></td>


                            <td colspan="2"><strong>Total Late [ Total Time ]:</strong> <?php echo ($amLateCtr + $pmLateCtr); ?> [

                                <?php

                                $grandTotalLateMin = $grandTotalamLateMin + $grandTotalpmLateMin;
                                $final_lateHr = floor($grandTotalLateMin / 60);
                                $final_lateMin = sprintf("%02d", $grandTotalLateMin % 60);

                                echo  $final_lateHr . ':' . $final_lateMin;

                                ?> hrs ]</td>

                            <td colspan="2"><strong>Total Undertime [ Total Time ]:</strong> <?php echo ($amUTimeCtr + $pmUTimeCtr); ?> [

                                <?php

                                $grandTotalUTimeMin = $grandTotalamUTimeMin + $grandTotalpmUTimeMin;
                                $final_uTimeHr = floor($grandTotalUTimeMin / 60);
                                $final_uTimeMin = sprintf("%02d", $grandTotalUTimeMin % 60);

                                echo  $final_uTimeHr . ':' . $final_uTimeMin;

                                ?> hrs ]</td>

                            <td colspan="2"><strong>Total Days Absent:</strong> <?php echo ($amAbsentCtr + $pmAbsentCtr) / 2; ?></td>
                            <td colspan="2"><strong>Total Time Rendered:</strong> <?php echo $totalWorkedLabel; ?></td>
                        </tr>



                        <tr>
                            <td colspan="10">
                                <br />
                                <center>***THIS IS A SYSTEM GENERATED REPORT***</center>
                                <br />
                            </td>
                        </tr>

                    </tbody>
                </table>

            </td>
        </tr>
    </table>

    <?php include('footer_print.php'); ?>


</body>

</html>