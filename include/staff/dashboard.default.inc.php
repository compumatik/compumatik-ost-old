<!--Tickets unassigned -->
<?php 
$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id FROM '.TICKET_TABLE.' WHERE (client_id = "0" OR staff_id = "0") AND status = "open"'); 
$total = mysqli_num_rows($query); 
if($total){
?>
	<table width="100%" border="0" cellpadding="5" cellspacing="0">
    	<tr>
        	<td colspan="3" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Unassigned Tickets <strong>(<?php echo $total; ?>)</strong></td>
  	</tr>
	<?php
	$i=0;
	while(list($ticket_id, $ticketID, $subject, $client_id, $staff_id)=db_fetch_row($query)){
		echo '<tr>
			<td valign="bottom" width="80px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
			<td valign="bottom" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$subject.'</td>
			<td valign="bottom" width="150px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:0px solid #CCC;">'.(!$staff_id?'No staff assigned':'No client assigned').'</td>
			
		</tr>';
	}
	?>
</table><br /><br /><br />
<?php } ?>
                        


<!--Tickets Emergency -->
<?php 
$query = db_query('SELECT ticket_id, ticketID, subject, client_id, staff_id FROM '.TICKET_TABLE.' WHERE priority_id = 4 AND status = "open"'); 
$total = mysqli_num_rows($query); 
if($total){
?>
	<table width="100%" border="0" cellpadding="5" cellspacing="0" style="background-color:#C00;">
    	<tr>
        	<td colspan="3" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; color:#FFF;">Emergency <strong style="color:#FFF;">(<?php echo $total; ?>)</strong></td>
  	</tr>
	<?php
	$i=0;
	while(list($ticket_id, $ticketID, $subject, $client_id, $staff_id)=db_fetch_row($query)){
		echo '<tr>
			<td valign="bottom" width="80px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; color:#FFF;"><a href="tickets.php?id='.$ticket_id.'" target="_blank" style="color:#FFF;">#'.$ticketID.'</a></td>
			<td valign="bottom" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; color:#FFF;">'.$subject.($client_id?' - ['.getAccountName($client_id).']':'').'</td>
			<td valign="bottom" width="150px" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:0px solid #CCC; color:#FFF;">'.(!$staff_id?'No staff assigned':getStaffFullName($staff_id)).'</td>
			
		</tr>';
	}
	?>
</table><br /><br /><br />
<?php } ?>                       
                        


<!--Staff -->
<table cellpadding="5" cellspacing="0" width="100%">
<?php
$query = db_query('SELECT firstname, lastname, staff_id, vacation, target, message FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');
	$i = 0;
	while(list($firstname, $lastname, $id, $vacation, $target, $message)=db_fetch_row($query)){
		//if(isStaffManager($id)) continue;
		//if($i==3) $message = 'Je suis en vacances!!!';
?>
        <tr>
        	<td <?=strlen($message) ? ' rowspan="2"' : ''?> style="width:100px; font-weight:bold; vertical-align:center; <?=(!$i?'border-top:1px solid #CCC;':'')?> border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;"><?=ucwords($firstname).' '.ucwords(substr($lastname, 0, 1))?></td>
			<td valign="bottom" width="200px" style="display:none; vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
           	<?php
				#$today = getStaffDuration($id, date("Y-m-d"), date("Y-m-d"), 0, $vacation);
				echo '<div>Tracked Time TDY : '.$today[0].' hour(s)&nbsp;&nbsp;</div>';
				#$today = getStaffDuration($id, date("Y-m-d", strtotime("-1 day")), date("Y-m-d", strtotime("-1 day")), 0, $vacation);
				echo '<div>Tracked Time YDY : '.$today[0].' hour(s)&nbsp;&nbsp;</div>';
			?>        			
         	</td>
			<td valign="bottom" width="" style="vertical-align:middle; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC; <?=(!$i?'border-top:1px solid #CCC;':'')?>">
            <?php
				$query2 = db_query('SELECT ticket_id, ticketID, client_id, subject FROM '.TICKET_TABLE.' WHERE staff_id = "'.$id.'" AND status = "open" ');
				$list = '';
				$totl = 0;
				while(list($ticket_id, $ticketID, $client_id, $subject)=db_fetch_row($query2)){
					$working = getWorking($ticket_id);
					$totl++;
					//$list .= (strlen($list)?', ':'').'<a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.' - '.getAccountName($client_id).'</a>';
					$list .= '<a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.' - '.getAccountName($client_id).' - <span style="color:#000;">'.$subject.'</span></a> '.($working?'<span style="color: rgb(255, 255, 255); font-size: 12px; line-height:14px; font-weight: 100; padding: 0px 5px; margin-left: 20px; background: rgb(0, 0, 0);">'.($working==$id?'(ON IT)':getStaffFullName($working).' is ON IT)').'</span>':'').'<br />';
				}
				echo $totl.' open ticket(s)<br />'.$list;
				//$query2 = db_query('SELECT COUNT(ticket_id) as tot2 FROM '.TICKET_TABLE.' WHERE status = "open" ');
				//list($tot2)=db_fetch_row($query2);
			?>
			<!-- <?=$tot1?> open ticket(s)<br /><?=$tot2?round(100*$tot1/$tot2,2):0?>% -->
         	</td>
       	</tr>
        <?=strlen($message) ? '<tr><td colspan="2" style="font-weight:bold; vertical-align:center; border-bottom:1px solid #CCC; border-left:1px solid #CCC; border-right:1px solid #CCC; padding:5px 5px; color:#C00; text-align:center;">Message: '.$message.'</td></tr>' : ''?>
<?php
	$i++; $message = '';
}
?>
</table>
<br /><br /><br />
                        
                        
                        
<!--Last 6 trackings -->
<?php 
$query = db_query('SELECT w.timein, w.timeout, w.reason, w.assistance, w.description, w.trip, w.part1_name, w.part1_price, w.part1_description, w.part2_name, w.part2_price, w.part2_description, w.part3_name, w.part3_price, w.part3_description, t.staff_id, t.client_id, t.ticket_id, t.ticketID FROM '.TIME_LOG_TABLE.' w, '.TICKET_TABLE.' t WHERE w.ticket_id = t.ticket_id ORDER BY w.ticket_id DESC, w.id DESC LIMIT 6');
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
		echo '<tr>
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
	}
	?>
</table><br /><br /><br />
<?php } ?>            
                        
