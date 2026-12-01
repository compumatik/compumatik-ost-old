<?php defined('OSTSCPINC') or die('Invalid path'); ?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
<meta http-equiv="content-type" content="text/html; charset=utf-8" />
<title><?php echo defined('DEMO_LABEL')?DEMO_LABEL.' - ':''; ?>Compumatik:: SCP Login</title>
<link rel="icon" href="../images/C-favicon.jpg" type="image/x-icon">
<link rel="stylesheet" href="css/login.css" type="text/css" />
<meta name="robots" content="noindex" />
<meta http-equiv="cache-control" content="no-cache" />
<meta http-equiv="pragma" content="no-cache" />
<link type="text/css" rel="stylesheet" href="css/font-awesome.min.css">
<script type="text/javascript" src="js/jquery-1.7.2.min.js"></script>
<script type="text/javascript">
	$(document).ready(function() {
		$("input:not(.dp):visible:enabled:first").focus();
	});
</script>
</head>
<body id="loginBody">
<div id="loginBox">
	<div class="demo-wrap" style="display:block"><h1 id="logo"><a href="index.php">osTicket Staff Control Panel</a></h1><?php if(defined('DEMO_LABEL')){ ?><style>.demo-wrap{position:relative;display:inline-block}.demo-badge{position:absolute;top:6px;right:-10px;background:#dc2626;color:#fff;font:700 13px/1 Arial,sans-serif;letter-spacing:2px;padding:5px 9px;border-radius:4px;transform:rotate(8deg);box-shadow:0 2px 6px rgba(0,0,0,.35);pointer-events:none;z-index:50}</style><span class="demo-badge"><?php echo DEMO_LABEL; ?></span><?php } ?></div>
	<h3><?php echo Format::htmlchars($msg); ?></h3>
	
	<?php if(!empty($_SESSION['_staff']['auth']['mfa_pending'])) { ?>
	<div class="mfa-form">
		<form action="login.php" method="post">
			<input type="hidden" name="do" value="mfa">
			<fieldset>
				<input type="text" name="mfa_code" id="mfa_code" value="" placeholder="Enter verification code" autocomplete="off" autofocus>
				<?php if($errors['mfa']) { ?>
					<font class="error">&nbsp;<?php echo $errors['mfa']; ?></font>
				<?php } ?>
			</fieldset>
			<input class="submit" type="submit" name="submit" value="Verify">
		</form>
		<div style="margin-top: 10px; text-align: center;">
			<form action="login.php" method="post">
				<input type="hidden" name="do" value="resend_mfa">
				<input type="submit" value="Renvoyer le code" style="padding: 5px 10px; cursor: pointer;">
			</form>
		</div>
	</div>
	<?php } else { ?>
	<div class="login-form">
		<form action="login.php" method="post">
			<input type="hidden" name="do" value="scplogin">
			<fieldset>
				<input type="text" name="username" id="name" value="" placeholder="username" autocomplete="off" autofocus>
				<input type="password" name="passwd" id="pass" placeholder="password" autocomplete="off">
				<?php if(!empty($errors['err'])) { ?>
					<font class="error">&nbsp;<?php echo $errors['err']; ?></font>
				<?php } ?>
			</fieldset>
			<input class="submit" type="submit" name="submit" value="Log In">
		</form>
	</div>
	<?php } ?>
</div>
<div id="copyRights">Copyright &copy; <a href='http://www.osticket.com' target="_blank">osTicket.com</a></div>
<script type="text/javascript">
	document.getElementById("name").focus();
</script>
</body>
</html>
