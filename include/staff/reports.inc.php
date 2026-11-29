<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

$info=null;

if($_REQUEST['a']=='internal'){ 
    $title='Ticket Internal Report';
}elseif($_REQUEST['a']=='external'){ 
    $title='Ticket External Report';
}elseif($_REQUEST['a']=='client'){ 
    $title='Clients Report';
}elseif($_REQUEST['a']=='staff'){ 
    $title='Staff Members Report';
}elseif($_REQUEST['a']=='miscellaneous'){ 
    $title='Miscellaneous';
}elseif($_REQUEST['a']=='services'){ 
    $title='Service Plans Report';
}else {
    $title='Works';
	$title='Ticket External Report';
}



?>

<br /><div class="msg"><?=$title?></div><br />
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=reports&a=<?=$_REQUEST['a']?>&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
<script language="JavaScript" type="text/JavaScript" src="../js/smartprint.js"></script>
<script type="text/javascript" src="../js/datetimepicker_css.js"></script>

<?php if($_REQUEST['a']=='services'){  ?>
				
        		<div align="right"><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></div>
     			<table id="print" width="100%" border="0" cellspacing=0 cellpadding=7 class="tform2"><?php
				$contracts = array();
				$sps = db_query('SELECT * FROM '.SERVICE_PLANS_TABLE.' order by contract_name ASC');
				while($temp = mysqli_fetch_array($sps)) if($temp['contract_id']) $contracts[$temp['contract_id']] = ucwords($temp['contract_name']);
				//print_r($contracts);
                $clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status <> "0" AND status <> "2" AND status <> "3" ORDER BY account_name ASC ');
				while($ligne = mysqli_fetch_array($clients)){
					$contract = explode(',', $ligne['contract_id']);
				?>
                      <tr>
                        <td width="40%"><strong><?=strtoupper($ligne['account_name'])?></strong></td>
                        <td align="left">
							<?php foreach($contract as $value) if($value) echo $contracts[$value].'<br />'; //print_r($contract); ?>
                        </td>
                     </tr>
                <?
                }
				?></table>

    
<?php }elseif($_REQUEST['a']=='client'){  ?>
	<form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="reports" /><input type="hidden" name="a" value="client" /><table width="100%" cellpadding="5" cellspacing="0" border="0">
		<tr><td colspan="3">
        	<select name="client_id">
            	<option value="">Select A Client</option>
				<?php
                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' WHERE status<>"0" ORDER BY account_name ASC'); 
				while($ligne = mysqli_fetch_array($clients)){
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
            </select>
         </td></tr>
         <tr><td width="33%">
            From  <input id="from" name="from" value="<?=($_REQUEST['from'] ? $_REQUEST['from'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('from')); return false;"><img src='images/cal.png'border=0 alt=""></a>
            
            </td><td width="33%">
            To (Included)&nbsp;&nbsp;&nbsp;<input id="to" name="to" value="<?=($_REQUEST['to'] ? $_REQUEST['to'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('to')); return false;"><img src='images/cal.png'border=0 alt=""></a>
            
			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>
    </table></form>
     <?php 
	if($_REQUEST['client_id']){ 
		$from = $to = $old_ticket_id = $big_total_duration = "";
		$big_total_trip = 0;
		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_comments = $parts = array();
		$reason[0] = $assistance[0] = 'ok';
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];
			$reason[$ligne['reason_id']] = $ligne['reason_name'];
		}
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];
			$assistance[$ligne['reason_id']] = $ligne['reason_name'];
		}
		
		if($_REQUEST['from']){
			$pieces = explode('/', $_REQUEST['from']);
			$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$from = " AND timelog.timein>='".$_from." 00:00:00'";
		}
		if($_REQUEST['to']){
			$pieces = explode('/', $_REQUEST['to']);
			$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$to = " AND timelog.timein<='".$_to." 23:59:59'";
		}
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.flatcomment, ticket.client_id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND ticket.client_id='".db_real_escape($_REQUEST['client_id'])."' ".$from.$to." ORDER BY ticket.ticket_id ASC, timelog.id ASC");
		$rows = mysqli_num_rows($res);
		
	?> 
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>
    <?php 
		$report_title = 'Report For '.getAccountName($_REQUEST['client_id']).' - '.($_REQUEST['from'] ? ' From '.$_from : '').($_REQUEST['to'] ? ' To '.$_to : ''); 
		require(STAFFINC_DIR.'reports.display.full.php');
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>
    <?
	}
	?>

    
