<?php
defined('ESS') or exit;
function sendHrMessage(){
    global $hr,$staff,$pid,$actor;
    $target=$hr?(int)field('target'):$pid;
    check((!$staff || $hr) && $target>0 && person($target) && (!$hr || $target!==$pid));
    $note=field('message');
    check($note!=='' && strlen($note)<=2500,'Enter a message of up to 2,500 bytes.');
    if($hr)check(scalar("SELECT 1 FROM ess_events WHERE target=? AND action='Employee message'",$target));
    audit($hr?'HR reply':'Employee message',$target,null,$note);
    if($hr)notify($target,null,'HR inbox · New reply');
    else foreach(sql("SELECT DISTINCT u.personnel_id FROM useraccount u LEFT JOIN ess_accounts a USING(personnel_id) WHERE u.access IN ('Admin','Administrator') OR (u.access='Staff' AND FIND_IN_SET('hris',u.module_access) AND a.reviewer=1)") as $u)
        notify($u['personnel_id'],null,'HR inbox · New message');
    return '?page=inbox'.($hr?'&id='.$target:'');
}
function inboxView(){
    global $staff,$hr,$pid,$id;
    if($staff && !$hr)deny();
    $target=$hr?$id:$pid;
    echo '<h1>HR inbox</h1>';
    if($hr && !$target){
        echo '<section><h2>Employee conversations</h2>';
        $list=sql("SELECT p.personnel_id,p.fname,p.lname,MAX(e.created) latest FROM ess_events e JOIN personnels p ON e.target=p.personnel_id WHERE e.action IN ('Employee message','HR reply') GROUP BY p.personnel_id,p.fname,p.lname ORDER BY latest DESC")->fetchAll();
        foreach($list as $row)line($row['fname'].' '.$row['lname'],$row['latest'],icon('angle-right'),'?page=inbox&id='.$row['personnel_id']);
        if(!$list)echo '<p>No conversations yet.</p>';
        echo '</section>';return;
    }
    if($hr){
        $p=person($target);
        if(!$p || !scalar("SELECT 1 FROM ess_events WHERE target=? AND action='Employee message'",$target)){echo '<p>Conversation unavailable.</p>';return;}
        echo '<a href="?page=inbox">All conversations</a><h2>'.h($p['fname'].' '.$p['lname']).'</h2>';
    }
    echo '<section><p>Messages are visible to the employee and authorized HR reviewers. Use Requests for formal applications.</p>';
    beginForm('stack');hidden('target',$target);
    echo '<label>Message<textarea name="message" required maxlength="2500" rows="3"></textarea></label>';
    button('message','Send message');
    echo '</form>';
    foreach(sql("SELECT action,created,note FROM ess_events WHERE target=? AND action IN ('Employee message','HR reply') ORDER BY id DESC",$target) as $e)
        line(($e['action']==='HR reply'?'HR':'Employee').' · '.$e['created'],$e['note']);
    echo '</section>';
}
