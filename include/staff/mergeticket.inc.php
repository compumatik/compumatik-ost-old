<?php

if(!defined('OSTSCPINC') || !@$thisuser->isStaff()) die('Access Denied');

$info=null;
$title='Merge Tickets';




?>

<br /><div class="msg"><?=$title?></div><br />

<form id="mergetickets" name="mergetickets" action="tickets.php" method="post" enctype="multipart/form-data">

	<?php if($_REQUEST['a']=='merge'){ 
		$temp = '';
    	$tickets=db_query('SELECT t.ticket_id, t.ticketID, t.email, t.subject, c.account_name FROM '.TICKET_TABLE.' t, '.CLIENT_TABLE.' c WHERE t.client_id = c.client_id ORDER BY t.ticketID ASC');
    	//$tickets=db_query('SELECT ticket_id, ticketID, email, subject FROM '.TICKET_TABLE.' ORDER BY ticket_id ASC');
		while($lignes = mysqli_fetch_array($tickets))  $temp .='<option value="'.$lignes['ticket_id'].'>">Ticket #'.$lignes['ticketID'].' - '.(strlen($lignes['subject'])>40?substr($lignes['subject'], 0, 40).'...':$lignes['subject']).' - '.strtolower($lignes['email']).' ['.strtoupper($lignes['account_name']).']</option>';
	?>

	<input type='hidden' name='a' value='merge'>

	<input type='hidden' name='root' value='confirm'>
    
	<table width="100%" border="0" cellspacing=0 cellpadding=0>
		<tr><td><br /><div style="position:relative; color:#C00; font-weight:bold; font-size:14px;">Warning: this manipulation is irreversible.</div><br /></td><tr>
		<tr><td><br /><br /><select name="first"><option value="" selected="selected">Select the first ticket</option><?=$temp?></select><br /><br /></td><tr>
		<tr><td><br /><br /><select name="ticket_id"><option value="" selected="selected">Select the second ticket</option><?=$temp?></select><br /><br /></td><tr>
		<tr><td align="center"><br /><br /><input type="submit" name="submit" value="Move PERMANENTLY all logs from the second ticket to the first ticket and DELETE PERMANENTLY the second ticket" style="padding:5px; color:#C00; font-weight:bold; " /></td><tr>
	</table>

<?php } ?>

</form>
        


