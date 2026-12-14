<?php
define('ESS',true);
require __DIR__.'/ess/core.php';
require __DIR__.'/ess/workflow.php';
require __DIR__.'/ess/hr_snapshot.php';
identity();
if(!$admin){http_response_code(403);exit('Administrator access required.');}
$date=$_GET['date']??date('Y-m-d');
if(!validDate($date) || $date>date('Y-m-d')){http_response_code(400);exit('Select today or an earlier date.');}
$dept=(int)($_GET['office']??0);
$kind=(string)($_GET['show']??'issues');
$compact=isset($_GET['summary']);
$metrics=['all'=>'Active employees','present'=>'Present','late'=>'Late','leave'=>'On leave','travel'=>'Travel','none'=>'No punch on file','issues'=>'DTR issues','reviewed'=>'Reviewed'];
$attention=['feed'=>'Check office imports','pending'=>'Pending requests','corrections'=>'DTR corrections','applications'=>'Leave requests','credits'=>'Negative credits','ending'=>'Service ends in 30 days','files'=>'No files','age'=>'Turning 65 within a year','pay'=>'Draft pay discrepancies','shift'=>'No shift'];
if(!isset(($metrics+$attention)[$kind]))$kind='issues';
function hrLink($key,$office=0){
    global $date;
    return 'hr_attendance.php?'.http_build_query(['date'=>$date,'show'=>$key,'office'=>$office]);
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{
        csrf();
        $id=(int)field('person');
        $note=field('note');
        check($note!=='' && strlen($note)<=800,'Enter a review note up to 800 bytes.');
        $conn->beginTransaction();
        scalar('SELECT personnel_id FROM personnels WHERE personnel_id=? FOR UPDATE',$id);
        $record=hrSnapshot($date)['rows'][$id]??null;
        check($record && $record['issues'] && hash_equals($record['fingerprint'],field('fingerprint')) && (int)$record['done']===(int)field('done'),'Attendance or review status has changed. Check the latest punches.');
        audit($record['done']?'DTR reopened':'DTR reviewed',$id,null,$date.' '.$record['fingerprint'].' '.$note);
        $conn->commit();
        go(hrLink($kind,$dept),'Review history updated. Original punches were preserved.');
    }catch(DomainException $e){
        if($conn->inTransaction())$conn->rollBack();
        go(hrLink($kind,$dept),$e->getMessage());
    }
}
$flash=$compact?'':($_SESSION['flash']??'');
if(!$compact)unset($_SESSION['flash']);
session_write_close();
$data=hrSnapshot($date);
$rows=array_filter($data['rows'],fn($r)=>!$dept || $r['dept']==$dept);
$groups=[];
foreach($rows as $id=>$row)foreach($row['labels'] as $key=>$v)$groups[$key][$id]=$row;
$selected=$groups[$kind]??[];
if($compact)ob_start();
else{ ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Attendance review · Hinoba-an</title><link rel="stylesheet" href="ess/style.css"><link rel="stylesheet" href="ess/attendance.css"></head>
<body><header><a href="home.php">‹ Personnel overview</a><a href="log_validation_viewer.php">Log validation</a></header>
<main><h1>Attendance review</h1>
<form class="row"><label>Work date<input name="date" type="date" required max="<?=date('Y-m-d')?>" value="<?=h($date)?>"></label>
<label>Department<select name="office"><option value="0">All departments</option><?php foreach($data['offices'] as $k=>$v): ?><option value="<?=(int)$k?>" <?=$dept==$k?'selected':''?>><?=h($v)?></option><?php endforeach ?></select></label>
<input type="hidden" name="show" value="<?=h($kind)?>"><button>Apply</button></form>
<?php if($flash)echo '<p role="alert">'.h($flash).'</p>'; } ?>
<div class="hr-pulse">
<div class="pulse-head"><b><?=date('D, M j, Y',strtotime($date))?></b><span>Updated <?=date('g:i a')?> · Manila</span><a href="<?=h(hrLink('issues',$dept))?>">Review DTR</a></div>
<?php if(!$data['latest'] || $data['latest']<$date): ?><p class="pulse-warning">Latest recorded punch day · <?php if($data['latest'] && validDate($data['latest'])): ?><a href="hr_attendance.php?date=<?=h($data['latest'])?>&amp;show=present"><?=h($data['latest'])?></a><?php else: ?>None<?php endif ?>. Check the import before interpreting missing records. <a href="dtr_sync_manager.php">DTR sync</a></p><?php endif ?>
<div class="pulse-metrics"><?php foreach($metrics as $key=>$label): ?><a href="<?=h(hrLink($key,$dept))?>" <?=(!$compact && $kind===$key)?'aria-current="page"':''?>><strong><?=count($groups[$key]??[])?></strong><?=h($label)?></a><?php endforeach ?></div>
<small>Counts can overlap. No punch means a scheduled day without a record. It does not confirm absence.</small>
<div class="pulse-tasks"><b>HR follow-up today</b>
<?php foreach($attention as $key=>$label)if(!empty($groups[$key]))echo '<a href="'.h(hrLink($key,$dept)).'">'.h($label).' ('.count($groups[$key]).')</a>'; ?>
<a href="employee.php?page=review">Request queue</a>
<?php if($data['orphan']): ?><details><summary><?=count($data['orphan'])?> logs without a unique active employee</summary><?=h(implode(', ',$data['orphan']))?></details><?php endif ?>
</div></div>
<?php if($compact){
    $html=ob_get_clean();
    header('Content-Type: application/json');
    echo json_encode(['html'=>$html,'offices'=>$data['summary']]);exit;
} ?>
<section><h2><?=h(($metrics+$attention)[$kind])?> · <?=count($selected)?></h2>
<?php if(!$selected): ?><p>No matching employees for this filter.</p><?php else: ?>
<div class="row"><label>Find an employee<input type="search" id="search-name"></label>
<label>Issue type<select id="issue-filter"><option value="">All issues</option>
<?php $types=[];foreach($selected as $item)$types+=$item['issues'];
foreach($types as $code=>$label)echo '<option value="'.h($code).'">'.h(ucfirst($code)).'</option>'; ?>
</select></label></div>
<script>
document.addEventListener('input',()=>{
    const query=document.getElementById('search-name').value.toLowerCase();
    const issue=document.getElementById('issue-filter').value;
    document.querySelectorAll('[data-person]').forEach(e=>{
        e.hidden=!e.dataset.person.includes(query) || (issue && !e.dataset.issues.split(' ').includes(issue));
    });
});
</script>
<?php foreach($selected as $id=>$row): $day=$row['day']; ?>
<details class="person" data-issues="<?=h(implode(' ',array_keys($row['issues'])))?>" data-person="<?=h(strtolower($row['name']))?>">
<summary><?=h($row['name'])?> · <?=h($data['offices'][$row['dept']]??'Unassigned')?> <small><?=h(implode(' · ',$row['issues'])?:$day['label'])?></small></summary>
<div class="punches"><?php foreach(FLOWS as $n=>$flow)echo '<div><small>'.$flow.'</small><strong>'.h($day['times'][$n]).'</strong></div>'; ?></div>
<?php foreach($row['logs'] as $log)echo '<small>'.h($log['source'].' #'.$log['id'].' · '.$log['flow'].' · '.$log['time'].' · '.($data['offices'][$log['office']]??'Office unavailable')).'</small>'; ?>
<div class="row"><a href="encode_daily_log.php?dept=<?=(int)$row['dept']?>&personnel_id=<?=(int)$id?>&logDate=<?=$date?>">Review punches</a>
<a href="list_personnel_individual_details.php?dept=<?=(int)$row['dept']?>&personnel_id=<?=(int)$id?>">Personnel record</a></div>
<?php if($row['issues']): ?>
<?php if($row['last'])echo '<p>'.h($row['last']['created'].' · '.explode(' ',$row['last']['note'],3)[2]).'</p>'; ?>
<form method="post" class="stack">
<input type="hidden" name="nonce" value="<?=h($_SESSION['nonce'])?>">
<input type="hidden" name="person" value="<?=(int)$id?>">
<input type="hidden" name="fingerprint" value="<?=$row['fingerprint']?>">
<input type="hidden" name="done" value="<?=(int)$row['done']?>">
<label>Review note<input name="note" required maxlength="800"></label>
<button><?=$row['done']?'Reopen review':'Mark reviewed'?></button>
<small>Review records a decision only. Changes to the punches require a new review.</small></form>
<?php endif ?></details>
<?php endforeach;endif ?></section></main></body></html>
