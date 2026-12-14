<?php
defined('ESS') or exit;
function availableReviewer($id){
    return person($id) && (scalar("SELECT 1 FROM useraccount WHERE personnel_id=? AND access IN ('Admin','Administrator','Staff')",$id)
        || scalar('SELECT 1 FROM ess_accounts WHERE personnel_id=? AND suspended=0 AND password_hash IS NOT NULL',$id));
}
function routeFor($kind,$dept,$owner){
    $r=one("SELECT * FROM ess_routes WHERE kind=?",$kind)?:['endorse'=>1,'validate_hr'=>1,'approver'=>0];
    $head=(int)scalar('SELECT officeHead_id FROM dept_offices WHERE do_id=?',$dept);
    $steps=[];
    if($r['endorse'] && $head && $head!=$owner && availableReviewer($head))$steps[]='Department review';
    if($r['validate_hr'])$steps[]='HR validation';
    return array_merge($steps,['Pending approval','Approved','Processing','Completed']);
}
function assigned($r){
    if($r['state']==='Department review')return (int)scalar('SELECT officeHead_id FROM dept_offices WHERE do_id=?',$r['department']);
    if($r['state']==='Pending approval')return (int)scalar('SELECT approver FROM ess_routes WHERE kind=?',$r['kind']);
    return 0;
}
function reviewer($r){
    global $pid,$hr,$admin,$me;
    if($r['owner']==$pid || !in_array($r['state'],['Department review','HR validation','Pending approval','Approved','Processing']))return false;
    $who=assigned($r);
    if($who && $who!=$r['owner'] && availableReviewer($who))return $me && $who==$pid;
    return $r['state']==='Pending approval'?$admin:$hr;
}
function readable($r){
    global $pid,$hr;
    return $r && ($pid==$r['owner'] || ($hr && $r['state']!=='Draft') || reviewer($r));
}
function requestRow($id,$lock=false){
    return one('SELECT r.*,p.fname,p.lname,p.personnel_id_code FROM ess_requests r JOIN personnels p ON p.personnel_id=r.owner WHERE r.id=?'.($lock?' FOR UPDATE':''),$id);
}
function broadcast($r,$label){
    $id=$r['id'];
    $message='#'.$id.' · '.$r['kind'].' · '.$label;
    notify($r['owner'],$id,$message);
    if(in_array($r['state'],['Completed','Cancelled','Returned','Disapproved','Draft']))return;
    $who=assigned($r);
    if($who && $who!=$r['owner'] && availableReviewer($who))notify($who,$id,$message);
    else foreach(sql("SELECT DISTINCT u.personnel_id FROM useraccount u LEFT JOIN ess_accounts a USING(personnel_id) WHERE u.access IN ('Admin','Administrator') OR (u.access='Staff' AND FIND_IN_SET('hris',u.module_access) AND a.reviewer=1 AND ?<>'Pending approval')",$r['state']) as $u)
        if($u['personnel_id']!=$r['owner'])notify($u['personnel_id'],$id,$message);
}
function uploadFile($owner,$id,$title,$required=false){
    $f=$_FILES['file']??null;
    if(!$required && (!$f || $f['error']===UPLOAD_ERR_NO_FILE))return;
    check($f && !$f['error'] && is_uploaded_file($f['tmp_name']) && $f['size']<=1900000,'Select a file under 1.9 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    check(in_array($mime,['application/pdf','image/jpeg','image/png']),'Use a PDF, PNG or JPEG.');
    sql('INSERT INTO ess_files(owner,request_id,title,mime,content) VALUES(?,?,?,?,?)',$owner,$id,$title,$mime,file_get_contents($f['tmp_name']));
}
function validDate($date){
    return preg_match('/^20\d\d-\d\d-\d\d$/D',$date) && date('Y-m-d',strtotime($date))===$date;
}
function details($kind,$draft){
    $keys=['date','reason'];
    $extra=['Leave'=>['until','category','days','commutation'],'DTR correction'=>['flow','time'],'Travel'=>['until','location','start','end'],'Overtime'=>['start','end']];
    $d=[];
    foreach(array_merge($keys,$extra[$kind]??[]) as $key){
        $d[$key]=field($key);
        check(strlen($d[$key])<=2500 && ($draft || $d[$key]!==''),'Complete the request details and keep each field under 2,500 bytes.');
    }
    if($draft)return $d;
    check(validDate($d['date']),'Check the date.');
    if(isset($d['until']))check(validDate($d['until']) && $d['until']>=$d['date'],'Check the end date.');
    foreach(['time','start','end'] as $key)if(isset($d[$key]))check(preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$d[$key]),'Check the time.');
    if($kind==='DTR correction')check(in_array($d['flow'],FLOWS) && $d['date']<=date('Y-m-d'),'Select a punch on or before today.');
    if($kind==='Leave')check(in_array($d['category'],LEAVES) && in_array($d['commutation'],['Requested','Not requested']) && is_numeric($d['days']) && $d['days']>0 && ($d['category']==='Monetized Leave' || $d['days']<=1+(strtotime($d['until'])-strtotime($d['date']))/86400),'Check the leave type and number of days.');
    if($kind==='Overtime')check($d['start']!==$d['end'],'Choose different start and end times.');
    return $d;
}
function verifyReceipt($r){
    $d=json_decode($r['details'],true);
    $ref=(int)field('ref');
    $pid=$r['owner'];
    $date=$d['date'];
    $match=false;
    switch($r['kind']){
    case 'Leave':
        $match=scalar("SELECT l.id FROM leave_applications l JOIN leave_card c ON c.id=l.leave_card_entry_id AND c.personnel_id=l.personnel_id WHERE l.id=? AND l.personnel_id=? AND l.status='approved' AND l.inclusive_date_from=? AND l.inclusive_date_to=? AND l.number_of_days=? AND l.leave_type=?", $ref,$pid,$date,$d['until'],$d['days'],$d['category']);
        break;
    case 'Travel':
        $match=scalar("SELECT travel_log_id FROM personnel_official_travel_logs WHERE travel_log_id=? AND personnel_id=? AND travel_date IN (?,?,?,?) AND location=?",$ref,$pid,$date.' - '.$d['until'],date('m/d/Y',strtotime($date)).' - '.date('m/d/Y',strtotime($d['until'])),$date===$d['until']?$date:null,$date===$d['until']?date('m/d/Y',strtotime($date)):null,$d['location']);
        break;
    case 'Overtime':
        $match=scalar("SELECT ot_id FROM personnel_overtime_requests WHERE ot_id=? AND personnel_id=? AND ot_date=? AND status='approved'",$ref,$pid,$date);
        break;
    case 'DTR correction':
        $p=person($pid);
        $tag=$p ? ($p['RFTag_id']?:$p['biometric_id']) : null;
        $match=$tag && scalar("SELECT log_id FROM personnel_logs WHERE log_id=? AND RFTag_id=? AND logDate IN (?,?,?) AND logFlow=? AND logTime IN (?,?,?)",$ref,$tag,$date,date('m/d/Y',strtotime($date)),date('n/j/Y',strtotime($date)),$d['flow'],$d['time'],date('h:i A',strtotime($d['time'])),$d['time'].':00');
        break;
    case 'Document':
        $match=scalar('SELECT id FROM ess_files WHERE owner=? AND id=? AND request_id IS NULL AND withdrawn=0 AND created>=?',$pid,$ref,$r['created']);
        break;
    case 'Profile change':
        check(field('note')!=='','Record the HR update in the note.');
        return 'Profile change:'.$r['id'];
    }
    check($match,'No matching posted record. Check the employee, date, details and record ID.');
    $receipt=$r['kind'].':'.$ref;
    check(!scalar('SELECT 1 FROM ess_requests WHERE receipt=?',$receipt),'Already linked to a completed request.');
    return $receipt;
}