<?php }elseif($_REQUEST['a']=='staff'){  ?>
	<form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="reports" /><input type="hidden" name="a" value="staff" /><table width="100%" cellpadding="5" cellspacing="0" border="0">
		<tr><td colspan="3">
        	<select name="staff_id"><option value="">Select A Technician</option><?php $query = db_query('SELECT firstname, lastname, staff_id, isactive FROM '.STAFF_TABLE.' ORDER BY isactive DESC, firstname ASC, lastname ASC'); while(list($firstname, $lastname, $id, $isactive)=db_fetch_row($query)) echo '<option value="'.$id.'" '.($id==$_REQUEST['staff_id']?'selected':'').' '.(!$isactive?'style="background:#C00; color:#FFF;"':'').'>'.ucwords($firstname).' '.ucwords($lastname).'</option>'; //echo getStaffList($_REQUEST['staff_id']); ?></select>
         </td></tr>
         <tr><td width="33%">
            From  <input id="from" name="from" value="<?=($_REQUEST['from'] ? $_REQUEST['from'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('from')); return false;"><img src='images/cal.png'border=0 alt=""></a>
            </td><td width="33%">
            To (Included)&nbsp;&nbsp;&nbsp;<input id="to" name="to" value="<?=($_REQUEST['to'] ? $_REQUEST['to'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('to')); return false;"><img src='images/cal.png'border=0 alt=""></a>
			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>
    </table></form>
     <?php
	if($_REQUEST['staff_id']){ 
		$from = $to = $old_ticket_id = $big_total_duration = $big_total_duration_1 = $big_total_duration_2 = "";
		$big_total_trip = 0;
		$matrix = $reason = $assistance = $trips = $flatrates = $parts = array();
		$reason[0] = $assistance[0] = 'ok';
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason"');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];
			$reason[$ligne['reason_id']] = $ligne['reason_name'];
		}
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance"');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];
			$assistance[$ligne['reason_id']] = $ligne['reason_name'];
		}
		
		if($_REQUEST['from']){
			$pieces = explode('/', $_REQUEST['from']);
			$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$from = " AND timelog.timein>='".$_from." 00:00:00'";
		}
		if($_REQUEST['to']){
			$pieces = explode('/', $_REQUEST['to']);
			$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$to = " AND timelog.timein<='".$_to." 23:59:59'";
		}
		#if($_REQUEST['from']) $from = " AND timelog.timein>='".db_real_escape($_REQUEST['from'])." 00:00:00'";
		#if($_REQUEST['to']) $to = " AND timelog.timein<='".db_real_escape($_REQUEST['to'])." 23:59:59'";
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.client_id, timelog.timein, timelog.timeout, timelog.timelogged, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND timelog.staff_id='".db_real_escape($_REQUEST['staff_id'])."' ".$from.$to." ORDER BY ticket.ticket_id ASC, timelog.id ASC");
		$rows = mysqli_num_rows($res);
		$dashboard = array();
	?> 
    
    <?php ob_start(); ?>
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;">Report For <?=getStaffFullName($_REQUEST['staff_id'])?> <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
    	<? 
		while($ligne = mysqli_fetch_array($res)){
			array_push($dashboard, $ligne);
			$i++;
			$ticket = new Ticket($ligne["ticket_id"]);
			if($old_ticket_id != $ligne["ticket_id"] && $ticket){
				if($old_ticket_id) echo '<tr><td colspan="4" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr></table></td></tr><tr><td colspan="2"></td></tr>';
				$old_ticket_id = $ligne["ticket_id"];
				$total_duration="";
		?> 
    	<tr>
     	<td width=50% valign="top">
			<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
				<tr><th class="msg">Ticket #</th><td class="msg"><?=$ticket->getExtId()?></td></tr>
				<tr><th>Create Date:</th><td><?=Format::db_datetime($ticket->getCreateDate())?></td></tr>
            	<tr><th>Source:</th><td><?=$ticket->getSource()?></td></tr>
				<tr><th>Status:</th><td><?=$ticket->getStatus()?></td></tr>
            	<tr><th>Subject:</th><td><?=Format::htmlchars($ticket->getSubject())?></td>
            	</tr>
			</table>
     	</td>
     	<td width=50% valign="top">
        	<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
            	<tr><th>Account:</th><td><strong><?php  echo $ticket->getAccountName(); ?></strong></td></tr>
            	<tr><th>Tel / Distance:</th><td><?php echo getAccountTel($ticket->getAccountId())?getAccountTel($ticket->getAccountId()):'-'; ?> / <?php  echo getAccountDistance($ticket->getAccountId()); ?></td></tr>
            	<tr>
                	<th>Name / Email:</th>
                	<td><?=Format::htmlchars($ticket->getName())?><?php echo $ticket->getName()!=$ticket->getEmail() ? ' / '.$ticket->getEmail() : '';
                    if(($related=$ticket->getRelatedTicketsCount())) {
                        echo sprintf('&nbsp;&nbsp;<a href="tickets.php?a=search&query=%s" title="Related Tickets">(<b>%d</b>)</a>',
                                    urlencode($ticket->getEmail()),$related);
                    }
                    ?>
					</td>
            	</tr>
            	<tr><th>Phone:</th><td><?=Format::phone($ticket->getPhoneNumber())?></td></tr>
            	<tr><th>Authorized By:</th><td><? $c = getContact(0, $ticket->getOnBehalfOf()); echo $c[0].' '.$c[1].($c[0] || $c[1] ? ', ': '').$c[2]?><?=$c[3]?', '.$c[3]:''?></td></tr>
        	</table>
     	</td>
    	</tr>
        <tr><td colspan=2 class="msg">
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><tr><th colspan=6><a class="Icon note" href="#" onClick="return false;">Time Entries</a></th></tr><tr><th width="220px">Technician</th><th colspan="3">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="60px" style="text-align:right;">Duration</th></tr>
    	<? }
			$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);
			$day = strtolower(date('l', strtotime($ligne['timein'])));
			$hour = date('H', strtotime($ligne['timein']));
			$minute = date('i', strtotime($ligne['timein']));
			/*if($day!='sunday' && $day!='saturday'){
				if($hour>7 || ($hour==7 && $minute>=30)){
					if($hour<18 || ($hour==18 && $minute<=0)) $big_total_duration_1 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_1);
					else $big_total_duration_2 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_2);
				}else $big_total_duration_2 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_2);
			}else $big_total_duration_2 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_2);*/
			
			if($ligne['assistance']==16) $big_total_duration_2 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_2);
			else $big_total_duration_1 = duration($ligne['timein'], $ligne['timeout'], $big_total_duration_1);
			
			//$big_total_duration_3 .= '<br />'.$hour.$minute.date('l', strtotime($ligne['timein'])).'/'.$ligne['timein'].'/'.duration($ligne['timein'], $ligne['timeout']);
		
			$ligne['trip'] ? $big_total_trip++ : '';
			$ligne['part1_name'] ? array_push($parts, $ligne['part1_name']) : '';
			$ligne['part2_name'] ? array_push($parts, $ligne['part2_name']) : '';
			$ligne['part3_name'] ? array_push($parts, $ligne['part3_name']) : '';
			$ligne['part4_name'] ? array_push($parts, $ligne['part4_name']) : '';
			$ligne['part5_name'] ? array_push($parts, $ligne['part5_name']) : '';
			$ligne['part6_name'] ? array_push($parts, $ligne['part6_name']) : '';
			$ligne['trip'] ? $trips[$ligne['trip']]++ : '';
			$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
			if($ligne['flatrate']) $flatrates[$ligne["ticketID"]] = $total_duration;
			elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
			else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> Incorrect Matrix<br />";
			
			
			if($ligne['flatrate']){
				$flatrates[$ligne["ticketID"]] = $total_duration;
				$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15) $flatrates_trip[$ligne["ticketID"]] = $ligne['trip'];
			}elseif($ligne['reason'] && $ligne['assistance']){
				 $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15){
					$big_total_trip++;
					$trips[$ligne['trip']]++;
				}
			}else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";
			
			$duration = duration($ligne['timein'], $ligne['timeout']);
			$pieces = explode('h', $duration);
			$h = $pieces[0];
			$pieces = explode('min', trim($pieces[1]));
			$min = $pieces[0];
			list($dat, $tim) = explode(' ', $ligne['timein']);
								 
		?>
        	<tr>
            	<td valign="top">
                	<div><nobr><strong><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></strong></nobr></div>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                    <u>Trip</u>: <?=$ligne['trip']?getReasonName($ligne['trip']):'-'?>
                </td>
            	<td colspan="3" valign="top"><div style="text-overflow: ellipsis; word-wrap:break-word; width:530px;">
					<? //=str_replace("\n", "<br />",$ligne['description'])?><? //=highlight_string($ligne['description'], true)?><?=$ligne['description']?><br />
					<div style="color:#C00;"><?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']?'<br /><strong style="color:#C00;">Parts</strong>: ':''?>
					<?=$ligne['part1_name']?$ligne['part1_name'].'<br />':''?>
					<?=$ligne['part2_name']?$ligne['part2_name'].'<br />':''?>
					<?=$ligne['part3_name']?$ligne['part3_name'].'<br />':''?>
					<?=$ligne['part4_name']?$ligne['part4_name'].'<br />':''?>
					<?=$ligne['part5_name']?$ligne['part5_name'].'<br />':''?>
					<?=$ligne['part6_name']?$ligne['part6_name'].'<br />':''?>
                    <?//=$ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name']:''):''?>
                    <?//=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name']:''):''?></div>
                </div></td>
            	<td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>
            	<td style="text-align:right;"><nobr><?=$duration?></nobr></td>
        	</tr>
            <?
        	if($i==$rows) echo '<tr><td colspan="4" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr></table></td></tr>';  
            ?> 
    <? }
	?>
    <?php $content = ob_get_clean(); ?>
    
    
    <table class="dashboard" width="100%" cellpadding="4" cellspacing="0">
    	<tr>
        	<th align="center">Customer</th>
        	<th align="center">Ticket</th>
        	<th align="center" style="display:none;">Date</th>
        	<th align="center">Hours</th>
        	<?php for($i=8; $i<=16; $i++) echo '<th align="center" colspan="4">'.$i.':00-'.$i.':59</th>'; ?>
     	</tr>
    	<?php
		$total = '';
		$thisuserId = $_REQUEST['staff_id'];
		$res2 = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.client_id, timelog.timein, timelog.timeout, timelog.timelogged, timelog.staff_id, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND timelog.staff_id='".db_real_escape($_REQUEST['staff_id'])."' ".$from.$to." ORDER BY timelog.timein ASC");
		$dashboard = array();
		while($ligne2 = mysqli_fetch_array($res2)) array_push($dashboard, $ligne2);
		$_date_temp = '';
		foreach($dashboard as $key=>$ligne) {
			if($ligne['timein']==$ligne['timeout'] || $ligne['timein']=='0000-00-00 00:00:00' || $ligne['timeout']=='0000-00-00 00:00:00') continue;
			$step = 0;
			$steps = $ligne['timelogged']/(60*15);
			//$timein = str_replace(array($today, ' '), '', $ligne['timein']);
			$_timein = explode(' ', $ligne['timein']);
			$_date = $_timein[0];
			$timein = $_timein[1];
			$pieces = explode(':', $timein);
			if($pieces[1]>=0 && $pieces[1]<15) { $hour = $pieces[0]; $minute = '00'; }
			elseif($pieces[1]>=15 && $pieces[1]<30) { $hour = $pieces[0]; $minute = '15'; }
			elseif($pieces[1]>=30 && $pieces[1]<45) { $hour = $pieces[0]; $minute = '30'; }
			elseif($pieces[1]>=45 && $pieces[1]<60) { $hour = $pieces[0]; $minute = '45'; }
			
			if($_date_temp && $_date_temp!=$_date) {
				echo '<tr>
        		<td style="border-left:0;"></td>
        		<td align="center" style="background:#5F9EA0; color:#FFF; font-weight:bold;"><nobr>'.$_date_temp.'</nobr></td>
        		<td style="border-left:0; border-right:0; display:none;"></td>
        		<td align="center">'.str_replace(array('h', 'min', ' '), array('.', '', ''), $total?$total:0).'</td>
				<td style="border-left:0; border-right:0;" colspan="36"></td>
        	</tr>';
				$total = '';
			}
			$_date_temp = $_date;
			
			$total = duration($ligne['timein'], $ligne['timeout'], $total);
			$duration = str_replace(array('h', 'min', ' '), array('.', '', ''), duration($ligne['timein'], $ligne['timeout']));
			echo '<tr>
            	<td align="left">'.getAccountName($ligne['client_id']).'</td>
        		<td align="center">'.$ligne['ticketID'].'</td>
        		<td align="center" style="display:none;">'.$_date.'</td>
        		<td align="center">'.str_replace(array('min', ' '), '', $duration).'</td>';
				for($i=8; $i<=16; $i++) { 
					for($j=0; $j<=45; $j=$j+15) {
						if($i==$hour && $j==$minute) $step = $steps;
						echo '<td align="center" class="soft2" style="width:8px;'.($step?'background:#92d050;':'').'"></td>';
						if($step) $step--;
					}
				}
            echo '</tr>';
		}
		echo '<tr>
        	<td style="border-left:0; border-bottom:0;"></td>
        	<td style="background:#5F9EA0; color:#FFF;">'.$_date.'</td>
        	<td style="border-left:0; border-bottom:0; display:none;"></td>
        	<td align="center">'.str_replace(array('h', 'min', ' '), array('.', '', ''), $total?$total:0).'</td>';
         echo '</tr>';
		?>
	</table>
    <?php /*?>
    <?php */?>
    
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['staff_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">
    	<tr><td colspan="2">
        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">
            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;">Report For "<?=getStaffFullName($_REQUEST['staff_id'])?>"<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></th></tr>
            	<tr><th valign="top" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?></strong></th><th style="border:1px solid #CCC;">Mondy to Friday 7h30 to 18h00:  <strong><?=$big_total_duration_1?$big_total_duration_1:'-'?></strong><br />After Hours: <strong><?=$big_total_duration_2?$big_total_duration_2:'-'?></strong><?=$big_total_duration_3?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Total Trip(s): <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;</div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>
            </table>
    	<tr><td colspan="2">&nbsp;</td></tr> 
    	<?=$content?> 
        <? 
		 /*echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
		 $j = 0;
		 foreach($reason as $c1=>$v1){
			 echo '<tr>';
			 $i = 0;
			 foreach($assistance as $c2=>$v2){
				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';
				 $i++;
				 $j++;
			 }
			 $k++;
			 echo '<tr>';
		 }
		 echo '</table>';*/
		?>
        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>
    <?
	}
	?>
        
    </table>

    
