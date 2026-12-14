<!DOCTYPE html>
<html>

    <?php
  
   include('session.php');
   require_once __DIR__ . '/dtr_day_status.php';
   
   include('header.php');
   
   ?>
   
  <?php
 
   //include('loaderFX.php'); 
  
    $day=date("l"); //Mon-Sun
    
    if(isset($_POST['filterDate'])){
    $filterDate=$_POST['reportDate'];

    }else{

    $filterDate=date('m/d/Y');

    }

    if(isset($_POST['print_daily_LV'])){ ?>

    <script>
    window.open('print_daily_preview_LogValidation.php?dateFrom=<?php echo $filterDate; ?>', '_blank');
    window.location='log_validation_viewer.php';
    </script>

    <?php } ?>

    <?php
    if(isset($_POST['print_daily_summary'])){ ?>

    <script>
    window.open('print_daily_summary.php?date=<?php echo $filterDate; ?>', '_blank');
    window.location='log_validation_viewer.php';
    </script>

    <?php } ?>
  <body>
  
  <?php include('menu_sidebar.php'); ?>
  

    <div class="page hr-module hr-attendance">
    
    <?php include('navbar_header.php');
    
    if (in_array($session_access, ['Admin', 'Administrator'], true)) { ?>
    
        <!-- Breadcrumb-->
      <div class="breadcrumb-holder">
        <div class="container-fluid">
          <ul class="breadcrumb">
            <li style="color: blue"><strong style="margin-right: 4px;"><?php echo $schoolName; ?> | </strong></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item active">Log Validation Viewer</li>
          </ul>
        </div>
      </div>
      
      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 col-md-12">

            <nav class="log-views" aria-label="Log views">
              <a href="log_validation_viewer.php" aria-current="page">All biometric logs</a>
              <a href="log_validation_per_office.php">By office</a>
              <?php if(in_array($session_access,['Admin','Administrator'],true)): ?><a href="hr_attendance.php">Review exceptions</a><?php endif ?>
            </nav>
                   
                    
            <!-- kinder 1     -->
              <div id="new-updates" class="card updates recent-updated">
                <div id="updates-header" class="card-header d-flex justify-content-between align-items-center">
                  
                  <form method="POST" class="record-filters">
                  <h4>Log validation</h4>

                  <label class="log-date">Log date
                  <select name="reportDate" class="form-control">
                  <option><?php echo $filterDate; ?></option>

                  <?php
                  $currentDate="";
                  $opt_query = $conn->query("SELECT DISTINCT DATE_FORMAT(log_date, '%m/%d/%Y') as logDate FROM bio_dtr ORDER BY log_date DESC");
                  while ($opt_row = $opt_query->fetch())
                  {
                    if($filterDate==$opt_row['logDate']){

                    }else{ ?>

                    <option><?php echo $opt_row['logDate']; ?></option>

                    <?php

                    $currentDate=$opt_row['logDate'];

                    } } ?>
                  </select>
                  </label>
                  <div class="filter-actions">
                    <button name="filterDate" class="btn btn-primary" title="Filter Date"><i class="fa fa-filter"></i> Apply</button>
                    <button name="print_daily_LV" class="btn btn-info" title="Print daily log validation list..."><i class="fa fa-print"></i> Print logs</button>
                    <button name="print_daily_summary" class="btn btn-warning" title="Print daily attendance summary per office..."><i class="fa fa-file-text-o"></i> Office summary</button>
                  </div>
                </form>
                  <a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxContacts" aria-expanded="true" aria-controls="updates-boxContacts"><i class="fa fa-angle-down"></i></a>
                </div>
                
                <div id="updates-boxContacts" role="tabpanel" class="collapse show">
                <div class="col-lg-12">
                <ul class="nav nav-tabs" id="logTabs" role="tablist">
                  <li class="nav-item">
                    <a class="nav-link active" id="am-tab" data-toggle="tab" href="#am" role="tab" aria-controls="am" aria-selected="true" style="font-weight: bold;">AM logs</a>
                  </li>
                  <li class="nav-item">
                    <a class="nav-link" id="pm-tab" data-toggle="tab" href="#pm" role="tab" aria-controls="pm" aria-selected="false" style="font-weight: bold;">PM logs</a>
                  </li>
                </ul>
                <div class="tab-content" id="logTabsContent" style="margin-top: 15px;">
                  
                  <!-- AM logs TAB -->
                  <div class="tab-pane fade show active" id="am" role="tabpanel" aria-labelledby="am-tab">
                    <div class="table-responsive">
                    <table class="display table table-striped table-bordered" style="width:100%">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th><center>IMAGE</center></th>
                          <th>DETAILS</th>
                          <th>ACTION</th>
                        </tr>
                      </thead>
                      <tbody>
                      
                      <?php
                      $db_filterDate = date('Y-m-d', strtotime($filterDate));
                      $logDateTokens = dtrLogDateTokens(new DateTimeImmutable($db_filterDate));
                      $logDatePlaceholders = implode(',', array_fill(0, count($logDateTokens), '?'));
                               
                      $new_clearance_query = $conn->query("
                          SELECT b.*, p.lname, p.fname, p.mname, p.suffix, p.img,
                                 p.RFTag_id AS current_rf_tag, p.biometric_id AS current_biometric_id,
                                 p.do_id AS current_do_id, p.shift_id AS current_shift_id
                          FROM bio_dtr b 
                          JOIN personnels p ON b.personnel_id = p.personnel_id 
                          WHERE b.log_date = '$db_filterDate' 
                          ORDER BY b.time_in ASC
                      ");
                      
                      $all_logs = $new_clearance_query->fetchAll(PDO::FETCH_ASSOC);

                      $pl_query = $conn->prepare("
                          SELECT pl.*, p.lname, p.fname, p.mname, p.suffix, p.img, p.personnel_id,
                                 p.RFTag_id AS current_rf_tag, p.biometric_id AS current_biometric_id,
                                 p.do_id AS current_do_id, p.shift_id AS current_shift_id
                          FROM personnel_logs pl 
                          JOIN personnels p ON pl.RFTag_id IN (p.RFTag_id, p.biometric_id)
                          WHERE pl.logDate IN ($logDatePlaceholders) AND pl.RFTag_id NOT IN ('', '0')
                            AND NOT EXISTS (
                                SELECT 1 FROM personnels other
                                WHERE other.personnel_id <> p.personnel_id
                                  AND pl.RFTag_id IN (other.RFTag_id, other.biometric_id)
                            )
                          ORDER BY pl.log_id ASC
                      ");
                      $pl_query->execute($logDateTokens);
                      $personnel_logs = $pl_query->fetchAll(PDO::FETCH_ASSOC);

                      $am_merged = [];
                      $pm_merged = [];
                      $sessions_by_pid = [];
                      $recorded_out_slots = [];
                      $shifting_personnel = [];
                      foreach ($personnel_logs as $punch) {
                          if (in_array($punch['logFlow'], ['AM OUT', 'PM OUT'], true)
                              && dtrIsValidPunchTime($punch['logTime'])) {
                              $recorded_out_slots[$punch['personnel_id']][date('H:i:s', strtotime($punch['logTime']))] = $punch['logFlow'];
                          }
                      }
                      foreach ([$all_logs, $personnel_logs] as $log_rows) {
                          foreach ($log_rows as $log) {
                              $pid = (int)$log['personnel_id'];
                              if (dtrIsShiftingPersonnel($conn, (int)$log['current_do_id'], (int)$log['current_shift_id'])) {
                                  $shifting_personnel[$pid] = $log;
                              }
                          }
                      }
                      
                      // Process Bio logs
                      foreach($all_logs as $log) {
                          $pid = $log['personnel_id'];
                          if (isset($shifting_personnel[$pid])) {
                              continue;
                          }
                          $sessions_by_pid[$pid][] = $log;
                          $t_in = $log['time_in'];
                          $t_out = $log['time_out'];
                          
                          if (!isset($am_merged[$pid])) {
                              $am_merged[$pid] = $log;
                              $am_merged[$pid]['time_in'] = '';
                              $am_merged[$pid]['time_out'] = '';
                          }
                          if (!isset($pm_merged[$pid])) {
                              $pm_merged[$pid] = $log;
                              $pm_merged[$pid]['time_in'] = '';
                              $pm_merged[$pid]['time_out'] = '';
                          }
                          
                          if ($t_in && $t_in != '00:00:00') {
                              if ($t_in < '12:00:00' && empty($am_merged[$pid]['time_in'])) {
                                  $am_merged[$pid]['time_in'] = $t_in;
                              } elseif ($t_in >= '12:00:00' && empty($pm_merged[$pid]['time_in'])) {
                                  $pm_merged[$pid]['time_in'] = $t_in;
                              }
                          }
                          if ($t_out && $t_out != '00:00:00') {
                              $outSlot = $recorded_out_slots[$pid][$t_out] ?? null;
                              $amOut = $outSlot === 'AM OUT' ||
                                  ($outSlot === null && $t_in < '12:00:00' && $t_out < '13:00:00');
                              if ($amOut && empty($am_merged[$pid]['time_out'])) {
                                  $am_merged[$pid]['time_out'] = $t_out;
                              } elseif (!$amOut && empty($pm_merged[$pid]['time_out'])) {
                                  $pm_merged[$pid]['time_out'] = $t_out;
                              }
                          }
                      }
                      
                      // Process Manual logs (override/add)
                      foreach($personnel_logs as $pl) {
                          $pid = $pl['personnel_id'];
                          if (isset($shifting_personnel[$pid])) {
                              continue;
                          }
                          if (!dtrIsValidPunchTime($pl['logTime'] ?? '')) continue;
                          $parsed_time = strtotime($pl['logTime']);
                          $time_24 = date('H:i:s', $parsed_time);
                          $log_flow = $pl['logFlow'];

                          // A morning scan saved with a PM IN label belongs in the AM tab.
                          // Keep the stored record unchanged so its source can be reviewed.
                          $mislabelled_pm_in = $log_flow == 'PM IN' && $time_24 < '12:00:00';
                          if ($mislabelled_pm_in) $log_flow = 'AM IN';
                          
                          if ($log_flow == 'AM IN' || $log_flow == 'AM OUT') {
                              if (!isset($am_merged[$pid])) {
                                  $am_merged[$pid] = [
                                      'personnel_id' => $pl['personnel_id'],
                                      'lname' => $pl['lname'], 'fname' => $pl['fname'], 'mname' => $pl['mname'], 'suffix' => $pl['suffix'], 'img' => $pl['img'],
                                      'log_date' => date('Y-m-d', strtotime($pl['logDate'])),
                                      'time_in' => '', 'time_out' => ''
                                  ];
                              }
                              if ($mislabelled_pm_in) $am_merged[$pid]['mislabelled_pm_in'] = true;
                              if ($log_flow == 'AM IN') $am_merged[$pid]['time_in'] = $time_24;
                              if ($log_flow == 'AM OUT') $am_merged[$pid]['time_out'] = $time_24;
                          }
                          if ($log_flow == 'PM IN' || $log_flow == 'PM OUT') {
                              if (!isset($pm_merged[$pid])) {
                                  $pm_merged[$pid] = [
                                      'personnel_id' => $pl['personnel_id'],
                                      'lname' => $pl['lname'], 'fname' => $pl['fname'], 'mname' => $pl['mname'], 'suffix' => $pl['suffix'], 'img' => $pl['img'],
                                      'log_date' => date('Y-m-d', strtotime($pl['logDate'])),
                                      'time_in' => '', 'time_out' => ''
                                  ];
                              }
                              if ($log_flow == 'PM IN') $pm_merged[$pid]['time_in'] = $time_24;
                              if ($log_flow == 'PM OUT') $pm_merged[$pid]['time_out'] = $time_24;
                          }
                      }
                      
                      // Use the DTR's shift-start date and punch slots for rotating schedules.
                      foreach ($shifting_personnel as $pid => $person) {
                          $normalized = dtrNormalizeShiftingRange(
                              $conn, $pid, (string)$person['current_rf_tag'], (string)$person['current_biometric_id'],
                              $db_filterDate, $db_filterDate, (int)$person['current_do_id'], (int)$person['current_shift_id']
                          );
                          $punches = $normalized['personnel_logs'][$db_filterDate] ?? [];
                          $sessions_by_pid[$pid] = $normalized['bio_logs'][$db_filterDate] ?? [];
                          $person['log_date'] = $db_filterDate;
                          $am_merged[$pid] = array_replace($person, [
                              'time_in' => $punches['AM IN']['logTime'] ?? '',
                              'time_out' => $punches['AM OUT']['logTime'] ?? '',
                          ]);
                          $pm_merged[$pid] = array_replace($person, [
                              'time_in' => $punches['PM IN']['logTime'] ?? '',
                              'time_out' => $punches['PM OUT']['logTime'] ?? '',
                              'out_next_day' => !empty($normalized['days'][$db_filterDate]['pm_out_next_day']),
                          ]);
                      }

                      // Filter out empty rows
                      $am_logs = array_filter(array_values($am_merged), function($log) {
                          return !empty($log['time_in']) || !empty($log['time_out']);
                      });
                      $pm_logs = array_filter(array_values($pm_merged), function($log) {
                          return !empty($log['time_in']) || !empty($log['time_out']);
                      });
                      
                      $row_ctr=0;
                      foreach($am_logs as $nc_row){
                      $row_ctr=$row_ctr+1;
                      
                      if($nc_row['mname']=='')
                        {
                            $finalMName='';
                            
                        }else{
                            if($nc_row['suffix']=='-') { $suffix=''; }else{ $suffix=$nc_row['suffix'].' '; }
                            $finalMName=$suffix.$nc_row['mname'];
                        } ?> 
                      
                        <tr>
                          <th scope="row"><?php echo $row_ctr; ?></th>
                          
                          <td>
                          <center>
                          <img src="<?php echo empty($nc_row['img']) ? 'img/avatar-1.jpg' : 'personnelImg/'.$nc_row['img']; ?>" width="60" height="75" class="img-fluid rounded" />
                          </center>
                          </td>
                          
                          <td>
                          <p><strong>Fullname: </strong><?php echo $nc_row['lname'].", ".$nc_row['fname']." ".$finalMName; ?></p>
                          <p><strong>Log Date: </strong><?php echo date('m/d/Y', strtotime($nc_row['log_date'])); ?></p>
                          <p><strong>AM IN: </strong><?php echo $nc_row['time_in'] ? date('h:i:s a', strtotime($nc_row['time_in'])) : '---'; ?></p>
                          <p><strong>AM OUT: </strong><?php echo ($nc_row['time_out'] && $nc_row['time_out'] != '00:00:00') ? date('h:i:s a', strtotime($nc_row['time_out'])) : '---'; ?></p>
                          <?php if (!empty($nc_row['mislabelled_pm_in'])) { ?><p class="text-warning"><strong>Review log:</strong> morning time was saved as PM IN.</p><?php } ?>
                          </td>
                
                          <td> </td>
                        </tr>
                      <?php }?>
                      </tbody>
                    </table>
                    </div>
                  </div>
                  
                  <!-- PM logs TAB -->
                  <div class="tab-pane fade" id="pm" role="tabpanel" aria-labelledby="pm-tab">
                    <div class="table-responsive">
                    <table class="display table table-striped table-bordered" style="width:100%">
                      <thead>
                        <tr>
                          <th>#</th>
                          <th><center>IMAGE</center></th>
                          <th>DETAILS</th>
                          <th>ACTION</th>
                        </tr>
                      </thead>
                      <tbody>
                      
                      <?php
                      $row_ctr=0;
                      foreach($pm_logs as $nc_row){
                      $pid = $nc_row['personnel_id'];
                      $earlierAmIn = $am_merged[$pid]['time_in'] ?? '';
                      $pairedAmIn = false;
                      if (!$nc_row['time_in'] && $nc_row['time_out'] && $earlierAmIn) {
                          foreach ($sessions_by_pid[$pid] ?? [] as $session) {
                              if (strtotime($session['time_in']) === strtotime($earlierAmIn) &&
                                  strtotime($session['time_out']) === strtotime($nc_row['time_out'])) {
                                  $pairedAmIn = true;
                                  break;
                              }
                          }
                      }
                      $displayIn = $pairedAmIn ? $earlierAmIn : $nc_row['time_in'];
                      $outDate = !empty($nc_row['out_next_day'])
                          ? date('m/d/Y', strtotime($nc_row['log_date'] . ' +1 day'))
                          : '';
                      $outNeedsReview = $nc_row['time_out'] && (!$displayIn ||
                          ($outDate === '' && strtotime($nc_row['time_out']) <= strtotime($displayIn)));
                      $row_ctr=$row_ctr+1;
                      
                      if($nc_row['mname']=='')
                        {
                            $finalMName='';
                            
                        }else{
                            if($nc_row['suffix']=='-') { $suffix=''; }else{ $suffix=$nc_row['suffix'].' '; }
                            $finalMName=$suffix.$nc_row['mname'];
                        } ?> 
                      
                        <tr>
                          <th scope="row"><?php echo $row_ctr; ?></th>
                          
                          <td>
                          <center>
                          <img src="<?php echo empty($nc_row['img']) ? 'img/avatar-1.jpg' : 'personnelImg/'.$nc_row['img']; ?>" width="60" height="75" class="img-fluid rounded" />
                          </center>
                          </td>
                          
                          <td>
                          <p><strong>Fullname: </strong><?php echo $nc_row['lname'].", ".$nc_row['fname']." ".$finalMName; ?></p>
                          <p><strong>Log Date: </strong><?php echo date('m/d/Y', strtotime($nc_row['log_date'])); ?></p>
                          <p><strong><?php echo $pairedAmIn ? 'AM IN' : 'PM IN'; ?>: </strong><?php echo $displayIn ? date('h:i:s a', strtotime($displayIn)) : '---'; ?></p>
                          <p>
                            <strong><?php echo $outNeedsReview ? 'PM OUT (for review)' : 'PM OUT'; ?>: </strong>
                            <?php echo $nc_row['time_out'] && $nc_row['time_out'] !== '00:00:00' ? date('h:i:s a', strtotime($nc_row['time_out'])) : '---'; ?>
                            <?php if ($outDate !== '') { ?><small class="text-muted">(next day, <?php echo $outDate; ?>)</small><?php } ?>
                          </p>
                          <?php if ($outNeedsReview) { ?>
                            <?php if (!$displayIn && $earlierAmIn) { ?>
                              <p class="text-muted">AM IN recorded at <?php echo date('h:i:s a', strtotime($earlierAmIn)); ?>. No matching session for this PM OUT.</p>
                            <?php } elseif ($displayIn) { ?>
                              <p><span class="badge badge-warning">OUT is at or before IN - for review</span></p>
                            <?php } else { ?>
                              <p><span class="badge badge-warning">OUT without IN - for review</span></p>
                            <?php } ?>
                          <?php } ?>
                          </td>
                
                          <td> </td>
                        </tr>
                      <?php }?>
                      </tbody>
                    </table>
                    </div>
                  </div>
                  
                </div>
                      
                </div>
 
 
  
                </div>
              </div>
              <!-- kinder End-->
                </div>
            </div>
        </div>
     </section>
     
     <?php } ?>
             
  
      
      
      <?php include('footer.php'); ?>
      
    </div>
    
    <?php include('scripts_files.php'); ?>
 
 


    
  </body>
</html>