function changeRequest($op,$id){
    global $conn,$pid,$me;
    $r=$id?requestRow($id,true):null;
    if($id)check($r && $r['revision']==field('revision'));
    $note=field('note');
    check(strlen($note)<=2500,'Shorten your note.');
    $receipt=$hours=null;
    if(in_array($op,['draft','submit'])){
        check($me && (!$r || ($r['owner']==$pid && in_array($r['state'],['Draft','Returned']))));
        $kind=$r['kind']??field('kind');
        check(in_array($kind,KINDS));
        $d=details($kind,$op==='draft');
        $route=routeFor($kind,$me['do_id'],$pid);
        $state=$op==='draft'?'Draft':$route[0];
        if($op==='submit' && $kind==='DTR correction'){
            $day=attendance(substr($d['date'],0,7))[$d['date']];
            $d['original']=$day['times'][array_search($d['flow'],FLOWS,true)];
        }
        $data=json_encode($d,JSON_THROW_ON_ERROR);
        if(!$id){
            sql("INSERT INTO ess_requests(owner,department,kind,details,route,state) VALUES(?,?,?,?,?,?)",$pid,$me['do_id'],$kind,$data,json_encode($route),$state);
            $id=$conn->lastInsertId();
        }else sql('UPDATE ess_requests SET department=?,details=?,route=?,state=?,revision=revision+1 WHERE id=?',$me['do_id'],$data,json_encode($route),$state,$id);
        uploadFile($pid,$id,'Supporting file');
        if($op==='submit')audit('Submitted',$pid,$id,$data);
    }else{
        check($r);
        if($op==='cancel'){
            check($r['owner']==$pid && in_array($r['state'],['Draft','Returned','HR validation','Department review','Pending approval']));
            $state='Cancelled';
        }else{
            check(reviewer($r));
            $steps=json_decode($r['route'],true);
            $state=$steps[array_search($r['state'],$steps,true)+1];
            if(in_array($op,['return','reject'])){
                check(!in_array($r['state'],['Processing','Approved']) && $note!=='','Add the reason for this decision.');
                $state=$op==='return'?'Returned':'Disapproved';
            }else check($op==='advance');
            if($state==='Approved' && $r['kind']==='Overtime'){
                $hours=field('hours');
                $d=json_decode($r['details'],true);
                $duration=(strtotime($d['end'])-strtotime($d['start'])+86400)%86400;
                check(is_numeric($hours) && $hours>0 && $hours*3600<=$duration,'Enter approved hours within the requested interval.');
            }
            if($state==='Completed')$receipt=verifyReceipt($r);
        }
        sql("UPDATE ess_requests SET state=?,receipt=?,hours=COALESCE(?,hours),revision=revision+1 WHERE id=?",$state,$receipt,$hours,$id);
    }
    $r=requestRow($id);
    audit($state,$r['owner'],$id,$note);
    if($state!=='Draft')broadcast($r,$state);
    return $r['owner']==$pid?'?page=detail&id='.$id:'?page=review';
}
function manage($op,$target){
    global $admin,$hr,$pid;
    check($hr);
    if($op==='release'){
        check($target!=$pid && person($target) && field('title')!=='' && strlen(field('title'))<=120);
        uploadFile($target,null,field('title'),true);
        notify($target,null,'New file · '.field('title'));
        audit('File released',$target,null,field('title'));
        return;
    }
    if($op==='withdraw'){
        sql('UPDATE ess_files SET withdrawn=1 WHERE id=? AND request_id IS NULL AND owner=?',(int)field('file_id'),$target);
        audit('File withdrawn',$target,null,field('file_id'));
        return;
    }
    check($admin);
    if($op==='route'){
        $who=(int)field('approver');
        check(in_array(field('kind'),KINDS) && (!$who || availableReviewer($who)),'Choose an approver with active portal access.');
        sql('REPLACE INTO ess_routes(kind,endorse,validate_hr,approver) VALUES(?,?,?,?)',field('kind'),(int)isset($_POST['endorse']),(int)isset($_POST['validate_hr']),$who?:null);
        audit('Routing updated',$who,null,field('kind'));
        return;
    }
    if($op==='bulk'){
        $list=sql("SELECT p.personnel_id FROM personnels p LEFT JOIN ess_accounts a USING(personnel_id) LEFT JOIN useraccount u ON u.personnel_id=p.personnel_id WHERE u.user_id IS NULL AND a.personnel_id IS NULL AND ".ACTIVE." ORDER BY p.lname LIMIT 30 FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
        check($list,'No remaining employees to invite.');
        foreach($list as $person)manage('issue',$person);
        return;
    }
    check($target && $target!=$pid && ($p=person($target)));
    $linked=one("SELECT access FROM useraccount WHERE personnel_id=?",$target);
    if($op==='reviewer'){
        check($linked && $linked['access']==='Staff');
        sql('INSERT INTO ess_accounts(personnel_id,reviewer) VALUES(?,1) ON DUPLICATE KEY UPDATE reviewer=1-reviewer',$target);
    }else{
        check(!$linked);
        if($op==='issue'){
            $token=strtoupper(bin2hex(random_bytes(8)));
            sql("INSERT INTO ess_accounts(personnel_id,token_hash,expires) VALUES(?,?,NOW()+INTERVAL 48 HOUR)
                ON DUPLICATE KEY UPDATE token_hash=VALUES(token_hash),expires=VALUES(expires),password_hash=NULL,version=version+1,suspended=0",$target,hash('sha256',$token));
            $GLOBALS['slips'][]=[$p,$token];
        }else{
            check(in_array($op,['suspend','resume']));
            sql("UPDATE ess_accounts SET suspended=?,token_hash=NULL,expires=NULL,version=version+1 WHERE personnel_id=?",(int)($op==='suspend'),$target);
        }
    }
    audit($op,$target);
}
