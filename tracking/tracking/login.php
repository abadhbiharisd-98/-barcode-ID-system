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
		width:40%;
		height: calc(100%);
		background:white;
		display: flex;
		align-items: center;
	}
	#login-left{
		position: absolute;
		left:0;
		width:60%;
		height: calc(100%);
		background:#59b6ec61;
		display: flex;
		align-items: center;
		
	}
	#login-right .card{
		margin: auto;
		z-index: 1
	}
	.logo {
    margin: auto;
    font-size: 8rem;
    background: white;
    padding: .5em 0.7em;
    border-radius: 50% 50%;
    color: #000000b3;
    z-index: 10;
}
div#login-right::before {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: calc(100%);
    height: calc(100%);
    background: #000000e0;
}

</style>

<body>


  <main id="main" class=" bg-dark">
  		<div id="login-left">
  			<div class="logo"><span class="fa fa-search"></span></div>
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
  							<input type="password" id="password" name="password" class="form-control">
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