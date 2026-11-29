<?php
$title=($cfg && is_object($cfg))?$cfg->getTitle():'osTicket :: Support Ticket System';
header("Content-Type: text/html; charset=UTF-8\r\n");
?>
<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.01//EN" "http://www.w3.org/TR/html4/strict.dtd">
<html>
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8">
    <title><?php echo defined('DEMO_LABEL')?DEMO_LABEL.' - ':''; ?><?=Format::htmlchars($title)?></title>
	<link rel="icon" href="./images/C-favicon.jpg" type="image/x-icon">
    <link rel="stylesheet" href="./styles/main.css" media="screen">
    <link rel="stylesheet" href="./styles/colors.css" media="screen">
</head>
<body>
<div id="container">
    <div id="header">
        <span class="demo-wrap"><a id="logo" href="index.php" title="Support Center"><img src="./images/logo2.jpg" border=0 alt="Support Center" height="60" width="200"></a><?php if(defined('DEMO_LABEL')){ ?><style>.demo-wrap{position:relative;display:inline-block}.demo-badge{position:absolute;top:6px;right:-10px;background:#dc2626;color:#fff;font:700 13px/1 Arial,sans-serif;letter-spacing:2px;padding:5px 9px;border-radius:4px;transform:rotate(8deg);box-shadow:0 2px 6px rgba(0,0,0,.35);pointer-events:none;z-index:50}</style><span class="demo-badge"><?php echo DEMO_LABEL; ?></span><?php } ?></span>
        <p><span>SUPPORT TICKET</span> SYSTEM</p>
    </div>
    <ul id="nav">
         <? if($thisclient && is_object($thisclient) && $thisclient->isValid()) { ?>
         <li><a class="log_out" href="logout.php">Log Out</a></li>
         <? if(getStaffLevel($thisclient->getEmail())) { ?>
         <li><a class="my_tickets" href="tickets.php?company=1">Company Tickets</a></li>
         <?}?>
         <li><a class="my_tickets" href="tickets.php">My Tickets</a></li>
         <?}else {?>
         <li><a class="ticket_status" href="tickets.php">Ticket Status</a></li>
         <?}?>
         <li style="display:none;"><a class="new_ticket" href="open.php">New Ticket</a></li>
         <li><a class="home" href="index.php">Home</a></li>
    </ul>
    <div id="content">
