<?php
#olfak
require('staff.inc.php');

$display1 = '';
$display2 = '';

if($_POST['client']){
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE client_id='.db_input($_POST['client']));
	$ligne = mysqli_fetch_array($clients);
	$display1 .= '<u>Account ID</u> : <b>'.strtoupper($ligne['account_id']).'</b><br/>';
	$display1 .= '<u>Account Name</u> : <b>'.strtoupper($ligne['account_name']).'</b><br/>';
	$display1 .= '<u>Default Technician</u> : <b>'.($ligne['default_techs']?display_techs($ligne['default_techs']):'None').'</b>';
	$display3 = '<fieldset style="border:1px solid #CCC;"><legend>Account Summary</legend><div style="color:#C00;">'.$display1.'</div></fieldset>';
	
	$contact=db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE contact_email='.db_input(getStaffEmail($ligne['default_techs'])).' AND contact_status<>"2" AND contact_status<>"3" ');
	if(!mysqli_num_rows($contact) && !$_POST['default']){
		$display2 = '<tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select name="onbehalfof"><option value="">None</option>'.getContactList($ligne['client_id'], $_POST['default']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;'.$_POST['errors'].'</font></td></tr>';
		$display4 = '<select name="onbehalfof"><option value="">None</option>'.getContactList($ligne['client_id'], $_POST['default']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;'.$_POST['errors'].'</font>';
	}
	elseif(!mysqli_num_rows($contact) && $_POST['default']){
		$display2 = '<tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select name="onbehalfof"><option value="">None</option>'.getContactList($ligne['client_id'], $_POST['default']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;</font></td></tr>';
		$display4 = '<select name="onbehalfof"><option value="">None</option>'.getContactList($ligne['client_id'], $_POST['default']).'</select>&nbsp;<font class="error"><b>*</b>&nbsp;</font>';
	}
	else $display3 = '<fieldset style="border:1px solid #CCC;"><legend>Account Summary</legend><div style="color:#C00;">'.$display1.'<input name="onbehalfof" type="hidden" value="onbehalfof@onbehalfof.com" /></div></fieldset>';
}
					
echo $display3.'<input name="test" type="text" value="onbehalfof@onbehalfof.com" />||'.$display2.'||'.$display4;

?>