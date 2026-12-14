<?php
$searched = trim((string)($_POST['searchStudent'] ?? ''));
?>
<div class="col-lg-12 mt-3">
    <form method="POST" action="list_personnel.php?dept=All" class="input-group">
        <input type="search" name="searchStudent" class="form-control"
               value="<?php echo htmlspecialchars($searched, ENT_QUOTES, 'UTF-8'); ?>"
               list="search_list" aria-label="Employee ID or last name"
               placeholder="Enter an employee ID or last name">
        <div class="input-group-append">
            <button name="search" class="btn btn-primary"><i class="fa fa-search"></i> Search</button>
            <?php if ($searched !== '') { ?>
                <a class="btn btn-secondary" href="list_personnel.php?dept=All">Clear</a>
            <?php } ?>
        </div>
    </form>
</div>
<?php include __DIR__ . '/list_personnel_table.php'; ?>
