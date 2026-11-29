<?php

if(!defined('OSTSCPINC') || !@$thisuser->isStaff()) die('Access Denied');

$info=null;
$title='Clients List';




?>

<br /><div class="msg"><?=$title?></div><br />

<?php if($_REQUEST['a']=='clients'){  ?>


<table width="100%" border="0" cellspacing=0 cellpadding=0>
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='tickets.php?a=clients&client_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
		<tr><td><table width="100%"><tr>
        	<td align="left" width="50%" valign="top" style="position:relative;">
            	<div style="position:relative;"><input type="text" id="quick" name="quick" value="Client Quick Search" onkeyup="ajax_quickSearch('client_staff')" style="width:245px; font-style:italic; font-size:12px;" onfocus="if(this.value==this.defaultValue){this.value='';}" onblur="if(this.value==''){this.value=this.defaultValue;}"></div>
                <div id="quick-show" style="width:500px; max-height:200px; overflow:auto; border:0px solid #CCC; position:absolute; left:-3px; z-index:1; background-color:#FFF;"></div>
            </td>
            
        	<td align="right" width="50%" valign="top"><select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'>
            	<option value="">Select One</option>
				<?php
				$id = $_REQUEST['client_id'];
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
        <?php if($_REQUEST['client_id'] && $ligne2){ 
		?>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=7 class="tform">
        		<tr class="header" id="general"><td colspan=7>General</td></tr>
        		<tr><th colspan=2>Account ID:</th><td colspan=5><?=$ligne2['account_id']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Account Name:</th><td colspan=5><?=$ligne2['account_name']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Address:</th><td colspan=5><?=$ligne2['address']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Primary Phone:</th><td colspan=5><?=$ligne2['phone1']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Secondary Phone:</th><td colspan=5><?=$ligne2['phone2']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Fax:</th><td colspan=5><?=$ligne2['fax']?>&nbsp; </td></tr>
        		<tr><th colspan=2>URL:</th><td colspan=5><?=$ligne2['web']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Primary Email:</th><td colspan=5><?=$ligne2['email']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Trip (km):</th><td colspan=5><?=$ligne2['trip']?>&nbsp; </td></tr>
        		<tr><th colspan=2>Alert:</th><td colspan=5><br/><?=$ligne2['referral']?>&nbsp; </td></tr>
                <tr><th colspan=2>Auto-assigned Technician:</th><td colspan=5><?=getStaffFullName($ligne2['default_techs'])?>&nbsp;</td></tr>
                
        		<tr class="header"><td colspan=7>Service Plan</td></tr>
                <tr><th colspan=2>&nbsp;</th><td colspan=5>
				<?php
				$assistance = array();
				$ass = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "assistance" order by reason_name ASC');
				while($ligne3 = mysqli_fetch_array($ass)) $assistance[$ligne3['reason_id']] = ucwords($ligne3['reason_name']);
				
				if($ligne2['contract_id']) $sps = db_query('SELECT contract_name, contract_assistance, contract_hours, contract_description FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ('.$ligne2['contract_id'].') ORDER BY contract_name ASC');
				
				while(list($contract_name, $contract_assistance, $contract_hours, $contract_description)=db_fetch_row($sps)){
						$pieces = explode(',', $contract_assistance);
						/*$assist = array();
						foreach($pieces as $value) if($value) array_push($assist, $assistance[$value]);
						echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;&nbsp;&nbsp;<u>'.$contract_name.'</u>: <span style="color:#C00; font-weight:bold;">'.($contract_hours&& $assist?$contract_hours.'H ASSISTANCE':($assist?'UNLIMITED ASSISTANCE':'BILLABLE ASSISTANCE')).'</span>'.($assist?' ('.implode(', ', $assist).')':'').'<br />';*/
						echo '<div style="margin-bottom:5px;"><nobr><u>'.$contract_name.'</u>: ';
						foreach($assistance as $reason_id=>$value) echo '<span style="color:'.(in_array($reason_id,$pieces)?'#090':'#C00').'; font-weight:100; padding:0 5px 0 5px;">'.$value.'</span>'.($i++!=(count($assistance)-1)?'|':'');
						echo '</nobr><br /></div>';
						$i = 0;
				}
				?>
            	</td></tr>
                
        		<tr class="header"><td id="contact" colspan=7>Contacts</td></tr>
                <tr><th>First&nbsp;</th><th>Last&nbsp;</th><th>Title</th><th>Email&nbsp;</th><th>Phone</th><th width="10px" align="center">Status</th></tr>
                <?php
				$i= 0;
                if($ligne2['client_id']){
					$contacts=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE client_id="'.$ligne2['client_id'].'" AND contact_status<>"2" AND contact_status<>"3"');
					while($ligne3 = mysqli_fetch_array($contacts)){
				?>
                		<tr>
                        <td><?=ucwords($ligne3['contact_first'])?>&nbsp; </td>
                        <td><?=ucwords($ligne3['contact_last'])?>&nbsp; </td>
                        <td><?=ucwords($ligne3['contact_title'])?>&nbsp; </td>
                        <td><?=$ligne3['contact_email']?>&nbsp; </td>
                        <td><?=ucwords($ligne3['contact_phone'])?>&nbsp; </td>
                        <td align="center"><?=$ligne3['contact_status']==1?'Active':'-'?>&nbsp; </td></tr>
                <?
                	}
				}
				?>
             </table>
        <tr>
        <? } ?>
 </table>
        
        

<?php } ?>
        


