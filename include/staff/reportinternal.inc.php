<?php

//Note that ticket is initiated in tickets.php.

if(!defined('OSTSCPINC') || !@$thisuser->isStaff() || !is_object($ticket) ) die('Invalid path');

if(!$ticket->getId() or (!$thisuser->canAccessDept($ticket->getDeptId()) and $thisuser->getId()!=$ticket->getStaffId())) die('Access Denied');



$info=($_POST && $errors)?Format::input($_POST):array(); //Re-use the post info on error...savekeyboards.org



//Auto-lock the ticket if locking is enabled..if locked already simply renew it.

if($cfg->getLockTime() && !$ticket->acquireLock())

    $warn.='Unable to obtain a lock on the ticket';



//We are ready baby...lets roll. Akon rocks! 

$dept  = $ticket->getDept();  //Dept

$staff = $ticket->getStaff(); //Assiged staff.

$lock  = $ticket->getLock();  //Ticket lock obj

$id=$ticket->getId(); //Ticket ID.



if($staff)

    $warn.='&nbsp;&nbsp;<span class="Icon assignedTicket">Ticket is assigned to '.$staff->getName().'</span>';

if(!$errors['err'] && ($lock && $lock->getStaffId()!=$thisuser->getId()))

    $errors['err']='This ticket is currently locked by another staff member!';

if(!$errors['err'] && ($emailBanned=BanList::isbanned($ticket->getEmail())))

    $errors['err']='Email is in banlist! Must be removed before any reply/response';    

if($ticket->isOverdue())

    $warn.='&nbsp;&nbsp;<span class="Icon overdueTicket">Marked overdue!</span>';

    

?>

<table width="100%" cellpadding="2" cellspacing="0" border="0">

    <tr>

        <td class="msg" width=50%>

            Ticket #<?=$ticket->getExtId()?>&nbsp;<a href="tickets.php?id=<?=$id?>" title="Reload"><span class="Icon refresh">&nbsp;</span></a></td>



        <td class="msg" width=50%>

            <? if($thisuser->canEditTickets() || ($thisuser->isManager() && $dept->getId()==$thisuser->getDeptId())) { ?>

             <a href="tickets.php?id=<?=$id?>&a=edit" title="Edit Ticket" class="Icon editTicket">Edit Ticket</a>

            <?}?>

        </td>

    </tr>

    <tr>

     <td width=50% valign="top">	

		<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>

			<tr>

				<th>Status:</th>

				<td><?=$ticket->getStatus()?></td>

			</tr>

			<tr>

        		<th>Priority:</th>

        		<td><?=$ticket->getPriority()?></td>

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

		</table>

     </td>

     <td width=50% valign="top">

        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>

            <tr>

                <th>Account:</th>

                <td><strong><?php  echo $ticket->getAccountName(); ?></strong></td>

            </tr>

            <tr>

                <th>Name:</th>

                <td><?=Format::htmlchars($ticket->getName())?></td>

            </tr>

            <tr>

                <th>Email:</th>

                <td><?php 

                    echo $ticket->getEmail();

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

                <td><?=$ticket->getOnBehalfOf()?></td>

            </tr>

        </table>

     </td>

    </tr>

    <tr><td colspan=2 class="msg">Subject: <?=Format::htmlchars($ticket->getSubject())?></td></tr>

    <tr>

     <td valign="top" width=50%>

        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>

            <tr>

                <th>Assigned Staff:</th>

                <th><?=$staff?Format::htmlchars($staff->getName()):'- unassigned -'?></th>

            </tr>

            <tr>

                <th nowrap>Last Response:</th>

                <td><?=Format::db_datetime($ticket->getLastResponseDate())?></td>

            </tr>

            <?php

            if($ticket->isOpen()){ ?>

            <tr>

                <th>Due Date:</th>

                <td><?=Format::db_datetime($ticket->getDueDate())?></td>

            </tr>

            <?php

            }else { ?>

            <tr>

                <th>Close Date:</th>

                <td><?=Format::db_datetime($ticket->getCloseDate())?></td>

            </tr>

            <?php

            }

            ?>

        </table>

     </td>

     <td width=50% valign="top">

        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>

            <tr><th>Help Topic:</th>

                <td><?

                    $ht=$ticket->getHelpTopic();

                    echo Format::htmlchars($ht?$ht:'N/A');

                    ?>

                </td>

            </tr>

            <tr>

                <th>IP Address:</th>

                <td><?=$ticket->getIP()?></td>

            </tr>

            <tr><th nowrap>Last Message:</th>

                <td><?=Format::db_datetime($ticket->getLastMessageDate())?></td>

            </tr>

        </table>

     </td>

    </tr>
    
    
 
 
