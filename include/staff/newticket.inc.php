<?php

if(!defined('OSTSCPINC') || !is_object($thisuser) || !$thisuser->isStaff()) die('Access Denied');

$info=($_POST && $errors)?Format::input($_POST):array(); //on error...use the post data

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

<form id="newticket" name="newticket" action="tickets.php" method="post" enctype="multipart/form-data" style="position:relative;">

 <input type='hidden' name='a' value='open'>

   <table width="100%" border="0" cellspacing=1 cellpadding=2 style="position:relative;">

    <tr><td align="left" colspan=3>Please fill in the form below to open a new ticket.</td></tr>

    <tr>

        <td align="left" nowrap width="20%"><b>Account/Client:</b></td>

        <td colspan="2">
        
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='tickets.php?a=open&client="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>

			<? $client = $_POST['client_id'] ? $_POST['client_id'] : ($_GET['client'] ? $_GET['client'] : NULL); ?>
            <select name="client_id" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'><option value="">None</option><?=getAccountList($client)?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['client_id']?></font>
            
            <div style="float:right; width:245px; margin-right: 3px; position:relative;">
            	<input type="text" id="quick" name="quick" value="Client Quick Search" onkeyup="ajax_quickSearch('new_ticket')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}">
				<div id="quick-show" style="width:245px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
            </div>

        </td>

    </tr>

<? if($client){ ?>  

	
        	<div id="account" style="width:300px; position:absolute; top:75px; right:5px;">
<?php
#olfak
$display1 = '';
$display2 = '';
$list = '';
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
	if($total || !$totaux) $display3 = '<fieldset style="border:1px solid #CCC;"><legend>Account Summary</legend><div style="color:#C00;">'.$display1.($display5 ? '<br /><u>Services Plans</u>'.$display5  : '').'<input name="onbehalfof" type="hidden" value="'.$info['email'].'" /></div></fieldset>';
	
	
	$query2 = db_query('SELECT ticket_id, ticketID, created, subject, staff_id FROM '.TICKET_TABLE.' WHERE client_id = "'.$client.'" AND status = "open" ');
	$list .= '<table width="100%" class="dtable" style="border: 1px solid #CCC;">';
	while(list($ticket_id, $ticketID, $created, $subject, $staff_id)=db_fetch_row($query2)){
		$list .= '<tr class="row1">
			<td><a href="tickets.php?id='.$ticket_id.'" target="_blank">'.$ticketID.'</a></td>
			<td>'.Format::db_datetime($created).'</td>
			<td><a href="tickets.php?id='.$ticket_id.'" target="_blank">'.$subject.'</a></td>
			<td>'.getTotalTime($ticket_id).'</td>
			<td>'.display_techs($staff_id).'</td>
		</tr>';
	}
	$list .= '</table>';
				
}
//echo $display3;
//echo $list;



?>
            </div>

	<? #olfak
