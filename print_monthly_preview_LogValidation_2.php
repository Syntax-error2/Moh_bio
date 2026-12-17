<!DOCTYPE html>
<html>

<?php


include('session.php');
require_once __DIR__ . '/dtr_holidays.php';
//error_reporting(0);
$period = $_GET['dateFrom'] ?? '';
if (!is_string($period) || !preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $period)) {
    exit('Invalid report month.');
}
$month = new DateTimeImmutable($period . '-01');
$selectedMM = $month->format('m');
$selectedYYYY = $month->format('Y');
$mmWords = $month->format('F');
$allOffices = false;
$office = $conn->prepare('SELECT dept_office_name FROM dept_offices WHERE do_id = ?');
$office->execute([(int)($_GET['do_id'] ?? 0)]);
$officeName = $office->fetchColumn();
if ($officeName === false) exit('Unknown office.');
include('header_print.php');

?>

<body>

<?php include('header_print_letterHead.php'); ?>
<hr />
<center>
<h3>MONTHLY LOG VALIDATION REPORT</h3>
<h4><?php echo htmlspecialchars($officeName).' | '.$mmWords.' '.$selectedYYYY; ?></h4>
<?php
$holidayLabels = dtrHolidayLabelsForMonth($conn, (int)$selectedYYYY, (int)$selectedMM);
if ($holidayLabels) { ?>
    <p><?php echo implode(' ', array_map('dtrHolidayMarker', $holidayLabels)); ?></p>
<?php } ?>
</center>
<hr />
<?php

require __DIR__ . '/lib/monthly_validation_report.php';
include 'footer_print.php';
?>
</body>
</html>
