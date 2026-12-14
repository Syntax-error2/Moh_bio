<!DOCTYPE html>
<html>

  <?php
require_once __DIR__ . '/service_record_salary.php';

  
   include('session.php');
   
   include('header.php');
   require_once('official_duty.php');
   
   ?>

  <?php
  
 
  $get_dept=$_GET['dept'] ?? '';
  
  if(isset($_POST['filterPosition'])){
  $filterPosition=$_POST['filter'];
  }else{
  $filterPosition='All';
  } ?>
    
    
  <body>
  
  <?php include('menu_sidebar.php'); ?>
  

    <div class="page">

    <?php include('navbar_header.php'); ?>
    
    <?php
    $staff_query = $conn->prepare('SELECT * FROM personnels WHERE personnel_id = ?');
    $staff_query->execute([$_GET['personnel_id'] ?? null]);
    $staff_row = $staff_query->fetch();
    if (!$staff_row) { exit('Personnel record not found.'); }
    
    $emp_stat_query5 = $conn->query("SELECT * from shifts WHERE shift_id='$staff_row[shift_id]'");
    $es_row5=$emp_stat_query5->fetch();
                  
    ?>
    <!-- Breadcrumb-->
      <div class="breadcrumb-holder">
        <div class="container-fluid">
          <ul class="breadcrumb">
            <li style="color: blue"><strong style="margin-right: 4px;"><?php echo $schoolName; ?> | </strong></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item"><a href="list_personnel.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? 'All', ENT_QUOTES, 'UTF-8'); ?>">List of Personnel</a></li>
            <li class="breadcrumb-item active"><?php
                          
                 
                                    if($staff_row['suffix']=="-")
                                    {

                                    echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname'];
                                    
                                    }else{
                                        
                                    echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname']." ".$staff_row['suffix'];
                                    
                                    } ?> - Service Record</li>
          </ul>
        </div>
      </div>
      
      
      
      
      <!-- SHS Programs section Section -->
      <?php
      $has_leave_credits = personnelHasLeaveCredits($conn, $staff_row);
      require __DIR__ . '/personnel_navigation.php';
      ?>
      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 col-md-12">
            
            
            <?php include('encode_daily_log_modal.php'); ?>
            <?php include('restDay_modal.php'); ?>
            <?php include('update_shift_single_modal.php'); ?>
            <?php include('updateMonthlyLog_modal.php'); ?>
            <?php include('print_monthly_attendance_modal_csf48.php'); ?>
            <?php include('print_monthly_attendance_modal.php'); ?>
            <?php include('print_monthly_LV_modal.php'); ?>
             
              <!-- kinder 1     -->
              <div id="new-updates" class="card updates recent-updated">
                <div id="updates-header" class="card-header d-flex justify-content-between align-items-center">
                  <h2 class="h5 display">
                  <a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder">
                  <h4>
                  <img src="personnelImg/<?php echo $staff_row['img']; ?>" width="50" height="50" class="img-fluid" style="margin-bottom: 8px; border: 2px solid green;" />
                                    <?php
                          
                 
                                    if($staff_row['suffix']=="-")
                                    {
                                        
                                    echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname'];
                                    
                                    }else{
                                        
                                    echo $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname']." ".$staff_row['suffix'];
                                    
                                    } ?> <a href="javascript:void(0);" data-toggle="modal" data-target="#updateShiftSingleModal" onclick="event.stopPropagation();" title="Click to change shift / schedule..." style="cursor: pointer; text-decoration: underline; <?php if(($es_row5['type'] ?? '') == 'Regular Shift'){ ?> color: green; <?php }elseif(($es_row5['type'] ?? '') == 'Night Shift'){ ?> color: blue; <?php }elseif(($es_row5['type'] ?? '') == '24 Hours Shift'){ ?> color: brown; <?php }elseif(($es_row5['type'] ?? '') == 'Open Time'){ ?> color: purple; <?php }else{ ?> color: red; <?php } ?>"><small><i class="fa fa-pencil-square-o"></i> ( <?php echo $es_row5 ? htmlspecialchars($es_row5['shift_name']) : 'N/A'; ?> - <?php echo $es_row5 ? htmlspecialchars($es_row5['type']) : 'N/A'; ?> )</small></a>
                                    
                  </h4>
                  </a>
                  </h2>
                  
                  <a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder"><i class="fa fa-angle-down"></i></a>
                </div>
                
                <div id="updates-boxKinder" role="tabpanel" class="collapse show">
                
                <div class="col-lg-12" style="margin-top: 12px;">
                  <?php if ($has_leave_credits) { ?>
                    <a href="javascript:void(0);" id="btnOpenCertModal" class="btn btn-info" style="color: white; margin-left: 2px;" title="Leave Credit Certification" data-toggle="modal" data-target="#certModal" onclick="$('#certModal').modal('show'); return false;"><i class="fa fa-certificate"></i></a>
                  <?php } ?>
                <a class="btn btn-info" style="color: white;" title="Print personnel data sheet..." href="printPersonnelDataSheet_detailed.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? 'All', ENT_QUOTES, 'UTF-8'); ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>&pDataReportType=PERSONAL INFORMATION" target="_blank"><i class="fa fa-print"></i></a>
                </div>
 
                    
                        <!-- SERVICE RECORD -->
                        <div class="col-lg-12" style="margin-top: 12px;">
                        <a class="btn btn-primary" style="color: white;" href="add_servRecord_modal.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? 'All', ENT_QUOTES, 'UTF-8'); ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>"><i class="fa fa-plus"></i> SERVICE RECORD</a>
                        <a class="btn btn-info" style="color: white;" title="Print personnel's Service Records..." href="printPersonnelDataSheet_detailed_SR.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? 'All', ENT_QUOTES, 'UTF-8'); ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>&note=yes" target="_blank"><i class="fa fa-print"></i> With Note</a>
                        <a class="btn btn-secondary" style="color: white;" title="Print personnel's Service Records..." href="printPersonnelDataSheet_detailed_SR.php?dept=<?php echo htmlspecialchars($_GET['dept'] ?? 'All', ENT_QUOTES, 'UTF-8'); ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>&note=no" target="_blank"><i class="fa fa-print"></i> Without Note</a>
                        </div>
                        
                        <div class="col-lg-12">
                        <div class="table-responsive" style="margin-top: 12px;">
                        <table id="" class="display" style="width:100%">
                          <thead>
                            <tr>
                              <th>ACTION</th>
                              <th>SERVICES<br /><small>From - To</small></th>
                              <th>RECORD OF APPOINTMENT<br /><small>Designation - Status</small></th>
                              <th>SALARY</th>
                              <th>OFFICE OF APPOINTMENT</th>
                              <th>SEPARATION<br /><small>Date - Cause</small></th>
                            </tr>
                          </thead>
                          <tbody>
                      
                            <?php
                            
                            $sr_query = $conn->query("SELECT * FROM service_record WHERE personnel_id='$_GET[personnel_id]' ORDER BY serv_date_from DESC, sr_id DESC");
                            while ($sr_row = $sr_query->fetch())
                            {
                                ?>
                                
 
           
                        <tr>
                        
                        <td style="width: 80px;">
                        <a title="Edit data..." style="color: white !important; margin-top: 3px;" data-toggle="modal" data-target="#editService_record<?php echo $sr_row['sr_id']; ?>" href="#" class="btn btn-success btn-sm"><i class="fa fa-pencil"></i></a>
                        <a title="Delete data..." style="color: white !important; margin-top: 3px;" data-toggle="modal" data-target="#deleteService_record<?php echo $sr_row['sr_id']; ?>" href="#" class="btn btn-danger btn-sm"><i class="fa fa-times"></i></a>
                        </td>
                        
                        <td data-sort="<?php echo $sr_row['serv_date_from']; ?>" style="font-size: small; width: 150px">
                        <?php echo substr($sr_row['serv_date_from'], 5, 2).'/'.substr($sr_row['serv_date_from'], 8, 2).'/'.substr($sr_row['serv_date_from'], 0, 4); ?> - 
                        <?php
                        if($sr_row['serv_date_to'] == null){
                            echo "Present";
                        }else{
                            echo substr($sr_row['serv_date_to'], 5, 2).'/'.substr($sr_row['serv_date_to'], 8, 2).'/'.substr($sr_row['serv_date_to'], 0, 4);
                        }
                        ?>
                        <?php if($sr_row['appointDate_status'] == 'Active'){ ?><div class="badge badge-primary" style="white-space: normal;">Active Appointment Date: <?php echo substr($sr_row['serv_date_from'], 5, 2).'/'.substr($sr_row['serv_date_from'], 8, 2).'/'.substr($sr_row['serv_date_from'], 0, 4); ?></div><?php } ?>
                        </td>
                        
                        <td><?php echo $sr_row['roa_designation'].' - '.$sr_row['roa_status']; ?></td>
                        <td style="font-size: small"><?php echo serviceSalaryHtml($sr_row); ?></td>
                        <td><?php echo $sr_row['office_appointment']; ?></td>
                        
                        <td>
                        <?php
                        if($sr_row['separate_date'] != null){
                            echo substr($sr_row['separate_date'], 5, 2).'/'.substr($sr_row['separate_date'], 8, 2).'/'.substr($sr_row['separate_date'], 0, 4).' - '.$sr_row['separate_cause'];
                        }
                        ?>
                        </td>
                        
                        </tr>
                        
                        <?php include('edit_service_record_modal.php'); ?>
                        
                         <?php } ?>
                       
                      </tbody>
                    </table>
                    </div>
                    </div>
                    
                </div>
              </div>
              <!-- kinder End-->
             
            </div>
            
          </div>
        </div>
     
        
                  
      </section>
      
      
      <?php include('footer.php'); ?>
      
    </div>


    <?php if ($has_leave_credits) { include('leave_certification_modal.php'); } ?>
    <?php include('scripts_files.php'); ?>
    <script>
    $(document).on('click', '#btnOpenCertModal', function(e) {
        e.preventDefault();
        $('#certModal').modal('show');
    });
    </script>
  
  </body>
</html>