if(getClientAlert($client)) echo '<tr><td colspan="3" class="msg" style=""><br /><div id="blink" style="color:#FFF; font-size:20px; padding:5px; background-color:#C00;"><u>ALERT</u>: '.ucfirst(getClientAlert($client)).'</div><br /></td></tr>'; ?>
    
    <tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select id="onbehalfof" name="onbehalfof" onchange="updatefields('onbehalfof')"><option value="">None</option><?=getContactEmailList($client, $info['onbehalfof'])?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['onbehalfof']?></font></td></tr>

    <tr>
        <td align="left" nowrap width="20%"><b>Email Address:</b></td>
        <td><nobr>

            <input type="text" id="email" name="email" size="25" value="<?=$info['email']?>">

            &nbsp;<font class="error"><b>*<!-- --></b>&nbsp;<?=$errors['email']?></font>

            <? if($cfg->notifyONNewStaffTicket()) {?>

               &nbsp;&nbsp;&nbsp;

               <input type="checkbox" name="alertuser" <?=(!$errors || $info['alertuser'])? 'checked': ''?>>Send alert to user.

            <?}?>
        </nobr></td>
        <td rowspan="8" style="padding-left:20px;"><?=$display3.'<br />'.$list?></td>
    </tr>


    <tr>

        <td align="left" ><b>Full Name:</b></td>

        <td>

            <input type="text" id="name" name="name" size="25" value="<?=$info['name']?>">

            &nbsp;<font class="error"><b>*<!-- --></b>&nbsp;<?=$errors['name']?></font>

        </td>

    </tr>

    <tr>

        <td align="left">Telephone:</td>

        <td><input type="text" name="phone" size="25" value="<?=$info['phone']?>">

            &nbsp;Ext&nbsp;<input type="text" name="phone_ext" size="6" value="<?=$info['phone_ext']?>">

            <font class="error">&nbsp;<?=$errors['phone']?></font></td>

    </tr>

    <? if($thisuser->isadmin()){?><tr>

        <td align="left" valign="top"><b style="color:#C00;">Flat Rate:</b></td>

        <td style="color:#C00;">
<script>
function radio2() { 
	for(i=0;i<2;i++){
  		if(document.newticket.flatrate[i].checked){
			var tst = document.newticket.flatrate[i].value;
			break;
  		} 
	}
	if(tst==1) document.getElementById('flatprice').style.display='block';
	else document.getElementById('flatprice').style.display='none';
}
</script>
            <input type="radio" id="flatrate" name="flatrate" value="0" <?=$info['flatrate']!=1?'CHECKED':''?> onclick="radio2()"> NO 
            &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
            <input type="radio" id="flatrate" name="flatrate" value="1" <?=$info['flatrate']==1?'CHECKED':''?> onclick="radio2()"> YES
            
           <div id="flatprice" style="display:<?=$info['flatrate']==1?'block':'none'?>; color:#C00; font-weight:bold; padding:5px 0 0 0;">
            	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; Price &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <input type="text" name="flatprice" value="<?=$info['flatprice']?$info['flatprice']:'0.00'?>" style="width:70px; height:18px; text-align:right;" >&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#333; font-weight:100;">(X.YZ)</span>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['flatprice']?></font>
                <div style="height:3px;">&nbsp;</div>
            	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <span style="padding:0 0 10px 0;">Comment</span> &nbsp;&nbsp;&nbsp; <textarea name="flatcomment"><?=$info['flatcomment']?$info['flatcomment']:''?></textarea> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</font>
           </div>

        </td>

    </tr><? } else echo '<input name="flatrate" type="hidden" value="0" />' ;?>

    <tr height=2px><td align="left" colspan=2 >&nbsp;</td></tr>

    <tr>

        <td align="left"><b>Ticket Source:</b></td>

        <td>

            <select name="source">

                <option value="" selected >Select Source</option>

                <option value="Phone" <?=($info['source']=='Phone')?'selected':''?>>Phone</option>

                <option value="Email" <?=($info['source']=='Email')?'selected':''?>>Email</option>

                <option value="Other" <?=($info['source']=='Other')?'selected':''?>>Other</option>

            </select>

            &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['source']?></font>

        </td>

    </tr>

    <tr>

        <td align="left"><b>Department:</b></td>

        <td>

            <select name="deptId">

                <option value="" selected >Select Department</option>

                <?

                 $services= db_query('SELECT dept_id,dept_name FROM '.DEPT_TABLE.' ORDER BY dept_name');

                 while (list($deptId,$dept) = db_fetch_row($services)){

                    $selected = ($info['deptId']==$deptId)?'selected':''; ?>

                    <option value="<?=$deptId?>"<?=$selected?>><?=$dept?></option>

                <?

                 }?>

            </select>

            &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['deptId']?></font>

        </td>

    </tr>

    <tr>

        <td align="left"><b>Subject:</b></td>

        <td>

            <input type="text" name="subject" size="35" value="<?=$info['subject']?>">

            &nbsp;<font class="error">*&nbsp;<?=$errors['subject']?></font>

        </td>

    </tr>

    <tr>

        <td align="left" valign="top"><b>Cc:</b></td>

        <td valign="top">
            <textarea name="cc" cols="45" rows="2" wrap="soft"><?=$info['cc']?></textarea>
        </td>

    </tr>

    <tr>

        <td align="left" valign="top"><b>Issue Summary:</b></td>

        <td colspan="2">

            <i>Visible to client/customer.</i><font class="error"><b>*&nbsp;<?=$errors['issue']?></b></font><br/>

            <?

            $sql='SELECT premade_id,title FROM '.KB_PREMADE_TABLE.' WHERE isenabled=1';

            $canned=db_query($sql);

            if($canned && db_num_rows($canned)) {

            ?>

             Premade:&nbsp;

              <select id="canned" name="canned"

                onChange="getCannedResponse(this.options[this.selectedIndex].value,this.form,'issue');this.selectedIndex='0';" >

                <option value="0" selected="selected">Select a premade reply/issue</option>

                <?while(list($cannedId,$title)=db_fetch_row($canned)) { ?>

                <option value="<?=$cannedId?>" ><?=Format::htmlchars($title)?></option>

                <?}?>

              </select>&nbsp;&nbsp;&nbsp;<label><input type='checkbox' value='1' name=append checked="true" />Append</label>

            <?}?>

            <textarea id="issue" name="issue" cols="55" rows="8" wrap="soft"><?=$info['issue']?></textarea></td>

    </tr>

    <?if($cfg->canUploadFiles()) {

        ?>

    <tr>

        <td>Attachment:</td>

        <td colspan="2">

            <input type="file" name="attachment"><font class="error">&nbsp;<?=$errors['attachment']?></font>

        </td>

    </tr>

    <?}?>

    <tr>

        <td align="left" valign="top">Internal Note:</td>

        <td colspan="2">

            <i>Optional Internal note(s).</i><font class="error"><b>&nbsp;<?=$errors['note']?></b></font><br/>

            <textarea name="note" cols="55" rows="5" wrap="soft"><?=$info['note']?></textarea></td>

    </tr>



    <tr>

        <td align="left" valign="top">Due Date:</td>

        <td colspan="2">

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

        <td colspan="2">

            <select name="pri">

              <?

                $info['pri']=$info['pri']?$info['pri']:$cfg->getDefaultPriorityId();

                while($row=db_fetch_array($priorities)){ ?>

                    <option value="<?=$row['priority_id']?>" <?=$info['pri']==$row['priority_id']?'selected':''?> ><?=$row['priority_desc']?></option>

              <?}?>

            </select>

        </td>

       </tr>

    <? }?>

    <?php

    $services= db_query('SELECT topic_id,topic FROM '.TOPIC_TABLE.' WHERE isactive=1 ORDER BY topic');

    if($services && db_num_rows($services)){ ?>

    <tr>

        <td align="left" valign="top">Help Topic:</td>

        <td colspan="2">

            <select name="topicId">

                <option value="" selected >Select One</option>

                <?

                 while (list($topicId,$topic) = db_fetch_row($services)){

                    $selected = ($info['topicId']==$topicId)?'selected':''; ?>

                    <option value="<?=$topicId?>"<?=$selected?>><?=$topic?></option>

                <?

                 }?>

            </select>

            &nbsp;<font class="error">&nbsp;<?=$errors['topicId']?></font>

        </td>

    </tr>

    <?

    }?>

    <tr>

        <td>Assign To:</td>

        <td colspan="2">

            <select id="staffId" name="staffId">

                <option value="" selected="selected">-Assign To Staff-</option>

                <?

                    //TODO: make sure the user's group is also active....DO a join.

                    $sql=' SELECT staff_id,CONCAT_WS(", ",lastname,firstname) as name FROM '.STAFF_TABLE.' WHERE isactive=1 AND onvacation=0 ';

                    $depts= db_query($sql.' ORDER BY lastname,firstname ');

                    while (list($staffId,$staffName) = db_fetch_row($depts)){

                        $selected = ($info['staffId']==$staffId)?'selected':''; ?>

                        <option value="<?=$staffId?>"<?=$selected?>><?=$staffName?></option>

                    <?

                    }?>

            </select><font class='error'><!--* -->&nbsp;<?=$errors['staffId']?></font>

                &nbsp;&nbsp;&nbsp;

                <input type="checkbox" name="alertstaff" <?=(!$errors || $info['alertstaff'])? 'checked': ''?>>Send alert to assigned staff.

        </td>

    </tr>

    <tr>

        <td>Signature:</td>

        <td colspan="2"> <?php

            $appendStaffSig=$thisuser->appendMySignature();

            $info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.

            ?>

            <div style="margin-top: 2px;">

                <label><input type="radio" name="signature" value="none" checked > None</label>

                <?if($appendStaffSig) {?>

                    <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':''?> > My signature</label>

                 <?}?>

                 <label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature (if any)</label>

            </div>

        </td>

    </tr>

    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>

    <tr>

        <td></td>

        <td colspan="2">

            <input class="button" type="submit" name="submit_x" value="Submit Ticket">

            <input class="button" type="reset" value="Reset">

            <input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="tickets.php"'> 
            
            <input name="username" type="hidden" value="<?=$thisuser->getName()?>">
            
            <input name="working_status" type="hidden" value="3">
  

        </td>

    </tr>

<? } ?>

  </table>
  
  
  

    <tr><td colspan="3"></td></tr>
    

</form>

<script type="text/javascript">

    

    var options = {

        script:"ajax.php?api=tickets&f=searchbyemail&limit=10&",

        varname:"input",

        json: true,

        shownoresults:false,

        maxresults:10,

        callback: function (obj) { document.getElementById('email').value = obj.id; document.getElementById('name').value = obj.info; return false;}

    };

    var autosug = new bsn.AutoSuggest('email', options);

</script>

