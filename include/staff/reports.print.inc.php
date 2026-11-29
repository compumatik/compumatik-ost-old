<?php

//if(!$ticket->getId() or (!$thisuser->canAccessDept($ticket->getDeptId()) and $thisuser->getId()!=$ticket->getStaffId())) die('Access Denied');

?>

<script language="JavaScript" type="text/JavaScript" src="../js/smartprint.js"></script>



<table width="100%" cellpadding="2" cellspacing="0" border="0">
    <tr>
        <td colspan="3" align="right" valign="bottom">&nbsp;<?php  if($_REQUEST['id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?>
        </td>
    </tr>
</table>

<?php 
if($_REQUEST['id']){
	$id = $_REQUEST['id'];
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
                			<th>Address:</th>
                			<td><?php  echo $ticket->getAccountAddress(); ?></td>
            			</tr>
            			<tr>
                			<th>Tel / Distance:</th>
                			<td><?php echo getAccountTel($ticket->getAccountId())?getAccountTel($ticket->getAccountId()):'-'; ?> / <?php  echo getAccountDistance($ticket->getAccountId()); ?></td>
            			</tr>
            			<tr>
                			<th>Name / Email:</th>
                			<td>
							<?=Format::htmlchars($ticket->getName())?><?php echo $ticket->getName()!=$ticket->getEmail() ? ' / '.$ticket->getEmail() : '';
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
                	
                	
                	
                	<tr><td><? //=Format::display($msg_row['message'])?><?=preg_replace($search, $replace, $msg_row['message'])?>&nbsp;</td></tr>
		    	</table>
            	<? $sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.staff_id,log.outsource,count(attach_id) as attachments FROM '.TICKET_RESPONSE_TABLE.' resp '. ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ". ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".  ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($ticket->getId()).  ' GROUP BY resp.response_id ORDER BY created';
		    	$resp =db_query($sql);
		    	while ($resp_row = db_fetch_array($resp)) {
                	$respID=$resp_row['response_id'];
                ?>
    		    	<table align="center" class="response" cellspacing="0" cellpadding="1" width="100%" border=0>
    		        	<tr><th><? //olfak=Format::db_daydatetime($resp_row['created'])?><?=Format::db_daydatetime($resp_row['timein'])?>&nbsp;-&nbsp;<?=display_techs($resp_row['staff_id'], $resp_row['outsource'])?><? //=$resp_row['staff_name']?></th><th style="width:150px; text-align:right;"><?=duration($resp_row['timein'], $resp_row['timeout'])?></th></tr>
                    	<? if($resp_row['attachments']>0){ ?><tr class="header"> <td colspan="2"><?=$ticket->getAttachmentStr($respID,'R')?></td></tr><? } ?>
			        	<tr><td colspan="2"><? //=Format::display($resp_row['response'])?><?=$resp_row['response']?></td></tr>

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
								 list($dat, $tim) = explode(' ', $ligne['creation']);
						   ?>
                     			<tr>
                                	<td><nobr><?=$dat?></nobr></td>
                                	<td><nobr><?=display_techs($ligne['staff_id'], $ligne['outsource'])?><? //=display_techs($ligne['staff_id'])?></nobr></td>
                                    <td colspan="3"><? //=str_replace("\n", "<br />",$ligne['description'])?><? //=highlight_string($ligne['description'], true)?><?=$ligne['description']?>
					<?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']?'<br /><strong>Part(s)</strong>: ':''?>
					<?=$ligne['part1_name']?$ligne['part1_name'].'':''?>
                    <?=$ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name']:''):''?>
                    <?=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name']:''):''?></td>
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

