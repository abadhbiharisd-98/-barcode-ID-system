<?php
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
if (isset($_SESSION['login_id'])) {
  header("Location: index.php?page=home");
  exit;
}
include('./db_connect.php');
$dbReady = false;
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_errno) {
  $tblChk = $conn->query("SHOW TABLES LIKE 'users'");
  if ($tblChk && $tblChk instanceof mysqli_result && $tblChk->num_rows > 0) {
    $dbReady = true;
  }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">

  <title>Tracking/Monitoring Management System</title>

<?php include('./header.php'); ?>

</head>
<style>
	body{
		width: 100%;
	    height: calc(100%);
	    /*background: #007bff;*/
	}
	main#main{
		width:100%;
		height: calc(100%);
		background:white;
	}
	#login-right{
		position: absolute;
		right:0;
		width:42%;
		height: calc(100%);
		background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
		display: flex;
		align-items: center;
	}
	#login-left{
		position: absolute;
		left:0;
		width:58%;
		height: calc(100%);
		background: linear-gradient(135deg, rgba(15, 23, 42, 0.72) 0%, rgba(14, 116, 144, 0.65) 100%), url('assets/img/home-banner.jpg') center center / cover no-repeat;
		display: flex;
		flex-direction: column;
		justify-content: center;
		align-items: center;
		text-align: center;
		color: #ffffff;
		padding: 2rem;
	}
	#login-right .card{
		margin: auto;
		z-index: 1;
		border-radius: 14px;
		border: none;
		box-shadow: 0 20px 45px rgba(0, 0, 0, 0.35);
	}
	.logo {
    margin: 0 auto 1rem;
    font-size: 3.5rem;
    background: rgba(14, 165, 233, 0.2);
    border: 2px solid rgba(56, 189, 248, 0.6);
    padding: 0.45em 0.6em;
    border-radius: 50%;
    color: #38bdf8;
    z-index: 10;
}
div#login-right::before {
    display: none;
}

</style>

<body>


  <main id="main" class=" bg-dark">
  		<div id="login-left">
  			<div class="logo"><span class="fa fa-qrcode"></span></div>
  			<h2 class="font-weight-bold text-white mb-2">Barcode ID Tracking System</h2>
  			<p class="mb-0" style="color:#e2e8f0;max-width:420px;">Smart Establishment Check-In, Temperature Monitoring &amp; Cloud Barcode Verification</p>
  		</div>

  		<div id="login-right">
  			<div class="card col-md-8">
  				<div class="card-body">
  					<?php if (!$dbReady): ?>
  					<div class="alert alert-warning small">
  						Database is not initialized yet. <a href="../../db_setup.php" class="alert-link">Run 1-Click DB Setup</a>.
  					</div>
  					<?php endif; ?>
  					<form id="login-form" >
  						<div class="form-group">
  							<label for="username" class="control-label">Username</label>
  							<input type="text" id="username" name="username" class="form-control">
  						</div>
  						<div class="form-group">
  							<label for="password" class="control-label">Password</label>
  							<div class="input-group">
  								<input type="password" id="password" name="password" class="form-control" autocomplete="current-password">
  								<div class="input-group-append">
  									<button class="btn btn-outline-secondary btn-sm px-3" type="button" id="toggle-password" title="Show/Hide Password">Show</button>
  								</div>
  							</div>
  						</div>
  						<center><button class="btn-sm btn-block btn-wave col-md-4 btn-primary">Login</button></center>
  					</form>
  				</div>
  			</div>
  		</div>
   

  </main>

  <a href="#" class="back-to-top"><i class="icofont-simple-up"></i></a>


</body>
<script>
	$('#toggle-password').on('click', function(){
		var $pwd = $('#password');
		var isPwd = $pwd.attr('type') === 'password';
		$pwd.attr('type', isPwd ? 'text' : 'password');
		$(this).text(isPwd ? 'Hide' : 'Show');
	});
	$('#login-form').submit(function(e){
		e.preventDefault()
		$('#login-form button').attr('disabled',true).html('Logging in...');
		if($(this).find('.alert-danger').length > 0 )
			$(this).find('.alert-danger').remove();
		$.ajax({
			url:'ajax.php?action=login',
			method:'POST',
			data:$(this).serialize(),
			error:err=>{
				console.log(err)
				$('#login-form button').removeAttr('disabled').html('Login');
			},
			success:function(resp){
				resp = String(resp).trim();
				if(resp == '1'){
					location.href ='index.php?page=home';
				}else if(resp == '2'){
					location.href ='voting.php';
				}else if(resp == '-1'){
					$('#login-form').prepend('<div class="alert alert-danger">Database is not connected or tables are missing. Please click <b>Run 1-Click DB Setup</b> above first.</div>')
					$('#login-form button').removeAttr('disabled').html('Login');
				}else{
					$('#login-form').prepend('<div class="alert alert-danger">Username or password is incorrect.</div>')
					$('#login-form button').removeAttr('disabled').html('Login');
				}
			}
		})
	})
</script>	
</html>