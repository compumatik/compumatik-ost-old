<?php

if(!defined('OSTSCPINC') || !is_object($ticket) || !is_object($thisuser) || !$thisuser->isStaff()) die('Access Denied');



if(!($thisuser->canEditTickets() || ($thisuser->isManager() && $ticket->getDeptId()==$thisuser->getDeptId()))) die('Access Denied. Perm error.');



if($_POST && $errors){

    $info=Format::input($_POST);
	
	$info=array();
	foreach($_POST as $cle=>$value) $info[$cle] = $value;
	$info['accountlist'] = getAccountList($_POST['client_id']?$_POST['client_id']:NULL);
	$info['client_id'] = $_POST['client_id'];
	$info['old_staff_id'] = $ticket->getStaffId();
	$info['old_onbehalfof'] = $ticket->getOnBehalfOf();
	$info['stafflist'] = getStaffList($_POST['staff_id']);
	$client = $_POST['client_id'];

}else{
	
	$client = $_GET['client'] ? $_GET['client'] : $ticket->getAccountId();

    $info=array('email'=>$ticket->getEmail(),

                'name' =>$ticket->getName(),

                'phone'=>$ticket->getPhone(),

                'accountlist'=>getAccountList($client?$client:NULL),

                'old_staff_id'=>$ticket->getStaffId(),

                'cc'=>$ticket->getCc(),

                'client_id'=>$ticket->getAccountId(),

                'stafflist'=>getStaffList($ticket->getStaffId()),

                'onbehalfof'=>$ticket->getOnBehalfOf(),

                'old_onbehalfof'=>$ticket->getOnBehalfOf(),

                'specialnote'=>$ticket->getSpecialNote(),

                'flatrate'=>$ticket->getFlatRate(),

                'flatprice'=>$ticket->getFlatPrice(),

                'flatcomment'=>$ticket->getFlatComment(),

                'phone_ext'=>$ticket->getPhoneExt(),

                'pri'=>$ticket->getPriorityId(),

                'topicId'=>$ticket->getTopicId(),

                'topic'=>$ticket->getHelpTopic(),

                'subject' =>$ticket->getSubject(),

                'working_status' =>$ticket->getWorkingStatus(),

                #olfak date js
				#'duedate' =>$ticket->getDueDate()?(Format::userdate('m/d/Y',Misc::db2gmtime($ticket->getDueDate()))):'',
				'duedate' =>$ticket->getDueDate()?(Format::userdate('Y-m-d',Misc::db2gmtime($ticket->getDueDate()))):'',

                'time'=>$ticket->getDueDate()?(Format::userdate('G:i',Misc::db2gmtime($ticket->getDueDate()))):'',

                );

    /*Note: Please don't make me explain how dates work - it is torture. Trust me! */

}



?>

<div width="100%">

    <?if($errors['err']) {?>

        <p align="center" id="errormessage"><?=$errors['err']?></p>

    <?}elseif($msg) {?>

        <p align="center" class="infomessage"><?=$msg?></p>

    <?}elseif($warn) {?>

        <p class="warnmessage"><?=$warn?></p>

    <?}?>

</div>
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='tickets.php?id=<?=$ticket->getId()?>&a=edit&client="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>

<table width="100%" border="0" cellspacing=1 cellpadding=2>

  <form id="editticket" name="editticket" action="tickets.php?id=<?=$ticket->getId()?>&client=<?=$_GET['client']?>" method="post">

    <input type='hidden' name='id' value='<?=$ticket->getId()?>'>

    <input type='hidden' name='a' value='update'>

    <tr><td align="left" colspan=3 class="msg">

        Update Ticket #<?=$ticket->getExtId()?>&nbsp;&nbsp;(<a href="tickets.php?id=<?=$ticket->getId()?>" style="color:black;">View Ticket</a>)<br></td></tr>

    <tr>

        <td align="left" nowrap width="120"><b>Email Address:</b></td>

        <td width="500">

            <input type="text" id="email" name="email" size="25" value="<?=$info['email']?>">

            &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['email']?></font>

        </td>
        <td rowspan="7" valign="top" style="">
        	<div id="account">
