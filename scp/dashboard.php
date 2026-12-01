<?php
/*************************************************************************
    dashboard.php
**********************************************************************/

require('staff.inc.php');
require_once(INCLUDE_DIR.'class.ticket.php');

if(!defined('OSTSCPINC') || !is_object($thisuser) || !$thisuser->isStaff() || !is_object($nav)) die('Access Denied'); 
?>
<html>
<head>
<meta http-equiv="content-type" content="text/html; charset=UTF-8">
<meta http-equiv="refresh" content="60">
<title>osTicket :: Staff Dashboard</title>
<link rel="stylesheet" href="css/main.css" media="screen">
<link rel="stylesheet" href="css/style.css" media="screen">
<style>
table, div {
    max-width: 100% !important;
	width:100% !important;
}
 td {
    background-color: #F4FAFF;
}
.highlight td {
    background-color: #FFFFDD;
}
</style>
</head>
<body style="background:#FFF; border: 0px solid #ccc;">
<div id="container" style="margin:0; padding:0; border: 0px solid #ccc;">
    <div id="header" style="margin:0 0 10px 0; padding:0; border: 0px solid #ccc; display:none;">
        <a id="logo" href="index.php" title="osTicket"><img src="images/ostlogo.jpg" width="188" height="72" alt="osTicket"></a>
    </div>
</div>
<div>
                        


<!--Tickets Emergency -->
<?php 
$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id, created FROM '.TICKET_TABLE.' WHERE priority_id = 4 AND status = "open" ORDER BY created ASC'); 
//$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id, created FROM '.TICKET_TABLE.' WHERE priority_id = 4 ORDER BY created DESC LIMIT 1'); 
$total = mysqli_num_rows($query); 
if($total){
?>
	<table width="100%" border="0" cellpadding="5" cellspacing="0" style="background-color:#C00;">
    	<tr>
        	<td colspan="4" valign="bottom" style="background-color:#C00; font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; color:#FFF;">Emergency <strong style="color:#FFF;">(<?php echo $total; ?>)</strong></td>
  	</tr>
	<?php
	$i=0;
	while(list($ticket_id, $ticketID, $subject, $client_id, $staff_id, $created)=db_fetch_row($query)){
		$interval = date_diff(date_create(date("Y-m-d H:i:s")), date_create($created));
		$duration = $interval->format('%h:%i');
		echo '<tr '.($i%2?'class="highlight"':'').'>
			<td valign="bottom" width="80px" style="background-color:#C00; vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; color:#FFF;"><a href="tickets.php?id='.$ticket_id.'" target="_blank" style="color:#FFF;">#'.$ticketID.'</a></td>
			<td valign="bottom" style="background-color:#C00; vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; color:#FFF;">'.$subject.($client_id?' - ['.getAccountName($client_id).']':'').'</td>
			<td valign="bottom" width="150px" style="background-color:#C00; vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; color:#FFF;">'.(!$staff_id?'No staff assigned':getStaffFullName($staff_id)).'</td>
			<td valign="bottom" width="150px" style="background-color:#C00; vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:0px solid #CCC; color:#FFF;">Received '.$duration.' ago</td>
			
		</tr>';
		$i++;
	}
	?>
</table><br /><br /><br />
<?php } ?>    


