<?php
define('ESS',true);
require __DIR__.'/ess/core.php';
require __DIR__.'/ess/workflow.php';
require __DIR__.'/ess/attendance.php';
require __DIR__.'/ess/inbox.php';
require __DIR__.'/ess/pay.php';
identity();
$page=$_GET['page']??'home';
// Administrative sessions can review requests without entering employee self-service.
if($staff){
    if(!$canReview || !in_array($page,['inbox','review','detail','file','alerts','accounts','routes','audit','slips'],true))go('home.php');
    if($_SERVER['REQUEST_METHOD']==='POST' && !in_array(field('op'),['advance','return','reject','seen','message','publishPay','withdrawPay','logout','issue','bulk','suspend','resume','reviewer','route','release','withdraw'],true))deny();
}
$id=(int)($_GET['id']??0);
$month=$_GET['month']??date('Y-m');
if(!validDate($month.'-01'))$month=date('Y-m');
$flash=$_SESSION['flash']??'';
unset($_SESSION['flash']);
if($_SERVER['REQUEST_METHOD']==='POST'){
    $op=field('op');
    $dest='?page=home';
    try{
        csrf();
        if($op==='logout'){
            $_SESSION=[];session_destroy();go('index.php');
        }
        $conn->beginTransaction();
        if(in_array($op,['publishPay','withdrawPay'],true)){
            releasePay((int)field('run'),$op==='publishPay');
            $dest='?page=accounts';
        }elseif($op==='message'){
            $dest=sendHrMessage();
        }elseif($op==='seen'){
            sql("UPDATE ess_notices SET seen=1 WHERE recipient=?",$pid);
            $dest='?page=alerts';
        }elseif($op==='password'){
            check(!$staff && password_verify($_POST['current']??'',scalar("SELECT password_hash FROM ess_accounts WHERE personnel_id=? FOR UPDATE",$pid)),'Check your current password.');
            sql("UPDATE ess_accounts SET password_hash=?,version=version+1 WHERE personnel_id=?",newPassword(),$pid);
            $_SESSION['version']++;
            audit('Password changed',$pid);
            $dest='?page=profile';
        }elseif(in_array($op,['issue','bulk','suspend','resume','reviewer','route','release','withdraw'])){
            manage($op,(int)field('target'));
            $dest=$op==='route'?'?page=routes':'?page=accounts';
        }else $dest=changeRequest($op,(int)field('id'));
        $conn->commit();
        if(empty($slips))go($dest,'Saved successfully.');
        $page='slips';
    }catch(Throwable $e){
        if($conn->inTransaction())$conn->rollBack();
        unset($slips);
        if(!($e instanceof DomainException))error_log('ESS action failed: '.get_class($e).' '.$e->getCode().' '.$e->getLine());
        $flash=$e instanceof DomainException?$e->getMessage():'Could not save. Check the details and file size, then retry.';
    }
}
function deny(){http_response_code(403);exit('Access unavailable.');}
if($page==='inbox' && $staff && !$hr)deny();
if($page==='file'){
    $file=one('SELECT * FROM ess_files WHERE id=? AND withdrawn=0',$id);
    if(!$file || ($file['request_id']?!readable(requestRow($file['request_id'])):($file['owner']!=$pid && !$hr)))deny();
    audit('Downloaded file #'.$id,$file['owner']);
    header('Content-Type: '.$file['mime']);
    header('Content-Disposition: attachment; filename="HR-'.$id.'.'.explode('/',$file['mime'])[1].'"');
    echo $file['content'];exit;
}
if($page==='form6' || $page==='form48'){
    if(!$me)deny();
    define('ESS_PRINT',true);
    if($page==='form6'){
        if(!scalar("SELECT id FROM leave_applications WHERE id=? AND personnel_id=? AND status='approved'",$id,$pid))deny();
        $_GET=['id'=>$id];
        require __DIR__.'/print_leave_application_csform6_page.php';
    }else{
        foreach(['RFTag_id','biometric_id'] as $field){
            $tag=trim((string)$me[$field]);
            if($tag!=='' && uniqueAttendanceTag($pid,$tag)==='')deny();
        }
        $cut=$_GET['cut']??'';
        $sf_row=one('SELECT * FROM institution_preferences LIMIT 1')?:[];
        $_GET=['RFTag_id'=>$me['RFTag_id']?:$me['biometric_id'],'dateFrom'=>$month];
        if(!$_GET['RFTag_id'])deny();
        if($cut==='first')require __DIR__.'/print_monthly_preview_csf48_1_15.php';
        elseif($cut==='last')require __DIR__.'/print_monthly_preview_csf48_16_31.php';
        else require __DIR__.'/print_monthly_preview_csf48.php';
    }
    exit;
}
if(!$me && !in_array($page,['inbox','accounts','routes','slips','review','detail','audit','profile']))$page=$hr?'review':'profile';
if(in_array($page,['accounts','routes','audit','slips']) && !$hr)deny();
if(in_array($page,['routes','audit']) && !$admin)deny();
if($page==='review' && !$canReview)deny();
if($page==='slips' && empty($slips))go('?page=accounts');
if($page==='detail' || ($page==='new' && $id)){
    $r=requestRow($id);
    if(!readable($r) || ($page==='new' && ($r['owner']!=$pid || !in_array($r['state'],['Draft','Returned']))))deny();
}
require __DIR__.'/ess/view.php';