<SCRIPT language="javascript">
   function clignote() {
   if(document.getElementById("blink").style.visibility != 'hidden'){
       document.getElementById("blink").style.visibility = 'hidden';
	  }
	else{
	document.getElementById("blink").style.visibility = 'visible';
	}
   }
   var timer=setInterval("clignote()", 900);
</SCRIPT>     
<?php 
#olfak
if($ticket->getSpecialNote()) echo '<tr><td colspan="2" class="msg" style="background-color:#C00;"><div id="blink" style="color:#FFF; font-size:20px;">'.ucfirst($ticket->getSpecialNote()).'</div></td></tr>';


if($thisuser->canManageTickets() || $thisuser->isManager()){ ?> 

<!--<tr><td colspan="2" class="msg">Action</td></tr> -->
<tr><td colspan="2"><table class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0><tr><td>
        <form name=action action='tickets.php?id=<?=$id?>' method=post class="inline" style="height:25px; padding-bottom:0; margin-bottom:0;" >
            <input type='hidden' name='ticket_id' value="<?=$id?>"/>
             <input type='hidden' name='a' value="process"/>
            <span for="do"> &nbsp;<b>Action:</b></span>
            <select id="do" name="do"  onChange="this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true;">
                <option value="">Select Action</option>
                <option value="change_priority" <?=$info['do']=='change_priority'?'selected':''?> >Change Priority</option>
                <?php if(!$ticket->isoverdue()){ ?>
                <option value="overdue" <?=$info['do']=='overdue'?'selected':''?> >Mark Overdue</option>
                <?}?>
                <?php if($ticket->isAssigned()){ ?>
                <option value="release" <?=$info['do']=='release'?'selected':''?> >Release (unassign)</option>
                <?}?>
                <?php if($thisuser->canCloseTickets()){
                    //if you can close a ticket...reopening it is given.
                    if($ticket->isOpen()){?>
                     <option value="close" <?=$info['do']=='close'?'selected':''?> >Close Ticket</option>
                    <?php }else{?>
                     <option value="reopen" <?=$info['do']=='reopen'?'selected':''?> >Reopen Ticket</option>
                    <?php }
                }?>
                <?php
                 if($thisuser->canManageBanList()) {
                    if(!$emailBanned) {?>
                        <option value="banemail" >Ban Email <?=$ticket->isOpen()?'&amp; Close':''?></option>
                    <?php }else{?>
                        <option value="unbanemail">Un-Ban Email</option>
                    <?php }
                 }?>
                <?php if($thisuser->canDeleteTickets()){ //oooh...fear the deleters! ?>
                <option value="delete" >Delete Ticket</option>
                <?php }?>
            </select>
            <span for="ticket_priority">Priority:</span>
            <select id="ticket_priority" name="ticket_priority" <?=!$info['do']?'disabled':''?> >
                <option value="0" selected="selected">-Unchanged-</option>
                <?php
                $priorityId=$ticket->getPriorityId();
                $resp=db_query('SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE);
                while($row=db_fetch_array($resp)){ ?>
                    <option value="<?=$row['priority_id']?>" <?=$priorityId==$row['priority_id']?'disabled':''?> ><?=$row['priority_desc']?></option>
                <?php }?>
            </select>
                &nbsp;&nbsp;
            <input class="button" type="submit" value="GO">
        </form>
</td></tr></table></td></tr>

<? } ?>

   



</table>
<?
$_GET['msg'] ? $msg = $_GET['msg'] : '';
$_GET['msg'] = '';
?>

<div>

    <?if($errors['err'] && $_POST['a']=='process') {?>

        <p align="center" id="errormessage"><?=$errors['err']?></p>

    <?}elseif($msg && $_POST['a']=='process' || $_POST['a']=='update' ) {?>

        <p align="center" id="infomessage"><?=$msg?></p>

    <?}elseif($warn) {?>

        <p id="warnmessage"><?=$warn?></p>

    <?}?>

</div>

<?

/*olfak

//Ticket adminstrative options...admin,managers and staff with manage perm allowed.

if($thisuser->canManageTickets() || $thisuser->isManager()){ ?> 

<table cellpadding="0" cellspacing="2" border="0" width="100%" class="ticketoptions">

    <tr><td>

        <form name=action action='tickets.php?id=<?=$id?>' method=post class="inline" >

            <input type='hidden' name='ticket_id' value="<?=$id?>"/>

             <input type='hidden' name='a' value="process"/>

            <span for="do"> &nbsp;<b>Action:</b></span>

            <select id="do" name="do" 

              onChange="this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true;">

                <option value="">Select Action</option>

                <option value="change_priority" <?=$info['do']=='change_priority'?'selected':''?> >Change Priority</option>

                <?if(!$ticket->isoverdue()){ ?>

                <option value="overdue" <?=$info['do']=='overdue'?'selected':''?> >Mark Overdue</option>

                <?}?>

                <?if($ticket->isAssigned()){ ?>

                <option value="release" <?=$info['do']=='release'?'selected':''?> >Release (unassign)</option>

                <?}?>

                

                <?if($thisuser->canCloseTickets()){

                    //if you can close a ticket...reopening it is given.

                    if($ticket->isOpen()){?>

                     <option value="close" <?=$info['do']=='close'?'selected':''?> >Close Ticket</option>

                    <?}else{?>

                        <option value="reopen" <?=$info['do']=='reopen'?'selected':''?> >Reopen Ticket</option>

                    <?}

                }?>

                <?php

                 if($thisuser->canManageBanList()) {

                    if(!$emailBanned) {?>    

                        <option value="banemail" >Ban Email <?=$ticket->isOpen()?'&amp; Close':''?></option>

                    <?}else{?>

                        <option value="unbanemail">Un-Ban Email</option>

                    <?}

                 }?>

                

                <?if($thisuser->canDeleteTickets()){ //oooh...fear the deleters! ?>

                <option value="delete" >Delete Ticket</option>

                <?}?>

            </select>

            <span for="ticket_priority">Priority:</span>

            <select id="ticket_priority" name="ticket_priority" <?=!$info['do']?'disabled':''?> >

                <option value="0" selected="selected">-Unchanged-</option>

                <?

                $priorityId=$ticket->getPriorityId();

                $resp=db_query('SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE);

                while($row=db_fetch_array($resp)){ ?>

                    <option value="<?=$row['priority_id']?>" <?=$priorityId==$row['priority_id']?'disabled':''?> ><?=$row['priority_desc']?></option>

                <?}?>

            </select>

                &nbsp;&nbsp;

            <input class="button" type="submit" value="GO">

        </form>

    </tr></td>

</table>

<?}?>

<br>

<? */

//Internal Notes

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


$sql ='SELECT note_id,title,note,source,created FROM '.TICKET_NOTE_TABLE.' WHERE ticket_id='.db_input($id).' ORDER BY created DESC';

if(($resp=db_query($sql)) && ($notes=db_num_rows($resp))){

    $display=($notes>5)?'none':'block'; //Collapse internal notes if more than 5.
	$display='none'; #olfal

?>

<div align="left">

    <a class="Icon note" href="#" onClick="toggleLayer('ticketnotes'); return false;">Internal Notes (<?=$notes?>)</a><br><br>

    <div id='ticketnotes' style="display:<?=$display?>;text-align:center;"> 

        <?

        while($row=db_fetch_array($resp)) {?>

        <table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            <tr><th><?=Format::db_daydatetime($row['created'])?>&nbsp;-&nbsp; posted by <?=$row['source']?></th></tr>

            <? if($row['title']) {?>

            <tr class="header"><td><?=Format::display($row['title'])?></td></tr>

            <?} ?>

            <tr><td><?=Format::display($row['note'])?></td></tr>

        </table>

     <?} ?>

   </div>

</div>

<?} ?>

<div align="left">

    <a class="Icon thread" href="#" onClick="toggleLayer('ticketthread'); return false;">Ticket Thread</a>

    <div id="ticketthread">

	<?

	    //get messages

        $sql='SELECT msg.msg_id,msg.created,msg.message,count(attach_id) as attachments  FROM '.TICKET_MESSAGE_TABLE.' msg '.

            ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type='M' ".

            ' WHERE  msg.ticket_id='.db_input($id).

            ' GROUP BY msg.msg_id ORDER BY created'; 

	    $msgres =db_query($sql);

	    while ($msg_row = db_fetch_array($msgres)) {

		    ?>

		    <table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>

		        <tr><th><?=Format::db_daydatetime($msg_row['created'])?></th></tr>

                <?if($msg_row['attachments']>0){ ?>

                <tr class="header"><td><?=$ticket->getAttachmentStr($msg_row['msg_id'],'M')?></td></tr> 

                <?}?>
                	
                	
                <?php
				//olfak
				$images = array();
				$sql_images ='SELECT attach_id, file_name FROM '.TICKET_ATTACHMENT_TABLE. ' WHERE deleted=0 AND ticket_id='.db_input($id).' AND ref_id='.db_input($msg_row['msg_id']).' AND ref_type='.db_input('M');
        		$res_images=db_query($sql_images);
        		if($res_images && db_num_rows($res_images)){
            		while(list($attach_id, $file_name)=db_fetch_row($res_images)){
						$extension = strtolower(substr($file_name,-3));
						if(strtolower($extension)=='gif' || strtolower($extension)=='png' || strtolower($extension)=='jpg'){
							$hash=MD5($id*$msg_row['msg_id'].session_id());
							$images[$file_name] = 'attachment2.php?id='.$attach_id.'&ref='.$hash.'';
						}
            		}
        		}
				//print_r($images);
				//foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val.'?', $msg_row['message']);
				foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);
				?>
                	
                	
                	

                <tr><td><?=preg_replace($search, $replace, $msg_row['message'])?><?//=str_replace(CHR(10), '<br />', $msg_row['message'])?><?//=Format::display($msg_row['message'])?>&nbsp;</td></tr>

		    </table>

            <?

            //get answers for messages

            $sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.outsource,count(attach_id) as attachments FROM '.TICKET_RESPONSE_TABLE.' resp '.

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

            $msgid = $msg_row['msg_id'];

	    }?>

    </div>