<!--Tickets unassigned -->
<?php 
$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id, created FROM '.TICKET_TABLE.' WHERE (client_id = "0" OR staff_id = "0") AND status = "open" ORDER BY created ASC');
//$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id, created FROM '.TICKET_TABLE.' WHERE (client_id = "0" OR staff_id = "0") ORDER BY created DESC LIMIT 1');
$total = mysqli_num_rows($query); 
if($total){
?>
	<table width="100%" border="0" cellpadding="5" cellspacing="0">
    	<tr>
        	<td colspan="4" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Unassigned Tickets <strong>(<?php echo $total; ?>)</strong></td>
  	</tr>
	<?php
	$i=0;
	while(list($ticket_id, $ticketID, $subject, $client_id, $staff_id, $created)=db_fetch_row($query)){
		$interval = date_diff(date_create(date("Y-m-d H:i:s")), date_create($created));
		$duration = $interval->format('%h:%i');
		echo '<tr '.($i%2?'class="highlight"':'').'>
			<td valign="bottom" width="80px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
			<td valign="bottom" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.$subject.($client_id?' - ['.getAccountName($client_id).']':'').'</td>
			<td valign="bottom" width="150px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.(!$staff_id?'No staff assigned':'No client assigned').'</td>
			<td valign="bottom" width="150px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:0px solid #CCC;">Received '.$duration.' ago</td>
			
		</tr>';
		$i++;
	}
	?>
</table><br /><br /><br />
<?php } ?>                        
                        


<!--Staff -->
<table cellpadding="5" cellspacing="0" width="100%">
	<tr>
    	<th style="border-top:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;" align="left">Name</th>
    	<th style="border-top:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;" colspan="7">Tracked Time (7 last days)</th>
    	<th style="border-top:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px; color:#C00;">Open</th>
    	<th style="border-top:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px; border-right:1px solid #CCC;">On It	</th>
    </tr>
<?php
$query = db_query('SELECT firstname, lastname, staff_id, vacation, target, message FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');
	$i = 0;
	while(list($firstname, $lastname, $id, $vacation, $target, $message)=db_fetch_row($query)){
?>
        <tr <?=($i%2?'class="highlight"':'')?>>
        	<td align="left" <?=strlen($message) ? ' rowspan="2"' : ''?> style="width: 100px; font-weight:bold; vertical-align:center; <?=(!$i?'border-top:1px solid #CCC;':'')?> border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;"><?=ucwords(strtolower($firstname)).' '.ucwords(strtolower(substr($lastname, 0, 1)))?>.</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-6 day")), date("Y-m-d", strtotime("-6 day")), 0, $vacation); echo $today[0]; $totalcol[6]=$totalcol[6]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-5 day")), date("Y-m-d", strtotime("-5 day")), 0, $vacation); echo $today[0]; $totalcol[5]=$totalcol[5]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-4 day")), date("Y-m-d", strtotime("-4 day")), 0, $vacation); echo $today[0]; $totalcol[4]=$totalcol[4]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-3 day")), date("Y-m-d", strtotime("-3 day")), 0, $vacation); echo $today[0]; $totalcol[3]=$totalcol[3]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-2 day")), date("Y-m-d", strtotime("-2 day")), 0, $vacation); echo $today[0]; $totalcol[2]=$totalcol[2]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d", strtotime("-1 day")), date("Y-m-d", strtotime("-1 day")), 0, $vacation); echo $today[0]; $totalcol[1]=$totalcol[1]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" style="width: 50px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           		<?php $today = getStaffDuration($id, date("Y-m-d"), date("Y-m-d"), 0, $vacation); echo $today[0]; $totalcol[0]=$totalcol[0]+$today[0]; ?>        			
         	</td>
            
			<td align="center" valign="bottom" width="" style="width: 75px; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>"><strong style="color:#C00;">
            <?php
				$query2 = db_query('SELECT ticket_id, ticketID, client_id FROM '.TICKET_TABLE.' WHERE staff_id = "'.$id.'" AND status = "open" ');
				echo db_num_rows($query2);
			?>
         	</strong></td>
            
            <td valign="bottom" width="" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>"> 
            <?php
            	$query3 = db_query('SELECT w.ticket_id, t.ticketID, t.client_id, t.subject FROM '.TIME_WORKING_TABLE.' w, '.TICKET_TABLE.' t WHERE w.staff_id="'.$id.'" AND w.ticket_id=t.ticket_id AND t.status="open"');
				if(db_num_rows($query2)) while($ligne3 = mysqli_fetch_array($query3)) echo '<a href="tickets.php?id='.$ligne3['ticket_id'].'" target="_blank">#'.$ligne3['ticketID'].' - '.getAccountName($ligne3['client_id']).'</a>: '.$ligne3['subject'].'<br />';
				else echo '-';
			?>
            </td>
       	</tr>
        <?=strlen($message) ? '<tr '.($i%2?'class="highlight"':'').'><td colspan="10" style="font-weight:bold; vertical-align:center; border-bottom:1px solid #CCC; border-left:1px solid #CCC; border-right:1px solid #CCC; padding:5px 5px; color:#000; text-align:left; background:#FFA500;">Message: '.$message.'</td></tr>' : ''?>
