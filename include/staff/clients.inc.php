<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

$info=null;

if($_REQUEST['a']=='gfi'){ 
    $title='GFI Parser';
    $action='gfi';
}elseif($_REQUEST['a']=='manager'){ 
    $title='Client Manager';
    $action='update';
}elseif($_REQUEST['a']=='new'){ 
    $title='Add a New Client';
    $action='update';
}elseif($_REQUEST['a']=='techs'){ 
    $title='Assigned Technician';
    $action='update';
    #$info=$dept->getInfo();
}elseif($_REQUEST['a']=='plans'){ 
    $title='Service Plans';
    $action='update';
    #$info=$dept->getInfo();
}elseif($_REQUEST['a']=='contacts'){ 
    $title='Contacts Report';
    $action='update';
}else {
    $title='Clients';
    //$action='create';
    $info['ispublic']=isset($info['ispublic'])?$info['ispublic']:1;
}



?>

<br /><div class="msg"><?=$title?></div><br />

<?php if($_REQUEST['a']=='gfi'){  ?>



<table width="100%" border="0" cellspacing=0 cellpadding=0>
	<form action="admin.php?t=clients&a=<?=$_REQUEST['a']?>&id=<?=$_REQUEST['id']?>" method="POST" name="dept">
		<input type="hidden" name="do" value="<?=$action?>">
		<input type="hidden" name="a" value="<?=Format::htmlchars($_REQUEST['a'])?>">
		<input type="hidden" name="t" value="clients">
        
        
				<?php
                $temp4 = db_query('SELECT * FROM '.CLIENT_GFI.' WHERE id = "1"');
				$ligne4 = mysqli_fetch_array($temp4);
				?>
                
		<tr><td><table width="100%">
        
        	<tr><td width="50%" valign="top" align="left" style="position:relative;"><strong>From Email Address</strong></td><td width="50%" valign="top" align="left"><input name="email" type="text" value="<?=$ligne4['email']?>" /></td></tr>
        
        	<tr><td width="50%" valign="top" align="left" style="position:relative;"><strong>From Email Address (2)</strong></td><td width="50%" valign="top" align="left"><input name="email2" type="text" value="<?=$ligne4['email2']?>" /></td></tr>
        
        	<tr><td width="50%" valign="top" align="left" style="position:relative;"><strong>From Email Address (3)</strong></td><td width="50%" valign="top" align="left"><input name="email3" type="text" value="<?=$ligne4['email3']?>" /></td></tr>
        
        	<tr><td width="50%" valign="top" align="left" style="position:relative;"><strong>Start Delimiter</strong> <span style="color:#F00;">*</span></td><td width="50%" valign="top" align="left"><input name="start" type="text" value="<?=$ligne4['start']?>" /></td></tr>
        
        	<tr><td width="50%" valign="top" align="left" style="position:relative;"><strong>End Delimiter</strong> <span style="color:#F00;">*</span></td><td width="50%" valign="top" align="left"><input name="end" type="text" value="<?=$ligne4['end']?>" /></td></tr>
        
        	<tr><td colspan="2" valign="top" align="left" style="font-style:italic; padding:0 0 0 20px; line-height: 17px;"><br /><u>Email with subject</u>: Server Backup Fail <?=$ligne4['start']?>COMPUMATIK<?=$ligne4['end']?><br /><u>Sent from</u>: <?=$ligne4['email']?><br /><u>Will be assigned to client</u>: COMPUMATIK<br /><br /></td></tr>
            
        </table></td></tr>
        
    	<tr><td style="padding:10px 0 10px 200px;">
        	<input class="button" type="submit" name="submit" value="Submit">
        	<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="admin.php?t=clients"'>
    	</td></tr>        
	</form>
 </table>


<?php }elseif($_REQUEST['a']=='manager'){  ?>



<table width="100%" border="0" cellspacing=0 cellpadding=0>
	<form action="admin.php?t=clients&a=<?=$_REQUEST['a']?>&id=<?=$_REQUEST['id']?>" method="POST" name="dept">
		<input type="hidden" name="do" value="<?=$action?>">
		<input type="hidden" name="a" value="<?=Format::htmlchars($_REQUEST['a'])?>">
		<input type="hidden" name="t" value="clients">
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=clients&a=manager&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
var level = 1;
function display_new(override){
	if(override>level) level = override;
	//document.getElementById('contact'+level).innerHTML = '<tr><td><input type="text" name="contact_first'+level+'" size=15  value="<?=ucwords($ligne3['contact_first'])?>" /></td><td><input type="text" name="contact_last'+level+'" size=15 value="<?=ucwords($ligne3['contact_last'])?>" /></td><td><input type="text" name="contact_title'+level+'" size=10 value="<?=ucwords($ligne3['contact_title'])?>" /></td><td><input type="text" name="contact_email'+level+'" size=20 value="<?=ucwords($ligne3['contact_email'])?>" /></td><td><input type="text" name="contact_phone'+level+'" size=10 value="<?=ucwords($ligne3['contact_phone'])?>" /></td><td align="center"><input type="checkbox" name="contact_status'+level+'" value="1" checked /></td><td>&nbsp;</td></tr>';
	document.getElementById('contact'+level).style.display = "table-row";
	level = level +1;
}
</script>
		<tr><td><table width="100%"><tr>
        
        	<td width="50%" valign="top" align="left" style="position:relative;">
				<div style="position:relative;"><input type="text" id="quick" name="quick" value="Client Quick Search" onkeyup="ajax_quickSearch('client_admin')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}"></div>
				<div id="quick-show" style="width:500px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
            </td>
        
        	

        	<td width="50%" valign="top" align="right"><select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'>
            	<option value="">Select One</option>
				<?php
                $clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"2" AND status<>"3" ORDER BY account_name ASC');
				$ligne2 = array();
				while($ligne = mysqli_fetch_array($clients)){
					if($id==$ligne['client_id']) foreach($ligne as $cle=>$value) $ligne2[$cle] = $value;
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$id)?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
                <!--<option value="new"<?=($id=='new')?'selected':''?>>Add A New Client</option> -->
            </select><br /><br /></td>
            
        </tr></table></td></tr>
        <?php if($_REQUEST['id']){ 
			if($_REQUEST['id']=="new") foreach($_POST as $cle=>$value) $ligne2[$cle] = $value;
		?>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2">
        		<tr class="header" id="general"><td colspan=8>General</td></tr>
        		<tr><th colspan=2>Account ID:</th><td colspan=6><input type="text" name="account_id" size=32 value="<?=$ligne2['account_id']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<?php /* ?><tr><th colspan=2>GFI Client ID:</th><td colspan=6><input type="text" name="gfi_id" size=32 value="<?=$ligne2['gfi_id']?>">&nbsp;<font class="error">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="./../fantversion.php" target="_blank">Find GFI ID</a></font></td></tr><?php */ ?>
        		<tr><th colspan=2>ATERA Client ID:</th><td colspan=6><input type="text" name="atera_id" size=32 value="<?=$ligne2['atera_id']?>">&nbsp;<font class="error">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<a href="./../fantversion2.php" target="_blank">Find ATERA ID</a></font></td></tr>
        		<tr><th colspan=2>Account Name:</th><td colspan=6><input type="text" name="account_name" size=32 value="<?=$ligne2['account_name']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Status:</th><td colspan=5><input type="radio" name="status" value="" <?=$ligne2['status']!="0"?'checked="checked"':''?>>&nbsp;Active<br/><input type="radio" name="status" value="0" <?=$ligne2['status']!="0"?'':'checked="checked"'?>>&nbsp;Inactive</td></tr><? /* ?><? */ ?>
        		<tr><th colspan=2>Address:</th><td colspan=6><textarea name="address" rows="3" cols="35"><?=$ligne2['address']?></textarea>&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Primary Phone:</th><td colspan=6><input type="text" name="phone1" size=32 value="<?=$ligne2['phone1']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Secondary Phone:</th><td colspan=6><input type="text" name="phone2" size=32 value="<?=$ligne2['phone2']?>"></td></tr>
        		<tr><th colspan=2>Fax:</th><td colspan=6><input type="text" name="fax" size=32 value="<?=$ligne2['fax']?>"></td></tr>
        		<tr><th colspan=2>URL:</th><td colspan=6><input type="text" name="web" size=32 value="<?=$ligne2['web']?>"></td></tr>
        		<tr><th colspan=2>Primary Email:</th><td colspan=6><input type="text" name="email" size=32 value="<?=$ligne2['email']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Trip (km):</th><td colspan=6><input type="text" name="trip" size=32 value="<?=$ligne2['trip']?>"></td></tr>
        		<tr><th colspan=2 style="color:#C00;"><strong>Goal</strong></th><td colspan=5><i style="color:#C00;">In hours</i><br/><input type="text" name="goal" size=32 value="<?=$ligne2['goal']?>"></td></tr>
        		<tr><th colspan=2>Alert:</th><td colspan=6><i style="color:#C00;">Important notes on a client that any technician should read first</i><br/><input type="text" name="referral" size=32 value="<?=$ligne2['referral']?>"></td></tr>
        		<tr><th colspan=2>Guardz Cybersecurity Account(s):</th><td colspan=6><input type="text" name="guardz" size=32 value="<?=$ligne2['guardz']?>"></td></tr>
        		<tr><th colspan=2>VoIP Account(s):</th><td colspan=6><input type="text" name="voip" size=32 value="<?=$ligne2['voip']?>"></td></tr>
        		<tr><th colspan=2>Storage:</th><td colspan=6><input type="text" name="storage" size=32 value="<?=$ligne2['storage']?>"></td></tr>

                
        		<tr class="header"><td colspan=8>Auto-assign Technician</td></tr>
                <tr><th colspan=2><!--Technician (s) --></th><td colspan=6><select name="default_techs"><option value="">Select a Technician</option>
				<?php
                $techs = db_query('SELECT staff_id, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive="1" order by firstname ASC');
				while($ligne4 = mysqli_fetch_array($techs)){ 
				?>
                     <option value="<?=$ligne4['staff_id']?>" <?=$ligne4['staff_id']==$ligne2['default_techs']?'selected':''?>><?=ucwords($ligne4['firstname'])." ".ucwords($ligne4['lastname'])?></option>
                <?
                }
				?>
            	</select></td></tr>
                
        		<tr class="header"><td colspan=8>Service Plan</td></tr>
                <tr><th colspan=2>&nbsp;</th><td colspan=6>
				<?php
                $sps = db_query('SELECT * FROM '.SERVICE_PLANS_TABLE.' order by contract_name ASC');
				$contract = unserialize($ligne2['contract']);
				while($ligne5 = mysqli_fetch_array($sps)){
				?>
                     <!--<div style="float:left; width:48%;"><input name="contract_id[]" type="checkbox" value="<?=$ligne5['contract_id']?>" <?=preg_match("/\b".$ligne5['contract_id']."\b/i",$ligne2['contract_id'])?'checked':''?> />&nbsp;<?=ucwords($ligne5['contract_name'])?></div> -->
                     <div style="margin-bottom:5px; border-bottom:1px solid #CCC; padding:5px 0;">
                     	<input name="contract_id[]" type="checkbox" value="<?=$ligne5['contract_id']?>" <?=preg_match("/\b".$ligne5['contract_id']."\b/i",$ligne2['contract_id'])?'checked':''?> />&nbsp;<?=ucwords($ligne5['contract_name'])?>
                        <div style="float:right; width:60%;">
                        	Contract ID/Details&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input name="contract[<?=$ligne5['contract_id']?>]" value="<?=$contract[$ligne5['contract_id']]?>" style="height:18px; width:250px; font-size:12px;" />
                        </div>
                     </div>
                <?
                }
				?>
            	</td></tr>
                
        		<tr class="header"><td id="contact" colspan=8>Contacts</td></tr>
                <tr><th>First&nbsp;<font class="error">*&nbsp;</font></th><th>Last&nbsp;<font class="error">*&nbsp;</font></th><th>Title</th><th>Email&nbsp;<font class="error">*&nbsp;</font></th><th>Phone</th><th width="10px" align="center">Admin</th><th width="10px" align="center">Active</th><th width="10px" align="center">Delete</th></tr>
                <?php
				$i= 0;
                if($ligne2['client_id']){
					$contacts=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE client_id="'.$ligne2['client_id'].'" AND contact_status<>"2" AND contact_status<>"3"');
					while($ligne3 = mysqli_fetch_array($contacts)){
						$i++;
				?>
                		<tr><td><input type="text" name="contact_first<?=$i?>" size=15  value="<?=ucwords($ligne3['contact_first'])?>" /></td><td><input type="text" name="contact_last<?=$i?>" size=15 value="<?=ucwords($ligne3['contact_last'])?>" /></td><td><input type="text" name="contact_title<?=$i?>" size=10 value="<?=ucwords($ligne3['contact_title'])?>" /></td><td><input type="text" name="contact_email<?=$i?>" size=20 value="<?=$ligne3['contact_email']?>" /></td><td><input type="text" name="contact_phone<?=$i?>" size=10 value="<?=ucwords($ligne3['contact_phone'])?>" /></td><td align="center"><input type="checkbox" name="contact_level<?=$i?>" value="1" <?=$ligne3['contact_level']==1?'checked':''?> /></td><td align="center"><input type="checkbox" name="contact_status<?=$i?>" value="1" <?=$ligne3['contact_status']==1?'checked':''?> /></td><td align="center"><input type="checkbox" name="del<?=$i?>" value="<?=ucwords($ligne3['contact_id'])?>" /><input type="hidden" name="contact_id<?=$i?>" value="<?=ucwords($ligne3['contact_id'])?>" /></td></tr>
                <?
                	}
				}
				//for($j=$i+1; $j<30; $j++) echo '<tbody id="contact'.$j.'" style="height:1px; "></tbody>';
				for($j=$i+1; $j<30; $j++) echo '<tr id="contact'.$j.'" style="display:none;"><td><input type="text" name="contact_first'.$j.'" size=15  value="" /></td><td><input type="text" name="contact_last'.$j.'" size=15 value="" /></td><td><input type="text" name="contact_title'.$j.'" size=10 value="" /></td><td><input type="text" name="contact_email'.$j.'" size=20 value="" /></td><td><input type="text" name="contact_phone'.$j.'" size=10 value="" /></td><td align="center"><input type="checkbox" name="contact_level'.$j.'" value="1" /></td><td align="center"><input type="checkbox" name="contact_status'.$j.'" value="1" checked /></td><td>&nbsp;</td></tr>';
				?>
                <tr><td colspan=8><a href="#contact" onclick="display_new(<?=($i+1)?>);">Add New Contact</a>&nbsp;&nbsp;&nbsp;<font class="error" style="font-size:9px; font-weight:100;">Maximum of 29 contacts</font></td></tr>
             </table>
        <tr>
        
    	<tr><td style="padding:10px 0 10px 200px;">
        	<input type="hidden" name="client_id" value="<?=$ligne2['client_id']?>"><input type="hidden" name="do" value="manager">
        	<input class="button" type="submit" name="submit" value="Submit">
        	<input class="button" type="reset" name="reset" value="Reset">
        	<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="admin.php?t=clients"'>
    	</td></tr>        
	</form>
        <? } ?>
 </table>
        
        

<?php }elseif($_REQUEST['a']=='contacts'){  ?>



<script> 
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=clients&a=contacts&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
<table width="100%" border="0" cellspacing=0 cellpadding=0>
		<tr><td><table width="100%"><tr>

        	<td width="100%" valign="top"><select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'>
            	<option value="">Select One</option>
				<?php
                $clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"2" AND status<>"3" ORDER BY account_name ASC');
				$ligne2 = array();
				while($ligne = mysqli_fetch_array($clients)){
					if($id==$ligne['client_id']) foreach($ligne as $cle=>$value) $ligne2[$cle] = $value;
				?>
                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$id)?'selected':''?>><?=ucwords($ligne['account_name'])?></option>
                <?
                }
				?>
            </select><br /><br /></td>
            
        </tr></table></td></tr>
        <?php if($_REQUEST['id']){ 
			if($_REQUEST['id']=="new") foreach($_POST as $cle=>$value) $ligne2[$cle] = $value;
		?>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2">
        		<tr class="header" id="general"><td colspan=8>General</td></tr>
        		<tr><th colspan=2>Account Name:</th><td colspan=6><?=$ligne2['account_name']?></td></tr>
        		<tr><th colspan=2>Address:</th><td colspan=6><?=$ligne2['address']?></td></tr>
        		<tr><th colspan=2>Primary Phone:</th><td colspan=6><?=$ligne2['phone1']?></td></tr>
        		<tr><th colspan=2>Secondary Phone:</th><td colspan=6><?=$ligne2['phone2']?></td></tr>
        		<tr><th colspan=2>Fax:</th><td colspan=6><?=$ligne2['fax']?></td></tr>
        		<tr><th colspan=2>URL:</th><td colspan=6><?=$ligne2['web']?></td></tr>
        		<tr><th colspan=2>Primary Email:</th><td colspan=6><?=$ligne2['email']?></td></tr>
        		
                
                <?php if($ligne2['contract_id']){ ?>          
        		<tr class="header"><td colspan=8>Service Plan</td></tr>
                <tr><th colspan=2>&nbsp;</th><td colspan=6>
				<?php
                $sps = db_query('SELECT * FROM '.SERVICE_PLANS_TABLE.' order by contract_name ASC');
				$contract = unserialize($ligne2['contract']);
				while($ligne5 = mysqli_fetch_array($sps)) echo preg_match("/\b".$ligne5['contract_id']."\b/i",$ligne2['contract_id'])?'<div style="margin-bottom:5px; border-bottom:1px solid #CCC; padding:5px 0;">'.ucwords($ligne5['contract_name']).'</div>':'';
				?>
            	</td></tr>
                <?php } ?>
                
                
        		<tr class="header"><td id="contact" colspan=8>Contacts</td></tr>
                <tr><th>Firstname</th><th>Lastname</th><th>Title</th><th>Email</th><th>Phone</th><th width="10px" align="right">Admin</th></tr>
                <?php
				$i= 0;
                if($ligne2['client_id']){
					$contacts=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE client_id="'.$ligne2['client_id'].'" AND contact_status<>"2" AND contact_status<>"3"');
					while($ligne3 = mysqli_fetch_array($contacts)){
						$i++;
				?>
                		<tr>
                        	<td><?=ucwords($ligne3['contact_first'])?></td>
                            <td><?=ucwords($ligne3['contact_last'])?></td>
                            <td><?=ucwords($ligne3['contact_title'])?></td>
                            <td><?=$ligne3['contact_email']?></td>
                            <td><?=ucwords($ligne3['contact_phone'])?></td>
                            <td align="right"><?=$ligne3['contact_level']==1?'Yes':'No'?></td>
                       </tr>
                <?
                	}
				}
				?>
             </table>
        <tr>
        <? } ?>
 </table>
        
        

