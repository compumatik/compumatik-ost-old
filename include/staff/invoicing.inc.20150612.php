<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

$info=null;

if($_REQUEST['a']=='edit'){ 
    $title='Edit Invoice';
}elseif($_REQUEST['a']=='browse'){ 
    $title='Invoice Reports';
}elseif($_REQUEST['a']=='to_invoice'){ 
    $title='To Invoice';
}else {
	$title='New Invoice';
	$_REQUEST['a']='new';
}



?>
   

<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=invoicing&a=<?=$_REQUEST['a']?>&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
<script language="JavaScript" type="text/JavaScript" src="../js/smartprint.js"></script>
<script type="text/javascript" src="../js/datetimepicker_css.js"></script>

<div width="100%">
</div>

<br /><div class="msg"><?=$title?></div><br />
	<?php if($_REQUEST['a']=='new'){  ?>
    <form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="<?=$_REQUEST['a']?$_REQUEST['a']:'new'?>" /><table width="100%" cellpadding="5" cellspacing="0" border="0">
		<tr><td colspan="3">
        	<select name="client_id">
            	<option value="">Select A Client</option>
            	<?php if($_REQUEST['a']!='browse'){  ?><option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option><? } ?>
				<?php
                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' ORDER BY account_name ASC');
				while($ligne = mysqli_fetch_array($clients)){
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
            </select>
         </td></tr>
         <tr><td width="33%">
         From  <input id="from" name="from" value="<?=($_REQUEST['from'] ? $_REQUEST['from'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF><a href="#" onclick="event.cancelBubble=true;calendar(getObj('from')); return false;"><img src='images/cal.png'border=0 alt=""></a>
         </td><td width="33%">To (Included)&nbsp;&nbsp;&nbsp;<input id="to" name="to" value="<?=($_REQUEST['to'] ? $_REQUEST['to'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF><a href="#" onclick="event.cancelBubble=true;calendar(getObj('to')); return false;"><img src='images/cal.png'border=0 alt=""></a>
			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>
    </table></form>
	<? }elseif($_REQUEST['a']!='edit'){  ?>
    <form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="<?=$_REQUEST['a']?$_REQUEST['a']:'new'?>" /><table width="100%" cellpadding="5" cellspacing="0" border="0">
		<tr><td colspan="3">
        	<select name="client_id">
            	<option value="">Select A Client</option>
            	<?php if($_REQUEST['a']!='browse'){  ?><option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option><? } ?>
				<?php
                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' ORDER BY account_name ASC');
				while($ligne = mysqli_fetch_array($clients)){
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
            </select>
         </td></tr>
         <tr><td width="33%">
         	Month <select name="from"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.($_REQUEST['from']==str_pad( $i, 2, 0, STR_PAD_LEFT ) || (!$_REQUEST['from'] && str_pad( ($_REQUEST['a']=='to_invoice'?$i+1:$i), 2, 0, STR_PAD_LEFT )==date('m') ) ?'selected="selected"':'').'>' . date( 'F', mktime( 0, 0, 0, $i + 1, 0, 0, 0 ) ) . '</option>'; ?></select>
            </td><td width="33%">
         Year  <select name="to"><?php for( $i = 2011; $i <= intval(date('Y')); $i++ ) echo '<option value="' . $i . '" '.($_REQUEST['to']==$i || (!$_REQUEST['to'] && $i==date('Y'))?'selected="selected"':'').'>' . $i . '</option>'; ?></select>
			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>
    </table></form>
	<? }else{  ?>
		 <table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td colspan="3">
        	<select id="client_id" name="client_id" onchange="ajax_invoice()">
            	<option value="">Select A Client</option>
            	<option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option>
				<?php
                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' ORDER BY account_name ASC');
				while($ligne = mysqli_fetch_array($clients)){
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
            </select>
        </td></tr><tr><td colspan="3" id="invoice"></td></tr></table>
		<script>ajax_invoice('<?=$_REQUEST['invoice']?>');</script>
	<? } ?>


