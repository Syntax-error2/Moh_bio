<!DOCTYPE html>
<html> 

<?php

 
include('session.php');
@set_time_limit(300);
require_once __DIR__ . '/dtr_holidays.php';
//error_reporting(0);

 
  $selectedMM=substr($_GET['dateFrom'], 5,2);
  $selectedYYYY=substr($_GET['dateFrom'], 0,4);
  $grandTotalTRHr=0;
  $grandTotalTRMin=0;
  $grandTotalpmLateMin=0;
  $grandTotalamLateMin=0;
  
  
                 
                if($selectedMM=="01")
                {
                    
                    $mmWords="January";
                    $MMmaxDay=32;
                }
                
                if($selectedMM=="02")
                {
                    $mmWords="February";
                    
                    $leap = date('L', mktime(0, 0, 0, 1, 1, $selectedYYYY));
            
                    if($leap==0)
                    {
                    $MMmaxDay=29;    
                    }else{
                    $MMmaxDay=30;        
                    }
                    
                }
                
                
                if($selectedMM=="03")
                {
                    $mmWords="March";
                    $MMmaxDay=32;    
                }
                
                
                if($selectedMM=="04")
                {
                    $mmWords="April";
                    $MMmaxDay=31;    
                }
                
                
                if($selectedMM=="05")
                {
                    $mmWords="May";
                    $MMmaxDay=32;  

                }
                
                
                if($selectedMM=="06")
                {
                    $mmWords="June";
                    $MMmaxDay=31;
                }
                
                
                
                if($selectedMM=="07")
                {
                    $mmWords="July";
                    $MMmaxDay=32;
                }
                
                
                if($selectedMM=="08")
                {
                    $mmWords="August";
                    $MMmaxDay=32;
                }
                
                
                if($selectedMM=="09")
                {
                    $mmWords="September";
                    $MMmaxDay=31;
                }
                
                
                if($selectedMM=="10")
                {
                    $mmWords="October";
                    $MMmaxDay=32;
                }
                
                
                if($selectedMM=="11")
                {
                    $mmWords="November";
                    $MMmaxDay=31;
                }
                
                
                if($selectedMM=="12")
                {
                    $mmWords="December";
                    $MMmaxDay=32;
                }
  
           
        
include('header_print.php');

?>

<body>

<?php include('header_print_letterHead.php'); ?>

<hr />

<center>
<h3>MONTHLY LOG VALIDATION REPORT</h3>
<h4><?php echo $mmWords.' '.$selectedYYYY; ?></h4>
<?php
$holidayLabels = dtrHolidayLabelsForMonth($conn, (int)$selectedYYYY, (int)$selectedMM);
if ($holidayLabels) { ?>
    <p><?php echo implode(' ', array_map('dtrHolidayMarker', $holidayLabels)); ?></p>
<?php } ?>
</center>
<hr />
<?php

$printAll_Data_query = $conn->query("select * FROM personnels ORDER BY lname, fname ASC");
$__dtrRenderedCount = 0;
    while($printALL_row=$printAll_Data_query->fetch()){
        $__dtrRenderedCount++;
 

?>

    <?php
 
    
    for($d=1; $d<$MMmaxDay; $d++){
        
        
        
        if($d<10){

        $logDateCtr=$selectedMM.'/0'.$d.'/'.$selectedYYYY;
        }else{
        $logDateCtr=$selectedMM.'/'.$d.'/'.$selectedYYYY;
        }
        
 
    ?>
<div class="col-lg-12">
    <div class="row">
    
    <?php
    $LV_query = $conn->prepare("SELECT * FROM personnel_logs WHERE RFTag_id = ? AND logDate IN (?, ?)");
    $LV_query->execute([$printALL_row['RFTag_id'], $logDateCtr, date('Y-m-d', strtotime($logDateCtr))]);
    while($LV_row=$LV_query->fetch()){
    
    if($LV_row['mname']=='')
                        {
                            $finalMName='';
                            
                        }else{
                            
                            if($LV_row['suffix']=='-') { $suffix=''; }else{ $suffix=$LV_row['suffix'].' '; }
                            
                            $finalMName=$suffix.substr($LV_row['mname'], 0, 1).'.';
                        }
                        
    ?>
    
    
        <div class="col-md-3">
        <table style="border: none;">
        <tr>
        <td style="border: none; text-align: center;">
        <a href="#" data-toggle="modal" data-target="#zoom_snap<?php echo $LV_row['log_id']; ?>" style="cursor: move;" title="Click to zoom image..."><img src="upload/<?php echo $LV_row['captured_img']; ?>" width="100" height="75" class="img-fluid rounded" /></a>
        </td>
        <td style="border: none; text-align: center;">
        <img src="<?php echo $LV_row['img']; ?>" width="60" height="75" class="img-fluid rounded" />
        </td>
        </tr>
        
        <tr>
        <td colspan="2" style="border: none;">
        <small>
        <strong>Fullname: </strong><?php echo $LV_row['lname'].", ".$LV_row['fname']." ".$finalMName; ?><br />
        <?php echo $logDateCtr.' | '.$LV_row['logTime']; ?> ( <?php echo $LV_row['logFlow']; ?> )
        </small>
        </td>
        </tr>
        </table>
        <hr />            
        </div>
    
    
    <?php } } ?>
    </div>
</div>
<?php } ?>

<?php include('footer_print.php'); ?>

<?php if (isset($__dtrRenderedCount) && $__dtrRenderedCount === 0): ?>
<div style="max-width:640px;margin:60px auto;padding:28px 32px;border:1px solid #d1d5db;border-radius:8px;background:#fff;font-family:Arial,sans-serif;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,.06);">
    <h3 style="margin:0 0 10px;color:#1f2937;">No Active Personnel Found</h3>
    <p style="margin:0 0 16px;color:#4b5563;line-height:1.5;">
        No active personnel matched the selected office and period. Personnel with a recorded <strong>Separation Date</strong> or <strong>Separated/Inactive</strong> employment status are automatically excluded from DTR printouts.
    </p>
    <button type="button" onclick="window.close();" style="padding:8px 18px;border:none;border-radius:4px;background:#0d6efd;color:#fff;cursor:pointer;font-size:14px;">Close Preview</button>
</div>
<?php endif; ?>
</body>
</html>
       
            
