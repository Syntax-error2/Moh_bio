<?php
// Shared by the personnel detail and leave pages.
$personnelPage = basename($_SERVER['SCRIPT_NAME']);
$personnelQuery = http_build_query([
    'dept' => $_GET['dept'] ?? '',
    'personnel_id' => $staff_row['personnel_id'] ?? $_GET['personnel_id'] ?? '',
], '', '&amp;');
$personnelGroups = [
    'Profile' => [
        'list_personnel_individual_details.php' => 'Personnel Data',
        'list_personnel_individual_details_EB.php' => 'Educational Background',
        'list_personnel_individual_details_SA.php' => 'Seminars Attended',
    ],
    'Leave Management' => [
        'leave_application.php' => 'Leave Applications',
        'list_personnel_individual_details_LC.php' => 'Leave Credits Ledger',
        'leave_card.php' => 'Leave Card',
    ],
];
// Detail pages that check credit eligibility also gate the ledger link.
if (isset($has_leave_credits) && !$has_leave_credits && $personnelPage !== 'list_personnel_individual_details_LC.php') {
    unset($personnelGroups['Leave Management']['list_personnel_individual_details_LC.php']);
}
$personnelLinks = [
    'list_personnel_individual_details_SR.php' => 'Service Record',
    'list_personnel_individual_details_files.php' => 'Files',
];
$personnelTag = htmlspecialchars((string)($staff_row['RFTag_id'] ?? ''), ENT_QUOTES, 'UTF-8');
?>
<nav aria-label="Personnel" class="personnel-nav nav nav-pills">
    <?php foreach ($personnelGroups as $groupLabel => $groupLinks): ?>
        <div class="nav-item dropdown">
            <button type="button" class="nav-link dropdown-toggle<?= isset($groupLinks[$personnelPage]) ? ' active' : '' ?>"
                    data-toggle="dropdown" aria-expanded="false"><?= $groupLabel ?></button>
            <div class="dropdown-menu p-0">
                <?php foreach ($groupLinks as $pageFile => $pageLabel): ?>
                    <a class="dropdown-item<?= $pageFile === $personnelPage ? ' active' : '' ?>"
                       <?= $pageFile === $personnelPage ? 'aria-current="page"' : '' ?>
                       href="<?= $pageFile ?>?<?= $personnelQuery ?>"><?= $pageLabel ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <?php foreach ($personnelLinks as $pageFile => $pageLabel): ?>
        <a class="nav-link<?= $pageFile === $personnelPage ? ' active' : '' ?>"
           <?= $pageFile === $personnelPage ? 'aria-current="page"' : '' ?>
           href="<?= $pageFile ?>?<?= $personnelQuery ?>"><?= $pageLabel ?></a>
    <?php endforeach; ?>
    <?php if (($session_access ?? 'User') !== 'User'): ?>
        <div class="nav-item dropdown">
            <button type="button" class="nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="false">Quick Options</button>
            <div class="dropdown-menu p-0">
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#encodeDL<?= $personnelTag ?>">Encode Daily Log</button>
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#restDaySetup<?= $personnelTag ?>">Set Rest Day</button>
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#print_monthly_attendance_csf48<?= $personnelTag ?>">CS Form 48</button>
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#print_monthly_attendance<?= $personnelTag ?>">Detailed DTR</button>
                <button type="button" class="dropdown-item" data-toggle="modal" data-target="#print_monthly_LV<?= $personnelTag ?>">Log Validation</button>
            </div>
        </div>
    <?php endif; ?>
</nav>