<?php 
if(($_REQUEST['a']=='new' || !$_REQUEST['a']) && $_REQUEST['client_id']){  ?>

     <?php 
		$from = $to = $old_ticket_id = $big_total_duration = "";
		$big_total_trip = 0;
		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $parts = array();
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
		if($_REQUEST['a']=='new'){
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
		}else{
			if($_REQUEST['from'] && $_REQUEST['to']){
				$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";
				$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";
			}
		}
		$client = $_REQUEST['client_id'] != "all" ? " AND ticket.client_id='".$_REQUEST['client_id']."'" : "";
		/*$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$client.$from.$to." 
		AND (timelog.timein<>timelog.timeout 
			OR (timelog.timein=timelog.timeout 
				AND (ticket.flatrate <> '' 
					OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')
					OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')
					OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')
					OR (timelog.invoice_number_trip = '' AND timelog.trip<>'0') 
				) 
			)
		)
		AND (timelog.invoice_number_log = '' 
			OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')
			OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')
			OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')
			OR (timelog.invoice_number_trip = '' AND timelog.trip<>'0') 
		) 
		ORDER BY ticket.ticket_id ASC, timelog.id ASC");*/
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, ticket.subject, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation, timelog.invoice_number_part1, timelog.invoice_number_part2, timelog.invoice_number_part3, timelog.invoice_number_trip, timelog.invoice_number_log, client.account_name FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog, ".CLIENT_TABLE." client WHERE timelog.ticket_id = ticket.ticket_id ".$client.$from.$to."
		AND (
			   (timelog.invoice_number_log = '' AND timelog.timein<>timelog.timeout)
			OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')
			OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')
			OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')
			OR (timelog.invoice_number_log = '' AND ticket.flatrate <> '')
		)
		GROUP BY timelog.id ORDER BY client.account_name ASC, timelog.timein ASC");
		$rows = mysqli_num_rows($res);
		if($rows){
	?> 
    
    <form id="invoice_form" name="invoice" action="admin.php?t=invoicing&a=<?=$_REQUEST['a']?>&client_id=<?=$_REQUEST['client_id']?>&from=<?=$_REQUEST['from']?>&to=<?=$_REQUEST['to']?>" method="post">
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">
		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"><?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']).' : ':''?>Invoice <?php if($_REQUEST['a']=='new') echo ($_REQUEST['from'] ? ''.$_REQUEST['from'] : '').($_REQUEST['to'] ? ' - '.$_REQUEST['to'] : ''); else echo ($_REQUEST['to'] ? ''.$_REQUEST['to'] : '').($_REQUEST['from'] ? ' - '.$_REQUEST['from'] : ''); ?></td></tr>     
        <tr><td colspan=2 class="msg">
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">
            	<tr><th width="200px">Ticket Summary</th><th colspan="3">Description</th><th width="60px" style="text-align:right;">Total</th><th width="60px" style="text-align:center;">Put On The Invoice</th><th width="60px" style="text-align:center;">Never Invoice</th><th width="60px" style="text-align:center;">Invoice Later</th><th width="60px" style="text-align:center;">Edit</th></tr>
    	<? 
		while($ligne = mysqli_fetch_array($res)){
			$i++;
			$ticket = new Ticket($ligne["ticket_id"]);
			$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);
			$duration = duration($ligne['timein'], $ligne['timeout']);
			if($ligne['flatrate']){
				$flatrates[$ligne["ticketID"]] = duration($ligne['timein'], $ligne['timeout'], $flatrates[$ligne["ticketID"]]);
				$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
				$big_total_flatrate_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_flatrate_duration);
			}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
			else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> Incorrect Matrix<br />";
			
			if(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])) $color = 'bgcolor="#dbfb81"';
			else $color = '';
			
			if(
			 ($ligne['timein']!=$ligne['timeout'] || $ligne['flatrate'] 
				|| ($ligne['part1_name'] && !$ligne['invoice_number_part1']) 
				|| ($ligne['part2_name'] && !$ligne['invoice_number_part2']) 
				|| ($ligne['part3_name'] && !$ligne['invoice_number_part3'])
				|| (($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && !$ligne['invoice_number_trip'])
			 ) 
			 && !$ligne['invoice_number_log']
			){
			?>
        	<tr <?=$color?>>
            	<td valign="top">
					<?=$_REQUEST['client_id']=='all'?'<div><nobr></nobr><strong>'.getAccountName($ligne['client_id']).'</strong></div><br />':''?>
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?><br />
                    <div><u>Date</u>: <?=Format::db_datetime($ligne['timein'])?></div>
                	<div><nobr><u>Technician</u>: <?=display_techs($ligne['staff_id'])?></nobr></div>
                    <div><u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?></div>
                    <div><u>Log Reason</u>: <?=getReasonName($ligne['reason'])?></div>
                </td>
            	<td colspan="3" valign="top"><div class="invoice">
                    <?='<i><u>Subject:</u>&nbsp;'.str_replace("\n", "<br />",$ligne['subject']).'</i><br /><br />'?>
					<?//=preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?>
                    <?=str_replace("\n", "<br />",$ligne['description'])?>
                    <?//=Format::display($ligne['description'])?>
                <pre><code><xmp></xmp></code></pre></div></td>
            	<td style="text-align:right;"><nobr><?=$ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span><br />00h 00m':$duration?></nobr></td>
            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="<?=$ligne['client_id']?>" /></td>
            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="no_<?=$ligne['client_id']?>" /></td>
            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="later" checked="checked" /></td>
            	<td style="text-align:center;"><a href="tickets.php?id=<?=$ticket->getId()?>&a=edit" target="_blank">Ticket</a><br /><br /><a href="admin.php?t=dashboard&a=works&id=<?=$ligne['id']?>" target="_blank">Timelog</a></td>
        	</tr>
            <?
			}
			
			
			if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && !$ligne['invoice_number_trip']){
				$big_total_trip++;
				$trips[$ligne['trip']]++;
			}
			
			for($l=1; $l<=3; $l++){
				if($ligne['part'.$l.'_name'] && !$ligne['invoice_number_part'.$l.'']){
					array_push($parts, $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' ('.$ligne['part'.$l.'_price'].' $) ':'').($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:''));
			?>
        	<tr>
            	<td valign="top">
					<?=$_REQUEST['client_id']=='all'?'<div><strong>'.getAccountName($ligne['client_id']).'</strong></div><br />':''?>
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?><br />
                    <div><u>Date</u>: <?=Format::db_datetime($ligne['timein'])?></div>
                	<div><u>Technician</u>: <?=display_techs($ligne['staff_id'])?></div>
                    <div><u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?></div>
                    <div><u>Log Reason</u>: <?=getReasonName($ligne['reason'])?></div>
                </td>
            	<td colspan="3" valign="top" style="color:#C00;"><div style="white-space:normal; text-align:justify;">
                    <?='<i><u>Subject:</u>&nbsp;'.str_replace("\n", "<br />",$ligne['subject']).'</i><br /><br />'?>
                    <strong style="color:#C00;">Part(s)</strong><br />
					<?=$ligne['part'.$l.'_name'].($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:'')?>
                    <? $part_total = $ligne['part'.$l.'_price'] . ' $'; ?> 
                </div></td>
            	<td style="text-align:right;"><nobr><?=$part_total?></nobr></td>
            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="<?=$ligne['client_id']?>" /></td>
            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="no_<?=$ligne['client_id']?>" /></td>
            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="later" checked="checked" /></td>
            	<td style="text-align:center;"><a href="tickets.php?id=<?=$ticket->getId()?>&a=edit" target="_blank">Ticket</a><br /><br /><a href="admin.php?t=dashboard&a=works&id=<?=$ligne['id']?>" target="_blank">Timelog</a></td>
        	</tr>
            <?
				}
			}
    	}
	?>
    		</table>
        </td></tr>
    <tr><td colspan="7">
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
    	<tr><td colspan="2">&nbsp;</td></tr>
    	<tr><td colspan="2">
        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">
            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']).' : ':''?>Invoice  <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></th></tr>
            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?><?=($big_total_flatrate_duration?' <span style="color:#C00; font-weight:100;"> including '.$big_total_flatrate_duration.' Flat Rate</span>':'')?></strong></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div><nobr>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;<strong>&nbsp;&nbsp;&nbsp;'.$flatrates_price[$c].'&nbsp;$</strong></nobr></div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>
            </table>
        <? 
		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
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
		 echo '</table>';
		?>
        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>
        </td></tr>
        <tr><td colspan="2">&nbsp;</td></tr>
        <tr><td colspan="2" align="right"><strong>Invoice Number</strong>:&nbsp;&nbsp;&nbsp;&nbsp;
        <?php $temp = explode('/', $_REQUEST['from']);?>
        <select name="invoice_year"><?php for( $i = 0; $i <= 10; $i++ ) echo '<option value="' . date("Y", strtotime("-".$i." year")) . '" '.($temp[2]==date("Y", strtotime("-".$i." year"))?'selected="selected"':'').'>' .date("Y", strtotime("-".$i." year")) . '</option>'; ?></select>
        <select name="invoice_month"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.(str_pad($temp[0], 2, 0, STR_PAD_LEFT )==str_pad( $i, 2, 0, STR_PAD_LEFT )?'selected="selected"':'').'>' . date( 'F', mktime( 0, 0, 0, $i + 1, 0, 0, 0 ) ) . '</option>'; ?></select>
        -<?=$_REQUEST['client_id']>0?$_REQUEST['client_id']:'[AccountID]'?>
        <input type="hidden" name="invoice_number" value="<?=$_REQUEST['to'].$_REQUEST['from']?>" />
        </td></tr>
        <tr><td colspan="2" align="right"><input name="do" type="hidden" value="bill" /><input name="client_id" type="hidden" value="<?=$_REQUEST['client_id']?>" /><input type="submit" name="submit" value="Invoice <?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']):'all selected'?>" style="background:#CCC;" /></td></tr>
        <tr><td colspan="2">&nbsp;</td></tr>
    </table>
    </td></tr></table>
    
    </td></tr></table>
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table></form>

	<?php 
		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';
	?> 
    
