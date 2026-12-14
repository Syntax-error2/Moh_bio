<?php
require_once __DIR__.'/connection.php';
require_once __DIR__.'/password.php';
ini_set('session.use_strict_mode','1');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','cookie_secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
header('Cache-Control: no-store');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
$_SESSION['nonce'] ??= bin2hex(random_bytes(32));
const ACTIVE = "(p.separation_date IS NULL OR p.separation_date='' OR p.separation_date='  /  /    ')";
const KINDS = ['Leave','DTR correction','Travel','Overtime','Document','Profile change'];
const FLOWS = ['AM IN','AM OUT','PM IN','PM OUT'];
const LEAVES = ['Vacation Leave','Vacation Leave - Within Philippines','Vacation Leave - Abroad','Sick Leave','Sick Leave - In Hospital','Sick Leave - Out Patient','Mandatory/Forced Leave','Maternity Leave','Paternity Leave','Special Privilege Leave','Solo Parent Leave','Study Leave','10-Day VAWC Leave','Rehabilitation Privilege','Special Leave Benefits for Women','Special Emergency (Calamity) Leave','Adoption Leave','Terminal Leave','Monetized Leave','Others'];
function sql($query,...$args){
    global $conn;
    $stmt=$conn->prepare($query);
    $stmt->execute($args);
    return $stmt;
}
function one($query,...$args){return sql($query,...$args)->fetch(PDO::FETCH_ASSOC);}
function scalar($query,...$args){return sql($query,...$args)->fetchColumn();}
function h($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function field($key){return trim((string)($_POST[$key]??''));}
function check($condition,$message='This action is unavailable. Refresh and try again.'){
    if(!$condition)throw new DomainException($message);
}
function go($url,$msg=''){
    if($msg)$_SESSION['flash']=$msg;
    header("Location: ".$url,true,303);
    exit;
}
function csrf(){check(hash_equals($_SESSION['nonce'],field('nonce')),'Session expired. Please try again.');}
function limitAttempts($scope,$key){
    foreach([[$key,10],['address:'.$_SERVER['REMOTE_ADDR'],100]] as [$item,$limit]){
        $hash=hash('sha256',$scope.strtolower($item));
        sql("INSERT INTO ess_attempts VALUES(?,1,NOW()) ON DUPLICATE KEY UPDATE attempts=IF(started<NOW()-INTERVAL 15 MINUTE,1,attempts+1),started=IF(attempts=1,NOW(),started)",$hash);
        check(scalar('SELECT attempts FROM ess_attempts WHERE bucket=?',$hash)<=$limit,'Too many attempts. Try again in 15 minutes.');
    }
    if(random_int(1,50)===1)sql("DELETE FROM ess_attempts WHERE started<NOW()-INTERVAL 1 DAY");
}
function audit($action,$target,$id=null,$note=''){
    global $actor;
    sql("INSERT INTO ess_events(actor,action,target,request_id,note) VALUES(?,?,?,?,?)",$actor??'Registration',$action,$target,$id,$note);
}
function notify($pid,$id,$message){
    if($pid)sql('INSERT INTO ess_notices(recipient,request_id,message) VALUES(?,?,?)',$pid,$id,$message);
}
function newPassword(){
    $pw=$_POST['password']??'';
    check(strlen($pw)>=12 && strlen($pw)<=72 && $pw===($_POST['confirm']??null),'Use 12–72 bytes and match both passwords.');
    return password_hash($pw,PASSWORD_DEFAULT);
}
function person($pid){
    return one("SELECT p.personnel_id,p.personnel_id_code,p.fname,p.lname,p.do_id,p.shift_id,p.RFTag_id,p.biometric_id,p.appointment_date,d.dept_office_name,s.shift_name
      FROM personnels p LEFT JOIN dept_offices d ON d.do_id=p.do_id LEFT JOIN shifts s ON s.shift_id=p.shift_id WHERE p.personnel_id=? AND ".ACTIVE,$pid);
}
function identity(){
    global $pid,$me,$admin,$hr,$staff,$actor,$head,$canReview;
    $staff=one("SELECT user_id,personnel_id,access,module_access FROM useraccount WHERE user_id=? AND access IN ('Admin','Administrator','Staff')",$_SESSION['id']??0);
    $admin=$staff && $staff['access']!=='Staff';
    $pid=(int)($staff['personnel_id']??$_SESSION['employee']??0);
    $me=person($pid);
    $account=one("SELECT suspended,version,reviewer FROM ess_accounts WHERE personnel_id=?",$pid);
    if(!$staff && (!$me || !$account || $account['suspended'] || (int)$account['version']!==($_SESSION['version']??0)))go('index.php');
    $actor=$staff?'Staff #'.$staff['user_id']:'Employee #'.$pid;
    $hr=$admin || ($staff && $me && in_array('hris',explode(',',$staff['module_access'])) && !empty($account['reviewer']));
    $head=$me?array_map('intval',sql('SELECT do_id FROM dept_offices WHERE officeHead_id=?',$pid)->fetchAll(PDO::FETCH_COLUMN)):[];
    $canReview=$hr || $head || ($me && scalar("SELECT 1 FROM ess_routes WHERE approver=?",$pid));
}
