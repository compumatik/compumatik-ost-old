<?php
if(!defined('OSTCLIENTINC') || !is_object($thisclient) || !is_object($ticket)) die('Kwaheri'); //bye..see ya
//Double check access one last time...
if( strcasecmp($thisclient->getEmail(),$ticket->getEmail()) && !preg_match("/\b".$ticket->getAccountId()."\b/i", getStaffLevel($thisclient->getEmail())) ) die('Access Denied');

$info=($_POST && $errors)?Format::input($_POST):array(); //Re-use the post info on error...savekeyboards.org

$dept = $ticket->getDept();
//Making sure we don't leak out internal dept names
$dept=($dept && $dept->isPublic())?$dept:$cfg->getDefaultDept();
//We roll like that...
?>
<table width="100%" cellpadding="1" cellspacing="0" border="0">
    <tr><td colspan=2 width=100% class="msg">Ticket #<?=$ticket->getExtId()?> 
        &nbsp;<a href="view.php?id=<?=$ticket->getExtId()?>" title="Reload"><span class="Icon refresh">&nbsp;</span></a></td></tr> 
    <tr>
       <td width=50%>	
        <table align="center" class="infotable" cellspacing="1" cellpadding="3" width="100%" border=0>
	        <tr>
				<th width="100" >Ticket Status:</th>
				<td><?=$ticket->getStatus()?></td>
			</tr>
            <tr>
                <th>Department:</th>
                <td><?=Format::htmlchars($dept->getName())?></td>
            </tr>
			<tr>
                <th>Create Date:</th>
                <td><?=Format::db_datetime($ticket->getCreateDate())?></td>
            </tr>
			<tr>
                <th>Time to Date:</th>
                <td><nobr><strong><?php
                    $l=db_query('SELECT timein, timeout, invoice_number_log FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$ticket->getId().'" ');
					$total_duration='';
					while($ligne = mysqli_fetch_array($l)) if($ligne['invoice_number_log']) $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);
					echo $total_duration? $total_duration:'-';
                ?></strong></nobr></td>
            </tr>
		</table>
	   </td>
	   <td width=50% valign="top">
        <table align="center" class="infotable" cellspacing="1" cellpadding="3" width="100%" border=0>
            <tr>
                <th width="100">Name:</th>
                <td><?=Format::htmlchars($ticket->getName())?></td>
            </tr>
            <tr>
                <th width="100">Email:</th>
                <td><?=$ticket->getEmail()?></td>
            </tr>
            <tr>
                <th>Phone:</th>
                <td><?=Format::phone($ticket->getPhoneNumber())?></td>
            </tr>
        </table>
       </td>
    </tr>
</table>
<div class="msg">Subject: <?=Format::htmlchars($ticket->getSubject())?></div>
<div>
    <?if($errors['err']) {?>
        <p align="center" id="errormessage"><?=$errors['err']?></p>
    <?}elseif($msg) {?>
        <p align="center" id="infomessage"><?=$msg?></p>
    <?}?>