<?php 

}elseif($_REQUEST['a']=='browse' && $_REQUEST['client_id']){  

		$from = $to = $old_ticket_id = $big_total_duration = "";
		$big_total_trip = 0;
		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $parts = array();
		$reason[0] = $assistance[0] = 'ok';
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');
		$display = '';
		while($ligne = mysqli_fetch_array($query)){
			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];
			$reason[$ligne['reason_id']] = $ligne['reason_name'];
		}
		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
		while($ligne = mysqli_fetch_array($query)){
			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];
			$assistance[$ligne['reason_id']] = $ligne['reason_name'];
		}
		
		if($_REQUEST['from'] && $_REQUEST['to']){
			$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";
			$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";
		}
		if($_REQUEST['invoice']) $invoice = " AND (
		timelog.invoice_number_log = '".$_REQUEST['invoice']."' 
		OR (timelog.invoice_number_part1 = '".$_REQUEST['invoice']."' AND timelog.part1_name <> '')
		OR (timelog.invoice_number_part2 = '".$_REQUEST['invoice']."' AND timelog.part2_name <> '')
		OR (timelog.invoice_number_part3 = '".$_REQUEST['invoice']."' AND timelog.part3_name <> '')
		OR (timelog.invoice_number_trip = '".$_REQUEST['invoice']."' AND timelog.trip<>'0') 
		)";
		else $invoice = " AND (
		timelog.invoice_number_log <> '' 
		OR (timelog.invoice_number_part1 <> '' AND timelog.part1_name <> '')
		OR (timelog.invoice_number_part2 <> '' AND timelog.part2_name <> '')
		OR (timelog.invoice_number_part3 <> '' AND timelog.part3_name <> '')
		OR (timelog.invoice_number_trip <> '' AND timelog.trip<>'0') 
		)";
		//$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.subject, ticket.client_id, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation, timelog.invoice_number_log, timelog.invoice_number_trip, timelog.invoice_number_part1, timelog.invoice_number_part2, timelog.invoice_number_part3 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND ticket.client_id='".$_REQUEST['client_id']."' ".$from.$to.$invoice." ORDER BY ticket.ticket_id ASC, timelog.id ASC");
		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.subject, ticket.client_id, 
		timelog.id, timelog.reason, timelog.assistance, 
		timelog.invoice_number_log, GROUP_CONCAT(timelog.timein SEPARATOR ',') AS timeins, GROUP_CONCAT(timelog.timeout SEPARATOR ',') AS timeouts, 
		GROUP_CONCAT(timelog.invoice_number_part1 SEPARATOR ',') AS invoice_number_part1s, GROUP_CONCAT(CONCAT(timelog.part1_name,' ',timelog.part1_description) SEPARATOR ',') AS part1_names, GROUP_CONCAT(timelog.part1_price SEPARATOR ',') AS part1_prices,  
		GROUP_CONCAT(timelog.invoice_number_part2 SEPARATOR ',') AS invoice_number_part2s, GROUP_CONCAT(CONCAT(timelog.part2_name,' ',timelog.part2_description) SEPARATOR ',') AS part2_names, GROUP_CONCAT(timelog.part2_price SEPARATOR ',') AS part2_prices,  
		GROUP_CONCAT(timelog.invoice_number_part3 SEPARATOR ',') AS invoice_number_part3s, GROUP_CONCAT(CONCAT(timelog.part3_name,' ',timelog.part3_description) SEPARATOR ',') AS part3_names, GROUP_CONCAT(timelog.part3_price SEPARATOR ',') AS part3_prices, 
		GROUP_CONCAT(timelog.invoice_number_trip SEPARATOR ',') AS invoice_number_trips, GROUP_CONCAT(timelog.trip SEPARATOR ',') AS trips,
		timelog.creation, timelog.staff_id, timelog.description 
		FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND ticket.client_id='".$_REQUEST['client_id']."' ".$from.$to.$invoice." 
		GROUP BY ticket.ticket_id, timelog.reason, timelog.assistance 
		ORDER BY ticket.ticket_id ASC, timelog.reason ASC, timelog.assistance ASC");
		$rows = mysqli_num_rows($res);
		if($rows){
	?> 
    
    <?php echo '<table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td align="right" colspan="2">&nbsp;'.($_REQUEST['client_id']?'<a href="#"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');"  onClick="SmartPrint(\'print\')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');" onClick="SmartPrint(\'print\')" />':'').'</td></tr></table>
    
    <table id="print" width="100%" cellpadding="2" cellspacing="0" border="0" style="">
		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>'; 
	?> 
    
    <?php $display .= '<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;">'.getAccountName($_REQUEST['client_id']).': Invoice Report '.($_REQUEST['from'] ? date( 'F', mktime( 0, 0, 0, $_REQUEST['from'] + 1, 0, 0, 0 ) ) : '').($_REQUEST['to'] ? ' '.$_REQUEST['to'] : '').'</td></tr>     
         <tr><td colspan=2 class="msg">
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">
            	<tr>
                	<th width="80px" style="text-align:left; display:none;">Invoice #</th>
                    <th width="80px">Ticket</th>
                    <th>Subject</th>
                    <th width="80px">Log Reason</th>
                    <th width="80px">Assistance Type</th>
                    <th width="60px" style="text-align:right;">Sub-total</th></tr>'; 
					
		while($ligne = mysqli_fetch_array($res)){
			
			$i++;
			$ticket = new Ticket($ligne["ticket_id"]);
			
			if($ligne['invoice_number_log']){
			//if($ligne['invoice_number_log'] && !isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])){
				$in = explode(',', $ligne['timeins']);
				$out = explode(',', $ligne['timeouts']);
				$duration = "";
				for($io = 0; $io < count($in); $io++){
					$big_total_duration = duration($in[$io], $out[$io], $big_total_duration);
					if($ligne['flatrate']){
						$flatrates[$ligne["ticketID"]] = duration($in[$io], $out[$io], $flatrates[$ligne["ticketID"]]);
						$big_total_flatrate_duration = duration($in[$io], $out[$io], $big_total_flatrate_duration);
	$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
					}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($in[$io], $out[$io], $matrix[$ligne['reason']][$ligne['assistance']]);
					else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";
					$duration = duration($in[$io], $out[$io], $duration);
				}
				/*$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);
				if($ligne['flatrate']){
					$flatrates[$ligne["ticketID"]] = duration($ligne['timein'], $ligne['timeout'], $flatrates[$ligne["ticketID"]]);
					$big_total_flatrate_duration= duration($ligne['timein'], $ligne['timeout'], $big_total_flatrate_duration);
					$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
				}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
				else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";
				$duration = duration($ligne['timein'], $ligne['timeout']);*/
			    $display .= '<tr '.(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])?' bgcolor="#dbfb81"':'bgcolor=""').'>
            		<td style="text-align:left; display:none;"><nobr><strong>'.strtoupper($ligne['invoice_number_log']).'</strong></nobr></td>
            		<td valign="top"><nobr><strong><a href="tickets.php?id='.$ticket->getId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>
            		<td style="text-align:left;">'.strtoupper($ligne['subject']).'</td>
            		<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>
            		<td style="text-align:left;">'.getReasonName($ligne['assistance']).'</td>
            		<td style="text-align:right;"><nobr>'.($ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span> 00h 00m':$duration).'</nobr></nobr></td>
        		</tr>';
			}
			
			
			$trips_array = explode(',', $ligne['trips']);
			$invoice_number_trip_array = explode(',', $ligne['invoice_number_trips']);
			for($io = 0; $io < count($trips_array); $io++){
				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $trips_array[$io] && $invoice_number_trip_array[$io] && $trips_array[$io]!=15){
					$big_total_trip++;
					$trips[$trips_array[$io]]++;
				}
			}
			/*if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['invoice_number_trip'] && $ligne['trip']!=15){
				$big_total_trip++;
				$trips[$ligne['trip']]++;
			}*/
			
			
			for($l=1; $l<=3; $l++){
				$part_prices_array = explode(',', $ligne['part'.$l.'_prices']);
				$part_names_array = explode(',', $ligne['part'.$l.'_names']);
				$invoice_number_part_array = explode(',', $ligne['invoice_number_part'.$l.'s']);
				for($io = 0; $io < count($part_names_array); $io++){
					if(strlen($part_names_array[$io])>1 && $invoice_number_part_array[$io]){
					array_push($parts, $part_names_array[$io].($part_prices_array[$io]&&$part_prices_array[$io]!='0.00'?' ('.$part_prices_array[$io].' $) ':''));
					$part_total = $part_prices_array[$io] . ' $';
					$display .= '<tr>
            			<td style="text-align:left; display:none;"><nobr><strong>'.strtoupper($invoice_number_part_array[$io]).'</strong></nobr></td>
            			<td valign="top"><nobr><strong><a href="tickets.php?id='.$ticket->getId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>
            			<td style="text-align:left;"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong>: '.$part_names_array[$io].'</div></td>
            			<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>
            			<td style="text-align:left;">'.getReasonName($ligne['assistance']).'</td>
            			<td style="text-align:right;"><nobr>-</nobr></td>
        		</tr>';
					}
				}
			}
			/*for($l=1; $l<=3; $l++){
				if($ligne['part'.$l.'_name'] && $ligne['invoice_number_part'.$l.'']){
					array_push($parts, $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' ('.$ligne['part'.$l.'_price'].' $) ':'').($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:''));
					$part_total = $ligne['part'.$l.'_price'] . ' $';
					$display .= '<tr>
            			<td style="text-align:left;"><nobr><strong>'.strtoupper($ligne['invoice_number_part'.$l.'']).'</strong></nobr></td>
            			<td valign="top"><nobr><strong>Ticket # '.$ticket->getExtId().'</strong></nobr></td>
            			<td style="text-align:left;"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong>: '.$ligne['part'.$l.'_name'].($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:'').'</div></td>
            			<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>
            			<td style="text-align:left;">'.getReasonName($ligne['assistance']).'</td>
            			<td style="text-align:right;"><nobr>'.$part_total.'</nobr></td>
        		</tr>';
				}
			}*/
    	}
		$display .= '</table></td></tr>';
		?>
        
    	<tr><td colspan="2">
        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">
            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=getAccountName($_REQUEST['client_id'])?> : Invoice Report  <?=($_REQUEST['from'] ? date( 'F', mktime( 0, 0, 0, $_REQUEST['from'] + 1, 0, 0, 0 ) ) : '').($_REQUEST['to'] ? ' '.$_REQUEST['to'] : '')?></th></tr>
            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?><?=($big_total_flatrate_duration?' <span style="color:#C00; font-weight:100;"> including '.$big_total_flatrate_duration.' Flat Rate</span>':'')?></strong></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div><nobr>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;<strong>&nbsp;&nbsp;&nbsp; &nbsp; </strong></nobr></div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>
            </table>
        <?	
		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
		 $j = 0;
		 foreach($reason as $c1=>$v1){
			 echo '<tr>';
			 $i = 0;
			 foreach($assistance as $c2=>$v2){
				 if($_REQUEST['client_id'] && $c1 && $c2) $color = isInContract($_REQUEST['client_id'], $c1, $c2) ? 'background-color:#dbfb81;' : 'background-color:#ff6560;';
				 else $color = '';
				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC; '.$color.'"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';
				 $i++;
				 $j++;
			 }
			 $k++;
			 echo '</tr>';
		 }
		 echo '</table>';
		?>
        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>
        </td></tr>
        <tr><td colspan="2">&nbsp;</td></tr>
    	<?=$display?>
    	<tr><td colspan="2">&nbsp;</td></tr>
    </table>
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>

	<?php 
		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';
	?> 
    
