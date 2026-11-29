<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');

if($_REQUEST['a']=='pending'){ 
    $title='Unassigned Ticket';
    $action='update';
}elseif($_REQUEST['a']=='all'){ 
    $title='All Tickets';
    //$action='update';
}elseif($_REQUEST['a']=='open'){ 
    $title='Open Tickets';
    //$action='update';
}elseif($_REQUEST['a']=='closed'){ 
    $title='Closed Tickets';
    $action='update';
}elseif($_REQUEST['a']=='scheduled'){ 
    $title='Scheduled Tickets';
    $action='scheduled';
}else {
    $title='Dashboard';
    //$action='create';
    //$info['ispublic']=isset($info['ispublic'])?$info['ispublic']:1;
}

$colors = array('#0066CC', '#FF9933', '#404040', '#00FF00', '#FF00FF', '#CCFF00', '#000033');
?>

<!--<br /><div class="msg"><?=$title?></div> -->
<br />

<?php if($_REQUEST['a']=='scheduled'){ ?>
<?php  scheduleNext(2);
if($_GET['msg']) echo '<p align="center" id="infomessage">'.$_GET['msg'].'</p>';
$schedule=db_query('SELECT t.*, c.account_name FROM '.TICKET_SCHEDULE_TABLE.' t, '.CLIENT_TABLE.' c WHERE c.client_id = t.client_id AND t.status<>"0" ORDER BY client_id ASC, ticket_id ASC ');
$weekdaysList = array('0'=>'Every Days', '1'=>'Mondays', '2'=>'Tuesdays', '3'=>'Wednesdays', '4'=>'Thursdays', '5'=>'Fridays', '6'=>'Saturdays', '7'=>'Sundays');
$monthsList = array('0'=>'Every Months', '1'=>'January', '2'=>'February', '3'=>'March', '4'=>'April', '5'=>'May', '6'=>'June', '7'=>'July', '8'=>'August', '9'=>'September', '10'=>'October', '11'=>'November', '12'=>'December');
if(mysqli_num_rows($schedule)){
	echo '<table width="100%" class="tform2" border="0" cellpadding="5" cellspacing="0">
	<tr class="header__">
    	<th align="left">Client</th>
    	<th align="left">Subject</th>
    	<th align="left">Issue</th>
    	<th align="left">Assigned Tech.</th>
    	<th align="left" width="130px">Frequency</th>
    	<th align="left" width="110px">Next ticket scheduled on</th>
    	<th align="left" width="30px"></th>
    	<th align="left" width="35px"></th>
    </tr>';
	while($ligne = mysqli_fetch_array($schedule)){
	$minutes = explode(',', $ligne['minutes']);
	$hours = explode(',', $ligne['hours']);
	$days = explode(',', $ligne['days']);
	$months = explode(',', $ligne['months']);
	$weekdays = explode(',', $ligne['weekdays']);
	$time = array();
	echo '
	<tr>
    	<td>'.$ligne['account_name'].'</td>
    	<td>'.$ligne['subject'].'</td>
    	<td>'.str_replace('\n', '<br />', $ligne['issue']).'</td>
    	<td>'.getStaffFullName($ligne['staff_id']).'</td>
    	<td>';
		
		if(!in_array('-1', $weekdays)){
			foreach($weekdays as $cle=>$value) $weekdays[$cle] = $weekdaysList[$value];
			echo 'Every '.implode(', ', $weekdays).'<br />';
		}
		else echo 'Every Weekdays<br />';
		
		if(in_array('-1', $days)) echo 'Each Day<br />';
		else{
			$days = implode(',', $days).',';
			$days = str_replace('0,', '0th,', $days);
			$days = str_replace('1,', '1st,', $days);
			$days = str_replace('2,', '2nd,', $days);
			$days = str_replace('3,', '3rd,', $days);
			$days = str_replace('4,', '4th,', $days);
			$days = str_replace('5,', '5th,', $days);
			$days = str_replace('6,', '6th,', $days);
			$days = str_replace('7,', '7th,', $days);
			$days = str_replace('8,', '8th,', $days);
			$days = str_replace('9,', '9th,', $days);
			echo 'Each '.substr($days, 0, -1).'<br />';
		}
		
		if(in_array('-1', $months)) echo 'of Every Months<br />';
		else{
			foreach($months as $cle=>$value) $months[$cle] = $monthsList[$value];
			echo 'of Every '.implode(',', $months).'<br />';
		}
		
		if(in_array('-1', $hours)){
			echo 'at Every Hours<br />';
			if(in_array('-1', $minutes)) echo 'and Every Minutes<br />';
			else{
				foreach($minutes as $minute) array_push($time, ($minute<10?'0':'').$minute);
				echo 'At '.implode(',',$time).' Minutes<br />';
			}
		}else{
			if(!in_array('-1', $minutes)){
				foreach($hours as $hour) foreach($minutes as $minute) array_push($time, ($hour<10?'0':'').$hour.'h'.($minute<10?'0':'').$minute.'min');
				echo 'At '.str_replace(',',',', implode(',',$time)).'<br />';
			}
			else{
				foreach($hours as $cle=>$hour) array_push($time, ($hour<10?'0':'').$hour.'h');
				echo 'At '.implode(',',$time).'<br />';
				echo 'At Every Minutes<br />';
			}
		}
		
		
		echo '</td>
    	<td>'.$ligne['next'].'</td>
    	<td align="center"><a href="admin.php?t=dashboard&a=schedule&client='.$ligne['client_id'].'&id='.$ligne['ticket_id'].'">Edit</a></td>
    	<td align="center"><form action="admin.php?t=dashboard&a=scheduled" method="post" style="padding:0; margin:0;"><input name="delete" type="hidden" value="'.$ligne['ticket_id'].'" /><input name="do" type="hidden" value="scheduled" /><input name="submit_y" type="submit" value="Delete" style="background:none; border:0; font-size:11px; color:#069; padding:0; margin:0; width:35px;" /></form></td>
    </tr>';
	}
	echo '</table>';
}else echo '<p align="center" id="errormessage">No records</p>';
?>

<?php }elseif($_REQUEST['a']=='schedule'){  ?>

<?php
if($_GET['msg']) echo '<p align="center" id="infomessage">'.$_GET['msg'].'</p>';
$client = $_REQUEST['client'];
$id = $_REQUEST['id'];

if(intval($_REQUEST['id'])){
	$schedule=db_query('SELECT *, dept_id as deptId, staff_id as staffId FROM '.TICKET_SCHEDULE_TABLE.' WHERE ticket_id="'.$id.'" AND client_id="'.$client.'" ');
	$info = mysqli_fetch_array($schedule);
	$info['minutes'] = explode(',', $info['minutes']);
	$info['hours'] = explode(',', $info['hours']);
	$info['days'] = explode(',', $info['days']);
	$info['months'] = explode(',', $info['months']);
	$info['weekdays'] = explode(',', $info['weekdays']);
	if(!$info['ticket_id']) echo 'Error - Unknown Scheduled Ticket';
	$client = $id = 0;
}

if($_POST) foreach($_POST as $cle=>$value) $info[$cle] = $value;
if(!$_POST) foreach($_POST as $cle=>$value) $info[$cle] = $value;

if(!$info['minutes']) $info['minutes'] = array('0');
if(!$info['hours']) $info['hours'] = array('0');
if(!$info['days']) $info['days'] = array('0');
if(!$info['months']) $info['months'] = array('0');
if(!$info['weekdays']) $info['weekdays'] = array('0');
?>
<div class="msg">Schedule Ticket</div><br />

<form id="newticket" name="newticket" action="admin.php?t=dashboard&a=schedule" method="post" enctype="multipart/form-data">
	<input type='hidden' name='do' value='schedule'><input type='hidden' name='ticket_id' value='<?=$info['ticket_id']?>'><input name="creator" type="hidden" value="<?=$thisuser->getId()?>">
	<table width="100%" border="0" cellspacing=1 cellpadding=2>
    	<tr><td align="left" colspan=2><!--Please fill in the form below to open a new scheduled ticket. --><br /></td></tr>
    	<tr>
        	<td align="left" nowrap width="20%"><b>Account/Client:</b></td>
        	<td>
				<script>
				function MM_jumpMenu(targ,selObj,restore){ //v3.0
					eval(targ+".location='admin.php?t=dashboard&a=schedule&client="+selObj.options[selObj.selectedIndex].value+"'");
					if (restore) selObj.selectedIndex=0;
				}
				</script>
				<? $client = $_POST['client_id'] ? $_POST['client_id'] : ($_GET['client'] ? $_GET['client'] : NULL); ?>
            	<select name="client_id" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'><option value="">None</option><?=getAccountList($client)?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['client_id']?></font>
        	</td>
    	</tr>

	<? if($client){ ?>

		<? if(getClientAlert($client)) echo '<tr><td colspan="3" class="msg" style=""><br /><div id="blink" style="color:#FFF; font-size:20px; padding:5px; background-color:#C00;"><u>ALERT</u>: '.ucfirst(getClientAlert($client)).'</div><br /></td></tr>'; ?>
    	<tr><td align="left" nowrap width="120"><b>On Behalf Of:</b></td><td colspan="2" style=""><select name="onbehalfof"><option value="">None</option><?=getContactEmailList($client, $info['onbehalfof'])?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['onbehalfof']?></font></td></tr>

    	<tr>
        	<td align="left" valign="top"><b style="color:#C00;">Flat Rate:</b></td>
        	<td colspan=2 style="color:#C00;">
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
            	<input type="radio" id="flatrate" name="flatrate" value="0" <?=$info['flatrate']!=1?'CHECKED':''?> onclick="radio2()"> NO &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;
            	<input type="radio" id="flatrate" name="flatrate" value="1" <?=$info['flatrate']==1?'CHECKED':''?> onclick="radio2()"> YES
            	<div id="flatprice" style="display:<?=$info['flatrate']==1?'block':'none'?>; color:#C00; font-weight:bold; padding:5px 0 0 0;">Price&nbsp; &nbsp; &nbsp; <input type="text" name="flatprice" value="<?=$info['flatprice']?$info['flatprice']:'0.00'?>" style="width:70px; height:18px; text-align:right;" >&nbsp; &nbsp; &nbsp; &nbsp; &nbsp;<span style="color:#333; font-weight:100;">(X.YZ)</span>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['flatprice']?></font></div>
        	</td>
    	</tr>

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
        	<td align="left"><b>Cc:</b></td>
        	<td><textarea name="cc" cols="45" rows="2" wrap="soft"><?=$info['cc']?></textarea> </td>

    	</tr>

    	<tr>
        	<td align="left" valign="top"><b>Issue Summary:</b></td>
        	<td>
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

            <textarea name="issue" cols="55" rows="8" wrap="soft"><?=$info['issue']?></textarea>&nbsp;<font class='error'>*&nbsp;<?=$errors['issue']?></font></td>

    	</tr>

    <?php

      $sql='SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE.' ORDER BY priority_urgency DESC';

      if(($priorities=db_query($sql)) && db_num_rows($priorities)){ ?>
      	<tr>
        	<td align="left">Priority:</td>
        	<td>
            <select name="pri">
              <?
                $info['pri']=$info['pri']?$info['pri']:$cfg->getDefaultPriorityId();
                while($row=db_fetch_array($priorities)){ ?> <option value="<?=$row['priority_id']?>" <?=$info['pri']==$row['priority_id']?'selected':''?> ><?=$row['priority_desc']?></option><? } ?>
              
            </select>
        	</td>
       	</tr>
    <? }?>

    	<tr>
        	<td>Assign To:</td>
        	<td>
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
            </select><font class='error'>*&nbsp;<?=$errors['staffId']?></font>
                &nbsp;&nbsp;&nbsp;
                <input type="checkbox" name="alertstaff" value="1" <?=(!$errors || $info['alertstaff'])? 'checked': ''?>>Send alert to assigned staff.
        	</td>
    	</tr>

    	<tr><td align="left" colspan=2>
        	<fieldset style="border:1px solid #CCC;">
        		<legend style="font-weight:bold; color:#F60;">Schedule</legend><table width="100%">
                
                <tr>
                	<td width="20%" valign="top" align="left" style="font-weight:bold;">Minute(s)</td>
                    <td width="1%">&nbsp;</td>
                	<td width="19%" valign="top" align="left" style="font-weight:bold;">Hour(s)</td>
                    <td width="1%">&nbsp;</td>
                	<td width="19%" valign="top" align="left" style="font-weight:bold;">Day(s)</td>
                    <td width="1%">&nbsp;</td>
                	<td width="19%" valign="top" align="left" style="font-weight:bold;">Month(s)</td>
                    <td width="1%">&nbsp;</td>
                	<td width="20%" valign="top" align="left" style="font-weight:bold;">Weekday(s)</td>
                </tr>
                
                <tr>
                	<td valign="top" align="left">
                    	<select name="minutes[]" style="border:1px solid #CCC; width:100%" multiple="multiple" size="13">
                        	<option value="-1" <?=(in_array('-1',$info['minutes'])?' selected="selected"':'')?>>Every Minutes</option>
                            <?php for($i=0; $i<=59; $i++) echo '<option value="'.$i.'" '.(in_array($i,$info['minutes'])?' selected="selected"':'').'>'.($i<10?'0'.$i:$i).'</option>'; ?>
                        </select>	
                    </td>
                    
                    <td>&nbsp;</td>
                    
                	<td valign="top" align="left">
                    	<select name="hours[]" style="border:1px solid #CCC; width:100%" multiple="multiple" size="13">
                        	<option value="-1" <?=(in_array('-1',$info['hours'])?' selected="selected"':'')?>>Every Hours</option>
                            <?php for($i=0; $i<=23; $i++) echo '<option value="'.$i.'" '.(in_array($i,$info['hours'])?' selected="selected"':'').'>'.($i<10?'0'.$i:$i).'</option>'; ?>
                        </select>	
                    </td>
                    
                    <td>&nbsp;</td>
                    
                	<td valign="top" align="left">
                    	<select name="days[]" style="border:1px solid #CCC; width:100%" multiple="multiple" size="13">
                        	<option value="-1" <?=(in_array('-1',$info['days'])?' selected="selected"':'')?>>Every Days</option>
                            <?php for($i=1; $i<=31; $i++) echo '<option value="'.$i.'" '.((in_array($i,$info['days']) || (!array_filter($info['days']) && $i==1))?' selected="selected"':'').'>'.$i.'</option>'; ?>
                        </select>	
                    </td>
                    
                    <td>&nbsp;</td>
                    
                	<td valign="top" align="left">
                    	<select name="months[]" style="border:1px solid #CCC; width:100%" multiple="multiple" size="13">
                        	<option value="-1" <?=(in_array('-1',$info['months'])?' selected="selected"':'')?>>Every Months</option>
                            <?php $monthsList = array('-'=>'Every Months', '1'=>'January', '2'=>'February', '3'=>'March', '4'=>'April', '5'=>'May', '6'=>'June', '7'=>'July', '8'=>'August', '9'=>'September', '10'=>'October', '11'=>'November', '12'=>'December'); for($i=1; $i<=12; $i++) echo '<option value="'.$i.'" '.((in_array($i,$info['months']) || (!array_filter($info['months']) && $i==1))?' selected="selected"':'').'>'.$monthsList[$i].'</option>'; ?>
                        </select>	
                    </td>
                    
                    <td>&nbsp;</td>
                    
                	<td valign="top" align="left">
                    	<select name="weekdays[]" style="border:1px solid #CCC; width:100%" multiple="multiple" size="8">
                        	<option value="-1" <?=(in_array('-1',$info['weekdays'])?' selected="selected"':'')?>>Every Weekdays</option>
                            <?php $weekdaysList = array('-1'=>'Every Weekdays', '1'=>'Monday', '2'=>'Tuesday', '3'=>'Wednesday', '4'=>'Thursday', '5'=>'Friday', '6'=>'Saturday', '7'=>'Sunday'); for($i=1; $i<=7; $i++) echo '<option value="'.$i.'" '.((in_array($i,$info['weekdays']) || (!array_filter($info['weekdays']) && $i==1))?' selected="selected"':'').'>'.$weekdaysList[$i].'</option>'; ?>
                        </select>	
                    </td>
                </tr>
                
        	</table></fieldset>
        </td></tr>

    	<tr height=2px><td align="left" colspan=2 >&nbsp;</td></tr>

    	<tr>
        	<td></td>
        	<td>
            	<input class="button" type="submit" name="submit_x" value="<?=$info['ticket_id']?'Update':'Add'?> Ticket">
            	<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="admin.php?t=dashboard&a=scheduled"'>
        	</td>
    	</tr>

<? } ?>

  </table>

</form>

<?php }elseif($_REQUEST['a']=='works' && !$_REQUEST['id']){  ?>

<div class="msg">Time Entries</div><br />
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>&ticket_id=<?=$_GET['ticket_id']?>&page="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu2(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&client_id=<?=$_GET['client_id']?>&ticket_id=<?=$_GET['ticket_id']?>&staff_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu3(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&staff_id=<?=$_GET['staff_id']?>&ticket_id=<?=$_GET['ticket_id']?>&client_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu4(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&staff_id=<?=$_GET['staff_id']?>&client_id=<?=$_GET['client_id']?>&ticket_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu4_2(){
	var val = parseInt(document.getElementById("ticket_id").value, 10);
	var old = parseInt(<?php echo json_encode($_GET['ticket_id']) ?>, 10);
	if (val >= 100000) window.location = "admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&staff_id=<?=$_GET['staff_id']?>&client_id=<?=$_GET['client_id']?>&ticket_id="+val;
	else if (old > 0 && !val) window.location = "admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&staff_id=<?=$_GET['staff_id']?>&client_id=<?=$_GET['client_id']?>&ticket_id=";
}
</script>
<table width="100%" border="0" cellspacing=0 cellpadding=0>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2">
        		<tr class="header" id="general">
                <td colspan="8">
                <?php /* ?><select name="ticket_id" id="jumpMenu4" onchange='MM_jumpMenu4("parent",this,0)' style="font-size:11px; min-width:125px;"><option value="">All Ticket IDs</option>
				<?php
                $tickets = db_query('SELECT ticket_id, ticketID FROM '.TICKET_TABLE.' order by ticketID ASC');
				while($ligne5 = mysqli_fetch_array($tickets)){
				?>
                     <option value="<?=$ligne5['ticket_id']?>" <?=$ligne5['ticket_id']==$_GET['ticket_id']?'selected':''?>><?=ucwords($ligne5['ticketID'])?></option>
                <?
                }
				?>
            	</select><?php */ ?>
                <input id="ticket_id" name="ticket_id" onchange="MM_jumpMenu4_2()" onkeyup="this.onchange()" value="<?=$_GET['ticket_id']?>" placeholder="Enter Ticket ID" style="height:16px; font-size: 11px;" />
                <select name="client_id" id="jumpMenu3" onchange='MM_jumpMenu3("parent",this,0)' style="font-size:11px;"><option value="">All Clients</option>
				<?php
                $techs = db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' order by account_name ASC');
				while($ligne4 = mysqli_fetch_array($techs)){
				?>
                     <option value="<?=$ligne4['client_id']?>" <?=$ligne4['client_id']==$_GET['client_id']?'selected':''?>><?=ucwords($ligne4['account_name'])?></option>
                <?
                }
				?>
            	</select>
                <select name="staff_id" id="jumpMenu2" onchange='MM_jumpMenu2("parent",this,0)' style="font-size:11px;"><option value="">All Techs</option>
				<?=getStaffList($_GET['staff_id'])?>
            	</select></td>
                <td colspan="4" align="right">
                <?php
                $tot = db_query('SELECT count(ticket_id) as total FROM '.TICKET_TABLE.' ');
				$total = mysqli_fetch_array($tot);
				$total = $total['total'];
				$pagination = 20;
				$nbpages = ceil($total / $pagination);
				if(!$_GET['page']) $_GET['page'] = 1;
				?>
        		<select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)' style="font-size:11px;">
					<?php for($i=1; $i<=$nbpages; $i++) echo '<option value="'.$i.'" '.($_GET['page']==$i?'selected':'').'>Page '.$i.'</option>';?>
            	</select>
                </td></tr>
                <tr><th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=ticketID&order=<?=$_GET['sort']=='ticketID' && $_GET['order']=='DESC' ? 'ASC' : 'DESC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u><nobr>Ticket ID</nobr></u></a></th>
                    <th width="50px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=client_id&order=<?=$_GET['sort']=='client_id' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Client</u></a></th>
                    <th width="50px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=staff_id&order=<?=$_GET['sort']=='staff_id' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u><nobr>Technician</nobr></u></a></th>
                    <th width="100px">Description</th>
                	<th width="10px"><u>Parts</u></th>
                    <th width="10px"><nobr><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=timein&order=<?=$_GET['sort']=='timein' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Start Time</u></a></nobr></th>
                    <th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=duration&order=<?=$_GET['sort']=='duration' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Duration</u></a></th>
                    <th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=status&order=<?=$_GET['sort']=='status' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Status</u></a></th>
                	<th width="10px">Trip</th>
                	<th width="10px">Assistance</th>
                	<th width="10px">Reason</th>
                    <th width="10px" align="right"><nobr>&nbsp;</nobr></th></tr>
				<?php
				//ORDER BY FIELD( jour_id, 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim' ) ;
				
				if($_GET['sort']=='client_id'){
					$clients = array();
					$client = db_query('SELECT client_id FROM '.CLIENT_TABLE.' ORDER BY account_name '.($_GET['order']=='DESC'?'DESC':'ASC').'');
					while($ligne = mysqli_fetch_array($client)) if($ligne['client_id']) array_push($clients, '"'.$ligne['client_id'].'"');
					$order_by = ' ORDER BY FIELD(ticket.client_id, '.implode(',', $clients).', "0" )';
				} elseif($_GET['sort']=='staff_id'){
					$staffs = array();
					$staff = db_query('SELECT staff_id FROM '.STAFF_TABLE.' ORDER BY firstname '.($_GET['order']=='DESC'?'DESC':'ASC').', lastname '.($_GET['order']=='DESC'?'DESC':'ASC').'');
					while($ligne = mysqli_fetch_array($staff)) if($ligne['staff_id']) array_push($staffs, '"'.$ligne['staff_id'].'"');
					$order_by = ' ORDER BY FIELD(timelog.staff_id, '.implode(',', $staffs).', "0" )';
				} elseif($_GET['sort']=='timein'){
					$order_by = ' ORDER BY timelog.timein '.($_GET['order']=='ASC'?'ASC':'DESC');
				} elseif($_GET['sort']=='duration'){
					$order_by = ' ORDER BY timelog.timelogged '.($_GET['order']=='ASC'?'ASC':'DESC');
				} elseif($_GET['sort']=='status'){
					$order_by = ' ORDER BY ticket.status '.($_GET['order']=='ASC'?'ASC':'DESC');
				} elseif($_GET['sort']=='ticketID'){
					$order_by = ' ORDER BY ticket.ticketID '.($_GET['order']=='ASC'?'ASC':'DESC');
				} else{
					//$order_by = ' ORDER BY ticket.ticket_id '.($_GET['order']=='ASC'?'ASC':'DESC');
					$order_by = ' ORDER BY timelog.id DESC';
				}
				$sql = 'SELECT ticket.ticket_id, ticket.ticketID, ticket.client_id, ticket.status, timelog.id, timelog.staff_id, timelog.timein, timelog.timeout, timelog.timelogged, timelog.description, timelog.part1_name, timelog.part2_name, timelog.part3_name, timelog.part4_name, timelog.part5_name, timelog.part6_name, timelog.trip, timelog.reason, timelog.assistance, timelog.outsource'.
     			' FROM '.TICKET_TABLE.' ticket, '.TIME_LOG_TABLE.' timelog WHERE ticket.ticket_id=timelog.ticket_id '.($_GET['client_id']?'AND ticket.client_id="'.db_real_escape($_GET['client_id']).'"':'') . ($_GET['staff_id']?'AND timelog.staff_id="'.db_real_escape($_GET['staff_id']).'"':'' ) . ($_GET['ticket_id']?'AND ticket.ticketID="'.db_real_escape($_GET['ticket_id']).'"':'' ) .' '. $order_by.' LIMIT '.($pagination*(($_GET['page']?$_GET['page']:1)-1)).', '.$pagination.'';
                $tickets = db_query($sql);
				if(!mysqli_num_rows($tickets)) echo '<tr><td colspan="12" align="center" style="color:#F00; font-weight:bold;"><br /><br />No Records Found<br /><br /></td></tr>';
				while($ligne = mysqli_fetch_array($tickets)){
				?>
                      <tr>
                      	<td><a href="tickets.php?id=<?=$ligne['ticket_id']?>&a=" target="_blank"><?=$ligne['ticketID']?></a></td>
                        <td><? if($ligne['client_id']){ ?><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>" target="_blank"><?=getAccountName($ligne['client_id'])?></a><? } ?></td>
                      	<td><? if($ligne['outsource']){ ?><nobr><?=str_replace(' - ', '<br />', display_techs($ligne['staff_id'], $ligne['outsource']))?></nobr><? }elseif($ligne['staff_id']){ ?><nobr><a href="admin.php?t=staff&id=<?=$ligne['staff_id']?>" target="_blank"><?=getStaffName($ligne['staff_id'])?></a></nobr><? } ?></td>
                      	<td><?=strlen($ligne['description'])>50?Format::display(substr($ligne['description'], 0, 50)).'...':Format::display($ligne['description'])?></td>
                        <td>
							<? $i=0; 
							//olfak					
							for($l=1; $l<=6; $l++){
								if($ligne['part'.$l.'_name']) $i++;
							}
							echo $i;?>
						</td>
                      	<td align="right"><nobr><?=$ligne['timein']?></nobr></td>
                      	<td align="right"><nobr><?=duration($ligne['timein'], $ligne['timeout'])?></nobr></td>
                      	<td align="center"><?=strtoupper($ligne['status'])?></td>
                      	<td><?=$ligne['trip']?getReasonName($ligne['trip']):'-'?></td>
                        <td><?=getReasonName($ligne['assistance'])?></td>
                        <td><?=getReasonName($ligne['reason'])?></td>
                      	<td align="right"><nobr><a href="admin.php?t=dashboard&a=works&id=<?=$ligne['id']?>" target="_blank">Edit</a></nobr></td>
                     </tr>
                <?
                }
				?>
             </table>
        <tr>
</table>



<?php }elseif($_REQUEST['a']=='works' && $_REQUEST['id']){ 
	$logs = db_query('SELECT timelog.*, ticket.ticketID FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE timelog.id = "'.db_real_escape($_REQUEST['id']).'" AND ticket.ticket_id=timelog.ticket_id ');
	$row = mysqli_num_rows($logs);
	$ligne = mysqli_fetch_array($logs);
	if($row==1){	
	    $sql_msg ='SELECT msg_id FROM '.TICKET_RESPONSE_TABLE.' WHERE log_id='.db_input($_REQUEST['id']).'';
		$res_msg=db_query($sql_msg); if($res_msg && db_num_rows($res_msg)) list($id_msg)=db_fetch_row($res_msg);
				?>
<script>
function radio() { 
	for(i=0;i<6;i++){
  		if(document.logg.assistance[i].checked){
			var tst = document.logg.assistance[i].value;
			break;
  		} 
	}
	if(tst==12 || tst==16) document.getElementById('trip').style.display='block';
	else document.getElementById('trip').style.display='none';
	//alert(test); 
}
</script> 
<div class="msg">Edit Log #<?=$_REQUEST['id']?>&nbsp;&nbsp;<span style="color:#000; font-weight:100;">[Ticket #<?=$ligne['ticketID'];?>]</span></div>
<div><font class="error">&nbsp;<?=$errors['response']?></font></div>
<?=$_GET['msg']?'<p align="center" id="infomessage">'.$_GET['msg'].'</p>':''?>
<p>
                    <form action="admin.php?t=dashboard&a=works&id=<?=$_REQUEST['id']?>#log" name="logg" id="logg" method="post">
                        <input type="hidden" name="log_id" value="<?=$_REQUEST['id']?>">
                        <input type="hidden" name="a" value="works">
                        <input type="hidden" name="do" value="timelog">
                        <input type="hidden" name="current_ticket_id" value="<?=$ligne['ticket_id'];?>">
                        <input type="hidden" name="current_msg_id" value="<?=$id_msg;?>">
                        <input type="hidden" name="current_creation" value="<?=$ligne['creation'];?>">
                        <div>
                           <script type="text/javascript" src="../js/datetimepicker_css.js"></script>
                           <table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">
                           <?php /*if($ligne['outsource']){ $outsource = explode('||', $ligne['outsource']);?>
                           		<tr><th>Outsourced Tech or Company Name</th><td colspan="6"><input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>"><input type="text" name="outsource_name" value="<?=$outsource[0]?>">&nbsp;</td></tr>
                           		<tr><th>Invoice Number</th><td colspan="6"><input type="text" name="outsource_invoice" value="<?=$outsource[1]?>">&nbsp;</td></tr>
                           <?php }else{ ?>
                           		<tr><th>Technician&nbsp;<br /><br /><strong><?=getStaffFullName($ligne['staff_id']);?></strong></th><td colspan="6"><? $time = date("Y-m-d H:i:s"); ?><select name="staff_id"><option></option><?=getStaffList($ligne['staff_id']);?></select></td></tr>
                           <?php }*/ ?>
                           <?php $outsource = explode('||', $ligne['outsource']); ?>
                           	<tr><th>Technician&nbsp;<br /><br /><strong><?=getStaffFullName($ligne['staff_id']);?></strong></th><td colspan="6"><? $time = date("Y-m-d H:i:s"); ?><select name="staff_id"><option></option><?=getStaffList($ligne['staff_id']);?></select></td></tr>
                           	<tr><th>3rd Party - Outsourced Tech or Company Name</th><td colspan="6"><input type="hidden" name="staff_id2" value="<?=$thisuser->getId()?>"><input type="text" name="outsource_name" value="<?=$outsource[0]?>">&nbsp;</td></tr>
                           	<tr><th>3rd Party - Invoice Number</th><td colspan="6"><input type="text" name="outsource_invoice" value="<?=$outsource[1]?>">&nbsp;</td></tr>
                           <tr><th>Time Log<br /><br /><strong><?=$timelog = duration($ligne['timein'], $ligne['timeout']);?></strong></th><td colspan="6">
                            <? list($h, $m) = explode(' ', $timelog); ?>
                            <div>Enter Endtime: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input id="timeout" name="timeout" type="text" value="<?=( ($ligne['timeout'] && $ligne['timeout']!='0000-00-00 00:00:00') ?$ligne['timeout'] : '')?>" style="width:120px; height:16px; font-size:12px;" /><a href='javascript:NewCssCal("timeout","yyyymmdd","arrow",true,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Time Worked <select name="hour" style="font-size:12px;"><? for($i=0; $i<=24; $i++) echo '<option value="'.$i.'" '.(intval($h)==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'h</option>'; ?></select> <select name="min" style="font-size:12px;" ><? for($i=0; $i<=55; $i+=5) echo '<option value="'.$i.'" '.(intval($m)==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'min</option>'; ?></select></div>
                           </td></tr>
                           <tr><th><nobr>Assistance Mode&nbsp;</nobr><br /><br /><div style="clear:both; float:none;"><strong><?=getReasonName($ligne['assistance'])?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<?=getReasonName($ligne['trip'])?></strong></div></th><td colspan="6">
						   
                           <div style="float:left; width:500px;"><?
                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<input name="assistance" type="radio" value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$ligne['assistance'] ?'checked':'').'  onChange="radio()" />'.$ligne2['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
						   ?></div>
                           <div id="trip" style="float:left; width:100px; display:<?=($ligne['assistance']=='12' || $ligne['assistance']=='16'?' block':'none;')?>; padding:0px; margin-left:0px;"><select name="trip" style="font-size:12px; height:18px;">
							<?
                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');
							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$ligne['trip'] ?'selected="selected"':'').' />'.$ligne4['reason_name'].'</option>';
						   ?>
                           </select></div>
                           </td></tr>
                           <tr><th>Log Reason&nbsp;<br /><br /><div style="clear:both; float:none;"><strong><?=getReasonName($ligne['reason'])?></strong></div></th><td colspan="6">
							<?
                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY reason_name ASC');
							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<input name="reason" type="radio" value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$ligne['reason']?'checked':'').' />'.$ligne3['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';
						   ?></td></tr>
                           <tr><th>Part(s) Used&nbsp;</th><td colspan="6"><table width="100%" border="0">
							   
							   
							   	<tr>
								   <th width="1%" style="font-weight: bold;">#</th>
								   <th width="20%" style="text-align:left; font-weight: bold;">Name</th>
									<th width="15%" style="text-align:center; font-weight: bold;">Quantity</th>
								   <th width="15%" style="text-align:center; font-weight: bold;">Unit Price</th>
								   <th width="15%" style="text-align:center; font-weight: bold;">Total Price</th><th style="text-align:center; font-weight: bold;">Comments <span style="color:red;">(Clients can see these comments)</span></th>
							   	</tr>
	<script>
		function olfakPriceUpdate(id){
			if(id!=1 && id!=2 && id!=3 && id!=4 && id!=5 && id!=6) return;
			var qty = document.getElementById('part'+id+'_qty').value;
			var unitprice = document.getElementById('part'+id+'_unitprice').value;
			var subtotal = qty*unitprice;
			document.getElementById('part'+id+'_price').value = subtotal.toFixed(2);
		}
	</script>
							   
							   	<?php for($i=1; $i<=6; $i++){?>
						   		<tr>
									<td style="border:0;"><?=$i?>.</td>
									<td align="left" style="border:0;">
										<input name="part<?=$i?>_name" type="text" value="<?=$ligne['part'.$i.'_name']?$ligne['part'.$i.'_name']:'Name'?>" style="width:200px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" />
									</td>
									<?php
							   		$_qty = $ligne['part'.$i.'_qty']?$ligne['part'.$i.'_qty']:1;
									$_price = round($ligne['part'.$i.'_price']?$ligne['part'.$i.'_price']:0, 2);
															 
							   		$_unitprice = round($ligne['part'.$i.'_unitprice']?$ligne['part'.$i.'_unitprice']:0, 2);
									if(!$_unitprice) $_unitprice = round($_price/$_qty, 2);
															 
									$_price = number_format((float)$ligne['part'.$i.'_price']?$ligne['part'.$i.'_price']:0, 2, '.', '');
									$_unitprice = number_format((float)$_unitprice, 2, '.', '');
									
									?>
                                	<td align="center" style="border:0;">&nbsp;
										<input id="part<?=$i?>_qty" name="part<?=$i?>_qty" type="text" value="<?=$_qty?$_qty:'1'?>"  onclick="olfakPriceUpdate(<?=$i?>);" onchange="olfakPriceUpdate(<?=$i?>);" onkeyup="olfakPriceUpdate(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />
									</td>
									<td align="center" style="border:0;">$&nbsp;
										<input id="part<?=$i?>_unitprice" name="part<?=$i?>_unitprice" type="text" value="<?=$_unitprice?$_unitprice:'0.00'?>" onclick="olfakPriceUpdate(<?=$i?>);" onchange="olfakPriceUpdate(<?=$i?>);" onkeyup="olfakPriceUpdate(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />
									</td>
									<td align="center" style="border:0;">$&nbsp;
										<input id="part<?=$i?>_price" name="part<?=$i?>_price" type="text" value="<?=$_price?$_price:'0.00'?>" style="width:50px; height:16px; font-size:12px;" readonly />
									</td>
									<td align="left" style="border:0;">
										<textarea name="part<?=$i?>_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$ligne['part'.$i.'_description']?$ligne['part'.$i.'_description']:'Comments'?></textarea>
                                	</td>
							   	</tr>
							   	<?php }?>
							   
                           </table></td></tr>
                           <tr><th>Work Performed&nbsp;</th><td colspan="6" align="left"><textarea id="description" name="description" rows="6" cols="70"><?=$ligne['description']?></textarea></td></tr>
                           <tr><th>Change Ticket&nbsp;<br /><br /><div style="clear:both; float:none;"><strong>Current Ticket ID: <?=$ligne['ticketID']?></strong></div></th><td colspan="6">
							<?php
							$pieces = explode("-", $ligne['invoice_number_log']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red; font-weight:bold;">This time log has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
		
							//olfak
							for($l=1; $l<=6; $l++){
								$pieces = explode("-", $ligne['invoice_number_part'.$l]);
								if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#'.$l.' has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							}
		
							/*$pieces = explode("-", $ligne['invoice_number_part1']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#1 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							$pieces = explode("-", $ligne['invoice_number_part2']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#2 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							$pieces = explode("-", $ligne['invoice_number_part3']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#3 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							$pieces = explode("-", $ligne['invoice_number_part4']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#4 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							$pieces = explode("-", $ligne['invoice_number_part5']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#5 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							$pieces = explode("-", $ligne['invoice_number_part6']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This part#6 has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';*/
		
							$pieces = explode("-", $ligne['invoice_number_trip']);
							if($pieces[0] && $pieces[1]) echo '<div style="color:red;">This trip has already been invoiced to '.getAccountName($pieces[1]).' on '.$pieces[0].'; any change of ticket will clear this invoicing permanently.</div><br />';
							?>
		
							<select name="new_ticket_id">
							<?php	
							$date_list = date('Y-m-d H:i:s', strtotime("-24 month"));
							$sql_list = 'SELECT ticket_id, ticketID, client_id, subject FROM '.TICKET_TABLE.' WHERE created > "'.$date_list.'" OR ticketID = "'.$ligne['ticketID'].'" ORDER BY ticketID ASC';
                            $tickets_list = db_query($sql_list);
							while($ligne4 = mysqli_fetch_array($tickets_list)) echo '<option value="'.$ligne4['ticket_id'].'" '.($ligne4['ticketID']==$ligne['ticketID']?'selected="selected"':'').' />'.$ligne4['ticketID'].' - '.(strlen($ligne4['subject'])>80?substr($ligne4['subject'], 0, 80).'...':$ligne4['subject']).'</option>';
						   ?>
						   </select></td></tr>
                           <tr><td colspan="6"><p><div style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">
                                <input class="button" type='submit' value='Save' />
                                <input class="button" type='reset' value='Reset' />
                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />
                            </div></p></td></tr>
                         </table></div>

                    </form>                
</p>

   

<?php 	}
	}elseif($_REQUEST['a']=='all'){  ?>


<div class="msg">All Tickets</div><br />
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>&page="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu2(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&client_id=<?=$_GET['client_id']?>&staff_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
function MM_jumpMenu3(targ,selObj,restore){ //v3.0
	eval(targ+".location='admin.php?t=dashboard&a=<?=$_GET['a']?>&sort=<?=$_GET['sort']?>&order=<?=$_GET['order']?>&staff_id=<?=$_GET['staff_id']?>&client_id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
<table width="100%" border="0" cellspacing=0 cellpadding=0>
       <tr><td>
    		<table width="100%" border="0" cellspacing=0 cellpadding=8 class="tform2">
        		<tr class="header" id="general"><td colspan=2>All Tickets</td>
                <td colspan="4"><select name="client_id" id="jumpMenu3" onchange='MM_jumpMenu3("parent",this,0)' style="font-size:11px;"><option value="">All Clients</option>
				<?php $techs = db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' order by account_name ASC'); while($ligne4 = mysqli_fetch_array($techs)){ ?>
                     <option value="<?=$ligne4['client_id']?>" <?=$ligne4['client_id']==$_GET['client_id']?'selected':''?>><?=ucwords($ligne4['account_name'])?></option>
                <? } ?>
            	</select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<select name="staff_id" id="jumpMenu2" onchange='MM_jumpMenu2("parent",this,0)' style="font-size:11px;"><option value="">All Techs</option>
				<?=getStaffList($_GET['staff_id'])?>
            	</select>
                </td><td width="10%" colspan=5 align="right">
                <?php
                $tot = db_query('SELECT count(ticket_id) as total FROM '.TICKET_TABLE.' ');
				$total = mysqli_fetch_array($tot);
				$total = $total['total'];
				$pagination = 20;
				$nbpages = ceil($total / $pagination);
				if(!$_GET['page']) $_GET['page'] = 1;
				?>
        		<select name="jumpMenu" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)' style="font-size:11px;">
					<?php for($i=1; $i<=$nbpages; $i++) echo '<option value="'.$i.'" '.($_GET['page']==$i?'selected':'').'>Page '.$i.'</option>';?>
            	</select>
                </td></tr>
                <tr><th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=ticketID&order=<?=$_GET['sort']=='ticketID' && $_GET['order']=='DESC' ? 'ASC' : 'DESC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u><nobr>Ticket ID</nobr></u></a></th>
                	<th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=ticket_id&order=<?=$_GET['sort']=='ticket_id' && $_GET['order']=='DESC' ? 'ASC' : 'DESC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Date</u></a></th>
                    <th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=client_id&order=<?=$_GET['sort']=='client_id' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Client</u></a></th>
                    <th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=email&order=<?=$_GET['sort']=='email' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u>Contact</u></a></th>
                    <th>Subject</th>
                    <th width="10px"><a href="?t=dashboard&a=<?=$_GET['a']?>&sort=staff_id&order=<?=$_GET['sort']=='staff_id' && $_GET['order']=='ASC' ? 'DESC' : 'ASC'?>&client_id=<?=$_GET['client_id']?>&staff_id=<?=$_GET['staff_id']?>"><u><nobr>Assigned Tech.</nobr></u></a></th>
                    <th width="10px">Status</th>
                    <th width="10px" align="right">Log(s)</th>
                    <th width="10px" align="right"><nobr>Time</nobr></th>
                    <th width="20px" align="right" colspan="2"><nobr>Full Report</nobr></th></tr>
				<?php
				//ORDER BY FIELD( jour_id, 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam', 'dim' ) ;
				
				if($_GET['sort']=='client_id'){
					$clients = array();
					$client = db_query('SELECT client_id FROM '.CLIENT_TABLE.' ORDER BY account_name '.($_GET['order']=='DESC'?'DESC':'ASC').'');
					while($ligne = mysqli_fetch_array($client)) if($ligne['client_id']) array_push($clients, '"'.$ligne['client_id'].'"');
					$order_by = ' ORDER BY FIELD(ticket.client_id, '.implode(',', $clients).', "0" )';
				} elseif($_GET['sort']=='staff_id'){
					$staffs = array();
					$staff = db_query('SELECT staff_id FROM '.STAFF_TABLE.' ORDER BY firstname '.($_GET['order']=='DESC'?'DESC':'ASC').', lastname '.($_GET['order']=='DESC'?'DESC':'ASC').'');
					while($ligne = mysqli_fetch_array($staff)) if($ligne['staff_id']) array_push($staffs, '"'.$ligne['staff_id'].'"');
					$order_by = ' ORDER BY FIELD(ticket.staff_id, '.implode(',', $staffs).', "0" )';
				} elseif($_GET['sort']=='email'){
					$order_by = ' ORDER BY ticket.email '.($_GET['order']=='ASC'?'ASC':'DESC');
				} elseif($_GET['sort']=='ticketID'){
					$order_by = ' ORDER BY ticket.ticketID '.($_GET['order']=='ASC'?'ASC':'DESC');
				} else{
					$order_by = ' ORDER BY ticket.ticket_id '.($_GET['order']=='ASC'?'ASC':'DESC');
				}
				$sql = 'SELECT ticket.ticket_id, ticket.ticketID, ticket.staff_id, ticket.client_id, ticket.created, ticket.email, ticket.subject, ticket.status '.
     			' FROM '.TICKET_TABLE.' ticket  '.($_GET['staff_id']&&$_GET['client_id']?'WHERE ticket.staff_id="'.db_real_escape($_GET['staff_id']).'" AND ticket.client_id="'.db_real_escape($_GET['client_id']).'"':  ($_GET['staff_id']?'WHERE ticket.staff_id="'.db_real_escape($_GET['staff_id']).'"':  ($_GET['client_id']?'WHERE ticket.client_id="'.db_real_escape($_GET['client_id']).'"':'')  )  ).' '.$order_by.' LIMIT '.($pagination*(($_GET['page']?$_GET['page']:1)-1)).', '.$pagination.'';
                $tickets = db_query($sql);
				if(!mysqli_num_rows($tickets)) echo '<tr><td colspan="9" align="center" style="color:#F00; font-weight:bold;"><br /><br />No Records Found<br /><br /></td></tr>';
				while($ligne = mysqli_fetch_array($tickets)){
					list($date, $time) = explode(' ', $ligne['created']);
					$logs = db_query('SELECT count(id) as logs, sum(timelogged) as timelogged FROM '.TIME_LOG_TABLE.' WHERE ticket_id = "'.$ligne['ticket_id'].'" ');
					$ligne2 = mysqli_fetch_array($logs);
				?>
                      <tr>
                      	<td><a href="tickets.php?id=<?=$ligne['ticket_id']?>&a=" target="_blank"><?=$ligne['ticketID']?></a></td>
                      	<td><nobr><?=$date?></nobr></td>
                        <td><? if($ligne['client_id']){ ?><nobr><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>" target="_blank"><?=getAccountName($ligne['client_id'])?></a></nobr><? } ?></td>
                      	<td><nobr><?=$ligne['email']?></nobr></td>
                      	<td><?=strlen($ligne['subject'])>30?substr($ligne['subject'], 0, 30).'...':$ligne['subject']?></td>
                      	<td><? if($ligne['staff_id']){ ?><nobr><a href="admin.php?t=staff&id=<?=$ligne['staff_id']?>" target="_blank"><?=getStaffFullName($ligne['staff_id'])?></a></nobr><? } ?></td>
                      	<td align="center"><?=strtoupper($ligne['status'])?></td>
                      	<td align="right"><?=strtoupper($ligne2['logs'])?></td>
                      	<td align="right"><nobr><?=duration('', '', '', $ligne2['timelogged'])?></nobr></td>
                      	<td align="right"><a href="admin.php?t=reports&a=external&id=<?=$ligne['ticket_id']?>" target="_blank">Ext.</a></td>
                      	<td align="right"><a href="admin.php?t=reports&a=internal&id=<?=$ligne['ticket_id']?>" target="_blank">Int.</a></td>
                     </tr>
                <?
                }
				?>
             </table>
        <tr>
</table>
 
 
<?php }else {
	//$dash = isStaffManager($thisuser->getId()) ? 'dashboard.maria.inc.php' : 'dashboard.default.inc.php';
	$dash = 'dashboard.default.inc.php';
	include($dash);
?>
<?php } ?>       