<?php }elseif($_REQUEST['a']=='new'){  ?>



<table width="100%" border="0" cellspacing=0 cellpadding=0>
	<form action="admin.php?t=clients&a=<?=$_REQUEST['a']?>&id=<?=$id?>" method="POST" name="dept">
		<input type="hidden" name="do" value="<?=$action?>">
		<input type="hidden" name="a" value="manager">
		<input type="hidden" name="t" value="clients">
<script>
var level = 1;
function display_new(override){
	if(override>level) level = override;
	document.getElementById('contact'+level).style.display = "table-row";
	level = level +1;
}
</script>
        <?php
			foreach($_POST as $cle=>$value) $ligne2[$cle] = $value;
		?>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2">
        		<tr class="header" id="general"><td colspan=8>General</td></tr>
        		<tr><th colspan=2 width="40%">Account ID:</th><td colspan=6><input type="text" name="account_id" size=32 value="<?=$ligne2['account_id']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Account Name:</th><td colspan=6><input type="text" name="account_name" size=32 value="<?=$ligne2['account_name']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<? /* ?><tr><th colspan=2>Status:</th><td colspan=5><input type="radio" name="status" value="1" <?=!$_POST||$ligne2['status']=='1'?'checked="checked"':''?>>&nbsp;Active<br/><input type="radio" name="status" value="0" <?=$_POST&&$ligne2['status']=='0'?'checked="checked"':''?>>&nbsp;Inactive</tr><? */ ?>
        		<tr><th colspan=2>Address:</th><td colspan=6><textarea name="address" rows="3" cols="35"><?=$ligne2['address']?></textarea>&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Primary Phone:</th><td colspan=6><input type="text" name="phone1" size=32 value="<?=$ligne2['phone1']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Secondary Phone:</th><td colspan=6><input type="text" name="phone2" size=32 value="<?=$ligne2['phone2']?>"></td></tr>
        		<tr><th colspan=2>Fax:</th><td colspan=6><input type="text" name="fax" size=32 value="<?=$ligne2['fax']?>"></td></tr>
        		<tr><th colspan=2>URL:</th><td colspan=6><input type="text" name="web" size=32 value="<?=$ligne2['web']?>"></td></tr>
        		<tr><th colspan=2>Primary Email:</th><td colspan=6><input type="text" name="email" size=32 value="<?=$ligne2['email']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th colspan=2>Trip (km):</th><td colspan=6><input type="text" name="trip" size=32 value="<?=$ligne2['trip']?>"></td></tr>
        		<tr><th colspan=2 style="color:#C00;"><strong>Goal</strong></th><td colspan=6><i style="color:#C00;">In hours</i><br/><input type="text" name="goal" size=32 value="<?=$ligne2['goal']?>"></td></tr>
        		<tr><th colspan=2>Alert:</th><td colspan=6><i style="color:#C00;">Important notes on a client that any technician should read first</i><br/><input type="text" name="referral" size=32 value="<?=$ligne2['referral']?>"></td></tr>
        		<tr><th colspan=2>Guardz Cybersecurity Account(s):</th><td colspan=6><input type="text" name="guardz" size=32 value="<?=$ligne2['guardz']?>"></td></tr>
        		<tr><th colspan=2>VoIP Account(s):</th><td colspan=6><input type="text" name="voip" size=32 value="<?=$ligne2['voip']?>"></td></tr>
                <tr><th colspan=2>Storage:</th><td colspan=6><input type="text" name="storage" size=32 value="<?=$ligne2['storage']?>"></td></tr>

        		<tr class="header"><td colspan=8>Auto-assign Technician</td></tr>
                <tr><th colspan=2><!--Technician (s) --></th><td colspan=6><select name="default_techs"><option value="">Select a Technician</option>
				<?php
                $techs = db_query('SELECT staff_id, firstname, lastname FROM '.STAFF_TABLE.' order by firstname ASC');
				while($ligne4 = mysqli_fetch_array($techs)){
				?>
                     <option value="<?=$ligne4['staff_id']?>" <?=$ligne4['staff_id']==$ligne2['default_techs']?'selected':''?>><?=ucwords($ligne4['firstname'])." ".ucwords($ligne4['lastname'])?></option>
                <?
                }
				?>
            	</select></td></tr>
                
        		<tr class="header"><td colspan=8>Service Plan</td></tr>
                <tr><th colspan=2>&nbsp;</th><td colspan=6>
				<?php
                $sps = db_query('SELECT * FROM '.SERVICE_PLANS_TABLE.' order by contract_name ASC');
				while($ligne5 = mysqli_fetch_array($sps)){
				?>
                     <div style="float:left; width:48%;"><input name="contract_id[]" type="checkbox" value="<?=$ligne5['contract_id']?>" <?=preg_match("/\b".$ligne5['contract_id']."\b/i",$ligne['contract_id'])?'checked':''?> />&nbsp;<?=ucwords($ligne5['contract_name'])?></div>
                <?
                }
				?>
            	</td></tr>
                
        		<tr class="header"><td id="contact" colspan=8>Contacts</td></tr>
                <tr><th>First&nbsp;<font class="error">*&nbsp;</font></th><th>Last&nbsp;<font class="error">*&nbsp;</font></th><th>Title</th><th>Email&nbsp;<font class="error">*&nbsp;</font></th><th>Phone</th><th width="10px" align="center">Admin</th><th width="10px" align="center">Active</th><th width="10px" align="center">Delete</th></tr>
                <?php
				$i= 0;
                if($ligne2['client_id']){
					$contacts=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE client_id="'.$ligne2['client_id'].'" AND contact_status<>"2" AND contact_status<>"3"');
					while($ligne3 = mysqli_fetch_array($contacts)){
						$i++;
				?>
                		<tr><td><input type="text" name="contact_first<?=$i?>" size=15  value="<?=ucwords($ligne3['contact_first'])?>" /></td><td><input type="text" name="contact_last<?=$i?>" size=15 value="<?=ucwords($ligne3['contact_last'])?>" /></td><td><input type="text" name="contact_title<?=$i?>" size=10 value="<?=ucwords($ligne3['contact_title'])?>" /></td><td><input type="text" name="contact_email<?=$i?>" size=20 value="<?=$ligne3['contact_email']?>" /></td><td><input type="text" name="contact_phone<?=$i?>" size=10 value="<?=ucwords($ligne3['contact_phone'])?>" /></td><td align="center"><input type="checkbox" name="contact_level<?=$i?>" value="1" <?=$ligne3['contact_level']==1?'checked':''?> /><td align="center"><input type="checkbox" name="contact_status<?=$i?>" value="1" <?=$ligne3['contact_status']==1?'checked':''?> /></td><td align="center"><input type="checkbox" name="del<?=$i?>" value="<?=ucwords($ligne3['contact_id'])?>" /><input type="hidden" name="contact_id<?=$i?>" value="<?=ucwords($ligne3['contact_id'])?>" /></td></tr>
                <?
                	}
				}
				//for($j=$i+1; $j<30; $j++) echo '<tbody id="contact'.$j.'" style="height:1px; "></tbody>';
				for($j=$i+1; $j<30; $j++) echo '<tr id="contact'.$j.'" style="display:none;"><td><input type="text" name="contact_first'.$j.'" size=15  value="" /></td><td><input type="text" name="contact_last'.$j.'" size=15 value="" /></td><td><input type="text" name="contact_title'.$j.'" size=10 value="" /></td><td><input type="text" name="contact_email'.$j.'" size=20 value="" /></td><td><input type="text" name="contact_phone'.$j.'" size=10 value="" /></td><td align="center"><input type="checkbox" name="contact_level'.$j.'" value="1" /></td><td align="center"><input type="checkbox" name="contact_status'.$j.'" value="1" checked /></td><td>&nbsp;</td></tr>';
				?> 
                <tr><td colspan=8><a href="#contact" onclick="display_new(<?=($i+1)?>);">Add New Contact</a>&nbsp;&nbsp;&nbsp;<font class="error" style="font-size:9px; font-weight:100;">Maximum of 29 contacts</font></td></tr>
             </table>
        <tr>
        
    	<tr><td style="padding:10px 0 10px 200px;">
        	<input type="hidden" name="client_id" value="<?=$ligne2['client_id']?>"><input type="hidden" name="do" value="manager">
        	<input class="button" type="submit" name="submit" value="Submit">
        	<input class="button" type="reset" name="reset" value="Reset">
        	<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="admin.php?t=clients"'>
    	</td></tr>        
	</form>
 </table>
        
        

<?php }elseif($_REQUEST['a']=='techs'){  ?>

<?php }elseif($_REQUEST['a']=='plans'){  ?>



<table width="100%" border="0" cellspacing=0 cellpadding=0>
	<form action="admin.php?t=clients&a=<?=$_REQUEST['a']?>&id=<?=$_REQUEST['id']?>" method="POST" name="dept">
		<input type="hidden" name="do" value="<?=$action?>">
		<input type="hidden" name="a" value="<?=Format::htmlchars($_REQUEST['a'])?>">
		<input type="hidden" name="t" value="clients">
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=clients&a=plans&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
var level = 1;
function display_new(override){
	if(override>0) level = override;
	document.getElementById('contact'+level).innerHTML = '<tr><td><input type="text" name="contact_first'+level+'" size=15  value="<?=ucwords($ligne3['contact_first'])?>" /></td><td><input type="text" name="contact_last'+level+'" size=15 value="<?=ucwords($ligne3['contact_last'])?>" /></td><td><input type="text" name="contact_title'+level+'" size=10 value="<?=ucwords($ligne3['contact_title'])?>" /></td><td><input type="text" name="contact_email'+level+'" size=20 value="<?=ucwords($ligne3['contact_email'])?>" /></td><td><input type="text" name="contact_phone'+level+'" size=10 value="<?=ucwords($ligne3['contact_phone'])?>" /></td><td align="center"><input type="checkbox" name="contact_status'+level+'" value="1" checked /></td><td>&nbsp;</td></tr>';
	level = level +1;
}
</script>
		<tr><td>
        	<select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'>
            	<option value="">Select One</option>
				<?php
                $clients=db_query('SELECT * FROM '.SERVICE_PLANS_TABLE.' ORDER BY contract_name ASC');
				$ligne2 = array();
				while($ligne = mysqli_fetch_array($clients)){
					if($id==$ligne['contract_id']) foreach($ligne as $cle=>$value) $ligne2[$cle] = $value;
				?>
                     <option value="<?=$ligne['contract_id']?>"<?=($ligne['contract_id']==$id)?'selected':''?>><?=ucwords($ligne['contract_name'])?></option>
                <?
                }
				?>
                <option value="new"<?=($id=='new')?'selected':''?>>Add A New Service Plan</option>
            </select><br /><br />
        </td></tr>
        <?php if($_REQUEST['id']){ ?>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=7 class="tform2">
        		<tr class="header" id="general"><td colspan=7>General</td></tr>
        		<tr><th width="30%">Contract Name:</th><td><input type="text" name="contract_name" size=32 value="<?=$ligne2['contract_name']?>">&nbsp;<font class="error">*&nbsp;</font> </td></tr>
        		<tr><th width="30%">Contract Nicename:</th><td><input type="text" name="contract_nicename" size=32 value="<?=$ligne2['contract_nicename']?>">&nbsp; </td></tr>
        		<tr><th>Service Category</th><td>
				<?php 
                $ass = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "reason" order by reason_name ASC');
				while($ligne3 = mysqli_fetch_array($ass)){
				?>
                     <div style="margin-bottom:5px; position:relative;"><input name="contract_reason[]" type="checkbox" value="<?=$ligne3['reason_id']?>" <?=preg_match("/\b".$ligne3['reason_id']."\b/i",$ligne2['contract_reason'])?'checked':''?> style="position:absolute; bottom:0px; z-index:9;" />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?=ucwords($ligne3['reason_name'])?></div>
                <?
                }
				?></td></tr>
        		<tr><th>Included Assistance</th><td>
				<?php 
                $ass = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "assistance" order by reason_name ASC');
				while($ligne3 = mysqli_fetch_array($ass)){
				?>
                     <div style="margin-bottom:5px; position:relative;"><input name="contract_assitance[]" type="checkbox" value="<?=$ligne3['reason_id']?>" <?=preg_match("/\b".$ligne3['reason_id']."\b/i",$ligne2['contract_assistance'])?'checked':''?> style="position:absolute; bottom:0px; z-index:9;" />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?=ucwords($ligne3['reason_name'])?></div>
                <?
                }
				?></td></tr>
        		<tr><th>Total Hours Limitation<br /><font class="error">0 for unlimited&nbsp;</font> </th><td><input type="text" name="contract_hours" size=32 value="<?=$ligne2['contract_hours']?$ligne2['contract_hours']:'0'?>">&nbsp; </td></tr>
        		<tr><th>Description</th><td><textarea name="contract_description" rows="3" cols="50"><?=$ligne2['contract_description']?></textarea> </td></tr>
             </table>
        <tr>
    	<tr><td style="padding:10px 0 10px 200px;">
        	<input type="hidden" name="contract_id" value="<?=$ligne2['contract_id']?>"><input type="hidden" name="do" value="plans">
        	<input class="button" type="submit" name="submit" value="Submit">
        	<input class="button" type="reset" name="reset" value="Reset">
        	<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="admin.php?t=clients"'>
    	</td></tr>        
	</form>
    	<tr><td style="padding:10px 0 20px 0px;">
 
				<?php
                $clients3=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"2" AND status<>"3" ORDER BY account_name ASC');
				while($ligne3 = mysqli_fetch_array($clients3)){
				?>
                	<?=preg_match("/\b".$ligne2['contract_id']."\b/i",$ligne3['contract_id'])?'- <strong>'.ucwords($ligne3['account_name']).'</strong> ['.$ligne3['account_id'].']<br />':''?>
                <?
                }
				?>
    	</td></tr>        
        <? } ?>
 </table>
 
        
        

<?php }else { ?>


<div style="position:relative;">
	<div style="position:relative;"><input type="text" id="quick" name="quick" value="Client Quick Search" onkeyup="ajax_quickSearch('client_admin')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}"></div>
	<div id="quick-show" style="width:500px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
</div><br />

<table width="100%" border="0" cellspacing=0 cellpadding=0>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=7 class="tform2">
        		<tr class="header" id="general"><td colspan=6>Clients</td></tr>
                <tr><th width="10px">Account ID</th><th>Account Name</th><th>Contacts</th><th><nobr>Assigned Technician (s)</nobr></th><!--<th>Service Plan</th> --><th width="10px" align="center">Status</th></tr>
				<?php
                $clients=db_query('SELECT DISTINCT * FROM '.CLIENT_TABLE.' WHERE status <> "2" AND status <> "3" ORDER BY status ASC, account_name ASC ');
				while($ligne = mysqli_fetch_array($clients)){
				?>
                	<tr>
                      	<td><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>"><?=$ligne['account_id']?></a></td>
                        <td><strong><?=strtoupper($ligne['account_name'])?></strong></td>
                        <td><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>"><?=display_contacts($ligne['client_id'])?></a></td>
                        <td><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>"><?=display_techs($ligne['default_techs'])?></a></td>
                        <td align="left"><?=($ligne['status']=="0"?'Inactive':'Active')?></td>
                	</tr>
                <?
                }
				?>
             </table>
        <tr>
 </table>
 
 
<?php } ?>
        


