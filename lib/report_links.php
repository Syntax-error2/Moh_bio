<?php
$reportPage = basename($_SERVER['SCRIPT_NAME']);
$reportLinks = [
    'printReports.php' => 'Attendance',
    'printReports.php#custom-report-card' => 'Custom report',
    'printReports_byAge.php?crw=AGE' => 'Age & birth date',
    'printReports_byEduc.php?crw=EDUCATION' => 'Education',
    'printReports_bySeminar.php?crw=SEMINAR' => 'Seminars',
    'printReports_byService.php?crw=SERVICE' => 'Years of service',
    'printReports.php?scope=separated#custom-report-card' => 'Separated personnel',
    'institutional_calendar.php?mm=' . date('m') . '&yyyy=' . date('Y') => 'Calendar',
];
?>
<nav class="report-links" aria-label="Reports">
    <?php foreach ($reportLinks as $url => $caption):
        $current = $reportPage === 'printReports.php'
            ? $url === (!empty($separated) ? 'printReports.php?scope=separated#custom-report-card' : 'printReports.php')
            : parse_url($url, PHP_URL_PATH) === $reportPage;
    ?>
    <a href="<?= htmlspecialchars($url) ?>" <?= $current ? 'aria-current="page"' : '' ?>><?= htmlspecialchars($caption) ?></a>
    <?php endforeach; ?>
</nav>
