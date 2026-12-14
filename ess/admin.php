<?php
defined('ESS') or exit;
if($page==='slips'): ?>
<div class="row noprint"><button onclick="window.print()">Print private slips</button><a href="?page=accounts">Done</a></div>
<p class="noprint">Give each slip only to the named employee. Codes cannot be retrieved later.</p>
<?php foreach($slips as [$p,$code]): ?><section class="slip"><b>Hinoba-an HRIS · Private activation slip</b><p><?=h($p['fname'].' '.$p['lname'].' · '.$p['personnel_id_code'])?></p><strong><?=h($code)?></strong>
<p>Choose account setup on the HRIS sign-in page. Enter your employee ID, last name and this code within 48 hours. Do not share it.</p></section><?php endforeach ?>
<?php elseif($page==='accounts'): ?>
<h1>Employee access</h1>
<p>Active personnel only. Issuing a code resets employee access immediately. Existing HRIS staff use their normal sign-in.</p>
<?php if($admin){beginForm();button('bulk','Invite next 30 unregistered employees');echo '</form>';}?>
<section><label>Find an employee<input type="search" placeholder="Name, employee ID or office" oninput="document.querySelectorAll('.person').forEach(p=>p.hidden=!p.dataset.search.includes(this.value.toLowerCase()))"></label>
<?php foreach(sql("SELECT p.personnel_id,p.fname,p.lname,p.personnel_id_code,d.dept_office_name,a.password_hash IS NOT NULL activated,a.suspended,a.reviewer,a.expires>NOW() pending,u.access FROM personnels p LEFT JOIN dept_offices d ON d.do_id=p.do_id LEFT JOIN ess_accounts a ON a.personnel_id=p.personnel_id LEFT JOIN useraccount u ON u.personnel_id=p.personnel_id WHERE ".ACTIVE." ORDER BY p.lname,p.fname") as $p):
$target=$p['personnel_id'];
$label=$p['lname'].', '.$p['fname'].' · '.$p['personnel_id_code'];
$status=$p['access']?:($p['suspended']?'Suspended':($p['activated']?'Active':($p['pending']?'Invited':'Unregistered')));?>
<details class="person" data-search="<?=h(strtolower($label.' '.$p['dept_office_name']))?>"><summary><?=h($label)?> <?=badge($status)?></summary><p><?=h($p['dept_office_name'])?></p>
<?php if($admin && $target!=$pid){
    beginForm();hidden('target',$target);
    if(!$p['access']){
        button('issue',$p['activated']?'Reset and print code':'Issue private code','confirm');
        if($p['activated'])button($p['suspended']?'resume':'suspend',$p['suspended']?'Reactivate':'Suspend','quiet confirm');
    }elseif($p['access']==='Staff')button('reviewer',$p['reviewer']?'Revoke HR review':'Grant HR review','quiet confirm');
    echo '</form>';
}
if($target!=$pid){
    beginForm('stack');hidden('target',$target);?>
<label>File title<input required name="title" placeholder="Payslip, certificate or 201 document"></label>
<?php fileInput();button('release','Release to this employee','confirm');echo '</form>';
}?>
</details><?php endforeach ?></section>
<?php if($admin)payControls(); ?>
<section><h2>Released files</h2><?php foreach(sql("SELECT f.id,f.owner,f.title,p.fname,p.lname FROM ess_files f JOIN personnels p ON p.personnel_id=f.owner WHERE request_id IS NULL AND withdrawn=0 ORDER BY f.id DESC") as $f){
    beginForm();hidden('target',$f['owner']);hidden('file_id',$f['id']);
    echo '<a href="?page=file&id='.$f['id'].'">'.h('#'.$f['id'].' · '.$f['fname'].' '.$f['lname'].' · '.$f['title']).'</a>';button('withdraw','Withdraw','quiet confirm');echo '</form>';
}?></section>
<script>document.querySelectorAll('.confirm').forEach(b=>b.onclick=()=>confirm(b.textContent+' for '+(b.closest('details')?.querySelector('summary')?.textContent || b.form.querySelector('a').textContent)+'?'))</script>
<?php elseif($page==='routes'): ?>
<h1>Approval routing</h1><p>Steps apply to new submissions. Changing the final approver also reassigns pending approvals. HR handles missing or inactive department heads. Only active accounts appear below. An administrator handles unassigned final approvals. Applicants cannot review their own requests.</p>
<?php $people=sql("SELECT DISTINCT p.personnel_id,p.fname,p.lname FROM personnels p LEFT JOIN useraccount u USING(personnel_id) LEFT JOIN ess_accounts a USING(personnel_id) WHERE (u.access IN ('Admin','Administrator','Staff') OR (a.suspended=0 AND a.password_hash IS NOT NULL)) AND ".ACTIVE." ORDER BY p.lname")->fetchAll();
foreach(KINDS as $kind):
$route=one("SELECT * FROM ess_routes WHERE kind=?",$kind)?:['endorse'=>1,'validate_hr'=>1,'approver'=>0];?>
<section><h2><?=h($kind)?></h2><?php beginForm('stack');hidden('kind',$kind);?>
<label><input type="checkbox" name="endorse" <?=$route['endorse']?'checked':''?>> Department endorsement</label>
<label><input type="checkbox" name="validate_hr" <?=$route['validate_hr']?'checked':''?>> HR validation</label>
<label>Final approval<select name="approver"><option value="0">Administrator</option>
<?php foreach($people as $p)echo '<option value="'.$p['personnel_id'].'" '.($route['approver']==$p['personnel_id']?'selected':'').'>'.h($p['lname'].', '.$p['fname']).'</option>';?></select></label>
<?php button('route','Save routing')?></form></section><?php endforeach ?>
<?php elseif($page==='audit'): ?><h1>Audit history</h1><section>
<?php foreach(sql("SELECT actor,target,created,action,request_id FROM ess_events ORDER BY id DESC LIMIT 300") as $e)line($e['action'].' · '.$e['actor'],$e['created'].' · Personnel #'.$e['target'].($e['request_id']?' · Request #'.$e['request_id']:''));?></section>
<?php else: deny();endif ?>
