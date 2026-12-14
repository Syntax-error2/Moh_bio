<?php
defined('ESS') or exit;
function hidden($name,$value){echo '<input type="hidden" name="'.h($name).'" value="'.h($value).'">';}
function beginForm($class='row',$request=null){
    echo '<form class="'.$class.'" method="post" enctype="multipart/form-data">';
    hidden('nonce',$_SESSION['nonce']);
    if($request){hidden('id',$request['id']);hidden('revision',$request['revision']);}
}
function button($op,$label,$style=''){
    echo '<button class="'.$style.'" name="op" value="'.$op.'"'.($op==='draft'?' formnovalidate':'').'>'.h($label).'</button>';
}
function icon($name){return '<i class="fa fa-'.$name.'" aria-hidden="true"></i> ';}
function badge($state){
    $color=in_array($state,['Approved','Completed','Posted','approved'])?'green':(in_array($state,['Returned','Disapproved','rejected','disapproved'])?'red':'');
    return '<span class="badge '.$color.'">'.h($state).'</span>';
}
function line($title,$sub='',$end='',$url=''){
    $tag=$url?'a':'div';
    echo '<'.$tag.' class="line"'.($url?' href="'.h($url).'"':'').'><div><b>'.h($title).'</b><small>'.h($sub).'</small></div>'.$end.'</'.$tag.'>';
}
function showRequests($list,$queue=false){
    $n=0;
    foreach($list as $row){
        if($queue && !reviewer($row))continue;
        $d=json_decode($row['details'],true);
        line(($queue || isset($row['history'])?$row['fname'].' '.$row['lname'].' · ':'').$row['kind'],'#'.$row['id'].' · '.($d['date']?:'Undated').' · '.date('M j, g:i a',strtotime($row['updated'])),badge($row['state']),'?page=detail&id='.$row['id']);
        $n++;
    }
    if(!$n)echo '<p>'.($queue?'You’re caught up. No requests need your review.':'No requests yet.').'</p>';
}
function dayRow($date,$row){
    echo '<article id="day-'.h($date).'"><div class="row spread"><b>'.date('D, M j',strtotime($date)).'</b><small>'.h($row['label']).'</small></div><div class="punches">';
    foreach(FLOWS as $i=>$flow)echo '<div><small>'.$flow.'</small><strong>'.h($row['times'][$i]).'</strong></div>';
    echo '</div>';
    if($row['scheduled'])echo '<small>Shift · '.h(implode(' / ',$row['planned'])).'</small>';
    if(str_starts_with($row['review'],'No punches'))echo '<small>Verify import status with HR before requesting a correction.</small>';
    if($row['review'])echo badge($row['review']);
    if($row['late'] || $row['early'])echo '<small>Late '.$row['late'].' min · Undertime '.$row['early'].' min</small>';
    if($date<=date('Y-m-d'))echo '<a class="minor" href="?page=new&kind=DTR+correction&date='.$date.'">Request correction</a>';
    echo '</article>';
}
function fileInput(){echo '<label>PDF, JPG or PNG · up to 1.9 MB<input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png"></label>';}
function choices($name,$options,$selected){
    echo '<select name="'.$name.'">';
    foreach($options as $option)echo '<option '.($selected===$option?'selected':'').'>'.h($option).'</option>';
    echo '</select>';
}
function balances(){
    global $pid;
    $b=one("SELECT SUM(COALESCE(vl_earned,0)-IF(is_special_leave=0,COALESCE(vl_with_pay,0),0)) vl,SUM(COALESCE(sl_earned,0)-IF(is_special_leave=0,COALESCE(sl_with_pay,0),0)) sl FROM leave_card WHERE personnel_id=?",$pid);
    if(isset($GLOBALS['kind']) && $GLOBALS['kind']==='Leave')echo '<output id="estimate" data-vl="'.h($b['vl']).'" data-sl="'.h($b['sl']).'" aria-live="polite"></output><script defer src="ess/planner.js"></script>';
    echo '<div class="balances">';
    foreach(['vl'=>'Vacation','sl'=>'Sick'] as $k=>$v)echo '<div><small>'.$v.'</small><strong>'.($b[$k]===null?'—':(float)$b[$k]).'</strong> days</div>';
    echo '</div><small>Posted leave card · Pending requests excluded</small>';
}
$days=$issues=[];
if(!$staff && $me && in_array($page,['home','dtr','alerts'])){
    $days=attendance($page==='dtr'?$month:date('Y-m'));
    foreach($days as $date=>$day)if($day['review'])$issues[$date]=$day['review'];
}
$unread=(int)scalar("SELECT COUNT(*) FROM ess_notices WHERE recipient=? AND seen=0",$pid);
$nav=['home'=>['home','Home'],'dtr'=>['clock-o','My DTR'],'leave'=>['calendar','Leave'],'requests'=>['inbox','Requests'],'profile'=>['user-o','Profile']];
$extra=['records'=>['folder-open-o','My records'],'alerts'=>['bell-o','Updates']];
if(!$staff || $hr)$extra['inbox']=['envelope-o','HR inbox'];
if($canReview)$extra['review']=['check-square-o','For my approval'];
if($hr)$extra['accounts']=['users','Employee access'];
if($admin){$extra['routes']=['exchange','Approval routing'];$extra['audit']=['history','Audit history'];}
if($staff){
    unset($extra['records']);
    $nav=['review'=>['check-square-o','Review'],'alerts'=>['bell-o','Updates']];
    if($hr && isset($extra['accounts']))$nav['accounts']=['users','Access'];
}
function navigation($items){
    global $page;
    foreach($items as $key=>[$ico,$title])echo '<a '.($page===$key?'aria-current="page"':'').' href="?page='.$key.'">'.icon($ico).h($title).'</a>';
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?=$staff?'Request review':'Employee portal'?> · Hinoba-an HRIS</title><link rel="stylesheet" href="vendor/font-awesome/css/font-awesome.min.css"><link rel="stylesheet" href="ess/style.css?v=2">
<?php if(!$staff): ?><link rel="manifest" href="ess/portal.webmanifest"><?php endif ?><meta name="theme-color" content="#393836"><link rel="stylesheet" href="ess/calendar.css"></head>
<body><header><a href="<?=$staff?'?page=review':'?page=home'?>"><img src="img/moh seal.jpg" alt="">Hinoba-an HRIS</a>
<div class="row"><?php if($canReview): ?><a href="?page=review">Review</a><?php endif ?>
<a href="?page=alerts" aria-label="Updates, <?=$unread?> unread"><?=icon('bell-o')?><?=$unread?:''?></a>
<details><summary aria-label="More pages"><?=icon('bars')?></summary><nav><?php navigation($extra);if($staff)echo '<a href="home.php">Back to HRIS</a>';beginForm();button('logout','Sign out','quiet');?></form></nav></details></div></header>
<aside><?php navigation($nav+$extra);if($staff)echo '<a href="home.php">Back to HRIS</a>';beginForm();button('logout','Sign out','quiet');?></form></aside>
<nav class="dock"><?php navigation($nav)?></nav>
<main><?php if($flash)echo '<p role="alert">'.h($flash).'</p>';
if($page==='inbox'): inboxView(); elseif($page==='home'): ?>
<small><?=date('l, F j, Y')?></small>
<div class="spread row"><div><h1>Hello, <?=h(ucwords(strtolower($me['fname'])))?></h1><p><?=h($me['dept_office_name'])?></p></div><a class="btn" href="?page=new">+ New request</a></div>
<?php if($issues)line(count($issues).' attendance dates to check','This month',icon('angle-right'),'?page=alerts');?>
<div class="grid"><section><div class="spread row"><h2>Today’s attendance</h2><a href="?page=dtr">My DTR</a></div><?php dayRow(date('Y-m-d'),$days[date('Y-m-d')]);?></section>
<section><div class="spread row"><h2>Leave credits</h2><a href="?page=leave">Leave card</a></div><?php balances()?></section></div>
<section><div class="spread row"><h2>Recent requests</h2><a href="?page=requests">View all</a></div><?php showRequests(sql('SELECT * FROM ess_requests WHERE owner=? ORDER BY updated DESC,id DESC LIMIT 4',$pid))?></section>
<section><h2>Announcements</h2><?php $posts=sql('SELECT news_title,news_contents,dateTime FROM news ORDER BY news_id DESC LIMIT 4')->fetchAll();
foreach($posts as $post)line($post['news_title'],$post['dateTime'].' · '.strip_tags($post['news_contents']));
if(!$posts)echo '<p>No new announcements.</p>';?></section>
<?php elseif($page==='dtr'): $cut=$_GET['cut']??'Full month';?>
<h1>My attendance &amp; schedule</h1><p><?=h($me['shift_name'])?> · Estimated late and undertime use scheduled hours. Check Form 48 for the official calculation.</p>
<section><form class="row"><input type="hidden" name="page" value="dtr"><label>Month<input type="month" name="month" value="<?=$month?>"></label><label>Period<?php choices('cut',['Full month','1–15','16–end'],$cut)?></label><button>Show</button><a href="?page=form48&month=<?=$month?>&cut=<?=($cut==="1–15"?"first":($cut==="16–end"?"last":"month"))?>" target="_blank">Print Form 48</a></form></section>
<?php require __DIR__.'/calendar.php'; ?>
<section><?php foreach($days as $date=>$day){
    $first=substr($date,-2)<=15;
    if(($first && $cut==='16–end') || (!$first && $cut==='1–15'))continue;
    dayRow($date,$day);
}?></section>
<?php elseif($page==='leave'): ?>
<div class="row spread"><h1>My leave</h1><a class="btn" href="?page=new&kind=Leave">Plan or apply</a></div>
<section><?php balances()?></section><section><h2>My applications</h2>
<?php showRequests(sql("SELECT * FROM ess_requests WHERE owner=? AND kind='Leave' ORDER BY id DESC",$pid));?>
<h2>HR leave records</h2><?php foreach(sql('SELECT l.*, c.id posted FROM leave_applications l LEFT JOIN leave_card c ON c.id=l.leave_card_entry_id AND c.personnel_id=l.personnel_id WHERE l.personnel_id=? ORDER BY l.id DESC',$pid) as $l){
    $ok=$l['status']==='approved';
    line($l['leave_type'],$l['inclusive_date_from'].' – '.$l['inclusive_date_to'].' · '.$l['number_of_days'].' days'.($ok?' · Print CS Form 6':''),badge($ok && $l['posted']?'Posted':$l['status']),$ok?'?page=form6&id='.$l['id']:'');
}?></section><section><h2>Leave card</h2>
<?php foreach(sql('SELECT * FROM leave_card WHERE personnel_id=? ORDER BY id DESC',$pid) as $l)line($l['particulars'],$l['period_from'].' – '.$l['period_to'].' · Vacation +'.$l['vl_earned'].' / −'.$l['vl_with_pay'].' · Sick +'.$l['sl_earned'].' / −'.$l['sl_with_pay'].($l['is_special_leave']?' · Special leave':'').' · Unpaid '.((float)$l['vl_without_pay']+(float)$l['sl_without_pay']));?></section>
<?php elseif($page==='records'): ?>
<h1>My records</h1><a href="?page=new&kind=Document">Request a document</a>
<?php myPay(); ?>
<section><h2>Released files</h2><p>Payslips, certificates and 201 documents appear here when HR releases them.</p>
<?php foreach(sql('SELECT id,title,created FROM ess_files WHERE owner=? AND request_id IS NULL AND withdrawn=0 ORDER BY id DESC',$pid) as $f)line($f['title'],$f['created'],icon('download'),'?page=file&id='.$f['id']);?></section>
<section><h2>Travel orders</h2><?php foreach(sql('SELECT * FROM personnel_official_travel_logs WHERE personnel_id=? ORDER BY travel_log_id DESC',$pid) as $t)line($t['location'].' · '.$t['travel_code'],$t['travel_date'].' '.$t['time_out'].' – '.$t['time_in'].' · '.$t['purpose']);?></section>
<section><h2>Approved overtime</h2><?php foreach(sql("SELECT id,details,state,hours FROM ess_requests WHERE owner=? AND kind='Overtime' AND hours IS NOT NULL ORDER BY id DESC",$pid) as $ot)line(json_decode($ot['details'],true)['date'],$ot['hours'].' approved hours',badge($ot['state']),'?page=detail&id='.$ot['id']);?></section><section><h2>Overtime records</h2><?php foreach(sql('SELECT * FROM personnel_overtime_requests WHERE personnel_id=? ORDER BY ot_id DESC',$pid) as $t)line($t['ot_date'],$t['remarks'],badge($t['status']));?></section>
<section><h2>Service record</h2><?php foreach(sql('SELECT * FROM service_record WHERE personnel_id=? ORDER BY sr_id DESC',$pid) as $t)line($t['roa_designation'],$t['serv_date_from'].' – '.$t['serv_date_to'].' · '.$t['office_appointment']);?></section>
<?php elseif($page==='profile'): ?>
<h1>Profile</h1><section><?php if($me){line($me['fname'].' '.$me['lname'],$me['personnel_id_code'].' · '.$me['dept_office_name'].' · '.$me['shift_name']);echo '<a href="?page=new&kind=Profile+change">Request a profile change</a>';}?></section>
<section><?php navigation($extra);?></section>
<?php if(!$staff): ?><section><h2>Change password</h2><?php beginForm('stack')?><label>Current password<input required type="password" name="current"></label><label>New password · 12 characters minimum<input required minlength="12" type="password" name="password"></label><label>Confirm password<input required type="password" name="confirm"></label><?php button('password','Update password')?></form></section><?php endif; beginForm();button('logout','Sign out','quiet');?></form>
<?php elseif($page==='alerts'): ?>
<div class="row spread"><h1>Updates</h1><?php beginForm();button('seen','Mark all read','quiet');?></form></div><section>
<?php foreach($issues as $date=>$message)line($message,$date,icon('clock-o'),'?page=dtr#day-'.$date);
$messages=sql('SELECT * FROM ess_notices WHERE recipient=? ORDER BY id DESC LIMIT 100',$pid)->fetchAll();
foreach($messages as $n){
    $link=str_starts_with($n['message'],'HR inbox')?'?page=inbox':($staff?'':'?page=records');
    if($n['request_id'])$link=readable(requestRow($n['request_id']))?'?page=detail&id='.$n['request_id']:'';
    line($n['message'],$n['created'],$n['seen']?'':badge('New'),$link);
}
if(!$messages && !$issues)echo '<p>No updates yet.</p>';?></section>
<?php else: require __DIR__.'/forms.php'; endif ?>
<footer>Municipality of Hinoba-an · Aqura ITS</footer></main></body></html>
