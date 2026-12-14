<?php
defined('ESS') or exit;
require_once dirname(__DIR__).'/dtr_day_status.php';
function uniqueAttendanceTag($pid,$value){
    if($value==='')return '';
    $shared=scalar("SELECT 1 FROM personnels WHERE personnel_id<>? AND (RFTag_id=? OR biometric_id=?) LIMIT 1",$pid,$value,$value);
    return $shared?'':$value;
}
function attendance($month){
    global $me;
    return personnelAttendance($me,$month);
}
function personnelAttendance(array $me,$month,$onlyDate=null){
    global $conn;
    $pid=(int)$me['personnel_id'];
    $from=$month.'-01';
    $to=date('Y-m-t',strtotime($from));
    if($onlyDate)$from=$to=$onlyDate;
    $shift=dtrIsShiftingPersonnel($conn,(int)$me['do_id'],(int)$me['shift_id']);
    $tag=trim((string)$me['RFTag_id']);
    $bio=trim((string)$me['biometric_id']);
    // A tag shared by personnel records cannot identify a punch owner.
    $tag=uniqueAttendanceTag($pid,$tag);
    $bio=uniqueAttendanceTag($pid,$bio);
    $leave=$travel=$schedule=$punches=$remarks=$days=[];
    foreach(sql("SELECT * FROM time_schedules WHERE do_id=? AND shift_id=? ORDER BY schedule_id",$me['do_id'],$me['shift_id']) as $s)$schedule[ucfirst(strtolower(trim($s['day'])))]??=$s;
    if($shift){
        $normalized=dtrNormalizeShiftingRange($conn,$pid,$tag,$bio,$from,$to,(int)$me['do_id'],(int)$me['shift_id']);
        $punches=$normalized['personnel_logs'];
    }else{
        foreach(sql("SELECT * FROM bio_dtr WHERE personnel_id=? AND log_date BETWEEN ? AND ? ORDER BY time_in",$pid,$from,$to) as $b){
            $in=$b['time_in']; $out=$b['time_out']; $date=$b['log_date'];
            if(dtrIsValidPunchTime($in))$punches[$date][$in<'12:00:00'?'AM IN':'PM IN']??=['logTime'=>$in];
            if(dtrIsValidPunchTime($out))$punches[$date][$out<'14:00:00' && $out>=$in?'AM OUT':'PM OUT']=['logTime'=>$out];
        }
    }
    $tokens=[];
    for($i=(int)substr($from,-2);$i<=(int)substr($to,-2);$i++){
        $date=sprintf('%s-%02d',$month,$i);
        foreach(dtrLogDateTokens(new DateTimeImmutable($date)) as $token)$tokens[$token]=$date;
    }
    $ph=implode(',',array_fill(0,count($tokens),'?'));
    $tags=array_values(array_unique(array_filter([$tag,$bio],fn($value)=>$value!=='')));
    $tagParams=implode(',',array_fill(0,count($tags),'?'));
    if($tags)foreach(sql("SELECT logDate,logFlow,logTime,remarks,travel_leave_code,late_status FROM personnel_logs WHERE RFTag_id IN ($tagParams) AND logDate IN ($ph) ORDER BY log_id",...array_merge($tags,array_keys($tokens))) as $p){
        $date=$tokens[$p['logDate']];
        if(!$shift && in_array($p['logFlow'],FLOWS) && dtrIsValidPunchTime($p['logTime']))$punches[$date][$p['logFlow']]=$p;
        if($p['travel_leave_code'])$remarks[$date]=$p['remarks']?:'Official duty';
    }
    foreach(sql("SELECT travel_date FROM personnel_official_travel_logs WHERE personnel_id=?",$pid) as $trip){
        $range=explode(' - ',$trip['travel_date']);
        $start=strtotime($range[0]);
        $end=strtotime(end($range));
        if(!$start || !$end)continue;
        foreach(array_unique($tokens) as $date)if($date>=date('Y-m-d',$start) && $date<=date('Y-m-d',$end)){ $travel[$date]=true; $remarks[$date]??='Official travel'; }
    }
    foreach(sql("SELECT * FROM leave_applications WHERE personnel_id=? AND status='approved' AND inclusive_date_from<=? AND inclusive_date_to>=? AND leave_type<>'Monetized Leave'",$pid,$to,$from) as $l){
        $ranges=json_decode($l['inclusive_dates_json']??'',true)?:[['from'=>$l['inclusive_date_from'],'to'=>$l['inclusive_date_to']]];
        foreach($ranges as $range)foreach(array_unique($tokens) as $date)if($date>=($range['from']??'9999') && $date<=($range['to']??'')){ $leave[$date]=true; $remarks[$date]='Approved leave'; }
    }
    $appointed=strtotime((string)$me['appointment_date']);
    foreach(array_unique($tokens) as $date){
        $s=$schedule[date('l',strtotime($date))]??null;
        $holiday=dtrHolidayForDate($conn,$date);
        $label=$remarks[$date]??(dtrIsNonWorkingHoliday($holiday)?dtrHolidayLabel($holiday):'');
        $logs=$punches[$date]??[];
        $late=$early=0;
        $missing=false;
        $times=$planned=[];
        foreach(FLOWS as $i=>$flow){
            $t=$logs[$flow]['logTime']??null;
            $times[]=$t?date('g:i a',strtotime($t)):'—';
            $plan=$s[strtolower(substr($flow,0,2)).'_'.substr($flow,3)]??null;
            $planned[]=dtrIsValidPunchTime($plan)?date('g:i a',strtotime($plan)):'—';
            if(!$shift && dtrIsValidPunchTime($plan)){
                if(!$t)$missing=true;
                elseif(!$label && ($logs[$flow]['late_status']??'on')==='on'){
                    $diff=(int)((strtotime($t)-strtotime($plan))/60);
                    if($i%2)$early+=max(0,-$diff);
                    elseif($diff>15)$late+=$diff;
                }
            }
        }
        $today=date('Y-m-d');
        if($shift){
            $day=$normalized['days'][$date]??[];
            $review=dtrDailyShiftingReviewLabel($day,$date,time());
            if(!empty($day['pm_out_next_day']))$times[3].=' +1';
        }else $review=$date<$today && !$label && ($missing || (!$s && count($logs)%2))?($logs?'Missing punch':'No punches'):'';
        if(!$shift && $date===$today && $logs && $missing && !$label && dtrIsValidPunchTime($s['pm_OUT']??null) && time()>strtotime($s['pm_OUT'].' +1 hour'))$review='Missing punch';
        if($appointed && $date<date('Y-m-d',$appointed) && !$logs){$review='';$label='Before appointment';}
        if(!$label)$label=$logs?'Recorded':($s?($date===$today?'No punches yet':'Scheduled'):($shift?'No punches':'No scheduled shift'));
        $days[$date]=compact('times','label','review','late','early','planned','shift')+[
            'present'=>(bool)$logs,'leave'=>isset($leave[$date]),'travel'=>isset($travel[$date]),
            'holiday'=>dtrIsNonWorkingHoliday($holiday),'scheduled'=>(bool)$s,
            'worked'=>$day['worked_seconds']??null
        ];
    }
    return $days;
}
