<?php
if (!isset($conn, $month, $allOffices)) {
    http_response_code(404);
    exit;
}
// Both ISO and legacy dates are stored in personnel_logs. Match exact dates
// without converting the indexed column for every historical row.
$dates = [];
for ($day = $month; $day->format('Y-m') === $month->format('Y-m'); $day = $day->modify('+1 day')) {
    $dates[] = $day->format('Y-m-d');
    $dates[] = $day->format('m/d/Y');
}
$marks = implode(',', array_fill(0, count($dates), '?'));
$officeFilter = $allOffices ? '' : ' AND p.do_id = ?';
if (!$allOffices) {
    $dates[] = (int)$_GET['do_id'];
}
$logs = $conn->prepare("SELECT l.lname, l.fname, l.mname, l.suffix, l.captured_img, l.img,
        l.logDate, l.logTime, l.logFlow
    FROM personnel_logs l
    WHERE l.logDate IN ($marks) AND TRIM(l.RFTag_id) <> ''
      AND EXISTS (SELECT 1 FROM personnels p WHERE p.RFTag_id = l.RFTag_id $officeFilter)
    ORDER BY l.lname, l.fname, l.RFTag_id, IF(l.logDate LIKE '%/%', SUBSTRING(l.logDate, 4, 2), RIGHT(l.logDate, 2)),
        l.log_id");
$logs->execute($dates);
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$found = false;
?>
<div class="row">
<?php while ($log = $logs->fetch(PDO::FETCH_ASSOC)):
    $found = true;
    $suffix = trim((string)$log['suffix']);
    $middle = trim((string)$log['mname']);
    $name = $log['lname'] . ', ' . $log['fname']
        . ($suffix && $suffix !== '-' ? ' ' . $suffix : '')
        . ($middle !== '' ? ' ' . substr($middle, 0, 1) . '.' : '');
?>
    <div class="col-md-3" style="break-inside:avoid">
        <?php if ($log['captured_img']): ?>
            <img src="upload/<?= $escape($log['captured_img']) ?>" width="100" height="75" alt="Capture">
        <?php endif; ?>
        <?php if ($log['img']): ?>
            <img src="<?= $escape($log['img']) ?>" width="60" height="75" alt="Personnel">
        <?php endif; ?>
        <br><small><strong>Full name</strong> <?= $escape($name) ?><br>
        <?= date('m/d/Y', strtotime($log['logDate'])) ?> | <?= $escape($log['logTime']) ?>
        (<?= $escape($log['logFlow']) ?>)</small>
        <hr>
    </div>
<?php endwhile; ?>
</div>
<?php if (!$found): ?>
    <p>No attendance logs found for this office selection and month.</p>
<?php endif; ?>