<?php
	$i++; $message = '';
}
?>
        <tr <?=($i%2?'class="highlight"':'')?>>
        	<td valign="bottom" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><strong style="color:#C00;">Total</strong></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[6]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[5]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[4]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[3]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[2]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[1]?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC;"><?=$totalcol[0]?></td>
            <td colspan="2" style="border-top:0px solid #CCC; border-left:1px solid #CCC; background:none;"></td>
        </tr>
        <tr <?=($i%2?'':'class="highlight"')?>>
        	<td style="border-top:0px solid #CCC; border-left:1px solid #CCC; background:none;"></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-6 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-5 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-4 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-3 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-2 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-1 day"))?></td>
            <td valign="bottom" align="center" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-left:1px solid #CCC; font-weight:bold;"><?=date("D", strtotime("-0 day"))?></td>
            <td colspan="2" style="border-top:0px solid #CCC; border-left:1px solid #CCC; background:none;"></td>
        </tr>
</table>
<br /><br /><br />              
                        
                        
                        
                        
<!--Last 6 trackings -->
<?php 
$query = db_query('SELECT w.timein, w.timeout, w.reason, w.assistance, w.description, w.trip, w.part1_name, w.part1_price, w.part1_description, w.part2_name, w.part2_price, w.part2_description, w.part3_name, w.part3_price, w.part3_description, w.staff_id, t.client_id, t.ticket_id, t.ticketID FROM '.TIME_LOG_TABLE.' w, '.TICKET_TABLE.' t WHERE w.ticket_id = t.ticket_id ORDER BY w.ticket_id DESC, w.id DESC LIMIT 6');
$total = mysqli_num_rows($query); 
if($total){
?>
	<table width="100%" border="0" cellpadding="5" cellspacing="0">
    	<tr>
        	<td colspan="5" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Last Timelogs <strong>(<?php echo $total; ?>)</strong></td>
  	</tr>
	<?php
	$i=0;
	while(list($timein, $timeout, $reason, $assistance, $description, $trip, $part1_name, $part1_price, $part1_description, $part2_name, $part2_price, $part2_description, $part3_name, $part3_price, $part3_description, $staff_id, $client_id, $ticket_id, $ticketID)=db_fetch_row($query)){
		echo '<tr '.($i%2?'class="highlight"':'').'>
			<td valign="bottom" width="120px" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.getStaffFullName($staff_id).'</td>
			<td valign="bottom" width="70px" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
			<td valign="bottom" width="100px" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.getAccountName($client_id).'</td>
			<td class="message" valign="bottom" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$description.
			($part1_name||$part2_name||$part3_name?'<br /><strong>Part(s)</strong>: ':'').
			($part1_name?$part1_name.''.($part1_price?' ('.$part1_price.' $)':''):'').
            ($part2_name?($part1_name?', '.$part2_name.($part2_price?' ('.$part2_price.' $)':''):''):'').
            ($part3_name?($part1_name||$part2_name?', '.$part3_name.($part3_price?' ('.$part3_price.' $)':''):''):'').
			'</td>
			<td valign="bottom" width="30px" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:0px solid #CCC;"><NOBR>'.duration($timein, $timeout).'</NOBR></td>
			
		</tr>';
		$i++;
	}
	?>
</table><br /><br /><br />
<?php } ?>            
                        

	</div>
</div>
</body>