<?php
#olfak
$display1 = '';
$display2 = '';
if($client){
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE client_id='.db_input($client));
	$ligne = mysqli_fetch_array($clients);
	$display1 .= '<u>Account ID</u> : <b>'.strtoupper($ligne['account_id']).'</b><br/>';
	$display1 .= '<u>Account Name</u> : <b>'.strtoupper($ligne['account_name']).'</b><br/>';
	$display1 .= '<u>Default Technician</u> : <b>'.($ligne['default_techs']?display_techs($ligne['default_techs']):'None').'</b>';
	
	if($ligne['contract_id']){
		$sps = db_query('SELECT contract_name FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ('.$ligne['contract_id'].') ORDER BY contract_name ASC');
		while(list($contract_name)=db_fetch_row($sps)) $display5 .= '<br />&nbsp;-&nbsp;&nbsp;<strong>'.$contract_name.'</strong>';
	}
	
	$display3 = '<fieldset style="border:1px solid #CCC;"><legend>Account Summary</legend><div style="color:#C00;">'.$display1.($display5 ? '<br /><u>Services Plans</u>'.$display5  : '').'</div></fieldset>';
	 
	$contact=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE contact_email='.db_input($info['email']).' AND contact_status<>"2" AND contact_status<>"3" AND client_id='.db_input($client).' ');
	$total = mysqli_num_rows($contact);
	$contacts=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE contact_status<>"2" AND contact_status<>"3" AND client_id='.db_input($client).' ');
	$totaux = mysqli_num_rows($contacts);
	if(!$total && $totaux){
		$display2 = '<tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select id="onbehalfof" name="onbehalfof"><option value="">None</option>'.getContactEmailList($client, $info['onbehalfof']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;'.$errors['onbehalfof'].'</font>
		<div><a href="#" onclick="onbehalfof();">Update email/name on top by this user</a>&nbsp;</div>
		<script>
			function onbehalfof(){ 
				var e = document.getElementById("onbehalfof");
				var strUser = e.options[e.selectedIndex].value;
				var strName = e.options[e.selectedIndex].innerHTML;
				document.getElementById("email").value = strUser;
				document.getElementById("name").value = strName;
			}
		</script>
		
		</td></tr>';
		$display4 = '<select name="onbehalfof"><option value="">None</option>'.getContactEmailList($client, $info['onbehalfof']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;'.$errors['onbehalfof'].'</font>';
	}
	else $display3 = '<fieldset style="border:1px solid #CCC;"><legend>Account Summary</legend><div style="color:#C00;">'.$display1.($display5 ? '<br /><u>Services Plans</u>'.$display5  : '').'<input name="onbehalfof" type="hidden" value="'.$info['email'].'" /></div></fieldset>';
}
echo $display3;
?>
            </div>
        </td>

    </tr>

    <tr>

        <td align="left" ><b>Full Name:</b></td>

        <td colspan=2>

            <input type="text" id="name" name="name" size="25" value="<?=$info['name']?>">

            &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['name']?></font>

        </td>

    </tr>
    
    <? if($client && !$total && $totaux){ 
		echo $display2; ?>
    <!--<tbody id="behalf" style="height:1px;"></tbody> -->
	<? }?>
    <input name="old_onbehalfof" type="hidden" value="<?=$info['old_onbehalfof']?>" />

    <tr>

        <td align="left"><b>Account/Client:</b></td>

        <td colspan=2><select name="client_id" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'><option value="">None</option><?=$info['accountlist']?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['client_id']?></font></td>

    </tr>
    
    <tr>

        <td align="left"><b>Assigned Tech:</b></td>

        <td colspan=2><select name="staff_id"><option value="">None</option><?=$info['stafflist']?></select>&nbsp;<font class="error"><b><!--* --></b>&nbsp;<?=$errors['staff_id']?></font><input name="old_staff_id" type="hidden" value="<?=$info['old_staff_id']?>" /></td>

    </tr>

    <? if($thisuser->isadmin()){?><tr>

        <td align="left" valign="top" ><b style="color:#C00;">Flat Rate:</b></td>

        <td colspan=2 style="color:#C00;">
<script>
function radio2() { 
	for(i=0;i<2;i++){
  		if(document.editticket.flatrate[i].checked){
			var tst = document.editticket.flatrate[i].value;
			break;
  		} 
	}
	if(tst==1) document.getElementById('flatprice').style.display='block';
	else document.getElementById('flatprice').style.display='none';
}
</script>

            <input type="radio" id="flatrate" name="flatrate" value="0" <?=$info['flatrate']!=1?'CHECKED':''?> onchange="radio2()"> NO 
            &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
            <input type="radio" id="flatrate" name="flatrate" value="1" <?=$info['flatrate']==1?'CHECKED':''?> onchange="radio2()"> YES
            
            <div id="flatprice" style="display:<?=$info['flatrate']==1?'block':'none'?>; color:#C00; font-weight:bold; padding:5px 0 0 0;">
            	<span style="margin:0 0 10px 0; float:left;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Price &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; </span><input type="text" name="flatprice" value="<?=$info['flatprice']?$info['flatprice']:'0.00'?>" style="width:70px; height:18px; text-align:right;" >&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#333; font-weight:100;">(X.YZ)</span>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['flatprice']?></font>
                <div style="height:3px; clear:both; float:none;">&nbsp;</div>
            	<span style="margin:0 0 10px 0; float:left;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Comment &nbsp;&nbsp;&nbsp; </span><textarea name="flatcomment" cols="45" rows="5" wrap="soft"><?=$info['flatcomment']?$info['flatcomment']:''?></textarea> 
          </div>


        </td>

    </tr><? } else echo '<input name="flatrate" type="hidden" value="'.$info['flatrate'].'" />' ;?>

    <tr>

        <td align="left"><b>Subject:</b></td>

        <td colspan=2>

            <input type="text" name="subject" size="35" value="<?=$info['subject']?>">

            &nbsp;<font class="error">*&nbsp;<?=$errors['subject']?></font>

        </td>

    </tr>

    <tr>

        <td align="left" valign="top"><b>Cc:</b></td>

        <td colspan=2>

            <textarea name="cc" cols="45" rows="2" wrap="soft"><?=$info['cc']?></textarea>

        </td>

    </tr>

    <tr>

        <td align="left">Telephone:</td>

        <td colspan=2><input type="text" name="phone" size="25" value="<?=$info['phone']?>">

             &nbsp;Ext&nbsp;<input type="text" name="phone_ext" size="6" value="<?=$info['phone_ext']?>">

            &nbsp;<font class="error">&nbsp;<?=$errors['phone']?></font></td>

    </tr>

    <tr height=1px><td align="left" colspan=3 >&nbsp;</td></tr>

    <tr>

        <td align="left" valign="top">Due Date:</td>

        <td colspan=2>

            <i>Time is based on your time zone (GM <?=$thisuser->getTZoffset()?>)</i>&nbsp;<font class="error">&nbsp;<?=$errors['time']?></font><br>

            <input id="duedate" name="duedate" value="<?=Format::htmlchars($info['duedate'])?>"

                onclick="event.cancelBubble=true;calendar(this);" autocomplete=OFF>

            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('duedate')); return false;"><img src='images/cal.png'border=0 alt=""></a>

            &nbsp;&nbsp;

            <?php

             $min=$hr=null;

             if($info['time'])

                list($hr,$min)=explode(':',$info['time']);

                echo Misc::timeDropdown($hr,$min,'time');

            ?>

            &nbsp;<font class="error">&nbsp;<?=$errors['duedate']?></font>

        </td>

    </tr>

    <?

      $sql='SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE.' ORDER BY priority_urgency DESC';

      if(($priorities=db_query($sql)) && db_num_rows($priorities)){ ?>

      <tr>

        <td align="left">Priority:</td>

        <td colspan=2>

            <select name="pri">

              <?

                while($row=db_fetch_array($priorities)){ ?>

                    <option value="<?=$row['priority_id']?>" <?=$info['pri']==$row['priority_id']?'selected':''?> ><?=$row['priority_desc']?></option>

              <?}?>

            </select>

        </td>

       </tr>

    <? }?>



    <?php

    $services= db_query('SELECT topic_id,topic,isactive FROM '.TOPIC_TABLE.' ORDER BY topic');

    if($services && db_num_rows($services)){ ?>

    <tr>

        <td align="left" valign="top">Help Topic:</td>

        <td colspan=2>

            <select name="topicId">    

                <option value="0" selected >None</option>

                <?if(!$info['topicId'] && $info['topic']){ //old helptopic?>

                <option value="0" selected ><?=$info['topic']?> (deleted)</option>

                <?

                }

                 while (list($topicId,$topic,$active) = db_fetch_row($services)){

                    $selected = ($info['topicId']==$topicId)?'selected':'';

                    $status=$active?'Active':'Inactive';

                    ?>

                    <option value="<?=$topicId?>"<?=$selected?>><?=$topic?>&nbsp;&nbsp;&nbsp;(<?=$status?>)</option>

                <?

                 }?>

            </select>

            &nbsp;(optional)<font class="error">&nbsp;<?=$errors['topicId']?></font>

        </td>

    </tr>

    <?

    }?>

    <tr>

        <td align="left" valign="top"><b>Action:</b></td>

        <td colspan=2>
            <select id="do" name="do"  onChange="if (this.options[this.selectedIndex].value=='merge') {document.getElementById('merge').style.display='inline'; document.getElementById('working_status').style.display='none'; document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else if (this.options[this.selectedIndex].value=='working') {document.getElementById('working_status').style.display='inline'; document.getElementById('merge').style.display='none'; document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else if (this.options[this.selectedIndex].value=='close') {document.getElementById('working_status').style.display='none'; document.getElementById('merge').style.display='none'; document.getElementById('problem').style.display='block'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else {document.getElementById('merge').style.display='none'; document.getElementById('working_status').style.display='none';  document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true;}"  >
                <?php /* ?><option value="">Select Action</option><?php */ ?>
                <option value="working" <?=$info['do']=='working'?'selected':''?> >Ticket Status</option>
                <?php /*if(!$ticket->isoverdue()){ ?>
                <option value="overdue" <?=$info['do']=='overdue'?'selected':''?> >Mark Overdue</option>
                <?}?>
                <?php if($ticket->isAssigned()){ ?>
                <option value="release" <?=$info['do']=='release'?'selected':''?> >Release (unassign)</option>
                <?}?>
                <?php  if($thisuser->canCloseTickets()){
                    //if you can close a ticket...reopening it is given.
                    if($ticket->isOpen()){?>
                     <option value="close" <?=$info['do']=='close'?'selected':''?> >Close Ticket</option>
                    <?php }else{?>
                     <option value="reopen" <?=$info['do']=='reopen'?'selected':''?> >Reopen Ticket</option>
                    <?php }
                }  ?>
                <?php
                 if($thisuser->canManageBanList()) {
                    if(!$emailBanned) {?>
                        <option value="banemail" >Ban Email <?=$ticket->isOpen()?'&amp; Close':''?></option>
                    <?php }else{?>
                        <option value="unbanemail">Un-Ban Email</option>
                    <?php }
                 } ?>
                <?php if($thisuser->canDeleteTickets()){ //oooh...fear the deleters! ?>
                <option value="delete" >Delete Ticket</option>
                <option value="merge" <?=$info['do']=='merge'?'selected':''?> >Merge with</option>
                <?php }*/ ?>
            </select>
            <span id="working_status" style="display:inline-block; margin:0 10px;">
            	 <select name="working_status">
                  <?php $working_statuses=db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC'); while($working_status = mysqli_fetch_array($working_statuses)) if($working_status['id']) echo '<option value="'.$working_status['id'].'" '.($working_status['id']==$info['working_status']?'selected="selected"':'').'>'.$working_status['description'].'</option>'; ?>
            	</select>
            </span>
            <?php /* ?><span id="merge" style="display:none; margin:0 10px;">
            	 <select name="merged">
            	 <?php
                	$resp=db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE ticket_id<>"'.$ticket->getId().'" AND client_id = "'.$ticket->getAccountId().'" AND status<>"closed" ORDER BY ticketID ASC');
                	while($row=db_fetch_array($resp)){ ?>
                    <option value="<?=$row['ticket_id']?>">Ticket #<?=$row['ticketID']?> - <?=strlen($row['subject'])>100?substr($row['subject'], 0, 100).'...':$row['subject']?></option>
                	<?php }?>
            	</select>
                <br /><span style="color:#C00;">* The selected ticket will be irreversibly emptied and closed.</span>
            </span><?php */ ?>
             &nbsp; <font class="error">&nbsp;<?=$errors['working_status']?></font>
       </td>

    </tr>

    <tr>

        <td align="left" valign="top"><b>Internal Note:</b></td>

        <td colspan=2>

            <i>Reasons for the edit.</i><font class="error"><b><!--* -->&nbsp;<?=$errors['note']?></b></font><br/>

            <textarea name="note" cols="45" rows="5" wrap="soft"><?=$info['note']?></textarea></td>

    </tr>

    <tr>

        <td align="left" valign="top"><b style="color:#C00;">Special Note:</b></td>

        <td colspan=2>

            <i style="color:#C00;">Important notes that any technician should read first</i><br/>

            <textarea name="specialnote" cols="45" rows="5" wrap="soft"><?=$info['specialnote']?></textarea></td>

    </tr>

    <tr height=2px><td align="left" colspan=2 >&nbsp;</td></tr>

    <tr>

        <td></td>

        <td colspan=2>

            <input class="button" type="submit" name="submit_x" value="Update Ticket">

            <input class="button" type="reset" value="Reset">

            <input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="tickets.php?id=<?=$ticket->getId()?>"'>    

        </td>

    </tr>

  </form>

</table>
<script> //ajax_account('<?=$info['onbehalfof']?>');</script>