</div>
<br>
<div align="left">
    <span class="Icon thread">Ticket Thread</span>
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
	    //get messages
        $sql='SELECT msg.*, count(attach_id) as attachments  FROM '.TICKET_MESSAGE_TABLE.' msg '.
            ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE.' attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type=\'M\' '.
            ' WHERE  msg.ticket_id='.db_input($ticket->getId()).
            ' GROUP BY msg.msg_id ORDER BY created';
	    $msgres =db_query($sql);
	    while ($msg_row = db_fetch_array($msgres)):
		    ?>
		    <table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>
		        <tr><th><?=Format::db_daydatetime($msg_row['created'])?></th></tr>
                <?if($msg_row['attachments']>0){ ?>
                <tr class="header"><td><?=$ticket->getAttachmentStr($msg_row['msg_id'],'M')?></td></tr> 
                <?}?>
                
                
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
							$images[$file_name] = 'attachment3.php?id='.$attach_id.'&ref='.$hash.'';
						}
            		}
        		}
				//print_r($images);
				//foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val.'?', $msg_row['message']);
				foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);
				?>
               
               
                <tr class="info">
                    <td><div style="text-overflow: ellipsis; word-wrap:break-word;"><?=preg_replace($search, $replace, $msg_row['message'])?></div><?//=Format::display($msg_row['message'])?></td></tr>
		    </table>
            <?
            //get answers for messages
            $sql='SELECT resp.*,count(attach_id) as attachments FROM '.TICKET_RESPONSE_TABLE.' resp '.
                ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE.' attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type=\'R\' '.
                ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($ticket->getId()).
                ' GROUP BY resp.response_id ORDER BY created';
            //echo $sql;
			$sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.creation,count(attach_id) as attachments, log.part1_name, log.part2_name, log.part3_name, log.part1_price, log.part2_price, log.part3_price, log.trip, log.reason, log.assistance, log.invoice_number_log FROM '.TICKET_RESPONSE_TABLE.' resp '.
                ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ".
                ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".
                ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($ticket->getId()).
                ' GROUP BY resp.response_id ORDER BY resp.created';
		    $resp =db_query($sql);
		    while ($resp_row = db_fetch_array($resp)) {
                $respID=$resp_row['response_id'];
                $name=$cfg->hideStaffName()?'staff':Format::htmlchars($resp_row['staff_name']);
                ?>
    		    <table align="center" class="response" cellspacing="0" cellpadding="1" width="100%" border=0>
    		        <tr>
    			        <th>
							<?=Format::db_daydatetime($resp_row['created'])?>&nbsp;-&nbsp;<?=$name?>
							<? if($resp_row['invoice_number_log']) {
								$temp=db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" and reason_id="'.$resp_row['reason'].'"'); 
								$temp = mysqli_fetch_array($temp); 
								$temp2=db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" and reason_id="'.$resp_row['assistance'].'"'); 
								$temp2 = mysqli_fetch_array($temp2); 
								?>
                            	<div style="float:right;"><?=duration($resp_row['timein'], $resp_row['timeout'])?></div>
                            	<div style="float:right; margin-right:100px;"><?=$temp2['reason_name'].'&nbsp;-&nbsp;'.$temp['reason_name'];?></div>   
							<? } ?>
                        </th>
                    </tr>
                    <? if($resp_row['attachments']>0){ ?>
                    <tr class="header">
                        <td><?=$ticket->getAttachmentStr($respID,'R')?></td></tr>
                                    
                    <? } ?>
			        <tr class="info">
				        <td><div style="text-overflow: ellipsis; word-wrap:break-word;"><?=getConfidentiality($resp_row['log_id'])?'<div style="color:#C00; text-transform:uppercase; text-align:center;">*** Confidential Content ***</div>':preg_replace($search, $replace, $resp_row['response'])?></div><?//=Format::display($resp_row['response'])?></td></tr>
		        </table>
		    <?
		    } //endwhile...response loop.
            $msgid =$msg_row['msg_id'];
        endwhile; //message loop.
     ?>
    </div>
</div>
<div>
    <div align="center">
        <?if($_POST && $errors['err']) {?>
            <p align="center" id="errormessage"><?=$errors['err']?></p>
        <?}elseif($msg) {?>
            <p align="center" id="infomessage"><?=$msg?></p>
        <?}?>
    </div> 
    <div id="reply" style="padding:10px 0 20px 40px;">
        <?if($ticket->isClosed()) {?>
        <div class="msg">Ticket will be reopened on message post</div>
        <?}?>
        <form action="view.php?id=<?=$id?>#reply" name="reply" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?=$ticket->getExtId()?>">
            <input type="hidden" name="respid" value="<?=$respID?>">
            <input type="hidden" name="a" value="postmessage">
            <input type="hidden" name="mail" value="<?=$thisclient->getEmail()?>">
            <div align="left">
                Enter Message <font class="error">*&nbsp;<?=$errors['message']?></font><br/>
                <textarea name="message" id="message" cols="60" rows="7" wrap="soft"><?=$info['message']?></textarea>
            </div>
            <? if($cfg->allowOnlineAttachments()) {?>
            <div align="left">
                Attach File<br><input type="file" name="attachment" id="attachment" size=30px value="<?=$info['attachment']?>" /> 
                    <font class="error">&nbsp;<?=$errors['attachment']?></font>
            </div>
            <?}?>
            <div align="left"  style="padding:10px 0 10px 0;">
                <input class="button" type='submit' value='Post Reply' />
                <input class="button" type='reset' value='Reset' />
                <input class="button" type='button' value='Cancel' onClick='window.location.href="view.php"' />
            </div>
        </form>
    </div>
</div>
<br><br>
