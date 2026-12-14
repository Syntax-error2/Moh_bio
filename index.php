<!DOCTYPE html>
<html lang="en">

<?php
include('dbcon.php');
include('header.php');
?>
<link rel="stylesheet" href="css/auth-modern.css?v=3" />

<body class="auth-modern-body">
  <div class="auth-wrapper">
    <div class="auth-card">
      <div class="auth-card-body">
        <div class="auth-seals">
          <img src="img/moh seal.jpg" class="seal-main" alt="Municipality of Hinoba-an Seal">
          <img src="img/one-hinoba-an.png" class="seal-secondary" alt="One Hinoba-an">
        </div>

        <div class="auth-header">
          <div class="auth-eyebrow">Municipality of</div>
          <h1 class="auth-title">HINOBA-AN</h1>
          <p class="auth-subtitle">Human Resource Information System &middot; v1.0</p>
        </div>

        <form method="POST" action="login.php" class="form-validate">
          <div class="auth-field">
            <label for="login-username">Username</label>
            <div class="auth-input-box">
              <i class="fa fa-user auth-input-icon" aria-hidden="true"></i>
              <input id="login-username" type="text" name="username" placeholder="Enter your username" required data-msg="Please enter your username" autocomplete="username">
            </div>
          </div>

          <div class="auth-field">
            <label for="login-password">Password</label>
            <div class="auth-input-box">
              <i class="fa fa-lock auth-input-icon" aria-hidden="true"></i>
              <input id="login-password" type="password" name="password" placeholder="Enter your password" required data-msg="Please enter your password" autocomplete="current-password">
              <button type="button" class="auth-eye-btn" aria-label="Show password" onclick="var i=document.getElementById('login-password'),ic=this.querySelector('i');if(i.type==='password'){i.type='text';ic.className='fa fa-eye-slash';}else{i.type='password';ic.className='fa fa-eye';}">
                <i class="fa fa-eye" aria-hidden="true"></i>
              </button>
            </div>
          </div>

          <div class="auth-actions">
            <a href="biometric_dtr.php" class="auth-btn auth-btn-secondary">
              <i class="fa fa-clock-o" aria-hidden="true"></i>
              Log Keeper
            </a>
            <button id="login" type="submit" class="auth-btn auth-btn-primary">
              <i class="fa fa-sign-in" aria-hidden="true"></i>
              Login
            </button>
          </div>
        </form>

        <div class="auth-footer">
          <div class="auth-footer-row">
            <a data-toggle="modal" data-target="#fua" href="#">Forgot login data?</a>
          </div>
          <div class="auth-footer-row">
            Need to set up your account? <a href="sign_up_one.php">Click here</a>
          </div>
        </div>
      </div>
    </div>

    <div class="auth-copyright">
      Developed by <a href="https://www.facebook.com/people/Aqura-Information-Technology-Solutions/61592685632481/" class="external" target="_blank" rel="noopener">Aqura Information Technology Solutions</a>
    </div>
  </div>

  <?php include('forgotUserAccount_modal.php'); ?>
  <?php include('scripts_files.php'); ?>
</body>

</html>