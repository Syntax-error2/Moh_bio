<?php
require __DIR__.'/core.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try {
        csrf();
        limitAttempts('activate',field('code'));
        $hash=newPassword();
        $name=field('username');
        $email=field('email');
        check(preg_match('/^[a-zA-Z0-9._-]{4,48}$/D',$name),'Use 4–48 letters, numbers, dots, underscores or hyphens.');
        check(!$email || (strlen($email)<=254 && filter_var($email,FILTER_VALIDATE_EMAIL)),'Check the email address.');
        $conn->beginTransaction();
        $a=one("SELECT a.* FROM ess_accounts a JOIN personnels p USING(personnel_id)
            WHERE p.personnel_id_code=? AND p.lname=? AND a.suspended=0 AND a.expires>NOW() AND ".ACTIVE." FOR UPDATE",field('code'),field('surname'));
        check($a && hash_equals((string)$a['token_hash'],hash('sha256',strtoupper(field('token')))) && !scalar('SELECT 1 FROM useraccount WHERE personnel_id=?',$a['personnel_id']),'Check your details or request a fresh code from HR.');
        check(!scalar("SELECT 1 FROM useraccount WHERE username=?",$name) && !scalar("SELECT 1 FROM ess_accounts WHERE username=? AND personnel_id<>?",$name,$a['personnel_id']),'Choose another username.');
        sql('UPDATE ess_accounts SET username=?,password_hash=?,email=?,token_hash=NULL,expires=NULL,version=version+1,activated=NOW() WHERE personnel_id=?',$name,$hash,$email,$a['personnel_id']);
        audit('Activated',$a['personnel_id']);
        $conn->commit();
        go('sign_up_one.php?ready=1');
    }catch(Throwable $e){
        if($conn->inTransaction())$conn->rollBack();
        $error=$e instanceof DomainException?$e->getMessage():'Unable to activate. Check your username or contact HR.';
    }
}
?>
<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Activate employee access</title><link rel="stylesheet" href="ess/style.css">
<main class="activation"><section><img width="54" src="img/moh seal.jpg" alt=""><small>Hinoba-an HRIS</small>
<?php if(isset($_GET['ready'])): ?><h1>Account ready</h1><p>Use your new username and password to sign in.</p>
<?php else: ?><h1>Set up employee access</h1><p>Use the private code on your HR slip. Ask HR for a new slip to reset your account.</p>
<?php if($error): ?><p role="alert"><?=h($error)?></p><?php endif ?>
<form method="post" class="stack"><input type="hidden" name="nonce" value="<?=h($_SESSION['nonce'])?>">
<label>Employee ID<input required name="code"></label>
<label>Last name<input required name="surname" autocomplete="family-name"></label>
<label>One-time code<input required name="token" autocomplete="one-time-code"></label>
<label>Username<input name="username" required autocomplete="username"></label>
<label>Email (optional)<input name="email" type="email"></label>
<label>Password · at least 12 characters<input required type="password" name="password" minlength="12" autocomplete="new-password"></label>
<label>Confirm password<input required type="password" name="confirm" minlength="12" autocomplete="new-password"></label>
<button>Activate account</button></form><?php endif ?><p><a href="index.php">Return to sign in</a></p></section></main></html>
