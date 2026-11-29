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
        		<tr class="header" id="general">
                <td colspan="8">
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
				$sql = 'SELECT ticket.ticket_id, ticket.ticketID, ticket.client_id, ticket.status, timelog.id, timelog.staff_id, timelog.timein, timelog.timeout, timelog.timelogged, timelog.description, timelog.part1_name, timelog.part2_name, timelog.part3_name, timelog.trip, timelog.reason, timelog.assistance '.
     			' FROM '.TICKET_TABLE.' ticket, '.TIME_LOG_TABLE.' timelog WHERE ticket.ticket_id=timelog.ticket_id '.($_GET['client_id']?'AND ticket.client_id="'.$_GET['client_id'].'"':'') . ($_GET['staff_id']?'AND timelog.staff_id="'.$_GET['staff_id'].'"':'' ) .' '. $order_by.' LIMIT '.($pagination*(($_GET['page']?$_GET['page']:1)-1)).', '.$pagination.'';
                $tickets = db_query($sql);
				if(!mysqli_num_rows($tickets)) echo '<tr><td colspan="12" align="center" style="color:#F00; font-weight:bold;"><br /><br />No Records Found<br /><br /></td></tr>';
				while($ligne = mysqli_fetch_array($tickets)){
				?>
                      <tr>
                      	<td><a href="tickets.php?id=<?=$ligne['ticket_id']?>&a=" target="_blank"><?=$ligne['ticketID']?></a></td>
                        <td><? if($ligne['client_id']){ ?><nobr><a href="admin.php?t=clients&a=manager&id=<?=$ligne['client_id']?>" target="_blank"><?=getAccountName($ligne['client_id'])?></a></nobr><? } ?></td>
                      	<td><? if($ligne['staff_id']){ ?><nobr><a href="admin.php?t=staff&id=<?=$ligne['staff_id']?>" target="_blank"><?=getStaffName($ligne['staff_id'])?></a></nobr><? } ?></td>
                      	<td><?=strlen($ligne['description'])>50?substr($ligne['description'], 0, 50).'...':$ligne['description']?></td>
                        <td><? $i=0; $ligne['part1_name']?$i++:''; $ligne['part2_name']?$i++:''; $ligne['part3_name']?$i++:''; echo $i;?></td>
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
	$logs = db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE id = "'.$_REQUEST['id'].'" ');
	$row = mysqli_num_rows($logs);
	$ligne = mysqli_fetch_array($logs);
	if($row==1){			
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
<div class="msg">Edit Log #<?=$_REQUEST['id']?></div>
<div><font class="error">&nbsp;<?=$errors['response']?></font></div>
<?=$_GET['msg']?'<p align="center" id="infomessage">'.$_GET['msg'].'</p>':''?>
<p>
                    <form action="admin.php?t=dashboard&a=works&id=<?=$_REQUEST['id']?>#log" name="logg" id="logg" method="post">
                        <input type="hidden" name="log_id" value="<?=$_REQUEST['id']?>">
                        <input type="hidden" name="a" value="works">
                        <input type="hidden" name="do" value="timelog">
                        <div>
                           <script type="text/javascript" src="../js/datetimepicker_css.js"></script>
                           <table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">
                           <tr><th>Technician&nbsp;<br /><br /><strong><?=getStaffFullName($ligne['staff_id']);?></strong></th><td colspan="6"><? $time = date("Y-m-d H:i:s"); ?><select name="staff_id"><option></option><?=getStaffList($ligne['staff_id']);?></select></td></tr>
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
						   		<tr><td style="border:0;">1.</td><td align="right" width="30%" style="border:0;"><input name="part1_name" type="text" value="<?=$ligne['part1_name']?$ligne['part1_name']:'Name'?>" style="width:240px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" /></td>
                                <td align="right" width="13%" style="border:0;">$&nbsp;<input name="part1_price" type="text" value="<?=$ligne['part1_price']?$ligne['part1_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:70px; height:16px; font-size:12px;" /></td>
                                <td align="right" width="52%" style="border:0;"><textarea name="part1_description" rows="1" cols="40" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$ligne['part1_description']?$ligne['part1_description']:'Comments'?></textarea>
                                </td></tr>
						   		<tr><td style="border:0;">2.</td><td align="right" style="border:0;"><input name="part2_name" type="text" value="<?=$ligne['part2_name']?$ligne['part2_name']:'Name'?>" style="width:240px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>
                                <td align="right" style="border:0;">$&nbsp;<input name="part2_price" type="text" value="<?=$ligne['part2_price']?$ligne['part2_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:70px; height:16px; font-size:12px;" /></td>
                                <td align="right" style="border:0;"><textarea name="part2_description" rows="1" cols="40" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$ligne['part2_description']?$ligne['part2_description']:'Comments'?></textarea></td></tr>
						   		<tr><td style="border:0;">3.</td><td align="right" style="border:0;"><input name="part3_name" type="text" value="<?=$ligne['part3_name']?$ligne['part3_name']:'Name'?>" style="width:240px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>
                                <td align="right" style="border:0;">$&nbsp;<input name="part3_price" type="text" value="<?=$ligne['part3_price']?$ligne['part3_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:70px; height:16px; font-size:12px;" /></td>
                                <td align="right" style="border:0;"><textarea name="part3_description" rows="1" cols="40" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$ligne['part3_description']?$ligne['part3_description']:'Comments'?></textarea></td></tr>
                           </table></td></tr>
                           <tr><th>Work Performed&nbsp;</th><td colspan="6" align="left"><textarea name="description" rows="6" cols="70"><?=$ligne['description']?></textarea></td></tr>
                           <tr><td colspan="76"><p><div style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">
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
     			' FROM '.TICKET_TABLE.' ticket  '.($_GET['staff_id']&&$_GET['client_id']?'WHERE ticket.staff_id="'.$_GET['staff_id'].'" AND ticket.client_id="'.$_GET['client_id'].'"':  ($_GET['staff_id']?'WHERE ticket.staff_id="'.$_GET['staff_id'].'"':  ($_GET['client_id']?'WHERE ticket.client_id="'.$_GET['client_id'].'"':'')  )  ).' '.$order_by.' LIMIT '.($pagination*(($_GET['page']?$_GET['page']:1)-1)).', '.$pagination.'';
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
 
 
<?php }else { ?>

            	<?php
				$query = db_query('SELECT firstname, lastname, staff_id FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');
				$total = 0;
				$staff = array();
				$staff_details = array();
				$origin = strtolower(date('N'))-1;
				$date = date("Y-m-d H:m:s");
				$last_monday = date("Y-m-d",strtotime("-".$origin." day"));
				$last_sunday = date("Y-m-d",strtotime("-".($origin+1)." day"));
				$last_monday_2 = date("Y-m-d",strtotime("-".($origin+7)." day"));
				$last_seven = date("Y-m-d",strtotime("-7 day"));
				while(list($firstname, $lastname, $id)=db_fetch_row($query)){
					$total ++;
					array_push($staff, $id);
					$staff_details[$id]['firstname'] = $firstname;
					$staff_details[$id]['lastname'] = $lastname;
					$last_week = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".$last_monday_2." 00:00:00' AND timein<='".$last_sunday." 23:59:59' ");
					while($ligne = mysqli_fetch_array($last_week)){
						$staff_details[$id]['last_timestamp'] = $staff_details[$id]['last_timestamp'] + duration_timestamp($ligne['timein'], $ligne['timeout']);
						$staff_details[$id]['last_duration'] = duration($ligne['timein'], $ligne['timeout'], $staff_details[$id]['last_duration']);
					}
					$this_week = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".$last_monday." 00:00:00'");
					while($ligne = mysqli_fetch_array($this_week)){
						$staff_details[$id]['this_timestamp'] = $staff_details[$id]['this_timestamp'] + duration_timestamp($ligne['timein'], $ligne['timeout']);
						$staff_details[$id]['this_duration'] = duration($ligne['timein'], $ligne['timeout'], $staff_details[$id]['this_duration']);
					}
				}
				$max = 0;
				foreach($staff as $id){
					if($max < $staff_details[$id]['last_timestamp']) $max = $staff_details[$id]['last_timestamp'];
					if($max < $staff_details[$id]['this_timestamp']) $max = $staff_details[$id]['this_timestamp'];
				}
				?>
                <table cellpadding="0" cellspacing="0" width="100%" style="">
                	<tr><td colspan="8" valign="bottom">&nbsp;</td></tr>
                	<tr><td colspan="2" valign="bottom" style=" border-bottom:1px solid #CCC;">&nbsp;</td>
                    	<td valign="bottom" style=" border-bottom:1px solid #CCC;">&nbsp;</td>
                    	<td style="font-weight:100; vertical-align:bottom; padding:5px 5px 5px 5px; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Open Tickets</td>
                        <td style="font-weight:100; vertical-align:bottom; padding:5px 5px 5px 5px; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC;">Oldest Ticket</td>
                        <td style="font-weight:100; vertical-align:bottom; padding:5px 5px 5px 5px; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC;">Closed Last 7days</td>
                        <td style="font-weight:100; vertical-align:bottom; padding:5px 5px 5px 5px; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC;">Work Done Today</td>
                        <td style="font-weight:100; vertical-align:bottom; padding:5px 5px 5px 5px; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC;">Working On</td>
                    </tr>
            		<?php
					$i = 0;
					foreach($staff as $id){
						echo '<tr><td style="width:70px; font-weight:bold; vertical-align:bottom; border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;">'.ucwords($staff_details[$id]['firstname']).' '.ucwords(substr($staff_details[$id]['lastname'], 0, 1)).'.</td>';
						echo '<td valign="bottom" style="width:300px; vertical-align:bottom; padding:5px 0px; border-bottom:1px solid #CCC;">
						
							<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
								<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#FFF; float:left; width:'.round($staff_details[$id]['last_timestamp']?100*$staff_details[$id]['last_timestamp']/$max:0).'%;">
								'.(round($staff_details[$id]['last_timestamp']?100*$staff_details[$id]['last_timestamp']/$max:0)<30?'</div><div style="height:10px; padding-bottom:2px; margin:0px; text-align:left; font-size:10px; color:#000; float:left; width:30%;">&nbsp;'.$staff_details[$id]['last_duration'].'</div>':$staff_details[$id]['last_duration'].'</div>').'
						
							<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
								<div style="height:10px; background-color:#f0942d; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.round($staff_details[$id]['this_timestamp']?100*$staff_details[$id]['this_timestamp']/$max:0).'%;">
								'.(round($staff_details[$id]['this_timestamp']?100*$staff_details[$id]['this_timestamp']/$max:0)<30?'</div><div style="height:10px; padding-bottom:2px; margin:0px; text-align:left; font-size:10px; color:#000; float:left; width:30%;">&nbsp;'.$staff_details[$id]['this_duration'].'</div>':$staff_details[$id]['this_duration'].'</div>').'
								
							</td>
							<td valign="bottom" style="width:60px; border-bottom:1px solid #CCC;">&nbsp;</td>';
						
							list($ot) = db_fetch_row(db_query('SELECT count(ticket_id) as total FROM '.TICKET_TABLE.' WHERE status = "open" AND staff_id = "'.$id.'"'));
							echo '<td style="font-weight:bold; vertical-align:bottom; padding:5px 5px; text-align:center; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$ot.'</td>';
							
							$aged_query = db_query('SELECT created, reopened FROM '.TICKET_TABLE.' WHERE status = "open" AND staff_id = "'.$id.'" ');
							$aged = '';
							while(list($created, $reopened)=db_fetch_row($aged_query)) $aged = oldest($aged, $reopened?$reopened:$created);
							echo '<td style="font-weight:100; vertical-align:bottom; padding:5px 5px; text-align:center; border-bottom:1px solid #CCC; border-right:1px solid #CCC;"><nobr>'.($aged?(intval((strtotime($date)-strtotime($aged))/86400)+1).' day'.(intval((strtotime($date)-strtotime($aged))/86400)>1?'s':''):'0 day').'</nobr></td>';
						
							list($seven) = db_fetch_row(db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status = "closed" AND staff_id = "'.$id.'" AND closed >= "'.$last_seven.' 00:00:00"'));
							$seven_d = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".$last_seven." 00:00:00' ");
							$seven_duration = '';
							while(list($timein, $timeout)=db_fetch_row($seven_d)) $seven_duration = duration($timein, $timeout, $seven_duration);
							echo '<td style="font-weight:100; vertical-align:bottom; padding:5px 5px; text-align:center; border-bottom:1px solid #CCC; border-right:1px solid #CCC; position:relative;"><div style="position:relative;">'.$seven.' ticket'.($seven>1?'s':'').'<span style="font-size:9px; font-weight:100; position:absolute; bottom:15px; right:0;">'.($seven_duration?$seven_duration:'00h 00min').'&nbsp;</span></div></td>';
						
							list($today) = db_fetch_row(db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status = "closed" AND staff_id = "'.$id.'" AND closed >= "'.date("Y-m-d").' 00:00:00"'));
							$today_d = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".date("Y-m-d")." 00:00:00' ");
							$today_duration = '';
							while(list($timein, $timeout)=db_fetch_row($today_d)) $today_duration = duration($timein, $timeout, $today_duration);
							echo '<td style="font-weight:100; vertical-align:bottom; padding:5px 5px ; text-align:center; border-bottom:1px solid #CCC; border-right:1px solid #CCC; position:relative;"><div style="position:relative;">'.$today.' ticket'.($today>1?'s':'').'<span style="font-size:9px; font-weight:100; position:absolute; bottom:15px; right:0;">'.($today_duration?$today_duration:'00h 00min').'&nbsp;</span></div></td>';
						
							echo '<td style="text-align:center; border-bottom:1px solid #CCC; border-right:1px solid #CCC;">';
							$working = db_query("SELECT ticket.ticket_id, ticket.ticketID FROM ".TIME_WORKING_TABLE." working, ".TICKET_TABLE." ticket WHERE working.staff_id = '".$id."' AND working.ticket_id = ticket.ticket_id ");
							$i=0;
							while(list($ticket_id, $ticketID)=db_fetch_row($working)){
								$i++;
								echo '<a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a> ';
							}
							if(!$i) echo '-';
							echo '</td>';
							
						echo '</tr>';
						$i++;
					}
					?>
                	<tr><td></td><td valign="bottom" style="vertical-align:bottom; padding:0px; border-top:0px solid #333;"></td></tr>
                	<tr><td colspan="8" valign="bottom">
                    	<br style="clear:both; float:none;" /><div style="height:8px; background-color:#0171b9; float:left; margin:4px 5px 0px 10px; width:20px;"></div> Last Week <span style="font-size:10px; color:#000;">(<?='From '.$last_monday_2.' To '.$last_sunday?>)</span>
                    	<br style="clear:both; float:none;" /><div style="height:8px; background-color:#f0942d; float:left; margin:4px 5px 0px 10px; width:20px;"></div> This Week <span style="font-size:10px; color:#000;">(<?='Since '.$last_monday?>)</span>
                    </td></tr>
                </table>
                
               	<br /><br /><br />
                

                <table cellpadding="0" cellspacing="0" width="100%" style="">
                	<tr>
                    	<td width="32%" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Most Open Tickets Per Client</td>
                    	<td width="2%" valign="bottom">&nbsp;</td>
                    	<td width="32%" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Top Clients (Last 30 days)</td>
                    	<td width="2%" valign="bottom">&nbsp;</td>
                    	<td width="32%" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Less Active Clients (Last 30 days)</td>
                    </tr>
                	<tr>
                    	<td valign="top" style="font-weight:100; vertical-align:top; border-top:0px solid #CCC; border-bottom:0px solid #CCC; border-right:0px solid #CCC; border-left:0px solid #CCC;">
            				<table width="100%" border="0" cellpadding="5" cellspacing="0">
							<?php
							$query = db_query('SELECT count(ticket_id) AS total, client_id FROM '.TICKET_TABLE.' WHERE status = "open" GROUP BY client_id ORDER BY total DESC');
							$i=0;
							while(list($total, $client_id)=db_fetch_row($query)){
								if(!$i) $max = $total;
								$i++;
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.($client_id?getAccountName($client_id):'<span style="color:#C00; font-weight:bold;">UNKNOW</span>').'</td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">
									<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
										<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.($total?100*$total/$max:0).'%;"></div>
									</div>
									<div style="height:10px; margin-bottom:5px; text-align:right; font-size:12px; font-weight:100; color:#000; clear:both; float:none;">'.$total.' ticket(s)</div></td>
								</tr>';
							}
							?>
                            </table>
						</td>
                    	<td>&nbsp;</td>
                    	<td valign="top" style="font-weight:100; vertical-align:top; border-top:0px solid #CCC; border-bottom:0px solid #CCC; border-right:0px solid #CCC; border-left:0px solid #CCC;">
            				<table width="100%" border="0" cellpadding="5" cellspacing="0">
							<?php
							$date = date("Y-m-d", strtotime("-30 day"));
							$query = db_query('SELECT SUM(timelog.timelogged) AS total, ticket.client_id FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE ticket.ticket_id = timelog.ticket_id AND timelog.timeout > "'.$date.' 00:00:00" GROUP BY ticket.client_id ORDER BY total DESC LIMIT 15');
							$i=0;
							while(list($total, $client_id)=db_fetch_row($query)){
								if(!$total) continue;
								if(!$i) $max = $total;
								$i++;
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.($client_id?getAccountName($client_id):'<span style="color:#C00; font-weight:bold;">UNKNOW</span>').'</td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">
									<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
										<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.($total?100*$total/$max:0).'%;"></div>
									</div>
									<div style="height:10px; margin-bottom:5px; text-align:right; font-size:12px; font-weight:100; color:#000; clear:both; float:none;">'.duration('', '', 0, $total).'</div></td>
								</tr>';
							}
							?>
                            </table></td>
                    	<td>&nbsp;</td>
                    	<td valign="top" style="font-weight:100; vertical-align:top; border-top:0px solid #CCC; border-bottom:0px solid #CCC; border-right:0px solid #CCC; border-left:0px solid #CCC;">
            				<table width="100%" border="0" cellpadding="5" cellspacing="0">
							<?php
							$date = date("Y-m-d", strtotime("-30 day"));
							$query = db_query('SELECT SUM(timelog.timelogged) AS total, ticket.client_id FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE ticket.ticket_id = timelog.ticket_id AND timelog.timeout > "'.$date.' 00:00:00" GROUP BY ticket.client_id ORDER BY total ASC LIMIT 15');
							$list = array();
							$i = 15;
							while(list($total, $client_id)=db_fetch_row($query)){
								$i--;
								$list[$i]['total'] = $total;
								$list[$i]['client_id'] = $client_id;
							}
							for($j=$i; $j<=14; $j++){
								$total = $list[$j]['total'];
								$client_id = $list[$j]['client_id'];
								if($j==$i) $max = $total;
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.($client_id?getAccountName($client_id):'<span style="color:#C00; font-weight:bold;">UNKNOW</span>').'</td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">
									<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
										<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.($total?100*$total/$max:0).'%;"></div>
									</div>
									<div style="height:10px; margin-bottom:5px; text-align:right; font-size:12px; font-weight:100; color:#000; clear:both; float:none;">'.duration('', '', 0, $total).'</div></td>
								</tr>';
							}
							?>
                            </table></td>
                	</tr>
                	<tr><td colspan="5">&nbsp;</td></tr>
                	<tr><td colspan="5">&nbsp;</td></tr>
                	<tr>
                    	<td valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Ticket From Unknown Client <strong>(<?php $query = db_query('SELECT count(ticket_id) AS total FROM '.TICKET_TABLE.' WHERE client_id = "0"'); list($total)=db_fetch_row($query); echo $total; ?>)</strong></td>
                       	<td></td>
                       	<td></td>
                       	<td></td>
                       	<td></td>
                    </tr>
                	<tr>
                    	<td>
            				<table width="100%" border="0" cellpadding="5" cellspacing="0">
							<?php
							if($total) $query = db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE client_id = "0"');
							$i=0;
							while(list($ticket_id, $ticketID, $subject)=db_fetch_row($query)){
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$subject.'</td>
								</tr>';
							}
							?>
                            </table>
                       </td>
                       	<td></td>
                       	<td></td>
                       	<td></td>
                       	<td></td>
                    </tr>
                </table>
<?php } ?>       