</div>

<table align="center" cellspacing="0" cellpadding="3" width="90%" border=0>

  <?if($_POST['a']!='process') {?>

  <tr> <td align="center">

     <?if($errors['err']) {?>

        <p align="center" id="errormessage"><?=$errors['err']?></p>

    <?}elseif($msg) {?>

        <p align="center" id="infomessage"><?=$msg?></p>

    <?}?> 

  </td></tr>

  <?}?>

  <tr> <td align="center">

        <div class="tabber">

    <?php // olfak Begin of MOD List Attachment Files in View Ticket, by Masino Sinaga, September 12, 2011 ?>
	<?php /*if ($ticket->checkAttachments()) { ?>
    <div id="attachments" class="tabbertab">
      <h2>Attachments</h2>		
        <table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>
         <tr class="header"><td><?=$ticket->getAttachments($id)?></td></tr> 
		</table>
    </div>
	<?php }*/ ?>
	<?php // End of MOD List Attachment Files in View Ticket, by Masino Sinaga, September 12, 2011 ?>
    <?php //echo $_SERVER['DOCUMENT_ROOT'];?>
    
            <div id="reply" class="tabbertab" align="left">

                <h2>Post Reply</h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#reply" name="reply" id="replyform" method="post" enctype="multipart/form-data">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">
                        
                        <input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>">

                        <input type="hidden" name="msg_id" value="<?=$msgid?>">

                        <input type="hidden" name="a" value="reply">

                        <div><font class="error">&nbsp;<?=$errors['response']?></font></div>

                        <div>

                           <?

                             $sql='SELECT premade_id,title FROM '.KB_PREMADE_TABLE.' WHERE isenabled=1 '.

                                ' AND (dept_id=0 OR dept_id='.db_input($ticket->getDeptId()).')';

                            $canned=db_query($sql);

                            if($canned && db_num_rows($canned)) {

                             ?>

                               Canned Response:&nbsp;

                               <select id="canned" name="canned"

                                onChange="getCannedResponse(this.options[this.selectedIndex].value,this.form,'response');this.selectedIndex='0';" >

                                <option value="0" selected="selected">Select a premade reply</option>

                                <?while(list($cannedId,$title)=db_fetch_row($canned)) { ?>

                                 <option value="<?=$cannedId?>" ><?=Format::htmlchars($title)?></option>

                                <?}?>

                               </select>&nbsp;&nbsp;&nbsp;<label><input type='checkbox' value='1' name=append checked="true" />Append</label>

                            <?}?>

                            <textarea name="response" id="response" cols="90" rows="9" wrap="soft" style="width:90%"><?=$info['response']?></textarea>

                        </div>

                        <?php if($cfg->canUploadFiles()){ //TODO: may be allow anyways and simply email out attachment?? ?>

                        <div style="margin-top: 3px;">

                            <label for="attachment" >Attach File:</label>

                            <input type="file" name="attachment" id="attachment" size=30px value="<?=$info['attachment']?>" /> 

                                <font class="error">&nbsp;<?=$errors['attachment']?></font>

                        </div>

                        <?php }?>

                        <?

                         $appendStaffSig=$thisuser->appendMySignature();

                         $appendDeptSig=$dept->canAppendSignature();

                         $info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.

                         if($appendStaffSig || $appendDeptSig) { ?>

                          <div style="margin-top: 10px;">

                                <label for="signature" nowrap>Append Signature:</label>

                                <label><input type="radio" name="signature" value="none" checked > None</label>

                                <?if($appendStaffSig) {?>

                               <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':''?> > My signature</label>

                                <?}?>

                                <?if($appendDeptSig) {?>

                                <label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature</label>

                                <?}?>

                           </div>

                         <?}?>

                        <div style="margin-top: 3px;">

                            <b>Time Worked:</b>
                            
                            <input id="timeout2" name="timeout2" type="hidden" value="<?=date("Y-m-d H:i:s")?>" />
                            
							<? /*?><input name="timelog" type="radio" value="8" <?=( ($_POST['timelog']==8) ? 'checked="checked"' : '')?> />8h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="7" <?=( ($_POST['timelog']==7) ? 'checked="checked"' : '')?> />7h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="6" <?=( ($_POST['timelog']==6) ? 'checked="checked"' : '')?> />6h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="5" <?=( ($_POST['timelog']==5) ? 'checked="checked"' : '')?> />5h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="4" <?=( ($_POST['timelog']==4) ? 'checked="checked"' : '')?> />4h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<? */?>
                            <input name="timelog" type="radio" value="3" <?=( ($_POST['timelog']==3) ? 'checked="checked"' : '')?> />3h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="2" <?=( ($_POST['timelog']==2) ? 'checked="checked"' : '')?> />2h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="1" <?=( ($_POST['timelog']==1) ? 'checked="checked"' : '')?> />1h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="45" <?=( ($_POST['timelog']==45) ? 'checked="checked"' : '')?> />45min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="30" <?=( ($_POST['timelog']==30) ? 'checked="checked"' : '')?> />30min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="15" <?=( ($_POST['timelog']==15) ? 'checked="checked"' : '')?> />15min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="10" <?=( ($_POST['timelog']==10) ? 'checked="checked"' : '')?> />10min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="5" <?=( ($_POST['timelog']==5) ? 'checked="checked"' : '')?> />5min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="0" <?=( ($_POST['timelog']==0 || !$_POST['timelog']) ? 'checked="checked"' : '')?> />0min&nbsp;

                        </div>

                        <div style="margin-top: 3px;">

                            <b>Ticket Status:</b>

                            <?

                            $checked=isset($info['ticket_status'])?'checked':''; //Staff must explicitly check the box to change status..

                            if($ticket->isOpen()){?>

                            <label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Close" <?=$checked?> > Close on Reply</label>

                            <?}else{ ?>

                            <label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Reopen" <?=$checked?> > Reopen on Reply</label>

                            <?}?>

                        </div>

                        <p>

                            <div  style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">

                                <input class="button" type='submit' value='Post Reply' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div>

                        </p>

                    </form>                

                </p>

            </div>
            
