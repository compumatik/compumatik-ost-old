
    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">
    
		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>
		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"><?=$report_title;?></td></tr>
    	<? 
		while($ligne = mysqli_fetch_array($res)){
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
        
        <tr><td colspan=2 style="font-size:10px; color:#000; font-weight:100; font-style:italic; text-overflow: ellipsis; word-wrap:break-word; width:950px;">
        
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
	    		//get messages
        		$sql='SELECT msg.msg_id,msg.created,msg.message,count(attach_id) as attachments  FROM '.TICKET_MESSAGE_TABLE.' msg '.
            	' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type='M' ".
            	' WHERE  msg.ticket_id='.db_input($ligne["ticket_id"]).
            	' GROUP BY msg.msg_id ORDER BY created'; 
	    		$msgres =db_query($sql);
	    		while ($msg_row = db_fetch_array($msgres)) {
		    	?>
                	
                	
                <?php
				//olfak
				$images = array();
				$sql_images ='SELECT attach_id, file_name FROM '.TICKET_ATTACHMENT_TABLE. ' WHERE deleted=0 AND ticket_id='.db_input($ligne["ticket_id"]).' AND ref_id='.db_input($msg_row['msg_id']).' AND ref_type='.db_input('M');
        		$res_images=db_query($sql_images);
        		if($res_images && db_num_rows($res_images)){
            		while(list($attach_id, $file_name)=db_fetch_row($res_images)){
						$extension = strtolower(substr($file_name,-3));
						if(strtolower($extension)=='gif' || strtolower($extension)=='png' || strtolower($extension)=='jpg'){
							$hash=MD5($ligne["ticket_id"]*$msg_row['msg_id'].session_id());
							$images[$file_name] = 'attachment2.php?id='.$attach_id.'&ref='.$hash.'';
						}
            		}
        		}
				//print_r($images);
				//foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val.'?', $msg_row['message']);
				foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);
				?>
                	
                	
                	
                	<br /><u><?=Format::db_daydatetime($msg_row['created'])?></u> <div style="border-bottom:1px solid #CCC;"><? //=Format::display($msg_row['message'])?><?//=str_replace(CHR(10), '<br />', $msg_row['message'])?><?=preg_replace($search, $replace, $msg_row['message'])?></div>
            	<?
            //get answers for messages

            /*$sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,count(attach_id) as attachments FROM '.TICKET_RESPONSE_TABLE.' resp '.



                ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ".

                ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".

                ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($id).

                ' GROUP BY resp.response_id ORDER BY created';

		    $resp =db_query($sql);

		    while ($resp_row = db_fetch_array($resp)) {

                $respID=$resp_row['response_id'];

                ?>

    		    <table align="center" class="response" cellspacing="0" cellpadding="1" width="100%" border=0>

    		        <tr><th><?=Format::db_daydatetime($resp_row['created'])?>&nbsp;-&nbsp;<?=$resp_row['staff_name']?></th><th style="width:150px; text-align:right;"><?=duration($resp_row['timein'], $resp_row['timeout'])?></th></tr>

                    <? if($resp_row['attachments']>0){ ?>

                    <tr class="header">

                        <td colspan="2"><?=$ticket->getAttachmentStr($respID,'R')?></td></tr>

                    <? } ?>

			        <tr><td colspan="2"> <?=Format::display($resp_row['response'])?></td></tr>

		        </table>

	        <? }

            $msgid = $msg_row['msg_id'];*/

	    }?>
                
                
        </td></tr>
        <tr><td colspan=2 class="msg">
         	<!--<a class="Icon note" href="#" onClick="return false;">Time Entries</a> -->
         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><tr><th colspan=6><a class="Icon note" href="#" onClick="return false;">Time Entries</a></th></tr><tr><!--<th width="100px">Date</th> --><th width="220px">Technician</th><th colspan="3">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="60px" style="text-align:right;">Duration</th></tr>
    	<? }
			//$ligne['part1_name'] ? array_push($parts, $ligne['part1_name']) : '';
			//$ligne['part2_name'] ? array_push($parts, $ligne['part2_name']) : '';
			//$ligne['part3_name'] ? array_push($parts, $ligne['part3_name']) : '';
			
			$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
			$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);
			if($ligne['flatrate']){
				$big_total_flatrate_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_flatrate_duration);
				$flatrates[$ligne["ticketID"]] = $total_duration;
				$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];
				$flatrates_comment[$ligne["ticketID"]] = $ligne['flatcomment'];
				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15){
					$big_total_trip++;
					$trips[$ligne['trip']]++;
					$flatrates_trips[$ligne['trip']]++;
				}
				/*$ligne['part1_name'] ? array_push($parts, '<span style="color:#C00; font-size:bold">Flat Rate</span> '.$ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' (<span style="text-decoration:line-through;">'.$ligne['part1_price'].' $</span>) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:'')) : '';
				$ligne['part2_name'] ? array_push($parts, '<span style="color:#C00; font-size:bold">Flat Rate</span> '.$ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' (<span style="text-decoration:line-through;">'.$ligne['part2_price'].' $</span>) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:'')) : '';
				$ligne['part3_name'] ? array_push($parts, '<span style="color:#C00; font-size:bold">Flat Rate</span> '.$ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' (<span style="text-decoration:line-through;">'.$ligne['part3_price'].' $</span>) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:'')) : '';*/
				$ligne['part1_name'] ? array_push($parts, $ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:'')) : '';
				$ligne['part2_name'] ? array_push($parts, $ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:'')) : '';
				$ligne['part3_name'] ? array_push($parts, $ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:'')) : '';
			}elseif($ligne['reason'] && $ligne['assistance']){
				 $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);
				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15){
					$big_total_trip++;
					$trips[$ligne['trip']]++;
				}
				$ligne['part1_name'] ? array_push($parts, $ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:'')) : '';
				$ligne['part2_name'] ? array_push($parts, $ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:'')) : '';
				$ligne['part3_name'] ? array_push($parts, $ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:'')) : '';
			}else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";
			$duration = duration($ligne['timein'], $ligne['timeout']);
			$pieces = explode('h', $duration);
			$h = $pieces[0];
			$pieces = explode('min', trim($pieces[1]));
			$min = $pieces[0];
			list($dat, $tim) = explode(' ', $ligne['creation']);
								 
		?>
        	<tr>
            	<!--<td><nobr><?=$dat?></nobr></td> -->
            	<td valign="top">
                	<div><nobr><strong><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></strong></nobr></div>
                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />
                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />
                    <u>Trip</u>: <?=$ligne['trip']?getReasonName($ligne['trip']):'-'?>
                </td>
            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify; text-overflow: ellipsis; word-wrap:break-word; width:530px;">
					<? // =preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?><? //=highlight_string($ligne['description'], true)?>
                    <?=$ligne['description']?><br />
					<div style="color:#C00;"><?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']?'<br /><strong style="color:#C00;">Part(s)</strong><br /> ':''?>
					<?=$ligne['part1_name']?$ligne['part1_name'].($ligne['part1_price']&&$ligne['part1_price']!='0.00'?' ('.$ligne['part1_price'].' $) ':'').($ligne['part1_description']?': '.$ligne['part1_description']:''):''?>
                    <?=$ligne['part2_name']?($ligne['part1_name']?'<br /> '.$ligne['part2_name'].($ligne['part2_price']&&$ligne['part2_price']!='0.00'?' ('.$ligne['part2_price'].' $) ':'').($ligne['part2_description']?': '.$ligne['part2_description']:''):''):''?>
                    <?=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?'<br /> '.$ligne['part3_name'].($ligne['part3_price']&&$ligne['part3_price']!='0.00'?' ('.$ligne['part3_price'].' $) ':'').($ligne['part3_description']?': '.$ligne['part3_description']:''):''):''?></div>
                </div></td>
            	<td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>
            	<td style="text-align:right;"><nobr><?=$duration?></nobr></td>
        	</tr>
            <?
        	if($i==$rows) echo '<tr><td colspan="4" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr></table></td></tr>';  
            ?> 
    <? }
	?>
    	<tr><td colspan="2">&nbsp;</td></tr> 
    	<tr><td colspan="2">
        		<?php
                if(getAccountContract($_REQUEST['client_id'])){
					
					$ass3 = $rea3 = $colors = array();
					$rea = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "reason" order by reason_name ASC');
					while($rea2 = mysqli_fetch_array($rea)) $rea3[$rea2['reason_id']] = ucwords($rea2['reason_name']);
					$ass = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "assistance" order by reason_name ASC');
					while($ass2 = mysqli_fetch_array($ass)) $ass3[$ass2['reason_id']] = ucwords($ass2['reason_name']);
					
					$sps = db_query('SELECT contract_assistance, contract_reason, contract_id, contract_name, contract_nicename FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ('.getAccountContract($_REQUEST['client_id']).') ORDER BY contract_name ASC');
					while(list($contract_assistance, $contract_reason, $contract_id, $contract_name, $contract_nicename)=db_fetch_row($sps)){
						$t1 = explode(',', $contract_reason);
						$t2 = explode(',', $contract_assistance);
						foreach($t1 as $vv1) foreach($t2 as $vv2) $colors[$vv1][$vv2] = 'dbfb81';
						$i = 0;
						echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;<u>'.($contract_nicename?$contract_nicename:$contract_name).'</u>: ';
						foreach($ass3 as $reason_id=>$value) echo '<span style="color:'.(in_array($reason_id,$t2)?'dbfb81':'#ff6560').'; font-weight:100; padding:0 5px 0 5px;">'.$value.'</span>'.($i++!=(count($ass3)-1)?'|':'');
						echo '<br />';
					}
					
					foreach($rea3 as $vv1=>$v1) foreach($ass3 as $vv2=>$v2) if($colors[$vv1][$vv2]!='dbfb81') $colors[$vv1][$vv2] = '#ff6560';
					
				}
				//print_r($colors); #b8ec28 #e1241e
				?>
        </td></tr> 
    	<tr><td colspan="2">&nbsp;</td></tr> 
    	<tr><td colspan="2">&nbsp;</td></tr> 
    	<tr><td colspan="2">
        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">
            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=$report_title;?></th></tr>
            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?><?=($big_total_flatrate_duration?' <span style="color:#C00; font-weight:100;"> including '.$big_total_flatrate_duration.' Flat Rate</span>':'')?></strong></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? 
				if($big_total_trip) foreach($trips as $c=>$v){
					/*echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.($v-intval($flatrates_trips[$c])).')&nbsp;</div>'; 
					if($flatrates_trips[$c]) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' <span style="color:#C00; font-size:bold;">Flat Rate</span> ('.$flatrates_trips[$c].')&nbsp;</div>';*/
					echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.($v).')&nbsp;</div>'; 
					}
				?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.'&nbsp;&nbsp;&nbsp;<strong>('.$v.')&nbsp;&nbsp;&nbsp;'.$flatrates_price[$c].'&nbsp;$'.($flatrates_comment[$c]?'&nbsp;&nbsp;&nbsp;(Comment: '.$flatrates_comment[$c].')':'').'&nbsp;</strong></div>'; ?></th></tr>
        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC; color:#C00;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>
            </table>
        <? 
		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';
		 $j = 0;
		 foreach($reason as $c1=>$v1){
			 echo '<tr>';
			 $i = 0;
			 foreach($assistance as $c2=>$v2){
				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC; background-color:'.$colors[$c1][$c2].'; color:#FFF;"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>'; 
				 //echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC"><strong style="color:'.$colors[$c1][$c2].';">'.$matrix[$c1][$c2].$c1.' '.$c2.'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';
				 // style="color:'.($colors[$c1][$c2]?'#000':'').';"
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
    </table>