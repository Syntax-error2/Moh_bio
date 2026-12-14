<?php
defined('ESS') or exit;
require_once __DIR__.'/attendance.php';

function hrIssueList($day,$raw,$date,$office,$ot){
    $flags=[];
    $times=[];
    $slots=[];
    foreach($raw as $row){
        if($row['office'] && $row['office']!=$office)$flags['office']='Different office';
        if(!dtrIsValidPunchTime($row['time']))continue;
        $sec=strtotime($row['time'])-strtotime('today');
        $key=$row['source'].'/'.$row['flow'].'/'.$sec;
        if(isset($times[$key]))$flags['duplicate']='Duplicate punch';
        $times[$key]=$sec;
        $flow=$row['flow'];
        if(!$day['shift'] && isset($slots[$flow]) && $slots[$flow]!==$sec)$flags['conflict']='Conflicting times';
        $slots[$flow]=$sec;
        if(in_array($row['remarks'],['Inserted','Updated'],true))$flags['manual']='Manual edit';
    }
    if($day['present']){
        if($day['leave'])$flags['leave']='Punch during leave';
        if($day['travel'])$flags['travel']='Punch during travel';
        if($day['review'])$flags['missing']=$day['review'];
        if(!$day['shift']){
            $prev=null;
            foreach(FLOWS as $flow)if(isset($slots[$flow])){
                if($prev!==null && $slots[$flow]<$prev)$flags['order']='Out of order or overnight';
                $prev=$slots[$flow];
            }
            if($date<date('Y-m-d') && count($times)%2 && count($slots)%2)$flags['missing']='Unpaired punch';
        }
        $span=$day['worked']??($times?max($times)-min($times):0);
        if($span>($day['shift']?24:14)*3600)$flags['long']='Long shift';
        if(!$ot && !$day['shift'] && $day['early']===0 && isset($slots['PM OUT']) && $day['planned'][3]!=='—'
            && $slots['PM OUT']>strtotime($day['planned'][3])-strtotime('today')+3600)$flags['overtime']='Over one hour past shift without approved OT';
    }
    return $flags;
}

