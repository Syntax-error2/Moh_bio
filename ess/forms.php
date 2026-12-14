<?php
defined('ESS') or exit;
if($page==='requests' || $page==='review'): ?>
<div class="spread row"><h1><?=$page==='review'?'For my approval':'My requests'?></h1>
<?php if($page==='requests'): ?><a class="btn" href="?page=new">+ New request</a><?php endif ?></div>
<section><?php if($page==='requests')showRequests(sql('SELECT * FROM ess_requests WHERE owner=? ORDER BY updated DESC,id DESC',$pid));
else showRequests(sql("SELECT r.*,p.fname,p.lname FROM ess_requests r JOIN personnels p ON r.owner=p.personnel_id WHERE state IN ('Department review','HR validation','Pending approval','Approved','Processing') ORDER BY updated"),true);?></section>
<?php if($page==='review' && $hr): ?><section><h2>Request history</h2><?php showRequests(sql("SELECT r.*,p.fname,p.lname,1 history FROM ess_requests r JOIN personnels p ON p.personnel_id=r.owner WHERE state<>'Draft' ORDER BY updated DESC LIMIT 100"));?></section><?php endif ?>
<?php elseif($page==='new'):
$kind=$r['kind']??$_GET['kind']??'';
$d=isset($r)?json_decode($r['details'],true):[];
if($_SERVER['REQUEST_METHOD']==='POST')$d=$_POST+$d;
if(!in_array($kind,KINDS)): ?>
<h1>New request</h1><section>
<?php foreach(array_combine(KINDS,['Apply for leave','Report a missing or incorrect punch','Request a travel order','Request overtime hours','Certificate, payslip or service record','Ask HR to update your information']) as $k=>$desc)line($k,$desc,icon('angle-right'),'?page=new&kind='.urlencode($k));?></section>
<?php else: ?>
<h1><?=h($kind)?> request</h1>
<section><?php beginForm('stack',$r??null);hidden('kind',$kind);
if($kind==='Leave'){balances();echo '<label>Leave type';choices('category',LEAVES,$d['category']??'');echo '</label>';}?>
<div class="grid"><label><?=in_array($kind,['Leave','Travel'])?'From':($kind==='Document'?'Date needed':'Date')?><input required name="date" type="date" value="<?=h($d['date']??$_GET['date']??date('Y-m-d'))?>"></label>
<?php if(in_array($kind,['Leave','Travel'])): ?><label>Through<input required name="until" type="date" value="<?=h($d['until']??'')?>"></label><?php endif ?></div>
<?php if($kind==='Leave'): ?><label>Working days<input required name="days" type="number" step="0.01" min="0.01" value="<?=h($d['days']??'')?>"></label><label>Commutation<?php choices('commutation',['Not requested','Requested'],$d['commutation']??'')?></label>
<?php elseif($kind==='DTR correction'): ?><label>Punch<?php choices('flow',FLOWS,$d['flow']??'')?></label><label>Correct time<input type="time" required name="time" value="<?=h($d['time']??'')?>"></label>
<?php elseif(in_array($kind,['Travel','Overtime'])): ?>
<?php if($kind==='Travel'): ?><label>Destination<input required name="location" value="<?=h($d['location']??'')?>"></label><?php else: ?><small>An earlier end time means the next day.</small><?php endif ?>
<div class="grid"><label>Start<input required type="time" name="start" value="<?=h($d['start']??'')?>"></label><label>End<input required type="time" name="end" value="<?=h($d['end']??'')?>"></label></div>
<?php endif ?>
<label><?=$kind==='Leave'?'Leave details, location or other specification':'Purpose and details'?><textarea required name="reason" rows="4"><?=h($d['reason']??'')?></textarea></label>
<?php fileInput();?><small>Optional evidence. Reviewers can read the details and attachments.</small>
<div class="row"><?php button('submit','Submit request');button('draft','Save draft','quiet')?></div></form></section>
<?php endif ?>
<?php elseif($page==='detail'):
$own=$pid==$r['owner'];$state=$r['state'];$kind=$r['kind'];?>
<small>Request #<?=$id?></small><div class="row spread"><h1><?=h($kind)?></h1><?=badge($state)?></div>
<section><h2><?=h($r['fname'].' '.$r['lname'])?> · <?=h($r['personnel_id_code'])?></h2>
<?php foreach(json_decode($r['details'],true) as $key=>$value)line(ucfirst($key),$value);
if($r['hours'])line('Approved hours',$r['hours']);
if($r['receipt']){
    $ref=(int)explode(':',$r['receipt'])[1];
    $link='';
    if($own && $kind==='Leave')$link='?page=form6&id='.$ref;
    if($own && $kind==='Document')$link='?page=records';
    if($own && $kind==='DTR correction')$link='?page=dtr&month='.substr(json_decode($r['details'],true)['date'],0,7);
    line('HR record',$r['receipt'],$link?icon('external-link'):'',$link);
}
foreach(sql('SELECT id,title,created FROM ess_files WHERE request_id=?',$id) as $f)line($f['title'],$f['created'],icon('download'),'?page=file&id='.$f['id']);
if($own && in_array($state,['Draft','Returned','Department review','HR validation','Pending approval'])){
    beginForm('row',$r);
    if(in_array($state,['Draft','Returned']))echo '<a class="btn" href="?page=new&id='.$id.'">Edit request</a>';
    button('cancel','Cancel request','danger');echo '</form>';
}?></section>
<?php if(reviewer($r)): ?>
<section><h2>Review request</h2>
<?php beginForm('stack',$r);
if($state==='Pending approval' && $kind==='Overtime')echo '<label>Approved hours<input type="number" name="hours" step="0.01" min="0.01"></label>';
if($state==='Processing'){
    $params=http_build_query(['personnel_id'=>$r['owner'],'dept'=>$r['department']]);
    $requestDate=json_decode($r['details'],true)['date'];
    $links=['Leave'=>'leave_application.php?'.$params,'Travel'=>'list_travel_order.php','Overtime'=>'list_overtime.php','DTR correction'=>'encode_daily_log.php?'.$params.'&logDate='.$requestDate,'Document'=>'?page=accounts','Profile change'=>'list_personnel_individual_details.php?'.$params];
    echo '<a target="_blank" href="'.h($links[$kind]).'">Open HR records in another tab</a><p>Post the approved change in HR records first. Check the dates and details before completing.</p>';
    if($kind!=='Profile change'){
        $lookup=['Leave'=>'SELECT id, inclusive_date_from label FROM leave_applications WHERE personnel_id=? AND status="approved"','Travel'=>'SELECT travel_log_id id, travel_date label FROM personnel_official_travel_logs WHERE personnel_id=?','Overtime'=>'SELECT ot_id id,ot_date label FROM personnel_overtime_requests WHERE personnel_id=? AND status="approved"','Document'=>'SELECT id,title label FROM ess_files WHERE owner=? AND request_id IS NULL AND withdrawn=0','DTR correction'=>'SELECT log_id id,CONCAT(logDate," ",logFlow," ",logTime) label FROM personnel_logs WHERE RFTag_id=(SELECT COALESCE(NULLIF(RFTag_id,""),biometric_id) FROM personnels WHERE personnel_id=?)'];
        echo '<label>Posted record ID<input name="ref" required inputmode="numeric" list="matches"></label><datalist id="matches">';
        foreach(sql($lookup[$kind].' ORDER BY id DESC LIMIT 100',$r['owner']) as $match)echo '<option value="'.(int)$match['id'].'">'.h($match['label']).'</option>';
        echo '</datalist>';
    }
}?>
<label>Note to employee<textarea name="note" rows="3"></textarea></label><div class="row">
<?php button('advance',['Department review'=>'Endorse','HR validation'=>'Validate','Pending approval'=>'Approve','Approved'=>'Start processing','Processing'=>'Confirm completion'][$state]);
if(!in_array($state,['Approved','Processing'])){button('return','Return for revision','quiet');button('reject','Disapprove','danger');}?></div></form></section>
<?php endif ?>
<section><h2>Progress</h2><?php foreach(sql('SELECT * FROM ess_events WHERE request_id=? ORDER BY id DESC',$id) as $e){
    line($e['action'],$e['created'].($e['action']==='Submitted'?'':' · '.$e['note']));
}?></section>
<?php else: require __DIR__.'/admin.php';endif ?>
