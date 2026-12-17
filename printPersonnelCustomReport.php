<?php
ob_start();
require 'session.php';
ob_end_clean();
if (!in_array('hris', $_SESSION['allowed_modules'] ?? [], true)) {
    http_response_code(403);
    exit('HRIS access required.');
}
header('Cache-Control: private, no-store');
require_once __DIR__ . '/lib/personnel_reports.php';
$options = reportOptions($conn);
$preview = true;
try {
    $state = reportSelection($options, $_POST);
} catch (InvalidArgumentException $error) {
    http_response_code(422);
    exit(reportEscape($error->getMessage()) . ' <a href="printReports.php#custom-report-card">Return to reports</a>');
}
$groups = reportRows($conn, $options, $state);
$total = array_sum(array_map('count', $groups));
$parts = [];
foreach ($options['filters'] as $key => [$label,$choices]) {
    if ($key === 'date_field' || ($state[$key] === 'all' && $key !== 'status_filter')) continue;
    $parts[] = $label . ': ' . $choices[$state[$key]];
}
if ($state['date_from'] || $state['date_to']) {
    $field = $state['date_field'] === 'auto'
        ? ($state['status_filter'] === 'separated' ? 'separation_date' : 'date_hired') : $state['date_field'];
    $parts[] = $options['labels'][$field] . ' ' . ($state['date_from'] ?: 'earliest') . ' to ' . ($state['date_to'] ?: 'latest');
}
$summary = implode(' · ', $parts);
if (($_POST['action'] ?? '') === 'excel') {
    require_once __DIR__ . '/lib/personnel_workbook.php';
    reportWorkbook($state['cols'], $groups, ($schoolName ?? '') . ' — Personnel report · ' . $total . ' records', $summary);
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Personnel report · <?= reportEscape($schoolName ?? '') ?></title>
    <link rel="stylesheet" href="vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="vendor/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="css/personnel-reports.css?v=1">
</head>
<body class="report-preview">
    <div class="report-toolbar">
        <a href="printReports.php#custom-report-card">← Reports</a>
        <form action="printPersonnelCustomReport.php" method="post">
            <?php foreach ($state as $key => $val): if ($key !== 'cols'): ?>
            <input type="hidden" name="<?= $key ?>" value="<?= reportEscape($val) ?>">
            <?php endif; endforeach; ?>
            <?php foreach ($state['cols'] as $key => $_): ?>
            <input type="hidden" name="cols[]" value="<?= $key ?>">
            <?php endforeach; ?>
            <button class="btn btn-outline-primary" name="action" value="excel">Export to Excel</button>
            <button class="btn btn-primary" type="button" onclick="window.print()">Print report</button>
        </form>
    </div>
    <details class="report-panel">
        <summary>Filters and columns</summary>
        <?php include __DIR__ . '/lib/personnel_report_form.php'; ?>
    </details>
    <main class="report-paper">
        <header>
            <?php if (!empty($sf_row['logo'])): ?><img src="img/<?= reportEscape(basename($sf_row['logo'])) ?>" width="54" alt=""><?php endif; ?>
            <div><strong><?= reportEscape($schoolName ?? '') ?></strong><br>Human Resource Management Office</div>
        </header>
        <div class="report-line"><h1>Personnel report</h1><strong><?= $total ?> <?= $total === 1 ? 'record' : 'records' ?> · <?= date('M j, Y') ?></strong></div>
        <p><?= reportEscape($summary) ?></p>
        <?php if (!$groups): ?>
        <p>No matching personnel. Open Filters and columns to adjust your selection.</p>
        <?php else: ?>
        <div class="report-scroll" tabindex="0" aria-label="Personnel report results">
            <table>
                <thead><tr><?php foreach ($state['cols'] as $label): ?><th scope="col"><?= reportEscape($label) ?></th><?php endforeach; ?></tr></thead>
                <?php foreach ($groups as $group => $rows): ?>
                <tbody>
                    <?php if ($group !== ''): ?><tr><th scope="rowgroup" colspan="<?= count($state['cols']) ?>"><?= reportEscape($group) ?> (<?= count($rows) ?>)</th></tr><?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                    <tr><?php foreach ($row as $key => $value):
                        $money = in_array($key, ['monthly_salary','daily_rate','actual_annual_salary','auth_annual_salary'], true);
                        if ($money && is_numeric($value)) $value = number_format((float)$value, preg_match('/\.\d\d[1-9]$/', (string)$value) ? 3 : 2);
                    ?><td <?= $money ? 'class="amount"' : '' ?>><?= $value === null || $value === '' ? '—' : reportEscape($value) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                </tbody>
                <?php endforeach; ?>
            </table>
        </div>
        <?php endif; ?>
    </main>
    <script src="js/personnel-reports.js?v=1"></script>
</body>
</html>
