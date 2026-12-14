<?php
require __DIR__.'/core.php';
$payroll=defined('PAYROLL_LOGIN');
try {
    $username=field('username');
    $password=$_POST['password']??'';
    check($username!=='' && $password!=='');
    limitAttempts('login',$username);
    $row=one("SELECT * FROM useraccount WHERE username=? AND access IN ('Admin','Administrator','Staff')",$username);
    if($row && hrisVerify($password,$row['password'])){
        if(password_needs_rehash($row['password'],PASSWORD_DEFAULT) && strlen($password)<=72)
            sql('UPDATE useraccount SET password=? WHERE user_id=? AND password=?',password_hash($password,PASSWORD_DEFAULT),$row['user_id'],$row['password']);
        session_regenerate_id(true);
        $_SESSION=['id'=>$row['user_id'],'useraccess'=>$row['access']];
        $actor='Staff #'.$row['user_id'];
        audit('Signed in',$row['personnel_id']);
        $dest='home.php';
    }else{
        check(!$payroll);
        $a=one("SELECT a.* FROM ess_accounts a JOIN personnels p USING(personnel_id) WHERE a.username=? AND a.suspended=0 AND ".ACTIVE,$username);
        check($a && $a['password_hash'] && password_verify($password,$a['password_hash']));
        session_regenerate_id(true);
        $_SESSION=['employee'=>(int)$a['personnel_id'],'version'=>(int)$a['version']];
        $actor='Employee #'.$a['personnel_id'];
        audit('Signed in',$a['personnel_id']);
        $dest='employee.php';
    }
    sql('DELETE FROM ess_attempts WHERE bucket=?',hash('sha256','login'.strtolower($username)));
    go($dest);
}catch(DomainException $e){
    echo "<script>alert('Unable to sign in. Check your credentials or try again later.');location.replace('index.php')</script>";
}
