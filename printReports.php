<?php
require 'session.php';
if (!in_array('hris', $_SESSION['allowed_modules'] ?? [], true)) {
    http_response_code(403);
    exit('HRIS access required.');
}
require_once __DIR__ . '/lib/personnel_reports.php';
$options = reportOptions($conn);
$preview = false;
$separated = ($_GET['scope'] ?? '') === 'separated';
$state = reportSelection($options, $separated ? [
    'status_filter'=>'separated', 'date_field'=>'separation_date',
    'cols'=>['department','designation','emp_status','date_hired','separation_date'],
] : []);
?>
<!doctype html>
<html lang="en">
<?php include 'header.php'; ?>
<body>
<?php include 'menu_sidebar.php'; ?>
<div class="page">
    <?php include 'navbar_header.php'; ?>
    <link rel="stylesheet" href="css/personnel-reports.css?v=1">
    <div class="breadcrumb-holder"><div class="container-fluid">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><?= reportEscape($schoolName ?? '') ?></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item active">Reports</li>
        </ol>
    </div></div>
    <main class="container-fluid report-center">
        <div class="report-line">
            <h1>Reports</h1>
            <?php if (in_array($session_access, ['Admin','Administrator'], true)): ?>
            <a href="attendance_transfer.php"><i class="fa fa-exchange" aria-hidden="true"></i> Export / Import Attendance</a>
            <?php endif; ?>
        </div>
        <?php include __DIR__ . '/lib/report_links.php'; ?>
        <section class="report-panel">
            <h2>Attendance reports</h2>
            <form class="report-attendance" action="checkPrintDetails.php" target="_blank" rel="noopener" method="post">
                <label>Month<input type="month" class="form-control" name="dateFrom" value="<?= date('Y-m') ?>" required></label>
                <label>Report type<select name="doc_type" class="form-control">
                    <?php foreach (['CS Form 48 (1-15)','CS Form 48 (16-31)','CS Form 48','Detailed DTR','Log Validation History'] as $type): ?>
                    <option><?= $type ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Department / office<select name="do_id" class="form-control">
                    <option value="print_all">All departments</option>
                    <?php foreach ($options['departments'] as $id=>$name): ?>
                    <option value="<?= (int)$id ?>"><?= reportEscape($name) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <button type="submit" class="btn btn-primary" name="print_monthly_dtr"><i class="fa fa-print" aria-hidden="true"></i> Print preview</button>
            </form>
            <form class="report-leave" method="post" target="_blank" action="list_leave.php">
                <input type="hidden" name="date_from" value="<?= date('Y-m-01') ?>">
                <input type="hidden" name="date_to" value="<?= date('Y-m-t') ?>">
                <span>Leave reports for the selected month · All departments</span>
                <button>Leave application forms</button>
                <button formaction="print_leave_report.php">Leave summary</button>
            </form>
        </section>
        <section class="report-panel" id="custom-report-card">
            <h2>Custom personnel report</h2>
            <?php include __DIR__ . '/lib/personnel_report_form.php'; ?>
        </section>
    </main>
    <?php include 'footer.php'; ?>
</div>
<?php include 'scripts_files.php'; ?>
<script src="js/personnel-reports.js?v=1"></script>
</body>
</html>