function hrSnapshot($date){
    $officeFeed=$files=$people=$byTag=$raw=$orphan=$offices=$summary=$pending=$ot=$meta=$reviewed=[];
    foreach(sql("SELECT do_id,dept_office_name FROM dept_offices ORDER BY dept_office_name") as $o)$offices[$o['do_id']]=$o['dept_office_name'];
    foreach(sql("SELECT p.personnel_id,p.personnel_id_code,p.fname,p.lname,p.do_id,p.shift_id,p.RFTag_id,p.biometric_id,p.appointment_date,p.bdYYYY,p.bdMM,p.bdDD FROM personnels p WHERE ".ACTIVE." ORDER BY p.lname,p.fname") as $p){
        $id=$p['personnel_id'];
        $people[$id]=$p;
        foreach([$p['RFTag_id'],$p['biometric_id']] as $tag)if(trim((string)$tag)!=='')$byTag[trim($tag)][$id]=true;
    }
    foreach(sql("SELECT RFTag_id,biometric_id FROM personnels p WHERE NOT ".ACTIVE) as $p){
        foreach([$p['RFTag_id'],$p['biometric_id']] as $tag)if(isset($byTag[trim((string)$tag)]))$byTag[trim($tag)][0]=true;
    }
    $tokens=dtrLogDateTokens(new DateTimeImmutable($date));
    $ph=implode(',',array_fill(0,count($tokens),'?'));
    foreach(sql("SELECT log_id,RFTag_id,logFlow,logTime,do_id,remarks FROM personnel_logs WHERE logDate IN ($ph) AND logFlow IN ('AM IN','PM IN','AM OUT','PM OUT') ORDER BY log_id",...$tokens) as $l){
        $match=$byTag[trim($l['RFTag_id'])]??[];
        if(count($match)!==1){$orphan[]='Log #'.$l['log_id'];continue;}
        $raw[array_key_first($match)][]=['source'=>'Log','id'=>$l['log_id'],'flow'=>$l['logFlow'],'time'=>$l['logTime'],'office'=>$l['do_id'],'remarks'=>$l['remarks']];
    }
    foreach(sql('SELECT bio_id,personnel_id,time_in,time_out FROM bio_dtr WHERE log_date=? ORDER BY bio_id',$date) as $l){
        if(!isset($people[$l['personnel_id']])){$orphan[]='Biometric #'.$l['bio_id'];continue;}
        foreach(['time_in','time_out'] as $key){
            $t=$l[$key];
            if(!dtrIsValidPunchTime($t))continue;
            $flow=$key==='time_in'?($t<'12:00:00'?'AM IN':'PM IN'):($t<'14:00:00' && $t>=$l['time_in']?'AM OUT':'PM OUT');
            $raw[$l['personnel_id']][]=['source'=>'Biometric','id'=>$l['bio_id'],'flow'=>$flow,'time'=>$t,'office'=>null,'remarks'=>''];
        }
    }
    foreach(sql("SELECT personnel_id FROM personnel_overtime_requests WHERE ot_date=? AND status='approved'",$date) as $row)$ot[$row['personnel_id']]=true;
    foreach(sql("SELECT owner,kind FROM ess_requests WHERE state IN ('Department review','HR validation','Pending approval','Approved','Processing')") as $row){
        $id=$row['owner'];
        $pending[$id]=1+($pending[$id]??0);
        $meta[$id]['pending']='Pending requests';
        if($row['kind']==='DTR correction')$meta[$id]['corrections']='DTR correction pending';
        if($row['kind']==='Leave')$meta[$id]['applications']='Leave awaiting action';
    }
    foreach(sql("SELECT personnel_id FROM leave_card GROUP BY personnel_id HAVING SUM(COALESCE(vl_earned,0)-IF(is_special_leave=0,COALESCE(vl_with_pay,0),0))<0 OR SUM(COALESCE(sl_earned,0)-IF(is_special_leave=0,COALESCE(sl_with_pay,0),0))<0") as $row)$meta[$row['personnel_id']]['credits']='Negative leave balance';
    foreach(sql("SELECT personnel_id FROM service_record WHERE appointDate_status='Active' AND COALESCE(STR_TO_DATE(serv_date_to,'%Y-%m-%d'),STR_TO_DATE(serv_date_to,'%m/%d/%Y')) BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)") as $row)$meta[$row['personnel_id']]['ending']='Service period ends within 30 days';
    foreach(sql("SELECT DISTINCT personnel_id FROM files") as $row)$files[$row['personnel_id']]=true;
    foreach(sql("SELECT DISTINCT d.personnel_id FROM pr_tbl_payroll_run_details d JOIN pr_tbl_payroll_runs r USING(run_id) WHERE r.run_status='draft' AND (d.net_pay<0 OR ABS(d.gross_pay-d.total_deductions-d.net_pay)>0.01)") as $row)$meta[$row['personnel_id']]['pay']='Check draft pay totals';
    foreach(sql("SELECT target,action,note,created FROM ess_events WHERE action IN ('DTR reviewed','DTR reopened') AND request_id IS NULL AND note LIKE ? ORDER BY id",$date.' %') as $e){
        $parts=explode(' ',$e['note'],3);
        $reviewed[$e['target']][$parts[1]]=$e;
    }
    foreach(sql("SELECT do_id,MAX(IF(logDate LIKE '%/%',STR_TO_DATE(logDate,'%m/%d/%Y'),STR_TO_DATE(logDate,'%Y-%m-%d'))) latest FROM personnel_logs WHERE logFlow IN ('AM IN','AM OUT','PM IN','PM OUT') GROUP BY do_id") as $o)$officeFeed[$o['do_id']]=$o['latest'];
    foreach(sql("SELECT p.do_id,MAX(b.log_date) latest FROM bio_dtr b JOIN personnels p USING(personnel_id) GROUP BY p.do_id") as $o)$officeFeed[$o['do_id']]=max($officeFeed[$o['do_id']]??'',$o['latest']);
    $rows=[];
    $latest=scalar("SELECT MAX(last_day_seen) FROM (SELECT MAX(log_date) last_day_seen FROM bio_dtr UNION ALL SELECT MAX(IF(logDate LIKE '%/%',STR_TO_DATE(logDate,'%m/%d/%Y'),STR_TO_DATE(logDate,'%Y-%m-%d'))) FROM personnel_logs WHERE logFlow IN ('AM IN','AM OUT','PM IN','PM OUT')) recent");
    foreach($people as $id=>$p){
        $dept=$p['do_id'];
        $day=personnelAttendance($p,substr($date,0,7),$date)[$date];
        $logs=$raw[$id]??[];
        $issues=hrIssueList($day,$logs,$date,$dept,isset($ot[$id]));
        if($day['review']==='No punches' && $date<date('Y-m-d') && ($officeFeed[$dept]??'')>=$date)$issues['missing']='Scheduled day without punches';
        $fingerprint=hash('sha256',serialize([$day,$logs,$issues]));
        $last=$reviewed[$id][$fingerprint]??null;
        $done=$last && $last['action']==='DTR reviewed';
        $labels=$meta[$id]??[];
        $labels['all']='Active';
        if($day['present'])$labels['present']='Present';
        if($day['late'])$labels['late']='Late';
        if($day['leave'])$labels['leave']='Approved leave';
        if($day['travel'])$labels['travel']='Travel';
        if(!$day['present'] && !$day['leave'] && !$day['travel'] && !$day['holiday'] && $day['scheduled'] && $day['label']!=='Before appointment')$labels['none']='No punch on file';
        if(!isset($files[$id]))$labels['files']='No files on record';
        if(!$p['shift_id'])$labels['shift']='No assigned shift';
        $birth=sprintf('%04d-%02d-%02d',(int)$p['bdYYYY'],(int)$p['bdMM'],(int)$p['bdDD']);
        if((int)$p['bdYYYY']>1900 && strtotime($birth.' +65 years')>=strtotime('today') && strtotime($birth.' +65 years')<=strtotime('+1 year'))$labels['age']='Turns 65 within a year';
        if(isset($labels['none']) && ($officeFeed[$dept]??'')<$date)$labels['feed']='Check office import';
        if($issues)$labels[$done?'reviewed':'issues']=$done?'Reviewed':'Needs review';
        $summary[$dept]??=['present'=>0,'issues'=>0,'pending'=>0,'leave'=>0,'travel'=>0,'none'=>0,'all'=>0];
        foreach($summary[$dept] as $k=>$v)if($k!=='latest')$summary[$dept][$k]+=$k==='pending'?($pending[$id]??0):(int)isset($labels[$k]);
        $summary[$dept]['latest']=$officeFeed[$dept]??null;
        $name=$p['lname'].', '.$p['fname'];
        $rows[$id]=compact('name','dept','day','labels','logs','issues','fingerprint','last','done');
    }
    return compact('date','rows','offices','summary','orphan','latest');
}
