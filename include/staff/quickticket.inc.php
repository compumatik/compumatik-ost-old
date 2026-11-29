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

 <input type='hidden' name='a' value='quick'>

   <table width="100%" border="0" cellspacing=1 cellpadding=2 style="position:relative;">

    <tr><td align="left" colspan=3>Please fill in the form below to open a new ticket.</td></tr>

    <tr>

        <td align="left" nowrap width="150"><b>Account/Client:</b></td>

        <td colspan="2">
        
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='tickets.php?a=quick&client="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
            <div style="float:left; width:245px; margin-right: 3px; position:relative;">
            	<input type="text" id="quick" name="quick" value="Client Quick Search" onkeyup="ajax_quickSearch('quick_ticket')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}">
				<div id="quick-show" style="width:245px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
            </div>

            
            <div style="float:left; margin: 0 3px 0 30px; position:relative;">
				<? $client = $_POST['client_id'] ? $_POST['client_id'] : ($_GET['client'] ? $_GET['client'] : NULL); ?>
            	<select name="client_id" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'><option value="">None</option><?=getAccountList($client)?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['client_id']?></font>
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
    
    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>
    
    <tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select id="onbehalfof" name="onbehalfof" onchange="updatefields('onbehalfof')"><option value="">None</option><?=getContactEmailList($client, $info['onbehalfof'])?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['onbehalfof']?></font></td></tr>
    
    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>
    
    <tr><th>&nbsp;</th><td>
    	<div style="margin-top:0px; height:15px; color:#C00; clear:both;">
			<script type="text/javascript">
			function maria() {
				if(document.getElementById("blink").style.visibility != 'visible'){
					document.getElementById("blink").style.visibility = 'visible';
				} else if {
					document.getElementById("blink").style.visibility = 'hidden';
				} else {
					document.getElementById("blink").style.visibility = 'hidden';
				}
			}
			</script>
            <div style="float:left; width:220px;"><b>Assistance Mode:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="assistance" name="assistance" onChange="if (this.options[this.selectedIndex].value=='12' || this.options[this.selectedIndex].value=='16') {document.getElementById('trip2').style.display='inline'; document.getElementById('maria').style.display='inline';} else if (this.options[this.selectedIndex].value=='11') {document.getElementById('trip2').style.display='none'; document.getElementById('maria').style.display='inline';} else {document.getElementById('trip2').style.display='none'; document.getElementById('maria').style.display='none';}" style=""><option value=""></option><? $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC'); while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<option value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance']?'selected':'').'>'.$ligne2['reason_name'].'</option>';
			?></select></div>
            <div style="float:left; width:115px;"><span id="trip2" style=" <?=($_POST['assistance']==12||$_POST['assistance']==16?'display=inline;':'display:none;')?> "><select name="trip"><?
            	$trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');
				while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'selected':'').' />'.$ligne4['reason_name'].'</option>';
			?></select></div>
			<div style="float:left; width:200px; padding-left:20px;"><b>Log Reason:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="reason" name="reason"><option value=""></option><?
            	$reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');
				while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<option value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason']?'selected':'').'>'.$ligne3['reason_name'].'</option>';
			?></select></div>
    	</div>
    </td></tr>

    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>
    
    <? /*if($thisuser->isadmin()){?><tr>
        <th align="left" valign="top">Flat Rate:</th>
        <td>
			<script>
				function radio2() { 
				for(i=0;i<2;i++){
  					if(document.newticket.flatrate[i].checked){
						var tst = document.newticket.flatrate[i].value;
						break;
  					} 
				}
				if(tst==1) document.getElementById('flatprice').style.display='inline-block';
				else document.getElementById('flatprice').style.display='none';
			}
			</script>
            <input type="radio" id="flatrate" name="flatrate" value="0" <?=$info['flatrate']!=1?'CHECKED':''?> onclick="radio2()"> NO 
            &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
            <input type="radio" id="flatrate" name="flatrate" value="1" <?=$info['flatrate']==1?'CHECKED':''?> onclick="radio2()"> YES
            
           <span id="flatprice" style="display:<?=$info['flatrate']==1?'inline-block':'none'?>; color:#C00; font-weight:bold; padding:0px 0 0 30px;">
                Price &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                <input type="text" name="flatprice" value="<?=$info['flatprice']?$info['flatprice']:'0.00'?>" style="width:70px; height:18px; text-align:right;" >&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span style="color:#333; font-weight:100;">(X.YZ)</span>&nbsp;<font class="error"><b>*</b></font>
            	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;  
                Comment &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                <input name="flatcomment" value="<?=$info['flatcomment']?$info['flatcomment']:''?>" />
                <font class="error"><?=$errors['flatprice']?'<br />'.$errors['flatprice']:''?></font>
           </span>

        </td>

    </tr><tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr><? } else*/ echo '<input name="flatrate" type="hidden" value="0" />' ;?>
    
                           
   	<tr><th align="left" valign="top">Work Performed&nbsp;</th><td align="left"><textarea id="__description" name="description" rows="6" cols="70"><?=$_POST['description']?></textarea></td></tr>
    
    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>
                           
   	<tr><th align="left" valign="top">Time Worked&nbsp;</th><td align="left">15min billed automatically</td></tr>
    
    <tr height=2px><td align="left" colspan=3 >&nbsp;</td></tr>
    
    <tr><td></td><td colspan="2">
          <input class="button" type="submit" name="submit_x" value="Post & Close">
          <input class="button" type="reset" value="Reset">
          <input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="tickets.php"'>
    </td></tr>
    
    <input type="hidden" id="timeout2" name="timeout2" value="<?=date("Y-m-d H:i:s")?>" />
    <input type="hidden" name="timelog" value="900">
    <input type="hidden" name="ticket_status" value="Close" />
    <input type="hidden" name="phone" value="<?=$info['phone']?>">
    <input type="hidden" name="email" id="email" value="<?=$info['email']?>">
    <input type="hidden" name="name" id="name" value="<?=$info['name']?>">
    <input type="hidden" name="working_status" value="10" />
    <input type="hidden" name="deptId" value="1" />
    <input type="hidden" name="source" value="Phone" />
    <input type="hidden" name="subject" value="Quick Track : " />
    <input type="hidden" name="issue" value="Quick Track" />
    <input type="hidden" name="pri" value="2" />
    <input type="hidden" name="staffId" value="<?=$thisuser->getId()?>" />
    <input type="hidden" name="signature" value="mine" />
    <input type="hidden" name="username" value="<?=$thisuser->getName()?>">
	<input type="checkbox" name="alertstaff" style="display:none;" />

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

