<!DOCTYPE html>
<html>

  <?php
  
   include('session.php');
   require_once __DIR__ . '/dtr_day_status.php';
   
   include('header.php');
   
   ?>
  
  <body>
  
  <?php include('menu_sidebar.php'); ?>
  
  <?php $logDate = !empty($_POST['logDate']) ? $_POST['logDate'] : (!empty($_GET['logDate']) ? $_GET['logDate'] : date('Y-m-d')); ?>

    <div class="page hr-module hr-attendance">

    <?php include('navbar_header.php'); ?>
    
    <?php
    $staff_query = $conn->prepare("SELECT * FROM personnels WHERE personnel_id = :personnel_id");
    $staff_query->execute(['personnel_id' => $_GET['personnel_id']]);
    $staff_row = $staff_query->fetch();
    $staffTag = !empty($staff_row['RFTag_id']) ? $staff_row['RFTag_id'] : $staff_row['biometric_id'];
    $legacyLogDate = date('m/d/Y', strtotime($logDate));
    ?>
    
    <!-- Breadcrumb-->
      <div class="breadcrumb-holder">
        <div class="container-fluid">
          <ul class="breadcrumb">
            <li style="color: blue"><strong style="margin-right: 4px;"><?php echo $schoolName; ?> | </strong></li>
            <li class="breadcrumb-item"><a href="home.php">Home</a></li>
            <li class="breadcrumb-item"><a href="list_personnel.php?dept=<?php echo $_GET['dept']; ?>">List of Personnel</a></li>
            
            <li class="breadcrumb-item"><a href="list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>"><?php
                          
                 
                                    if($staff_row['suffix']=="-")
                                    {

                                    $staff_name = $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname'];
                                    
                                    }else{
                                        
                                    $staff_name = $staff_row['fname']." ".substr($staff_row['mname'], 0,1).". ".$staff_row['lname']." ".$staff_row['suffix'];
                                    
                                    } 
                                    echo $staff_name;
                                    ?></a>
            </li>
            
            <li class="breadcrumb-item active">Encode Daily Log</li>
          </ul>
        </div>
      </div>
      
      
      
      
      <!-- SHS Programs section Section -->
      <section class="mt-30px mb-30px">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 col-md-12">
              
              
              <!-- kinder 1     -->
              <div id="new-updates" class="card updates recent-updated">
                <div id="updates-header" class="card-header d-flex justify-content-between align-items-center">
                  <h2 class="h5 display">
                  
               
                  <a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder"><strong style="font-weight: bold !important;">ENCODE DAILY LOG: <?php echo $staff_name; ?></strong></a>
                  
                  
                  
                  </h2><a data-toggle="collapse" data-parent="#new-updates" href="#updates-boxKinder" aria-expanded="true" aria-controls="updates-boxKinder"><div class="badge badge-warning mr-4" style="font-size: large;"><i class="fa fa-calendar"></i> <?php echo date('D, F d, Y', strtotime(date($logDate))); ?></div> <i class="fa fa-angle-down"></i></a>
                </div>
                <div id="updates-boxKinder" role="tabpanel" class="collapse show" style="padding: 14px;">

                <!-- edit Time Sched Modal -->
                
                <?php
                
                $am_in_log_query = $conn->prepare("SELECT * FROM personnel_logs WHERE logDate IN (:iso_date, :legacy_date) AND logFlow='AM IN' AND RFTag_id=:rftag ORDER BY log_id DESC LIMIT 1");
                $am_in_log_query->execute(['iso_date' => $logDate, 'legacy_date' => $legacyLogDate, 'rftag' => $staffTag]);
                $am_in_log_row=$am_in_log_query->fetch();
                if($am_in_log_query->rowCount()>0){ $am_in_lq="Update"; }else{ $am_in_lq="Insert"; }
 
                $am_out_log_query = $conn->prepare("SELECT * FROM personnel_logs WHERE logDate IN (:iso_date, :legacy_date) AND logFlow='AM OUT' AND RFTag_id=:rftag ORDER BY log_id DESC LIMIT 1");
                $am_out_log_query->execute(['iso_date' => $logDate, 'legacy_date' => $legacyLogDate, 'rftag' => $staffTag]);
                $am_out_log_row=$am_out_log_query->fetch();
                if($am_out_log_query->rowCount()>0){ $am_out_lq="Update"; }else{ $am_out_lq="Insert"; }
                
                $pm_in_log_query = $conn->prepare("SELECT * FROM personnel_logs WHERE logDate IN (:iso_date, :legacy_date) AND logFlow='PM IN' AND RFTag_id=:rftag ORDER BY log_id DESC LIMIT 1");
                $pm_in_log_query->execute(['iso_date' => $logDate, 'legacy_date' => $legacyLogDate, 'rftag' => $staffTag]);
                $pm_in_log_row=$pm_in_log_query->fetch();
                if($pm_in_log_query->rowCount()>0){ $pm_in_lq="Update"; }else{ $pm_in_lq="Insert"; }
                
                $pm_out_log_query = $conn->prepare("SELECT * FROM personnel_logs WHERE logDate IN (:iso_date, :legacy_date) AND logFlow='PM OUT' AND RFTag_id=:rftag ORDER BY log_id DESC LIMIT 1");
                $pm_out_log_query->execute(['iso_date' => $logDate, 'legacy_date' => $legacyLogDate, 'rftag' => $staffTag]);
                $pm_out_log_row=$pm_out_log_query->fetch();
                if($pm_out_log_query->rowCount()>0){ $pm_out_lq="Update"; }else{ $pm_out_lq="Insert"; }
                
                $bio_am_in = null;
                $bio_am_out = null;
                $bio_pm_in = null;
                $bio_pm_out = null;

                $isShiftingStaff = dtrIsShiftingPersonnel($conn, (int)($staff_row['do_id'] ?? 0), (int)($staff_row['shift_id'] ?? 0));
                if ($isShiftingStaff) {
                    $normDay = dtrNormalizeShiftingRange(
                        $conn,
                        (int)$staff_row['personnel_id'],
                        (string)($staff_row['RFTag_id'] ?? ''),
                        (string)($staff_row['biometric_id'] ?? ''),
                        $logDate,
                        $logDate,
                        (int)($staff_row['do_id'] ?? 0),
                        (int)($staff_row['shift_id'] ?? 0)
                    );
                    $normFlows = $normDay['personnel_logs'][$logDate] ?? [];
                    if (!empty($normFlows['AM IN']['logTime'])) $bio_am_in = date('h:i A', strtotime($normFlows['AM IN']['logTime']));
                    if (!empty($normFlows['AM OUT']['logTime'])) $bio_am_out = date('h:i A', strtotime($normFlows['AM OUT']['logTime']));
                    if (!empty($normFlows['PM IN']['logTime'])) $bio_pm_in = date('h:i A', strtotime($normFlows['PM IN']['logTime']));
                    if (!empty($normFlows['PM OUT']['logTime'])) $bio_pm_out = date('h:i A', strtotime($normFlows['PM OUT']['logTime']));

                    // For shifting employees, prefer normalized flows over raw un-normalized personnel_logs unless HR manually Updated/Inserted
                    $amInManual = !empty($am_in_log_row) && in_array(trim((string)($am_in_log_row['remarks'] ?? '')), ['Updated', 'Inserted'], true);
                    $amOutManual = !empty($am_out_log_row) && in_array(trim((string)($am_out_log_row['remarks'] ?? '')), ['Updated', 'Inserted'], true);
                    $pmInManual = !empty($pm_in_log_row) && in_array(trim((string)($pm_in_log_row['remarks'] ?? '')), ['Updated', 'Inserted'], true);
                    $pmOutManual = !empty($pm_out_log_row) && in_array(trim((string)($pm_out_log_row['remarks'] ?? '')), ['Updated', 'Inserted'], true);
                } elseif (!empty($staff_row['biometric_id'])) {
                    $bio_query = $conn->prepare("SELECT * FROM bio_dtr WHERE personnel_id = :pid AND log_date = :ldate ORDER BY time_in ASC");
                    $bio_query->execute(['pid' => $staff_row['personnel_id'], 'ldate' => $logDate]);
                    $bio_logs = $bio_query->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach($bio_logs as $log) {
                        if (!empty($log['time_in']) && $log['time_in'] != '00:00:00') {
                            if ($log['time_in'] < '12:00:00' && !$bio_am_in) {
                                $bio_am_in = date("h:i A", strtotime($log['time_in']));
                            } else if ($log['time_in'] >= '12:00:00' && !$bio_pm_in) {
                                $bio_pm_in = date("h:i A", strtotime($log['time_in']));
                            }
                        }
                        if (!empty($log['time_out']) && $log['time_out'] != '00:00:00') {
                            if ($log['time_out'] < '13:00:00' && !$bio_am_out) {
                                $bio_am_out = date("h:i A", strtotime($log['time_out']));
                            } else if ($log['time_out'] >= '13:00:00' && !$bio_pm_out) {
                                $bio_pm_out = date("h:i A", strtotime($log['time_out']));
                            }
                        }
                    }
                }
                
                $normalizeFormTime = static function ($raw): string {
                    if (!dtrIsValidPunchTime($raw)) {
                        return "-";
                    }
                    $ts = strtotime((string)$raw);
                    return ($ts !== false) ? date('h:i A', $ts) : "-";
                };

                $am_in_time = "-";
                if ($isShiftingStaff) {
                    if ($amInManual && dtrIsValidPunchTime($am_in_log_row['logTime'] ?? '')) { $am_in_time = $normalizeFormTime($am_in_log_row['logTime']); }
                    elseif ($bio_am_in) { $am_in_time = $normalizeFormTime($bio_am_in); }
                } else {
                    if($am_in_log_query->rowCount()>0 && dtrIsValidPunchTime($am_in_log_row['logTime'] ?? '')){ $am_in_time = $normalizeFormTime($am_in_log_row['logTime']); }
                    elseif ($bio_am_in) { $am_in_time = $normalizeFormTime($bio_am_in); }
                }
                
                $am_out_time = "-";
                if ($isShiftingStaff) {
                    if ($amOutManual && dtrIsValidPunchTime($am_out_log_row['logTime'] ?? '')) { $am_out_time = $normalizeFormTime($am_out_log_row['logTime']); }
                    elseif ($bio_am_out) { $am_out_time = $normalizeFormTime($bio_am_out); }
                } else {
                    if($am_out_log_query->rowCount()>0 && dtrIsValidPunchTime($am_out_log_row['logTime'] ?? '')){ $am_out_time = $normalizeFormTime($am_out_log_row['logTime']); }
                    elseif ($bio_am_out) { $am_out_time = $normalizeFormTime($bio_am_out); }
                }
                
                $pm_in_time = "-";
                if ($isShiftingStaff) {
                    if ($pmInManual && dtrIsValidPunchTime($pm_in_log_row['logTime'] ?? '')) { $pm_in_time = $normalizeFormTime($pm_in_log_row['logTime']); }
                    elseif ($bio_pm_in) { $pm_in_time = $normalizeFormTime($bio_pm_in); }
                } else {
                    if($pm_in_log_query->rowCount()>0 && dtrIsValidPunchTime($pm_in_log_row['logTime'] ?? '')){ $pm_in_time = $normalizeFormTime($pm_in_log_row['logTime']); }
                    elseif ($bio_pm_in) { $pm_in_time = $normalizeFormTime($bio_pm_in); }
                }
                
                $pm_out_time = "-";
                if ($isShiftingStaff) {
                    if ($pmOutManual && dtrIsValidPunchTime($pm_out_log_row['logTime'] ?? '')) { $pm_out_time = $normalizeFormTime($pm_out_log_row['logTime']); }
                    elseif ($bio_pm_out) { $pm_out_time = $normalizeFormTime($bio_pm_out); }
                } else {
                    if($pm_out_log_query->rowCount()>0 && dtrIsValidPunchTime($pm_out_log_row['logTime'] ?? '')){ $pm_out_time = $normalizeFormTime($pm_out_log_row['logTime']); }
                    elseif ($bio_pm_out) { $pm_out_time = $normalizeFormTime($bio_pm_out); }
                }
                
                ?>
                
                <form action="save_updateMonthlyLog.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>&am_in_lq=<?php echo $am_in_lq; ?>&am_out_lq=<?php echo $am_out_lq; ?>&pm_in_lq=<?php echo $pm_in_lq; ?>&pm_out_lq=<?php echo $pm_out_lq; ?>" method="POST">

                <input type="hidden" name="logDate" value="<?php echo $logDate; ?>" />
                <input type="hidden" name="RFTag_id" value="<?php echo htmlspecialchars($staffTag, ENT_QUOTES, 'UTF-8'); ?>" />
                <input type="hidden" name="shift_id" value="<?php echo $staff_row['shift_id']; ?>" />
 
                
                <div class="form-group row">
                  <label class="col-sm-2 form-control-label">SET AM - IN <br /><small>AM Arrival Time</small></label>
                  <div class="col-sm-10">
                    <div class="row">
                      <div class="col-md-4">
                        <select name="am_in_hr" class="form-control">
                        <option><?php echo ($am_in_time != "-") ? substr($am_in_time, 0, 2) : "-"; ?></option>
                        <?php if ($am_in_time != "-") { ?><option>-</option><?php } ?>
                        <option>01</option>
                        <option>02</option>
                        <option>03</option>
                        <option>04</option>
                        <option>05</option>
                        <option>06</option>
                        <option>07</option>
                        <option>08</option>
                        <option>09</option>
                        <option>10</option>
                        <option>11</option>
                        <option>12</option>
                        </select>
                        <small class="form-text">Hour</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="am_in_min" class="form-control">
                        <option><?php echo ($am_in_time != "-") ? substr($am_in_time, 3, 2) : "-"; ?></option>
                        <?php if ($am_in_time != "-") { ?><option>-</option><?php } ?>
                        <?php include('min_page.php'); ?>
                        </select>
                        <small class="form-text">Minutes</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="am_in_ampm" class="form-control">
                        <option><?php echo ($am_in_time != "-") ? substr($am_in_time, -2, 2) : "-"; ?></option>
                        <?php if ($am_in_time != "-") { ?><option>-</option><?php } ?>
                        <option>AM</option>
                        <option>PM</option>
                        </select>
                        <small class="form-text">am/pm [ Late: <input title="Check if log is late..." type="checkbox" <?php if(!empty($am_in_log_row)){ if($am_in_log_row['late_status']=="on"){ ?> checked="true" <?php } } ?> name="am_in_late" value="am_late" /> ]</small>
                      </div>
    
                    </div>
                  </div>
                </div>
    
    
                <div class="form-group row">
                  <label class="col-sm-2 form-control-label">SET AM - OUT <br /><small>AM Departure Time</small></label>
                  <div class="col-sm-10">
                    <div class="row">
                      <div class="col-md-4">
                        <select name="am_out_hr" class="form-control">
                        <option><?php echo ($am_out_time != "-") ? substr($am_out_time, 0, 2) : "-"; ?></option>
                        <?php if ($am_out_time != "-") { ?><option>-</option><?php } ?>
                        <option>01</option>
                        <option>02</option>
                        <option>03</option>
                        <option>04</option>
                        <option>05</option>
                        <option>06</option>
                        <option>07</option>
                        <option>08</option>
                        <option>09</option>
                        <option>10</option>
                        <option>11</option>
                        <option>12</option>
                        </select>
                        <small class="form-text">Hour</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="am_out_min" class="form-control">
                        <option><?php echo ($am_out_time != "-") ? substr($am_out_time, 3, 2) : "-"; ?></option>
                        <?php if ($am_out_time != "-") { ?><option>-</option><?php } ?>
                        <?php include('min_page.php'); ?>
                        </select>
                        <small class="form-text">Minutes</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="am_out_ampm" class="form-control">
                        <option><?php echo ($am_out_time != "-") ? substr($am_out_time, -2, 2) : "-"; ?></option>
                        <?php if ($am_out_time != "-") { ?><option>-</option><?php } ?>
                        <option>AM</option>
                        <option>PM</option>
                        </select>
                        <small class="form-text">am/pm [ Undertime: <input title="Check if log is undertime..." type="checkbox" <?php if(!empty($am_out_log_row)){ if($am_out_log_row['late_status']=="on"){ ?> checked="true" <?php } } ?> name="am_out_undertime" value="am_undertime" /> ]</small>
                      </div>
    
                    </div>
                  </div>
                </div>
    
    
                <div class="form-group row">
                  <label class="col-sm-2 form-control-label">SET PM - IN <br /><small>PM Arrival Time</small></label>
                  <div class="col-sm-10">
                    <div class="row">
                      <div class="col-md-4">
                        <select name="pm_in_hr" class="form-control">
                        <option><?php echo ($pm_in_time != "-") ? substr($pm_in_time, 0, 2) : "-"; ?></option>
                        <?php if ($pm_in_time != "-") { ?><option>-</option><?php } ?>
                        <option>01</option>
                        <option>02</option>
                        <option>03</option>
                        <option>04</option>
                        <option>05</option>
                        <option>06</option>
                        <option>07</option>
                        <option>08</option>
                        <option>09</option>
                        <option>10</option>
                        <option>11</option>
                        <option>12</option>
                        </select>
                        <small class="form-text">Hour</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="pm_in_min" class="form-control">
                        <option><?php echo ($pm_in_time != "-") ? substr($pm_in_time, 3, 2) : "-"; ?></option>
                        <?php if ($pm_in_time != "-") { ?><option>-</option><?php } ?>
                        <?php include('min_page.php'); ?>
                        </select>
                        <small class="form-text">Minutes</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="pm_in_ampm" class="form-control">
                        <option><?php echo ($pm_in_time != "-") ? substr($pm_in_time, -2, 2) : "-"; ?></option>
                        <?php if ($pm_in_time != "-") { ?><option>-</option><?php } ?>
                        <option>AM</option>
                        <option>PM</option>
                        </select>
                        <small class="form-text">am/pm [ Late: <input title="Check if log is late..." type="checkbox" <?php if(!empty($pm_in_log_row)){ if($pm_in_log_row['late_status']=="on"){ ?> checked="true" <?php } } ?> name="pm_in_late" value="pm_late" /> ]</small>
                      </div>
    
                    </div>
                  </div>
                </div>
    
    
                <div class="form-group row">
                  <label class="col-sm-2 form-control-label">SET PM - OUT <br /><small>PM Departure Time</small></label>
                  <div class="col-sm-10">
                    <div class="row">
                      <div class="col-md-4">
                        <select name="pm_out_hr" class="form-control">
                        <option><?php echo ($pm_out_time != "-") ? substr($pm_out_time, 0, 2) : "-"; ?></option>
                        <?php if ($pm_out_time != "-") { ?><option>-</option><?php } ?>
                        <option>01</option>
                        <option>02</option>
                        <option>03</option>
                        <option>04</option>
                        <option>05</option>
                        <option>06</option>
                        <option>07</option>
                        <option>08</option>
                        <option>09</option>
                        <option>10</option>
                        <option>11</option>
                        <option>12</option>
                        </select>
                        <small class="form-text">Hour</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="pm_out_min" class="form-control">
                        <option><?php echo ($pm_out_time != "-") ? substr($pm_out_time, 3, 2) : "-"; ?></option>
                        <?php if ($pm_out_time != "-") { ?><option>-</option><?php } ?>
                        <?php include('min_page.php'); ?>
                        </select>
                        <small class="form-text">Minutes</small>
                      </div>
                      
                      <div class="col-md-4">
                        <select name="pm_out_ampm" class="form-control">
                        <option><?php echo ($pm_out_time != "-") ? substr($pm_out_time, -2, 2) : "-"; ?></option>
                        <?php if ($pm_out_time != "-") { ?><option>-</option><?php } ?>
                        <option>AM</option>
                        <option>PM</option>
                        </select>
                        <small class="form-text">am/pm [ Undertime: <input title="Check if log is undertime..." type="checkbox" name="pm_out_undertime" <?php if(!empty($pm_out_log_row)){ if($pm_out_log_row['late_status']=="on"){ ?> checked="true" <?php } } ?> value="pm_undertime" /> ]</small>
                      </div>
    
                    </div>
                  </div>
                </div>
 
               
                                
                <div class="modal-footer">
                  <a style="color: white;" href="list_personnel_individual_details.php?dept=<?php echo $_GET['dept']; ?>&personnel_id=<?php echo $_GET['personnel_id']; ?>" class="btn btn-secondary">Cancel</a>
                  <button name="updateDailyLog" type="submit" class="btn btn-primary">Save</button>
                </div>
                                
               </form>
                               
                          <!-- end Edit Time Sched Modal -->  

                </div>
              </div>
              <!-- kinder End-->
              
              
              
            </div>
            
          </div>
        </div>
              
      </section>
      
      
      <?php include('footer.php'); ?>
      
    </div>
    
    <?php include('scripts_files.php'); ?>

     
    
  </body>
</html>
