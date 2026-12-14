<?php
// Shared by the Personnel submenus in HRIS and payroll.
if (!isset($conn, $session_access)) return;
$showRequestReview = in_array($session_access, ['Admin', 'Administrator'], true);
if (!$showRequestReview && $session_access === 'Staff' && !empty($user_personnel_id)) {
    $reviewAssignment = $conn->prepare("SELECT 1 FROM personnels p
        WHERE p.personnel_id = ? AND (p.separation_date IS NULL OR p.separation_date IN ('','  /  /    '))
        AND (EXISTS (SELECT 1 FROM dept_offices WHERE officeHead_id = p.personnel_id)
          OR EXISTS (SELECT 1 FROM ess_routes WHERE approver = p.personnel_id)
          OR (? = 1 AND EXISTS (SELECT 1 FROM ess_accounts WHERE personnel_id = p.personnel_id AND reviewer = 1)))");
    $reviewAssignment->execute([$user_personnel_id, (int)in_array('hris', $_SESSION['allowed_modules'] ?? [], true)]);
    $showRequestReview = (bool)$reviewAssignment->fetchColumn();
}
if ($showRequestReview):
?>
<li><a href="<?=basename(dirname($_SERVER['SCRIPT_NAME'])) === 'payroll' ? '../' : ''?>employee.php?page=review"><i class="fa fa-check-square-o"></i> Request review</a></li>
<?php endif ?>
