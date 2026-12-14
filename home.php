<!DOCTYPE html>
<html>

  <?php
   include('session.php');
   include('header.php'); 
   
    $day=date("l"); //Mon-Sun
    
    if(isset($_POST['filterDate'])){
    $filterDate=$_POST['reportDate'];
     
    }else{
        
    $filterDate=date('m/d/Y');
   
    } ?>
    
    
  <body>
  
  <?php include('menu_sidebar.php'); ?>
  

    <div class="page hr-dashboard">
    
    <?php include('navbar_header.php');
    
    if($session_access==='User') { ?>
    <script>
        window.location = 'list_personnel_individual_details.php?dept=<?php echo $user_dept; ?>&personnel_id=<?php echo $user_personnel_id; ?>';
    </script>
    <?php }elseif(in_array($session_access,['Admin','Administrator'],true)){
    
    // quick_count removed as per user request to clean up layout
    
    } ?>
    
    <?php if($session_access==='User'){ ?>
    
    <?php }elseif(in_array($session_access,['Admin','Administrator'],true)){  ?>
    
    <?php 
    // Display notification if monthly leave credits were just processed
    if (isset($_SESSION['monthly_credits_processed'])) {
        $result = $_SESSION['monthly_credits_processed'];
        if ($result['success'] && $result['count'] > 0) {
            echo '<div class="container-fluid mt-3">';
            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
            echo '<strong><i class="fa fa-check-circle"></i> Monthly Leave Credits Processed!</strong><br>';
            echo htmlspecialchars($result['message']);
            echo '<button type="button" class="close" data-dismiss="alert" aria-label="Close">';
            echo '<span aria-hidden="true">&times;</span>';
            echo '</button>';
            echo '</div>';
            echo '</div>';
        }
        unset($_SESSION['monthly_credits_processed']); // Clear the notification
    }
    ?>
    


    <div class="container-fluid mt-3">
        <h1>Personnel overview</h1>
        <div class="overview-grid">
            <div class="overview-group">
                 <div class="overview-content">
                     <div class="overview-title">
                         Registered employees
                         <a href="print_all_personnel.php" target="_blank" title="Click to print all employees..." class="text-secondary" style="font-size: 1.2em; text-decoration: none;"><i class="fa fa-print" style="color: #207739;"></i></a>
                     </div>
                     <h2 class="employee-total"><?php echo $perCtr_all; ?></h2>
                     <div class="mt-auto">
                         <div class="d-flex justify-content-between mb-2 pb-2">
                             <span style="color: #495057; font-size: 0.9rem;"><i class="fa fa-male" style="color: #207739; width: 16px; text-align: center;"></i> Male</span>
                             <strong style="color: #207739;"><?php echo $perCtrM_all; ?></strong>
                         </div>
                         <div class="d-flex justify-content-between">
                             <span style="color: #495057; font-size: 0.9rem;"><i class="fa fa-female" style="color: #207739; width: 16px; text-align: center;"></i> Female</span>
                             <strong style="color: #207739;"><?php echo $perCtrF_all; ?></strong>
                         </div>
                     </div>
                 </div>
            </div>

            <div class="overview-group">
                 <div class="overview-content">
                     <div class="overview-title">
                         Active appointments
                         <a href="printPersonnelEmpStatusDataSummary.php" target="_blank" title="Print active appointment summary" class="text-secondary" style="font-size: 1.2em; text-decoration: none;"><i class="fa fa-print" style="color: #207739;"></i></a>
                     </div>
                     <div class="mt-2">
                        <?php
                        $empStat_query = $conn->query("SELECT * FROM emp_status WHERE status='Active' ORDER BY emp_stat_name ASC");
                        while ($empStat_row = $empStat_query->fetch()) {
                            $empStatCtr_query = $conn->query("SELECT COUNT(*) FROM personnels WHERE empStat_id='".$empStat_row['empStat_id']."' AND (separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    ')");
                            $count = $empStatCtr_query->fetchColumn();
                            ?>
                            <div class="d-flex justify-content-between mb-2 pb-2">
                                <span style="color: #495057; font-size: 0.9rem;">
                                    <a data-toggle="modal" data-target="#print_emp_status<?php echo $empStat_row['empStat_id']; ?>" href="#" title="Print list of <?php echo $empStat_row['emp_stat_name']; ?> employees" style="text-decoration: none; color: inherit;">
                                        <i class="fa fa-print" style="color: #207739; margin-right: 8px;"></i> <?php echo $empStat_row['emp_stat_name']; ?>
                                    </a>
                                </span>
                                <strong style="color: #207739;"><?php echo $count; ?></strong>
                            </div>
                            
                            <!-- report filter Modal -->
                            <div id="print_emp_status<?php echo $empStat_row['empStat_id']; ?>" tabindex="-1" role="dialog" aria-labelledby="status-title-<?php echo (int)$empStat_row['empStat_id']; ?>" aria-hidden="true" class="modal fade text-left">
                                <div role="document" class="modal-dialog">
                                    <div class="modal-content">
                                    <form action="checkReportFilter.php?empStat_id=<?php echo $empStat_row['empStat_id']; ?>" method="POST">
                                        <div class="modal-header">
                                            <h5 id="status-title-<?php echo (int)$empStat_row['empStat_id']; ?>" class="modal-title">PRINT JOB STATUS: <?php echo strtoupper($empStat_row['emp_stat_name']); ?></h5>
                                            <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true" class="fa fa-times"></span></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="form-group row">
                                                <label class="col-sm-4 form-control-label">Print Output:</label>
                                                <div class="col-sm-8">
                                                    <select name="print_output" class="form-control">
                                                        <option>Male Only</option>
                                                        <option>Female Only</option>
                                                        <option>Male-Female</option>
                                                        <option>All-Mixed</option>
                                                    </select>
                                                </div>
                                            </div> 
                                        </div>
                                        <div class="modal-footer">
                                            <a href="" data-dismiss="modal" class="btn btn-secondary">Cancel</a>
                                            <button name="print_filter_emp_status" type="submit" class="btn btn-primary">Print</button>
                                        </div>
                                    </form>
                                    </div>
                                </div>
                            </div>
                            <!-- end report filter Modal -->
                            
                        <?php } ?>
                     </div>
                 </div>
            </div>

            <div class="overview-group">
                 <div class="overview-content">
                     <div class="overview-title">
                         Separated employees
                         <a href="printPersonnelEmpStatusDataSummarySeparated.php" target="_blank" title="Print separated employee summary" class="text-secondary" style="font-size: 1.2em; text-decoration: none;"><i class="fa fa-print" style="color: #dc3545;"></i></a>
                     </div>
                     <div class="mt-2">
                        <?php
                        $empStat_query = $conn->query("SELECT * FROM emp_status WHERE status='Separated' ORDER BY emp_stat_name ASC");
                        while ($empStat_row = $empStat_query->fetch()) {
                            $empStatCtr_query = $conn->query("SELECT COUNT(*) FROM personnels WHERE empStat_id='".$empStat_row['empStat_id']."'");
                            $count = $empStatCtr_query->fetchColumn();
                            ?>
                            <div class="d-flex justify-content-between mb-2 pb-2">
                                <span style="color: #495057; font-size: 0.9rem;">
                                    <a href="printPersonnelEmpStatusDataSeparated.php?empStat_id=<?php echo $empStat_row['empStat_id']; ?>" target="_blank" title="Print list of <?php echo $empStat_row['emp_stat_name']; ?> employees" style="text-decoration: none; color: inherit;">
                                        <i class="fa fa-print" style="color: #dc3545; margin-right: 8px;"></i> <?php echo $empStat_row['emp_stat_name']; ?>
                                    </a>
                                </span>
                                <strong style="color: #dc3545;"><?php echo $count; ?></strong>
                            </div>
                        <?php } ?>
                     </div>
                 </div>
            </div>

            <div class="overview-group">
                 <div class="overview-content">
                     <div class="overview-title">System setup</div>
                     <div class="mt-2">
                         <div class="d-flex justify-content-between mb-3 pb-3">
                             <span style="color: #495057; font-size: 0.9rem;"><i class="fa fa-clock-o" style="color: #207739; margin-right: 8px;"></i> Work shifts</span>
                             <strong style="color: #207739;"><?php echo $shiftTotalCtr ?? '0'; ?></strong>
                         </div>
                         <div class="d-flex justify-content-between mb-3 pb-3">
                             <span style="color: #495057; font-size: 0.9rem;"><i class="fa fa-desktop" style="color: #207739; margin-right: 8px;"></i> Registered computers</span>
                             <strong style="color: #207739;"><?php echo $client_computerTotalCtr ?? '0'; ?></strong>
                         </div>
                     </div>
                 </div>
            </div>
        </div>

        <?php if(in_array($session_access,['Admin','Administrator'],true)): ?>
        <link rel="stylesheet" href="ess/attendance.css">
        <section id="attendance-today" aria-label="Today's attendance">
            <a href="hr_attendance.php">Open attendance and DTR review</a>
        </section>
        <script defer src="ess/dashboard.js"></script>
        <?php endif ?>
        <div class="department-tools">
            <h2>Departments and offices</h2>
            <input id="find-office" type="search" class="form-control" aria-label="Filter departments by office or head" placeholder="Find an office or department head">
        </div>
        <div class="department-grid">
            <?php
            $dept_off_query = $conn->query("SELECT * FROM dept_offices ORDER BY dept_office_name ASC");
            while ($do_row = $dept_off_query->fetch()) 
            { 
            
            $per_ctr_stmt = $conn->prepare("SELECT COUNT(*) FROM personnels WHERE do_id = :do_id AND (separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    ')");
            $per_ctr_stmt->execute([':do_id' => $do_row['do_id']]);
            $per_ctr_count = (int)$per_ctr_stmt->fetchColumn();

            $male_per_ctr_stmt = $conn->prepare("SELECT COUNT(*) FROM personnels WHERE do_id = :do_id AND sex = 'Male' AND (separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    ')");
            $male_per_ctr_stmt->execute([':do_id' => $do_row['do_id']]);
            $male_per_ctr_count = (int)$male_per_ctr_stmt->fetchColumn();

            $female_per_ctr_stmt = $conn->prepare("SELECT COUNT(*) FROM personnels WHERE do_id = :do_id AND sex = 'Female' AND (separation_date IS NULL OR separation_date = '' OR separation_date = '  /  /    ')");
            $female_per_ctr_stmt->execute([':do_id' => $do_row['do_id']]);
            $female_per_ctr_count = (int)$female_per_ctr_stmt->fetchColumn();
            ?>
            
            <article class="office-record">
                <a href="list_personnel.php?dept=<?php echo $do_row['do_id']; ?>" class="office-name" title="View personnel">
                        <?php echo htmlspecialchars($do_row['dept_office_name']); ?>
                    </a>
                <div class="office-head"><span class="office-caption">Department head</span>
                        <?php
                         $officeHead_stmt = $conn->prepare("SELECT * FROM personnels WHERE personnel_id = :personnel_id");
                         $officeHead_stmt->execute([':personnel_id' => $do_row['officeHead_id']]);
                         $oh_row=$officeHead_stmt->fetch();
                         
                            if (!empty($oh_row)){
                                $name_str = "";
                                if($oh_row['suffix']=="-") {
                                    $name_str = $oh_row['fname']." ".substr($oh_row['mname'], 0,1).". ".$oh_row['lname'];
                                } else {
                                    $name_str = $oh_row['fname']." ".substr($oh_row['mname'], 0,1).". ".$oh_row['lname']." ".$oh_row['suffix'];
                                }
                                echo '<span class="office-head-name">'.htmlspecialchars($name_str).'</span>';
                            } else {
                                echo '<span class="office-head-name">Unassigned</span>';
                            }
                        ?>
                </div>
                <div data-office-attendance="<?=(int)$do_row['do_id']?>"></div>
                <dl class="office-counts">
                    <div><dt>Total staff</dt><dd><?php echo $per_ctr_count; ?></dd></div>
                    <div><dt>Male</dt><dd><?php echo $male_per_ctr_count; ?></dd></div>
                    <div><dt>Female</dt><dd><?php echo $female_per_ctr_count; ?></dd></div>
                </dl>
                <div class="dropdown">
                        <button aria-label="Actions for <?php echo htmlspecialchars($do_row['dept_office_name'], ENT_QUOTES); ?>" aria-expanded="false" title="Office actions" data-toggle="dropdown" type="button" class="btn btn-link text-secondary p-0" style="text-decoration: none; box-shadow: none;"><i class="fa fa-ellipsis-v"></i></button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a href="printPersonnelPerDept.php?do_id=<?php echo $do_row['do_id']; ?>" target="_blank" class="dropdown-item"><i class="fa fa-users"></i> Print personnel list</a>
                            <a href="#" data-toggle="modal" data-target="#setDOHead<?php echo $do_row['do_id']; ?>" class="dropdown-item"><i class="fa fa-pencil"></i> Set department head</a>
                        </div>
                    </div>
            </article>
            <?php include('setDOHead_modal.php'); ?>
            
            <?php } ?>
            <p id="office-empty" role="status" hidden>No offices match your search.</p>
        </div>
        <script>
        (() => {
            const offices = document.querySelectorAll('.office-record');
            const empty = document.getElementById('office-empty');
            if (!offices.length) {
                empty.textContent = 'No departments have been added.';
                empty.hidden = false;
                document.getElementById('find-office').disabled = true;
                return;
            }
            document.getElementById('find-office').addEventListener('input', function () {
                const term = this.value.trim().toLowerCase();
                let matches = 0;
                offices.forEach(row => {
                    const text = row.querySelector('.office-name').textContent + ' ' + row.querySelector('.office-head-name').textContent;
                    row.hidden = !text.toLowerCase().includes(term);
                    if (!row.hidden) matches++;
                });
                empty.hidden = matches !== 0;
            });
        })();
        </script>
    </div>
    <?php } ?>
    <?php include('footer.php'); ?>
      
    </div>
    
    <?php include('scripts_files.php'); ?>
    
    
    
 


    
  
<script>
$(document).ready(function() {
    $.ajax({
        url: 'auto_accrue_leaves.php',
        type: 'POST',
        success: function(response) {
            console.log('Auto-accrual check complete.');
        }
    });
});
</script>

</body>
</html>