<script>
function radio() { 
	for(i=0;i<5;i++){
  		if(document.logg.assistance[i].checked){
			var tst = document.logg.assistance[i].value;
			break;
  		} 
	}
	if(tst==12) document.getElementById('trip').style.display='block';
	else document.getElementById('trip').style.display='none';
	//alert(test); 
} 
function time() { 
	for(i=0;i<2;i++){
  		if(document.logg.timechoice[i].checked){
			var tst2 = document.logg.timechoice[i].value;
			break;
  		} 
	}
	if(tst2==1){
		document.getElementById('time1').style.display='block';
		document.getElementById('time2').style.display='none';
	}else{
		document.getElementById('time2').style.display='block';
		document.getElementById('time1').style.display='none';
	}
	//alert(test); 
} 
</script>            
            
			<? #olfak?>
            <div id="log" class="tabbertab" align="left">

                <h2>Time Log</h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#log" name="logg" id="logg" method="post">
                        <input type="hidden" name="ticket_id" value="<?=$id?>">
                        <input type="hidden" name="msg_id" value="<?=$msgid?>">
                        <input type="hidden" name="a" value="log">
                        <div><font class="error">&nbsp;<?=$errors['response']?></font></div>

                        <div><table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><tr class="header"><td colspan=7>Time Entries</td></tr><tr><th width="100px">Date</th><th width="110px">Technician</th><th colspan="3">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="60px" style="text-align:right;">Duration</th></tr>
                           <?
                             $logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$id.'" ORDER BY ticket_id ASC');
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
                                    <td colspan="3"><?=highlight_string($ligne['description'], true)?></td>
                                    <td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>
                                    <td style="text-align:right;"><nobr><?=$duration?></nobr></td>
                                </tr>
                		   <?
                			}
                           if(!$i) echo '<tr><td colspan="7">&nbsp;</td></tr>';
						   else  echo '<tr><td colspan="5" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr>';
						   $time = date("Y-m-d H:i:s");
                           ?>
                           <tr><td colspan=7 style="border:0;">&nbsp;</td></tr>
                           <script type="text/javascript" src="../js/datetimepicker_css.js"></script>
                           <tr class="header"><td colspan=7>New Time Entry</td></tr>
                           <tr><th>Technician&nbsp;</th><td colspan="6"><input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>">&nbsp;<?=display_techs($thisuser->getId())?></td></tr>
                           <tr><th>Time Log</th><td colspan="6">
                           	<input id="timechoice" name="timechoice" type="radio" value="2" <?=( ($_POST['timechoice']!=1) ? 'checked="checked"' : '')?>  onclick="time()" />Endtime : <strong>NOW</strong>&nbsp;&nbsp;
                            <div id="time2" style="display:<?=( ($_POST['timechoice']!=1) ? 'block' : 'none')?>;"><input id="timeout2" name="timeout2" type="hidden" value="<?=$time?>" />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Time Worked <input name="timelog" type="radio" value="3" <?=( ($_POST['timelog']==3) ? 'checked="checked"' : '')?> />3h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="2" <?=( ($_POST['timelog']==2) ? 'checked="checked"' : '')?> />2h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="1" <?=( ($_POST['timelog']==1) ? 'checked="checked"' : '')?> />1h&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="45" <?=( ($_POST['timelog']==45) ? 'checked="checked"' : '')?> />45min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="30" <?=( ($_POST['timelog']==30) ? 'checked="checked"' : '')?> />30min&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="timelog" type="radio" value="15" <?=( ($_POST['timelog']==15 || !$_POST['timelog']) ? 'checked="checked"' : '')?> />15min&nbsp;</div>
                            <div style="float:none; clear:both;">&nbsp;</div>
                            <div style="text-align:center; font-size:12px; font-weight:bold; margin:5px 0px; padding:2px 0px; border-top:0px solid #333; border-bottom:0px solid #333; color:#F00; display:none;">OR</div>
                           	<input id="timechoice" name="timechoice" type="radio" value="1" <?=( ($_POST['timechoice']==1) ? 'checked="checked"' : '')?> onclick="time()" />Enter Endtime&nbsp;&nbsp;
                            <div id="time1" style="display:<?=( ($_POST['timechoice']==1) ? 'block' : 'none')?>;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input id="timeout1" name="timeout1" type="text" value="<?=( ($_POST['timeout1'] && $_POST['timeout1']!='0000-00-00 00:00:00') ?$_POST['timeout1'] : '')?>" style="width:120px; height:16px; font-size:12px;" /><a href='javascript:NewCssCal("timeout1","yyyymmdd","arrow",true,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Time Worked <select name="hour" style="font-size:12px;"><? for($i=0; $i<=24; $i++) echo '<option value="'.$i.'" '.($_POST['hour']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'h</option>'; ?></select> <select name="min" style="font-size:12px;" ><? for($i=0; $i<=45; $i+=15) echo '<option value="'.$i.'" '.($_POST['min']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'min</option>'; ?></select></div>
                           </td></tr>
                           <tr><th><nobr>Assistance Mode&nbsp;</nobr></th><td colspan="6"><div style="float:left; width:400px;"><?
                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<input name="assistance" type="radio" value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance'] || (!$_POST && $ligne2['reason_id']==9) ?'checked':'').'  onChange="radio()" />'.$ligne2['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
						   ?></div>
                           <div id="trip" style="float:left; width:100px; display:<?=($_POST['assistance']=='12'?' block':'none;')?>;"><select name="trip" style="font-size:12px; height:18px;">
							<?
                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');
							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'checked':'').' />'.$ligne4['reason_name'].'</option>';
						   ?>
                           </select></div>
                           
                           
                           
                           </td></tr>
                           <tr><th>Log Reason&nbsp;</th><td colspan="6"><?
                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY reason_name ASC');
							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<input name="reason" type="radio" value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason'] || (!$_POST && $ligne3['reason_id']==1) ?'checked':'').' />'.$ligne3['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
						   ?></td></tr>
                           <tr><th>Part(s) Used&nbsp;</th><td colspan="6"><table width="100%" border="0">
                           		<!--<tr><th width="1%">#</th><th width="25%" style="text-align:right">Name</th><th width="15%" style="text-align:right">Price</th><th style="text-align:center">Comments</th></tr> -->
						   		<tr><td style="border:0;">1.</td><td align="right" width="30%" style="border:0;"><input name="part1_name" type="text" value="<?=$_POST['part1_name']?$_POST['part1_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" /></td>
                                <td align="right" width="13%" style="border:0;">$&nbsp;<input name="part1_price" type="text" value="<?=$_POST['part1_price']?$_POST['part1_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>
                                <td align="right" width="52%" style="border:0;"><textarea name="part1_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part1_description']?$_POST['part1_description']:'Comments'?></textarea>
                                <? /* ?><input name="part1_description" type="text" value="<?=$_POST['part1_description']?$_POST['part1_description']:'Comments'?>" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}" style="width:320px; height:16px; font-size:12px;" /><? */ ?>
                                </td></tr>
						   		<tr><td style="border:0;">2.</td><td align="right" style="border:0;"><input name="part2_name" type="text" value="<?=$_POST['part2_name']?$_POST['part2_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>
                                <td align="right" style="border:0;">$&nbsp;<input name="part2_price" type="text" value="<?=$_POST['part2_price']?$_POST['part2_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>
                                <td align="right" style="border:0;"><textarea name="part2_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part2_description']?$_POST['part2_description']:'Comments'?></textarea></td></tr>
						   		<tr><td style="border:0;">3.</td><td align="right" style="border:0;"><input name="part3_name" type="text" value="<?=$_POST['part3_name']?$_POST['part3_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>
                                <td align="right" style="border:0;">$&nbsp;<input name="part3_price" type="text" value="<?=$_POST['part3_price']?$_POST['part3_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>
                                <td align="right" style="border:0;"><textarea name="part3_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part3_description']?$_POST['part3_description']:'Comments'?></textarea></td></tr>
                           </table></td></tr>
                           <tr><th>Work Performed&nbsp;</th><td colspan="6" align="right"><textarea name="description" rows="6" cols="70"><?=$_POST['description']?></textarea></td></tr>
                           <tr><th>Email Work Performed to the client?&nbsp;</th><td colspan="6"><select name="e" style="float:left; width:100px;" tabindex="30" onChange="if (this.options[this.selectedIndex].value=='yes') { document.getElementById('email').style.display='inline';document.getElementById('email').focus();} else document.getElementById('email').style.display='none';"><option value="0" <?=($_POST['e']!='yes'?' selected="selected"':'')?>>NO</option><option value="yes" <?=($_POST['e']=='yes'?' selected="selected"':'')?>>YES</option></select><div id="email" style="display:<?=($_POST['e']=='yes'?' block':'none;')?>;">
							<?
                        		$appendStaffSig=$thisuser->appendMySignature();
                         		$appendDeptSig=$dept->canAppendSignature();
                         		$info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.

                         		if($appendStaffSig || $appendDeptSig) { ?>
                          			<div style="float:left; margin-left:50px;">
                                		<label for="signature" nowrap>Append Signature:</label><label><input type="radio" name="signature" value="none" checked > None</label>

                               			<? if($appendStaffSig) {?> <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':''?> > My signature</label><? }?>
                                		<? if($appendDeptSig) {?><label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature</label><? }?>

                           			</div>
                         		<? }?>
                        	</div></td></tr>
                           <tr><th>Ticket Status&nbsp;</th><td colspan="7"><?
                            		$checked=isset($info['ticket_status'])?'checked':''; //Staff must explicitly check the box to change status..
                            		if($ticket->isOpen()){?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Close" <?=$checked?> > Close on Reply</label><? }else{ ?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Reopen" <?=$checked?> > Reopen on Reply</label><? }?></textarea></td></tr>
                           <tr><td colspan="76"><p><div style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">
                                <input class="button" type='submit' value='Save' />
                                <input class="button" type='reset' value='Reset' />
                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />
                            </div></p></td></tr>
                         </table></div>

                    </form>                

                </p>

            </div>
            
            <div id="specialnote" class="tabbertab"  align="left">

                <h2>Post Special Note</h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#specialnote" name="specialnote" class="inline" method="post" enctype="multipart/form-data">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="a" value="postspecialnote">

                        <div style="margin-top: 3px;">

                            <label for="note" valign="top">Enter/Update special note content.</label><br/>

                            <textarea name="specialnote" id="specialnote" cols="80" rows="7" wrap="soft" style="width:90%"><?=$ticket->getSpecialNote()?></textarea>

                        </div>

                        <p>

                            <div  align="left" style="margin-left: 50px;margin-top: 10px; margin-bottom: 10px;border: 0px;">

                                <input class="button" type='submit' value='Submit' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div>

                        </p>

                    </form>

                </p>

            </div>

            
            
            
            
            

            <div id="notes" class="tabbertab"  align="left">

                <h2>Post Internal Note</h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#notes" name="notes" class="inline" method="post" enctype="multipart/form-data">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="a" value="postnote">

                        <div>

                            <label for="title">Note Title:</label>

                            <input type="text" name="title" id="title" value="<?=$info['title']?>" size=30px />

                            </select><font class="error">*&nbsp;<?=$errors['title']?></font>

                        </div>

                        <div style="margin-top: 3px;">

                            <label for="note" valign="top">Enter note content.

                                <font class="error">*&nbsp;<?=$errors['note']?></font></label><br/>

                            <textarea name="note" id="note" cols="80" rows="7" wrap="soft" style="width:90%"><?=$info['note']?></textarea>

                        </div>



                        <?

                         //When the ticket is assigned Allow assignee, admin or ANY dept manager to close it

                        if(!$ticket->isAssigned() || $thisuser->isadmin()  || $thisuser->isManager() || $thisuser->getId()==$ticket->getStaffId()) {

                         ?>

                        <div style="margin-top: 3px;">

                            <b>Ticket Status:</b>

                            <?

                            $checked=($info && isset($info['ticket_status']))?'checked':''; //not selected by default.

                            if($ticket->isOpen()){?>

                            <label><input type="checkbox" name="ticket_status" id="ticket_status" value="Close" <?=$checked?> > Close Ticket</label>

                            <?}else{ ?>

                            <label><input type="checkbox" name="ticket_status" id="ticket_status" value="Reopen" <?=$checked?> > Reopen Ticket</label>

                            <?}?>

                        </div>

                        <?}?>

                        <p>

                            <div  align="left" style="margin-left: 50px;margin-top: 10px; margin-bottom: 10px;border: 0px;">

                                <input class="button" type='submit' value='Submit' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div>

                        </p>

                    </form>

                </p>

            </div>

            <?

            if($thisuser->canTransferTickets()) { 

                ?>

            <div id="transfer" class="tabbertab"  align="left">

                <h2>Dept. Transfer</h2>

                <p>



                    <form action="tickets.php?id=<?=$id?>#transfer" name="notes" method="post" enctype="multipart/form-data">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="a" value="transfer">

                        <div>

                            <span for="dept_id">Department:</span>

                            <select id="dept_id" name="dept_id">

                                <option value="" selected="selected">-Select Target Dept.-</option>

                                <?

                                $depts= db_query('SELECT dept_id,dept_name FROM '.DEPT_TABLE.' WHERE dept_id!='.db_input($ticket->getDeptId()));

                                while (list($deptId,$deptName) = db_fetch_row($depts)){

                                    $selected = ($info['dept_id']==$deptId)?'selected':''; ?>

                                    <option value="<?=$deptId?>"<?=$selected?>><?=$deptName?> Department </option>

                                <?

                                }?>

                            </select><font class='error'>&nbsp;*<?=$errors['dept_id']?></font>

                        </div>

                        <div>

                            <span >Comments/Reasons for the transfer. &nbsp;(<i>Internal note</i>)

                                <font class='error'>&nbsp;*<?=$errors['message']?></font></span>

                            <textarea name="message" id="message" cols="80" rows="7" wrap="soft" style="width:90%;"><?=$info['message']?></textarea>

                        </div>

                        <p>

                            <div  style="margin-left: 50px; margin-top: 5px; margin-bottom: 10px;border: 0px;" align="left">

                                <input class="button" type='submit' value='Transfer' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div>

                        </p>

                    </form>

                </p>

            </div>

            <?}?>

            <?

             //When the ticket is assigned Allow assignee, admin or ANY dept manager to reassign the ticket.

            if(!$ticket->isAssigned() || $thisuser->isadmin()  || $thisuser->isManager() || $thisuser->getId()==$ticket->getStaffId()) {

                 ?>

            <div id="assign" class="tabbertab"  align="left">

                

                <h2><?=$staff?'Re Assign Ticket':'Assign to Staff'?></h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#assign" name="notes" method="post" enctype="multipart/form-data">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="a" value="assign">

                        <div>

                            <span for="staffId">Staff Member:</span>

                            <select id="staffId" name="staffId">

                                <option value="0" selected="selected">-Select Staff Member.-</option>

                                <?

                                //TODO: make sure the user's group is also active....DO a join.

                                $sql=' SELECT staff_id,CONCAT_WS(", ",lastname,firstname) as name FROM '.STAFF_TABLE.

                                     ' WHERE isactive=1 AND onvacation=0 ';

                                if($ticket->isAssigned()) 

                                    $sql.=' AND staff_id!='.db_input($ticket->getStaffId());

                                $depts= db_query($sql.' ORDER BY lastname,firstname ');

                                while (list($staffId,$staffName) = db_fetch_row($depts)){

                                    

                                    $selected = ($info['staffId']==$staffId)?'selected':''; ?>

                                    <option value="<?=$staffId?>"<?=$selected?>><?=$staffName?></option>

                                <?

                                }?>

                            </select><font class='error'>&nbsp;*<?=$errors['staffId']?></font>

                        </div>

                        <div>

                            <span >Comments/message for assignee. &nbsp;(<i>Saved as internal note</i>)

                                <font class='error'>&nbsp;*<?=$errors['assign_message']?></font></span>

                            <textarea name="assign_message" id="assign_message" cols="80" rows="7" 

                                wrap="soft" style="width:90%;"><?=$info['assign_message']?></textarea>

                        </div>

                        <p>

                            <div  style="margin-left: 50px; margin-top: 5px; margin-bottom: 10px;border: 0px;" align="left">

                                <input class="button" type='submit' value='Assign' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div>

                        </p>

                    </form>

                </p>

            </div>

            <?}?>

        </div>

    </td>

 </tr>

</table>