<?php } elseif($_REQUEST['a']=='miscellaneous'){  ?>
	<form name="miscellaneous" action="admin.php" method="get"><input type="hidden" name="t" value="reports" /><input type="hidden" name="a" value="miscellaneous" /><table width="100%" cellpadding="5" cellspacing="0" border="0">
		<tr><td width="25%">
        	<select name="root" onChange="if (this.options[this.selectedIndex].value=='client_staff') { document.getElementById('range_from').style.display='none'; document.getElementById('range_to').style.display='none'; } else { document.getElementById('range_from').style.display='block'; document.getElementById('range_to').style.display='block'; }">
            	<option value="client_id">Show Active Clients</option>
            	<option value="client_staff" <?=($_REQUEST['root']=='client_staff' ? 'selected' : '')?>>Show Active Clients By Staff</option>
            	<option value="log" <?=($_REQUEST['root']=='log' ? 'selected' : '')?>>Show Assistance By Staff</option>
            	<option value="billable" <?=($_REQUEST['root']=='billable' ? 'selected' : '')?>>Show Billable Hours By Staff</option>
            	<option value="alerts" <?=($_REQUEST['root']=='alerts' ? 'selected' : '')?>>Show Clients with Alert(s)</option>
            	<option value="closed" <?=($_REQUEST['root']=='closed' ? 'selected' : '')?>>Show Closed Tickets</option>
            	<option value="flatrate" <?=($_REQUEST['root']=='flatrate' ? 'selected' : '')?>>Show Flat Rate Ticket(s)</option>
            	<option value="parts" <?=($_REQUEST['root']=='parts' ? 'selected' : '')?>>Show Parts Used</option>
            	<option value="trip" <?=($_REQUEST['root']=='trip' ? 'selected' : '')?>>Show Trips By Staff</option>
            	<option value="david" <?=($_REQUEST['root']=='david' ? 'selected' : '')?>>Show Trips D.A.</option>
            </select>
         </td>
         <td width="30%">
            <span id="range_from" <?=($_REQUEST['root']=='client_staff' ? 'style="display:none;' : '')?>>From  <input id="from" name="from" value="<?=($_REQUEST['from'] ? $_REQUEST['from'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('from')); return false;"><img src='images/cal.png'border=0 alt=""></a></span>
         </td><td width="35%">
            <span id="range_to" <?=($_REQUEST['root']=='client_staff' ? 'style="display:none;' : '')?>>To (Included)&nbsp;&nbsp;&nbsp;<input id="to" name="to" value="<?=($_REQUEST['to'] ? $_REQUEST['to'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF>
            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('to')); return false;"><img src='images/cal.png'border=0 alt=""></a></span>
			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="  GO  " /></td></tr>
    </table></form>
     <?php 
		
	if($_REQUEST['from']){
			$pieces = explode('/', $_REQUEST['from']);
			$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$from = " AND timelog.timein>='".$_from." 00:00:00'";
	}
	if($_REQUEST['to']){
			$pieces = explode('/', $_REQUEST['to']);
			$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$to = " AND timelog.timein<='".$_to." 23:59:59'";
	}
	#if($_REQUEST['from']) $from = " AND timelog.timein>='".db_real_escape($_REQUEST['from'])." 00:00:00' ";
	#if($_REQUEST['to']) $to = " AND timelog.timein<='".db_real_escape($_REQUEST['to'])." 23:59:59' ";
	if($_REQUEST['root']=="alerts"){
		$res=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" AND referral<>"" ORDER BY account_name ASC');
		if(mysqli_num_rows($res)){
			$i++;
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print List</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="5" style="color:#333; padding:5px 5px;">Clients with Alerts</td></tr>
		<tr><th width="10px" align="right"></th><th width="100px" align="right">Account ID</th><th width="100px" align="right">&nbsp;</th><th align="left">Account Name</th><th width="150px" align="right">Alert</th></tr>
	<?php
		while($ligne = mysqli_fetch_array($res)) echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'"><tr><td align="right">'.$i++.'</td><td align="right">'.$ligne["account_id"].'</td><td>&nbsp;</td><td><nobr><strong>'.$ligne["account_name"].'</strong></nobr></td><td align="right">'.$ligne["referral"].'</td></tr></tbody>';
	?>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="client_id"){
		$res = db_query("SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.account_name FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, ".CLIENT_TABLE." client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id ".$from.$to." GROUP BY client.client_id ORDER BY client.account_name ASC");
		if(mysqli_num_rows($res)){
			$i++;
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="6" style="color:#333; padding:5px 5px;">Active Clients<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
		<tr><th width="10px" align="right"></th><th width="100px" align="right">Account ID</th><th width="100px" align="right">&nbsp;</th><th align="left">Account Name</th><th width="150px" align="center">Total Logs</th><th width="150px" align="right">Total Hours</th></tr>
	<?php
		while($ligne = mysqli_fetch_array($res)){
			$total_flatrate_duration = $total_duration = "";
			$sql = db_query("SELECT ticket.flatrate, timelog.timein, timelog.timeout FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND ticket.client_id='".$ligne['client_id']."' ".$from.$to."");
			while($ligne2 = mysqli_fetch_array($sql)){
				$total_duration = duration($ligne2['timein'], $ligne2['timeout'], $total_duration);
				if($ligne2['flatrate']) $total_flatrate_duration = duration($ligne2['timein'], $ligne2['timeout'], $total_flatrate_duration);
			}
			echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'"><tr><td align="right">'.$i++.'</td><td align="right"><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.$ligne["account_id"].'</a></td><td>&nbsp;</td><td><nobr><strong><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.$ligne["account_name"].'</a></strong></nobr></td><td align="center">'.$ligne["total"].'</td><td align="right">'.$total_duration . ($total_flatrate_duration?' <span style="color:#C00; font-weight:100;"> including '.$total_flatrate_duration.' Flat Rate</span>':'').'</td></tr></tbody>';
		}
	?>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="client_staff"){
		//$res = db_query("SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.account_name FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, ".CLIENT_TABLE." client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id ".$from.$to." GROUP BY client.client_id ORDER BY client.account_name ASC");
		$res = db_query("SELECT GROUP_CONCAT(client.client_id SEPARATOR '|||') AS client_ids, GROUP_CONCAT(client.account_name SEPARATOR '|||') AS account_names, client.default_techs, staff.firstname, staff.lastname FROM ".CLIENT_TABLE." client, ".STAFF_TABLE." staff WHERE client.default_techs=staff.staff_id AND client.status<>'0' AND client.status<>'2' AND client.status<>'3' AND client.default_techs<>'' GROUP BY client.default_techs ORDER BY staff.firstname ASC");
		if(mysqli_num_rows($res)){
			$i++;
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="6" style="color:#333; padding:5px 5px;">Active Clients By Staff<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
		<tr><th width="10px" align="right"></th><th align="right">Assigned Technician</th><th width="100px" align="right">&nbsp;</th><th align="left">Clients</th></tr>
	<?php
		while($ligne = mysqli_fetch_array($res)){
			echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'"><tr>
				<td align="right">'.$i++.'</td>
				<td align="right">'.ucwords($ligne["firstname"]).' '.ucwords($ligne["lastname"]).'</td>
				<td>&nbsp;</td><td>';
				$account_names = explode('|||', $ligne["account_names"]);
				$client_ids = explode('|||', $ligne["client_ids"]);
				asort($account_names);
				foreach($account_names as $c=>$v) echo '
				<nobr><a href="admin.php?t=clients&a=manager&id='.$client_ids[$c].'" target="_blank">'.$v.'</a></nobr><br />';
				echo '</td>
			</tr></tbody>';
		}
	?>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="parts"){
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.client_id, timelog.id, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND (timelog.part1_name<>'' OR timelog.part2_name<>'' OR timelog.part3_name<>'' OR timelog.part4_name<>'' OR timelog.part5_name<>'' OR timelog.part6_name<>'' OR timelog.part1_description<>'' OR timelog.part2_description<>'' OR timelog.part3_description<>'' OR timelog.part4_description<>'' OR timelog.part5_description<>'' OR timelog.part6_description<>'' OR timelog.part1_price<>'0.00' OR timelog.part2_price<>'0.00' OR timelog.part3_price<>'0.00' OR timelog.part4_price<>'0.00' OR timelog.part5_price<>'0.00' OR timelog.part6_price<>'0.00') ".$from.$to." ORDER BY ticket.client_id ASC, ticket.ticket_id ASC, timelog.id ASC");
		if(mysqli_num_rows($res)){
			$i++;
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr><td colspan="5" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Parts Used<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
		<tr><th width="10px" align="right"></th><th width="75px" align="right">Account ID</th><th width="175px" align="right">Account Name</th><th width="50px" align="right">Ticket ID</th><th align="right">Parts</th></tr>
	<?php
		while($ligne = mysqli_fetch_array($res)) echo '
		<tbody bgcolor="'.($i%2?'#F4FAFF':'').'"><tr><td align="right">'.$i++.'</td>
		<td align="right"><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountId($ligne["client_id"]).'</a></td>
		<td align="right"><nobr><strong><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountName($ligne["client_id"]).'</a></strong></nobr></td>
		<td align="right"><a href="admin.php?t=reports&a=external&id='.$ligne["ticket_id"].'" target="_blank">'.$ligne["ticketID"].'</a></td>
		<td align="right">'.
		($ligne['part1_name']||$ligne['part1_description']||$ligne['part1_price']!='0.00'?'<div>'.$ligne['part1_name'].($ligne['part1_description']?' | '.$ligne['part1_description']:'').'  '.($ligne['part1_price']!='0.00'?'<strong> ('.$ligne['part1_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
		($ligne['part2_name']||$ligne['part2_description']||$ligne['part2_price']!='0.00'?'<div>'.$ligne['part2_name'].($ligne['part2_description']?' | '.$ligne['part2_description']:'').'  '.($ligne['part2_price']!='0.00'?'<strong> ('.$ligne['part2_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
		($ligne['part3_name']||$ligne['part3_description']||$ligne['part3_price']!='0.00'?'<div>'.$ligne['part3_name'].($ligne['part3_description']?' | '.$ligne['part3_description']:'').($ligne['part3_price']!='0.00'?'<strong> ('.$ligne['part3_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
		($ligne['part4_name']||$ligne['part4_description']||$ligne['part4_price']!='0.00'?'<div>'.$ligne['part4_name'].($ligne['part4_description']?' | '.$ligne['part4_description']:'').($ligne['part4_price']!='0.00'?'<strong> ('.$ligne['part4_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
		($ligne['part5_name']||$ligne['part5_description']||$ligne['part5_price']!='0.00'?'<div>'.$ligne['part5_name'].($ligne['part5_description']?' | '.$ligne['part5_description']:'').($ligne['part5_price']!='0.00'?'<strong> ('.$ligne['part5_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
		($ligne['part6_name']||$ligne['part6_description']||$ligne['part6_price']!='0.00'?'<div>'.$ligne['part6_name'].($ligne['part6_description']?' | '.$ligne['part6_description']:'').($ligne['part6_price']!='0.00'?'<strong> ('.$ligne['part6_price'].'$)</strong>':'').' <a href="admin.php?t=dashboard&a=works&id='.$ligne["id"].'" target="_blank">Edit</a></div>':'').
			'</td></tr></tbody>';
	?>            
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="trip"){
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.client_id, timelog.staff_id, timelog.outsource, timelog.trip, timelog.timein, (client.trip*2) as distance FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog, ".CLIENT_TABLE." client WHERE timelog.ticket_id = ticket.ticket_id AND client.client_id = ticket.client_id AND (timelog.trip=13 OR timelog.trip=14) ".$from.$to." ORDER BY timelog.staff_id ASC, timelog.id ASC");
		$rows = mysqli_num_rows($res);
		if($rows){
			$i=0;
			$old_staff_id = 0;
			$display = '';
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table id="print" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr><td colspan="6" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Trips By Staff<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
        <tr><td colspan="6">&nbsp;</td></tr>
        <tr><td colspan="6">
	<?php
		while($ligne = mysqli_fetch_array($res)){
			$i++;
			if($old_staff_id != $ligne["staff_id"]){
				if($old_staff_id) $display .= '<tr><th colspan="3" style="background:#FFF; border-left:0px; border-bottom:0px;">&nbsp;</th><th style="text-align:right;"><strong>TOTAL</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th><th style="text-align:center;"><strong>'.$comp_dist.' km</strong></th><th style="text-align:center;"><strong>'.$tech_dist.' km</strong></th></tr></table><br />';
				$comp = $tech = $comp_dist = $tech_dist = 0;
				$display .= '<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2"><tr class="header"><th colspan="6" align="left"><strong>'.getStaffFullName($ligne["staff_id"]).'</strong></th></tr>';
				$display .= '<tr><th width="120px">Date</th><th width="80px">Ticket ID</th><th width="80px" align="right">Account ID</th><th>Account Name</th><th width="80px" style="text-align:center;">Company Car</th><th width="80px" style="text-align:center;">Tech Own Car</th></tr>';
				$old_staff_id = $ligne["staff_id"];
			}
			$ligne['trip']==13?$comp++:$tech++;
			$ligne['trip']==13?$comp_dist+=$ligne['distance']:$tech_dist+=$ligne['distance'];
			$display .= '<tr>
			<td><nobr>'.$ligne['timein'].'</nobr></td>
			<td><a href="admin.php?t=reports&a=external&id='.$ligne["ticket_id"].'" target="_blank">'.$ligne['ticketID'].'</a></td>
			<td><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountId($ligne["client_id"]).'</a></td>
			<td><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountName($ligne["client_id"]).'</a></td>
			<td align="center">'.($ligne['trip']==13?$ligne['distance'].' km':'').'</td>
			<td align="center">'.($ligne['trip']==14?$ligne['distance'].' km':'').'</td></tr>';
			
			if($i==$rows) $display .= '<tr><th colspan="3" style="background:#FFF; border-left:0px; border-bottom:0px;">&nbsp;</th><th style="text-align:right;"><strong>TOTAL</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th><th style="text-align:center;"><strong>'.$comp_dist.' km</strong></th><th style="text-align:center;"><strong>'.$tech_dist.' km</strong></th></tr></table><br />';
		}
		//echo htmlentities($display);
		echo $display;
	?>    
    	</td></tr>     
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="log"){
		$matrix = $assistance = array();
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];
			$assistance[$ligne['reason_id']] = $ligne['reason_name'];
		}
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to." ORDER BY ticket.ticket_id ASC, timelog.id ASC");
		$rows = mysqli_num_rows($res);
		if($rows){
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table id="print" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr><td colspan="6" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Assistance By Staff<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
        <tr><td colspan="6">&nbsp;</td></tr>
        <tr><td colspan="6">
	<?php
			while($ligne = mysqli_fetch_array($res))
				if($ligne["assistance"] && $ligne["staff_id"] && $ligne['timein']!=$ligne['timeout']){
					//olfakif($ligne["staff_id"]==23) echo $ligne['timein'].' / '.$ligne['timeout'].'<br />';
					$matrix[$ligne["staff_id"]][$ligne["assistance"]] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne["staff_id"]][$ligne["assistance"]]);
					$matrix[$ligne["staff_id"]]['total'] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne["staff_id"]]['total']);
				}
			echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
			$j = 0;
			foreach($matrix as $c1=>$v1){
				echo '<tr><t'.(!$c1&&!$c2?'d':'h').' width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:'.(!$c1&&!$c2?'0':'1').'px solid #CCC; text-align:left;"><strong>'.getStaffFullName($c1).'&nbsp;</strong></t'.(!$c1&&!$c2?'d':'h').'>';
				foreach($assistance as $c2=>$v2) echo '<t'.(!$c1?'h':'d').' width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC;  text-align:right;">'.(!$c1?'':'<strong>').'&nbsp;'.$matrix[$c1][$c2].''.(!$c1?'':'<strong>').'</t'.(!$c1?'h':'d').'>';
				echo '<t'.(!$c1&&!$c2?'d':'h').' width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:'.(!$c1&&!$c2?'0':'1').'px solid #CCC; text-align:right;"><strong>&nbsp;</strong>'.($c1?$matrix[$c1]['total']:'TOTAL').'</t'.(!$c1&&!$c2?'d':'h').'></tr>';
			}
			echo '</table>';
	?>    
    	</td></tr>     
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="flatrate"){
		if($_REQUEST['from']){
			$pieces = explode('/', $_REQUEST['from']);
			$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$from2 = " AND created>='".$_from." 00:00:00'";
		}
		if($_REQUEST['to']){
			$pieces = explode('/', $_REQUEST['to']);
			$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];
			$to2 = " AND created<='".$_to." 23:59:59'";
		}
		#if($_REQUEST['from']) $from2 = " AND created>='".db_real_escape($_REQUEST['from'])." 00:00:00' ";
		#if($_REQUEST['to']) $to2 = " AND created<='".db_real_escape($_REQUEST['to'])." 23:59:59' ";
		$res = db_query("SELECT ticket_id, ticketID, client_id,staff_id, created, subject, flatprice FROM ".TICKET_TABLE." WHERE flatrate='1' ".$from2.$to2." ORDER BY ticket_id ASC");
		if(mysqli_num_rows($res)){
			$i++;
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr><td colspan="7" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Flat Rate Ticket(s)<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
		<tr><th width="10px" align="right"></th><th width="80px" align="right">Account ID</th><th width="150px" align="right">Account Name</th><th width="50px" align="right">Ticket ID</th><th align="left">Subject</th><th width="100px" align="right">Assigned tech.</th><th width="100px" align="right">Price</th></tr>
	<?php
		while($ligne = mysqli_fetch_array($res)) echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'"><tr>
			<td align="right">'.$i++.'</td>
			<td align="right"><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountId($ligne["client_id"]).'</a></td>
			<td align="right"><nobr><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountName($ligne["client_id"]).'</a></nobr></td>
			<td align="right"><a href="admin.php?t=reports&a=external&id='.$ligne["ticket_id"].'" target="_blank">'.$ligne["ticketID"].'</a></td>
			<td>'.(strlen($ligne['subject'])>30?substr($ligne['subject'], 0, 30).'...':$ligne['subject']).'</td>
			<td align="right">'.getStaffFullName($ligne["staff_id"]).'</td>
			<td align="right"><strong>$ '.$ligne["flatprice"].'</strong></td>
		</tr></tbody>';
	?>            
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="billable"){
		$matrix = $assistance = array();
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
		while($ligne = mysqli_fetch_array($query)) $assistance[$ligne['reason_id']] = $ligne['reason_name'];
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.client_id, ticket.flatrate, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to."");
		$rows = mysqli_num_rows($res);
		if($rows){
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table id="print" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr><td colspan="6" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Billable Hours By Staff<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
        <tr><td colspan="6">&nbsp;</td></tr>
        <tr><td colspan="6">
	<?php
			$staffs = array();
			while($ligne = mysqli_fetch_array($res)){
				if(!$ligne['staff_id'] || !$ligne['reason'] || !$ligne['assistance']) continue;
				if($ligne['flatrate']){
					$staffs[$ligne['staff_id']]['flatrate'] = ($staffs[$ligne['staff_id']]['flatrate'] ? $staffs[$ligne['staff_id']]['flatrate']++ : 1);
					continue;
				}
				if(!isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])){
					$staffs[$ligne['staff_id']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $staffs[$ligne['staff_id']][$ligne['assistance']]);
					$staffs[$ligne['staff_id']]['total'] = duration($ligne['timein'], $ligne['timeout'], $staffs[$ligne['staff_id']]['total']);
				}
			}
			echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
			echo '<tr><th width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC;  text-align:right;">&nbsp;</th>';
			foreach($assistance as $c2=>$v2) echo '<th width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC; text-align:right;">&nbsp;'.$v2.'</th>';
			echo '<th width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC;  text-align:right;">&nbsp;TOTAL</th></tr>';
			$j = 0;
			foreach($staffs as $c1=>$v1){
				echo '<tr><th width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC; text-align:left;"><strong>'.strtoupper(getStaffFullName($c1)).'&nbsp;</strong></th>';
				foreach($assistance as $c2=>$v2) echo '<td width="'.(100/count($assistance)+1).'%" style="font-size:12px; border:1px solid #CCC; text-align:right;"><strong>&nbsp;'.$staffs[$c1][$c2].'</strong></td>';
				echo '<th width="'.(100/count($assistance)+2).'%" style="font-size:12px; border:1px solid #CCC; text-align:right;">&nbsp;'.$staffs[$c1]['total'].'<strong></strong></th><tr>';
			}
			echo '</table>';
	?>    
    	</td></tr>     
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="closed"){
	?>
    <script>
		function MM_jumpMenu2(targ,selObj,restore){ //v3.0
			eval(targ+".location='admin.php?t=reports&a=<?=$_REQUEST['a']?>&root=closed&from=<?=$_REQUEST['from']?>&to=<?=$_REQUEST['to']?>&id="+selObj.options[selObj.selectedIndex].value+"&submit=++GO++'");
			if (restore) selObj.selectedIndex=0;
		}
	</script>
     &nbsp;&nbsp;<select name="id" id="jumpMenu2" onchange='MM_jumpMenu2("parent",this,0)'><option value="">All Clients</option><?php echo getAccountList($_REQUEST['id']); ?></select><br /><br />
    
    <?php
		//$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.dept_id, ticket.staff_id, ticket.client_id, ticket.closed, ticket.created, group_concat(timelog.timein separator ',') as timesin, group_concat(timelog.timeout separator ',') as timesout FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".($_REQUEST['id']?"AND ticket.client_id='".db_real_escape($_REQUEST['id'])."' ":"")."AND ticket.status = 'closed' ".str_replace(array('timelog.timein','timelog.timeout'), 'ticket.created', $from.$to)." GROUP BY ticket.ticket_id ORDER BY ticket.closed DESC");
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.dept_id, ticket.staff_id, ticket.client_id, ticket.closed, ticket.created, group_concat(timelog.timein separator ',') as timesin, group_concat(timelog.timeout separator ',') as timesout FROM ".TICKET_TABLE." ticket LEFT JOIN ".TIME_LOG_TABLE." timelog ON timelog.ticket_id = ticket.ticket_id WHERE ticket.status = 'closed' ".($_REQUEST['id']?"AND ticket.client_id='".db_real_escape($_REQUEST['id'])."' ":"")." ".str_replace(array('timelog.timein','timelog.timeout'), 'ticket.created', $from.$to)." GROUP BY ticket.ticket_id ORDER BY ticket.closed DESC");
		$rows = mysqli_num_rows($res);
		if($rows){
			$depts = array();
			$dept = db_query("SELECT dept_id, dept_name FROM ".DEPT_TABLE." ");
			while(list($dept_id, $dept_name)=db_fetch_row($dept)) $depts[$dept_id] = $dept_name;
	?>
     
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table id="print" width="100%" cellpadding="10" cellspacing="0" border="0">
		<tr><td colspan="7" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Closed Tickets <?=$_REQUEST['id'] ? ' For '.getAccountName($_REQUEST['id']) : '' ?><?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
        <tr><td>&nbsp;</td><th align="right">Client</th><th align="right">Technician</th><th align="right">Department</th><th align="right">Opened</th><th align="right">Closed</th><th align="right">Duration</th></tr>
	<?php
			$j=0;
			while($ligne = mysqli_fetch_array($res)){
				$j++;
				echo '<tr bgcolor="'.($j%2?'#F4FAFF':'').'"><td><a target="_blank" href="'.OST_URL.'/scp/tickets.php?id='.$ligne['ticket_id'].'">Ticket #'.$ligne['ticketID'].'</a></td>';
				echo '<td align="right">'.getAccountName($ligne["client_id"]).'</td>';
				echo '<td align="right">'.getStaffFullName($ligne['staff_id']).'</td>';
				echo '<td align="right">'.$depts[$ligne['dept_id']].'</td>';
				echo '<td align="right">'.$ligne['created'].'</td>';
				echo '<td align="right">'.$ligne['closed'].'</td>';
				$time = '';
				$in = explode(',', $ligne['timesin']);
				$out = explode(',', $ligne['timesout']);
				if(count($in) == count($out)) for($i=0; $i<count($in); $i++) $time = duration($in[$i], $out[$i], $time);
				echo '<td align="right">'.$time.'</td></tr>';
			}
	?>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	elseif($_REQUEST['root']=="david"){
		$verif = array(); //ne pas aller plusieurs fois chez un clien le même jour
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.client_id, (client.trip*2) as distance, min(timelog.timein) as created, CONCAT(SUBSTR(created,-19,10), ticket.client_id, '****') as groupby2 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog, ".CLIENT_TABLE." client WHERE timelog.ticket_id = ticket.ticket_id AND client.client_id = ticket.client_id AND timelog.staff_id = 2 ".$from.$to." GROUP BY ticket.ticket_id ORDER BY created ASC");
		$rows = mysqli_num_rows($res);
		if($rows){
			$i=0;
			$old_staff_id = 0;
			$display = '';
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table id="print" width="100%" cellpadding="0" cellspacing="0" border="0">
		<tr><td colspan="6" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">Trips D.A.<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
        <tr><td colspan="6">&nbsp;</td></tr>
        <tr><td colspan="6">
	<?php
		while($ligne = mysqli_fetch_array($res)){
			if(in_array($ligne['groupby2'], $verif)) continue;
			$i++;
			$ligne["staff_id"] = 2;
			if($old_staff_id != $ligne["staff_id"]){
				if($old_staff_id) $display .= '<tr><th colspan="3" style="background:#FFF; border-left:0px; border-bottom:0px;">&nbsp;</th><th style="text-align:right;"><strong>TOTAL</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th><th style="text-align:center;"><strong>'.$tech_dist.' km</strong></th></tr></table><br />';
				$comp = $tech = $comp_dist = $tech_dist = 0;
				$display .= '<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2"><tr class="header"><th colspan="6" align="left"><strong>'.getStaffFullName($ligne["staff_id"]).'</strong></th></tr>';
				$display .= '<tr><th width="120px">Date</th><th width="80px">Ticket ID</th><th width="80px" align="right">Account ID</th><th>Account Name</th><th width="80px" style="text-align:center;">Distance</th></tr>';
				$old_staff_id = $ligne["staff_id"];
			}
			$comp++; $tech++;
			$comp_dist+=$ligne['distance']; $tech_dist+=$ligne['distance'];
			$display .= '<tr>
			<td><nobr>'.substr($ligne['created'], 0, 10).'</nobr></td>
			<td><a href="admin.php?t=reports&a=external&id='.$ligne["ticket_id"].'" target="_blank">'.$ligne['ticketID'].'</a></td>
			<td><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountId($ligne["client_id"]).'</a></td>
			<td><a href="admin.php?t=reports&a=client&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.getAccountName($ligne["client_id"]).'</a></td>
			<td align="center">'.$ligne['distance'].' km</td></tr>';
			
			//if($i==$rows) $display .= '<tr><th colspan="3" style="background:#FFF; border-left:0px; border-bottom:0px;">&nbsp;</th><th style="text-align:right;"><strong>TOTAL</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th><th style="text-align:center;"><strong>'.$tech_dist.' km</strong></th></tr></table><br />';
			
			array_push($verif, $ligne['groupby2']);
		}
		$display .= '<tr><th colspan="3" style="background:#FFF; border-left:0px; border-bottom:0px;">&nbsp;</th><th style="text-align:right;"><strong>TOTAL</strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</th><th style="text-align:center;"><strong>'.$tech_dist.' km</strong></th></tr></table><br />';
		//echo htmlentities($display);
		echo $display;
	?>    
    	</td></tr>     
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
	<?php
		} else echo '<br /><div style="text-align:center; color:#C00; font-weight:bold;">No results matching your criteria</div><br />';
	}
	//end miscellaneous
	?>

    
<?php }else{  ?>

	<table width="100%" cellpadding="2" cellspacing="0" border="0"><tr>
		<td style="position:relative;" valign="top">
            	<div style="position:relative;"><input type="text" id="quick" name="quick" value="Ticket Quick Search" onkeyup="ajax_quickSearch('<?=$_REQUEST['a']=='internal'?'internal':'external'?>')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}"></div>
                <div id="quick-show" style="width:500px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
        </td>
		<td valign="top">
        	<?php /* ?><select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'>
            	<option value="">Select One Ticket</option>
				<?php
                $clients=db_query('SELECT ticket_id, ticketID, email FROM '.TICKET_TABLE.' ORDER BY ticketID ASC ');
				while($ligne = mysqli_fetch_array($clients)){
				?>
                     <option value="<?=$ligne['ticket_id']?>"<?=($ligne['ticket_id']==$id)?'selected':''?>><?=ucwords($ligne['ticketID'])?> - <?=$ligne['email']?></option>
                <?
                }
				?>
			</select><br /><br /><?php */ ?>
        </td>
        <td align="right" valign="bottom">&nbsp; <?php  if($_REQUEST['id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td>
    </tr></table>
    <?php 
	if($_REQUEST['id']){ 
		$ticket = new Ticket($id);
    	if($ticket && $ticket->getId()==$_REQUEST['id']){ 
	?>
        
    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">
    	<? if($_REQUEST['a']=='internal'){?>
		<tr><td colspan="2" style="text-align:center; font-size:32px; font-weight:bold;" align="center"><span style="color:#C00;">For Confidential Use Only</span><br/><br/>Ticket #<?=$ticket->getExtId()?><br/><br/></td></tr>
    	<? }else{?>
		<tr><td style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" width="240" height="94" border="0" /></td><td style="text-align:right; font-size:24px; font-weight:bold;" align="right" valign="top"><br/>Ticket #<?=$ticket->getExtId()?><br/><br/></td></tr>
    	<? }?>
    	<tr><td class="msg" width=50%><!-- Ticket #<?=$ticket->getExtId()?> --></td><td class="msg" width=50%>&nbsp;</td></tr>
    	<tr>
     	<td width=50% valign="top">
			<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
				<tr>
					<th>Status:</th>
					<td><?=$ticket->getStatus()?></td>

				</tr>
            	<tr>
                	<th>Department:</th>
                	<td><?=Format::htmlchars($ticket->getDeptName())?></td>
            	</tr>
				<tr>
                	<th>Create Date:</th>
                	<td><?=Format::db_datetime($ticket->getCreateDate())?></td>
            	</tr>
            	<tr>
                	<th>Source:</th>
                	<td><?=$ticket->getSource()?></td>
            	</tr>
				<tr>
        			<th><?=$_REQUEST['a']=='internal' ? 'Priority:' : ''?></th>
        			<td><?=$_REQUEST['a']=='internal' ? $ticket->getPriority() : ''?></td>
   	 			</tr>
			</table>
     	</td>
     	<td width=50% valign="top">
        	<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
            	<tr>
                	<th>Account:</th>
                	<td><strong><?php  echo $ticket->getAccountName(); ?></strong></td>
            	</tr>
            	<tr>
                	<th>Tel / Distance:</th>
                	<td><?php echo getAccountTel($ticket->getAccountId())?getAccountTel($ticket->getAccountId()):'-'; ?> / <?php  echo getAccountDistance($ticket->getAccountId()); ?></td>
            	</tr>
            	<tr>
                	<th>Name / Email:</th>
                	<td><?=Format::htmlchars($ticket->getName())?><?php echo $ticket->getName()!=$ticket->getEmail() ? ' / '.$ticket->getEmail() : '';
                    if(($related=$ticket->getRelatedTicketsCount())) {
                        echo sprintf('&nbsp;&nbsp;<a href="tickets.php?a=search&query=%s" title="Related Tickets">(<b>%d</b>)</a>',
                                    urlencode($ticket->getEmail()),$related);
                    }
                    ?>
					</td>
            	</tr>
            	<tr>
                	<th>Phone:</th>
                	<td><?=Format::phone($ticket->getPhoneNumber())?></td>
            	</tr>
            	<tr>
                	<th>Authorized By:</th>
                	<td><? $c = getContact(0, $ticket->getOnBehalfOf()); echo $c[0].' '.$c[1].($c[0] || $c[1] ? ', ': '').$c[2]?><?=$c[3]?', '.$c[3]:''?></td>
            	</tr>
        	</table>
     	</td>
    	</tr>

    	<tr><td colspan=2 class="msg">Subject: <?=Format::htmlchars($ticket->getSubject())?></td></tr>
    	<tr>
     		<td valign="top" width=50%>
        		<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
            		<tr><th>Assigned Staff:</th><th><?=$ticket->getStaffId()?getStaffFullName($ticket->getStaffId()):'- unassigned -'?></th></tr>
            		<tr><th nowrap>Last Response:</th><td><?=Format::db_datetime($ticket->getLastResponseDate())?></td></tr>
            		<?php if($ticket->isOpen() && $_REQUEST['a']=='internal'){ ?><tr><th>Due Date:</th><td><?=Format::db_datetime($ticket->getDueDate())?></td></tr><?php 
					}elseif($_REQUEST['a']=='internal'){ ?><tr><th>Close Date:</th><td><?=Format::db_datetime($ticket->getCloseDate())?></td></tr> <?php } ?>
        		</table>
     		</td>
     		<td width=50% valign="top">
        		<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>
            		<?php if($_REQUEST['a']=='internal'){  ?><tr><th>Help Topic:</th><td><? $ht=$ticket->getHelpTopic(); echo Format::htmlchars($ht?$ht:'N/A'); ?></td></tr><? } ?>
            		<tr><th>IP Address:</th><td><?=$ticket->getIP()?></td></tr>
           		 	<tr><th nowrap>Last Message:</th><td><?=Format::db_datetime($ticket->getLastMessageDate())?></td></tr>
        		</table>
     		</td>
    	</tr>
        <? if($ticket->getSpecialNote() && $_REQUEST['a']=='internal') echo '<tr><td colspan="2" class="msg" style="background-color:#C00;"><div id="blink" style="color:#FFF; font-size:20px;">'.ucfirst($ticket->getSpecialNote()).'</div></td></tr>'; ?>
        <tr><td colspan=2 class="msg">&nbsp;</td></tr>
        	<? $sql ='SELECT note_id,title,note,source,created FROM '.TICKET_NOTE_TABLE.' WHERE ticket_id='.db_input($ticket->getId()).' ORDER BY created DESC';
			if(($resp=db_query($sql)) && ($notes=db_num_rows($resp)) && $_REQUEST['a']=='internal'){
    			$display='block';
			?>
			<tr><td colspan=2 class="msg">
				<div align="left">
    				<a class="Icon note" href="#" onClick="toggleLayer('ticketnotes'); return false;">Internal Notes (<?=$notes?>)</a><br><br>
    					<div id='ticketnotes' style="display:<?=$display?>;text-align:center;">
        					<? while($row=db_fetch_array($resp)) {?>
        					<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>
            					<tr><th><?=Format::db_daydatetime($row['created'])?>&nbsp;-&nbsp; posted by <?=$row['source']?></th></tr>
            					<? if($row['title']) {?><tr class="header"><td><?=Format::display($row['title'])?></td></tr><? } ?>
            					<tr><td><?=Format::display($row['note'])?></td></tr>
        					</table>
     						<? } ?>
   						</div>
				</div>
            </td></tr>
			<? } ?>
        <tr><td colspan=2 class="msg"><div align="left">
    		<a class="Icon thread" href="#" onClick="toggleLayer('ticketthread'); return false;">Ticket Thread</a>
    		<div id="ticketthread">
			<? 
			
	$search = array (
              "'<script[^>]*?>.*?</script>'si",  //remove js
              "'<style[^>]*?>.*?</style>'si", //remove css 
              "'<head[^>]*?>.*?</head>'si", //remove head
              "'<link[^>]*?>.*?</link>'si", //remove link
              "'<object[^>]*?>.*?</object>'si"
         ); 
	$replace = array ( 
              "",
              "",
              "",
              "",
              ""
         );
		 	$sql='SELECT msg.msg_id,msg.created,msg.message,count(attach_id) as attachments  FROM '.TICKET_MESSAGE_TABLE.' msg '. ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type='M' ". ' WHERE  msg.ticket_id='.db_input($ticket->getId()). ' GROUP BY msg.msg_id ORDER BY created';
	    	$msgres = db_query($sql);
	   		while ($msg_row = db_fetch_array($msgres)) {  ?>
		    	<table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>
		        	<tr><th><?=Format::db_daydatetime($msg_row['created'])?></th></tr>
                	<? if($msg_row['attachments']>0){ ?><tr class="header"><td><?=$ticket->getAttachmentStr($msg_row['msg_id'],'M')?></td></tr><? }?>
                	
                	
                <?php
				//olfak
				$images = array();
				$sql_images ='SELECT attach_id, file_name FROM '.TICKET_ATTACHMENT_TABLE. ' WHERE deleted=0 AND ticket_id='.db_input($ticket->getId()).' AND ref_id='.db_input($msg_row['msg_id']).' AND ref_type='.db_input('M');
        		$res_images=db_query($sql_images);
        		if($res_images && db_num_rows($res_images)){
            		while(list($attach_id, $file_name)=db_fetch_row($res_images)){
						$extension = strtolower(substr($file_name,-3));
						if(strtolower($extension)=='gif' || strtolower($extension)=='png' || strtolower($extension)=='jpg'){
							$hash=MD5($ticket->getId()*$msg_row['msg_id'].session_id());
							$images[$file_name] = 'attachment2.php?id='.$attach_id.'&ref='.$hash.'';
						}
            		}
        		}
				//print_r($images);
				//foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val.'?', $msg_row['message']);
				foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);
				?>
                	
                	
                	<tr><td><div style="text-overflow: ellipsis; word-wrap:break-word; width:950px;"><?=preg_replace($search, $replace, $msg_row['message'])?><?//=str_replace(CHR(10), '<br />', $msg_row['message'])?><?//=Format::display($msg_row['message'])?></div></td></tr>
		    	</table>
            	<? $sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.outsource,count(attach_id) as attachments FROM '.TICKET_RESPONSE_TABLE.' resp '. ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ". ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".  ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($ticket->getId()).  ' GROUP BY resp.response_id ORDER BY created';
		    	$resp =db_query($sql);
		    	while ($resp_row = db_fetch_array($resp)) {
                	$respID=$resp_row['response_id'];
                ?>
    		    	<table align="center" class="response" cellspacing="0" cellpadding="1" width="100%" border=0>
    		        	<tr><th><?=$resp_row['sent']?Format::db_daydatetime($resp_row['created']):Format::db_daydatetime($resp_row['timein'])?>&nbsp;-&nbsp;<?=display_techs($resp_row['staff_id'], $resp_row['outsource'])?></th><th style="width:150px; text-align:right;"><?=duration($resp_row['timein'], $resp_row['timeout'])?></th></tr>
                    	<? if($resp_row['attachments']>0){ ?><tr class="header"> <td colspan="2"><?=$ticket->getAttachmentStr($respID,'R')?></td></tr><? } ?>
			        	<tr><td colspan="2"><div style="text-overflow: ellipsis; word-wrap:break-word; width:950px;"><? //=Format::display($resp_row['response'])?><?=$resp_row['response']?></div></td></tr>

		        	</table>
	        	<? }  
				$msgid = $msg_row['msg_id']; 
			}?>
    		</div>
		 </div></td></tr>
        <tr><td colspan=2 class="msg">&nbsp;</td></tr>
        <tr><td colspan=2 class="msg">
         	<a class="Icon note" href="#" onClick="return false;">Time Entries</a>
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><!--<tr class="header"><td colspan=7>Time Entries</td></tr> --><tr><th width="100px">Date</th><th width="110px">Technician</th><th colspan="3">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="60px" style="text-align:right;">Duration</th></tr>
             <?
                             $logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$ticket->getId().'" ORDER BY ticket_id ASC');
							 $i=0;
							 $total_duration='';
							 while($ligne = mysqli_fetch_array($logs)){
								 $i++;
								 $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
								 $duration = duration($ligne['timein'], $ligne['timeout']);
								 $pieces = explode('h', $duration);
								 $h = $pieces[0];
								 $pieces = explode('min', trim($pieces[1]));
								 $min = $pieces[0];
								 list($dat, $tim) = explode(' ', $ligne['timein']);
						   ?>
                     			<tr>
                                	<td><nobr><?=$dat?></nobr></td>
                                	<td><nobr><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></nobr></td>
                                    <td colspan="3"><div style="text-overflow: ellipsis; word-wrap:break-word; width:530px;"><? //=str_replace("\n", "<br />",$ligne['description'])?><? //=highlight_string($ligne['description'], true)?><?=$ligne['description']?></div>
					<?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']||$ligne['part4_name']||$ligne['part5_name']||$ligne['part6_name']?'<br /><strong>Part(s)</strong>: ':''?>
					<?=$ligne['part1_name']?$ligne['part1_name'].'<br />':''?>
					<?=$ligne['part2_name']?$ligne['part2_name'].'<br />':''?>
					<?=$ligne['part3_name']?$ligne['part3_name'].'<br />':''?>
					<?=$ligne['part4_name']?$ligne['part4_name'].'<br />':''?>
					<?=$ligne['part5_name']?$ligne['part5_name'].'<br />':''?>
					<?=$ligne['part6_name']?$ligne['part6_name'].'<br />':''?>
                    <?//=$ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name']:''):''?>
                    <?//=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name']:''):''?></td>
                                    <td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>
                                    <td style="text-align:right;"><nobr><?=$duration?></nobr></td>
                                </tr>
                		   <?
                			}
                           if(!$i) echo '<tr><td colspan="7">&nbsp;</td></tr>';
						   else  echo '<tr><td colspan="5" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr>';
						   $time = date("Y-m-d H:i:s");
              ?>
              </table>
         </td></tr>
	</table>
        
    <? }
	}
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>

<?php }/**/?>  