<?php 
}elseif($_REQUEST['a']=='edit' && $_REQUEST['invoice']){  ?>
<script>
function equalizer(path,choice){
	//alert(path+choice);
	if(choice != '1' && document.getElementById(path+'1')) document.getElementById(path+'1').checked = false;
	if(choice != '2' && document.getElementById(path+'2')) document.getElementById(path+'2').checked = false;
	if(choice != '3' && document.getElementById(path+'3')) document.getElementById(path+'3').selectedIndex = 0;
}
</script>
<form id="invoice_form" name="invoice" action="admin.php?t=invoicing&a=<?=$_REQUEST['a']?>&client_id=<?=$_REQUEST['client_id']?>&from=<?=$_REQUEST['from']?>&to=<?=$_REQUEST['to']?>" method="post">
     <?php 
		$from = $to = $old_ticket_id = $big_total_duration = "";
		$big_total_trip = 0;
		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $parts = array();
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
		if($_REQUEST['invoice']=='noinvoices') $quer = "SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation, invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to." AND (
		timelog.invoice_number_log LIKE 'noinvoice%' 
		OR (timelog.invoice_number_part1 LIKE 'noinvoice%' AND timelog.part1_name <> '')
		OR (timelog.invoice_number_part2 LIKE 'noinvoice%' AND timelog.part2_name <> '')
		OR (timelog.invoice_number_part3 LIKE 'noinvoice%' AND timelog.part3_name <> '')
		OR (timelog.invoice_number_trip LIKE 'noinvoice%' AND timelog.trip<>'0') 
		) ORDER BY ticket.ticket_id ASC, timelog.id ASC";
		else $quer = "SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation, invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to." AND (
		timelog.invoice_number_log = '".$_REQUEST['invoice']."' 
		OR (timelog.invoice_number_part1 = '".$_REQUEST['invoice']."' AND timelog.part1_name <> '')
		OR (timelog.invoice_number_part2 = '".$_REQUEST['invoice']."' AND timelog.part2_name <> '')
		OR (timelog.invoice_number_part3 = '".$_REQUEST['invoice']."' AND timelog.part3_name <> '')
		OR (timelog.invoice_number_trip = '".$_REQUEST['invoice']."' AND timelog.trip<>'0') 
		) ORDER BY ticket.ticket_id ASC, timelog.id ASC";
		$res = db_query($quer);
		$rows = mysqli_num_rows($res);
	?> 
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table>
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">
		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"><?=$_REQUEST['client_id']=='all'?'All Clients':getAccountName($_REQUEST['client_id'])?> : Invoices <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>     
        <tr><td colspan=2 class="msg">
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">
            	<tr><th width="220px">Ticket Summary</th><th colspan="3">Description</th><th width="60px" style="text-align:right;">Total</th>
                <th width="80px" style="text-align:center;">Remove And Never Invoice</th><th width="80px" style="text-align:center;">Remove And Never Later</th><th width="80px" style="text-align:center;">Move To Invoice</th></tr>
    	<? 
		$invoices = array();
		while($ligne = mysqli_fetch_array($res)){
			$i++;
			$ticket = new Ticket($ligne["ticket_id"]);
			if(!$invoices[$ligne['client_id']]){
				$query_invoices = db_query('SELECT invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3 FROM ' . TIME_LOG_TABLE . ' WHERE (invoice_number_log <> "" OR invoice_number_trip <> "" OR invoice_number_part1 <> "" OR invoice_number_part2 <> "" OR invoice_number_part3 <> "")  AND (invoice_number_log LIKE "%-'.$ligne['client_id'].'" OR invoice_number_trip LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part1 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part2 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part3 LIKE "%-'.$ligne['client_id'].'")');
				$temp_invoices = array();
				while($ligne_invoices = mysqli_fetch_array($query_invoices)) {
					if($ligne_invoices['invoice_number_log']) array_push($temp_invoices, $ligne_invoices['invoice_number_log']);
					elseif($ligne_invoices['invoice_number_trip']) array_push($temp_invoices, $ligne_invoices['invoice_number_trip']);
					elseif($ligne_invoices['invoice_number_part1']) array_push($temp_invoices, $ligne_invoices['invoice_number_part1']);
					elseif($ligne_invoices['invoice_number_part2']) array_push($temp_invoices, $ligne_invoices['invoice_number_part2']);
					elseif($ligne_invoices['invoice_number_part3']) array_push($temp_invoices, $ligne_invoices['invoice_number_part3']);
				}
				$invoices[$ligne['client_id']] = array_unique($temp_invoices);
				sort($invoices[$ligne['client_id']]);
			}
		?>
            
			<?
			if($ligne['flatrate'] && ($ligne['invoice_number_log']==$_REQUEST['invoice'] || substr($ligne['invoice_number_log'], 0, 9)=="noinvoice")){
				$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
				$duration = duration($ligne['timein'], $ligne['timeout']);
				$flatrates[$ligne["ticketID"]] = $total_duration;
				$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
			?>
        	<tr>
            	<td valign="top">
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>
                	<nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;">
					<?=preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?>
                    <u>Trip</u>: <?=$ligne['trip']?getReasonName($ligne['trip']):'-'?>
					<?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']?'<br /><strong>Part(s)</strong><br /> ':''?>
					<?=$ligne['part1_name']?$ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:''):''?>
                    <?=$ligne['part2_name']?($ligne['part1_name']?'<br /> '.$ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:''):''):''?>
                    <?=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?'<br /> '.$ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:''):''):''?>
                </div></td>
            	<td style="text-align:right;"><nobr><?=$duration?></nobr></td>
                <td style="text-align:center;"><input id="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" onchange="equalizer('flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" size="9" style="width:60px; text-align:right;" /></td>
                <td style="text-align:center;"><input id="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" size="9" onchange="equalizer('flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" style="width:60px; text-align:right;" /></td>
            	<td style="text-align:center;"><input name="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?php $pieces = explode('-', $ligne['invoice_number_flate']); echo $pieces[0]?>"/><?=$ligne['invoice_number_flate']?>
                <select id="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('flate_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_flate']?>"><?=strtoupper($ligne['invoice_number_flate'])?></option>
                <?php
				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_flate']));
				foreach($temp as $value){ ?>
                     <option value="<?=$value?>"><?=strtoupper($value)?></option>
       			<? } ?>
                </select></td>
        	</tr>
			<?
			}elseif(($ligne['invoice_number_log']==$_REQUEST['invoice'] || substr($ligne['invoice_number_log'], 0, 9)=="noinvoice") && $ligne['reason'] && $ligne['assistance']){
				$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);
				$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
				$duration = duration($ligne['timein'], $ligne['timeout']);
				$matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
				
			?>
        	<tr>
            	<td valign="top">
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>
                	<nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;">
					<?=preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?>
                </div></td>
            	<td style="text-align:right;"><nobr><?=$duration?></nobr></td>
                <td style="text-align:center;"><input id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" size="9" style="width:60px; text-align:right;" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" /></td>
                <td style="text-align:center;"><input id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" size="9" style="width:60px; text-align:right;" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" /></td>
            	<td style="text-align:center;"><input name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?php $pieces = explode('-', $ligne['invoice_number_log']); echo $pieces[0]?>"/>
                <select id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_log']?>"><?=strtoupper($ligne['invoice_number_log'])?></option>
                <?php
				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_log'], 'noinvoice-'.$ligne['client_id']));
				foreach($temp as $value){ ?>
                     <option value="<?=$value?>"><?=strtoupper($value)?></option>
       			<? } ?>
                </select></td>
        	</tr>
			<?
			}elseif($ligne['invoice_number_log']==$_REQUEST['invoice'] || substr($ligne['invoice_number_log'], 0, 9)=="noinvoice") $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['invoice_number_log']." - ".$ligne['description']." --> LOG IGNORED --> Incorrect Matrix<br />";
			
			if($ligne['part1_name'] && !$ligne['flatrate'] && ($ligne['invoice_number_part1']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part1'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:''));
			?>
        	<tr>
            	<td valign="top">
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>
                	<nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong><br />
					<?=$ligne['part1_name'].($ligne['part1_description']?': '.$ligne['part1_description']:'')?>
                    <? $part_total = $ligne['part1_price'] . ' $'; ?> 
                </div></td>
            	<td style="text-align:center;">-</td>
                <td style="text-align:center;"><input id="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" onchange="equalizer('part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" size="9" style="width:60px; text-align:right;" /></td>
                <td style="text-align:center;"><input id="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" size="9" onchange="equalizer('part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" style="width:60px; text-align:right;" /></td>
            	<td style="text-align:center;"><input name="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?php $pieces = explode('-', $ligne['invoice_number_part1']); echo $pieces[0]?>" />
                <select id="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('part1_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_part1']?>"><?=strtoupper($ligne['invoice_number_part1'])?></option>
                <?php
				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_part1'], 'noinvoice-'.$ligne['client_id']));
				foreach($temp as $value){ ?>
                     <option value="<?=$value?>"><?=strtoupper($value)?></option>
       			<? } ?>
                </select></td>
        	</tr>
            <?
			}elseif($ligne['part1_name'] && ($ligne['invoice_number_part1']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part1'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:''));
			}
			
			if($ligne['part2_name'] && !$ligne['flatrate'] && ($ligne['invoice_number_part2']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part2'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:''));
			?>
        	<tr>
            	<td valign="top">
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>
                	<nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong><br />
					<?=$ligne['part2_name'].($ligne['part2_description']?': '.$ligne['part2_description']:'')?>
                    <? $part_total = $ligne['part2_price'] . ' $'; ?> 
                </div></td>
            	<td style="text-align:center;">-</td>
                <td style="text-align:center;"><input id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" size="9" style="width:60px; text-align:right;" /></td>
                <td style="text-align:center;"><input id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" size="9" style="width:60px; text-align:right;" /></td>
            	<td style="text-align:center;"><input name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?php $pieces = explode('-', $ligne['invoice_number_part2']); echo $pieces[0]?>"/>
                <select id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_part2']?>"><?=strtoupper($ligne['invoice_number_part2'])?></option>
                <?php
				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_part2'], 'noinvoice-'.$ligne['client_id']));
				foreach($temp as $value){ ?>
                     <option value="<?=$value?>"><?=strtoupper($value)?></option>
       			<? } ?>
                </select></td>
        	</tr>
            <?
			}elseif($ligne['part2_name'] && ($ligne['invoice_number_part2']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part2'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:''));
			}
			
			if($ligne['part3_name'] && !$ligne['flatrate'] && ($ligne['invoice_number_part3']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part3'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:''));
			?>
        	<tr>
            	<td valign="top">
                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>
                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>
                	<nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong><br />
					<?=$ligne['part3_name'].($ligne['part3_description']?': '.$ligne['part3_description']:'')?>
                    <? $part_total = $ligne['part3_price'] . ' $'; ?> 
                </div></td>
            	<td style="text-align:center;">-</td>
                <td style="text-align:center;"><input id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="part3_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" size="9" style="width:60px; text-align:right;" /></td>
                <td style="text-align:center;"><input id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="part3_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" size="9" style="width:60px; text-align:right;" /></td>
            	<td style="text-align:center;"><input name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?php $pieces = explode('-', $ligne['invoice_number_part2']); echo $pieces[0]?>"/>
                <select id="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('part2_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_part2']?>"><?=strtoupper($ligne['invoice_number_part2'])?></option>
                <?php
				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_part2'], 'noinvoice-'.$ligne['client_id']));
				foreach($temp as $value){ ?>
                     <option value="<?=$value?>"><?=strtoupper($value)?></option>
       			<? } ?>
                </select></td>
        	</tr>
            <?
			}elseif($ligne['part3_name'] && ($ligne['invoice_number_part2']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part3'], 0, 9)=="noinvoice")){
				array_push($parts, $ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:''));
			}
			
			if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && !$ligne['flatrate'] && ($ligne['invoice_number_trip']==$_REQUEST['invoice'] || substr($ligne['invoice_number_trip'], 0, 9)=="noinvoice")){
				$big_total_trip++;
				$trips[$ligne['trip']]++;
			}elseif(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && ($ligne['invoice_number_trip']==$_REQUEST['invoice'] || substr($ligne['invoice_number_trip'], 0, 9)=="noinvoice")){
				$big_total_trip++;
				$trips[$ligne['trip']]++;
			}
			
        	//if($i==$rows) echo '<tr><td colspan="2" style="border-left:0; border-bottom:0;">&nbsp;</td><td colspan="3" style="text-align:right;"><strong>TIME TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr>';
			if($i==$rows) echo '</table></td></tr>';   
            ?> 
    <? }
	?>
    <tr><td colspan="6">
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
    	<tr><td colspan="2">&nbsp;</td></tr>
    	<tr><td colspan="2">
        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">
            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=getAccountName($_REQUEST['client_id'])?> : Invoice  <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></th></tr>
            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?></strong></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div><nobr>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;<strong>&nbsp;&nbsp;&nbsp;'.$flatrates_price[$c].'&nbsp;$</strong></nobr></div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>
            </table>
        <? 
		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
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
		 echo '</table>';
		?>
        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>
        </td></tr>
        <tr><td colspan="2">&nbsp;</td></tr>
        <tr><td colspan="2" align="right"><input type="hidden" name="client_id" value="<?=$_REQUEST['client_id']?>" /><input name="do" type="hidden" value="bill_edit" /><input name="invoice" type="hidden" value="<?=$_GET['invoice']?>" /><input type="submit" name="submit" value="UPDATE" style="background:#CCC;" /></td></tr>
        <tr><td colspan="2">&nbsp;</td></tr>
    </table>
    </td></tr></table>
    
    </td></tr></table>
    
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>
    </table></form>  
<?php 

}elseif($_REQUEST['a']=='to_invoice'){
	if($_REQUEST['from'] && $_REQUEST['to']){
		$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";
		$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";
	}
	$client = $_REQUEST['client_id'] != "all" ? " AND ticket.client_id='".$_REQUEST['client_id']."'" : "";
	$query = "SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.account_name FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, ".CLIENT_TABLE." client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id ".$from.$to.$client."
		AND (
			   (timelog.invoice_number_log = '' AND timelog.timein<>timelog.timeout)
			OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')
			OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')
			OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')
			OR (timelog.invoice_number_log = '' AND ticket.flatrate <> '')
		) GROUP BY client.client_id ORDER BY client.account_name ASC";
	$query = "SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.account_name FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, ".CLIENT_TABLE." client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id ".$from.$to.$client."
		AND (
			   (timelog.invoice_number_log <> '' AND timelog.timein<>timelog.timeout)
			OR (timelog.invoice_number_part1 <> '' AND timelog.part1_name <> '')
			OR (timelog.invoice_number_part2 <> '' AND timelog.part2_name <> '')
			OR (timelog.invoice_number_part3 <> '' AND timelog.part3_name <> '')
			OR (timelog.invoice_number_log <> '' AND ticket.flatrate <> '')
		) GROUP BY client.client_id ORDER BY client.account_name ASC";
	$res = db_query($query);
	if(mysqli_num_rows($res)){
	?>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="3" style="color:#333; padding:5px 5px;">Active Clients<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>
		<tr><th align="left">Account ID</th><th align="left">Account Name</th><th>Invoice Report</th></tr>
	<?php
		$from = $_REQUEST['to'].'-'.$_REQUEST['from'].'-01';
		$to = $_REQUEST['to'].'-'.$_REQUEST['from'].'-31';
		$from = $_REQUEST['from'].'/01/'.$_REQUEST['to'];
		$to = $_REQUEST['from'].'/31/'.$_REQUEST['to'];
		while($ligne = mysqli_fetch_array($res)){
			echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'">
				<tr>
					<td><a href="admin.php?t=clients&a=manager&id='.$ligne["client_id"].'" target="_blank">'.$ligne["account_id"].'</a></td>
					<td><nobr><strong><a href="admin.php?t=invoicing&a=browse&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.$ligne["account_name"].'</a></strong></nobr></td>
					<td align="center"><a href="admin.php?t=invoicing&a=browse&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">Report</a></td>
				</tr>
			</tbody>';
		}
	?>
    </table>
    <table width="100%" cellpadding="2" cellspacing="0" border="0">
		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>
    </table>
<?php 
	}
}
?>
<?php /**/?>  