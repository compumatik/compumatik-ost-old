<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');



//List all staff members...not pagenating...

$sql='SELECT staff.staff_id, staff.group_id,staff.dept_id, firstname,lastname, username'.

     ',isactive,onvacation,isadmin,group_name,dept_name,DATE(staff.created) as created,lastlogin,staff.updated,mfa_enabled '.

     ' FROM '.STAFF_TABLE.' staff '.

     ' LEFT JOIN '.GROUP_TABLE.' groups ON staff.group_id=groups.group_id'.

     ' LEFT JOIN '.DEPT_TABLE.' dept ON staff.dept_id=dept.dept_id';

    

$id = null;

if($_REQUEST['dept'] && is_numeric($_REQUEST['dept'])){

    $id=$_REQUEST['dept'];

    $sql.=' WHERE staff.dept_id='.db_input($_REQUEST['dept']);

}

$users=db_query($sql.' ORDER BY isactive DESC, lastname ASC,firstname ASC');

$showing=($num=db_num_rows($users))?"Staff Members":"No staff found. <a href='admin.php?t=staff&a=new&dept=$id'>Add New User</a>.";        

?>

 <div class="msg">&nbsp;<?=$showing?>&nbsp;</div>

 <table width="100%" border="0" cellspacing=1 cellpadding=2>

    <form action="admin.php?t=staff" method="POST" name="staff" onSubmit="return checkbox_checker(document.forms['staff'],1,0);">

    <input type=hidden name='a' value='staff'>

    <input type=hidden name='do' value='mass_process'>

    <tr><td>

     <table border="0" cellspacing=0 cellpadding=2 class="dtable" align="center" width="100%">

        <tr>

	        <th width="7px">&nbsp;</th>

	        <th>Full Name</th>

            <th>User Name</th>

            <th>Status</th>

            <th>Group</th>

            <th>Dept</th>

            <th>Created</th>

            <th>Last Login</th>

            <th>MFA Status</th>

        </tr>

        <?

        $class = 'row1';

        $total=0;

        $uID = null; // Initialize $uID variable

        $uids=($errors && is_array($_POST['uids']))?$_POST['uids']:null;

        if($users && db_num_rows($users)):

            while ($row = db_fetch_array($users)) {

                $sel=false;

                if(($uids && in_array($row['staff_id'],$uids)) or ($uID && $uID==$row['staff_id'])){

                    $class="$class highlight";

                    $sel=true;

                }

                $name=ucfirst($row['firstname'].' '.$row['lastname']);

                $mfa_status = $row['mfa_enabled'] ? 'Activé' : 'Désactivé';

                $mfa_color = $row['mfa_enabled'] ? 'green' : 'red';

                $mfa_button_text = $row['mfa_enabled'] ? 'Désactiver' : 'Activer';

                ?>

            <tr class="<?=$class?>" id="<?=$row['staff_id']?>">

                <td width=7px>

                  <input type="checkbox" name="uids[]" value="<?=$row['staff_id']?>" <?=$sel?'checked':''?>  onClick="highLight(this.value,this.checked);">

                <td><a href="admin.php?t=staff&id=<?=$row['staff_id']?>"><?=Format::htmlchars($name)?></a>&nbsp;</td>

                <td><?=$row['username']?></td>

                <td><?=$row['isactive']?'<span style="color:green; font-weight:bold;">Active</span>':'<span style="color:red; font-weight:bold;">Locked</span>'?>&nbsp;<?=$row['onvacation']?'(<i>vacation</i>)':''?></td>

                <td><a href="admin.php?t=grp&id=<?=$row['group_id']?>"><?=Format::htmlchars($row['group_name'])?></a></td>

                <td><a href="admin.php?t=dept&id=<?=$row['dept_id']?>"><?=Format::htmlchars($row['dept_name'])?></a></td>

                <td><?=Format::db_date($row['created'])?></td>

                <td><?=Format::db_datetime($row['lastlogin'])?>&nbsp;</td>

                <td>

                    <span style="color: <?=$mfa_color?>; font-weight: bold;"><?=$mfa_status?></span><br>

                    <form method="post" style="margin: 0; padding: 0; display: inline;">

                        <input type="hidden" name="action" value="toggle_mfa">

                        <input type="hidden" name="staff_id" value="<?=$row['staff_id']?>">

                        <input type="hidden" name="current_status" value="<?=$row['mfa_enabled']?>">

                        <input type="submit" value="<?=$mfa_button_text?>" class="button" style="font-size: 10px; padding: 2px 5px;" 

                               onclick="return confirm('Êtes-vous sûr de vouloir <?=strtolower($mfa_button_text)?> la MFA pour <?=$name?> ?');">

                    </form>

                </td>

            </tr>

            <?

            $class = ($class =='row2') ?'row1':'row2';

            } //end of while.

        else: ?> 

            <tr class="<?=$class?>"><td colspan=9><b>Query returned 0 results</b></td></tr>

        <?

        endif; ?>

     </table>

    </td></tr>

    <?

    if(db_num_rows($users)>0): //Show options..

     ?>

    <tr><td>

        <div style="margin-left:20px;">

            Select:&nbsp;

            <a href="#" onclick="return select_all(document.forms['staff'],true)">All</a>&nbsp;&nbsp;

            <a href="#" onclick="return toogle_all(document.forms['staff'],true)">Toggle</a>&nbsp;&nbsp;

            <a href="#" onclick="return reset_all(document.forms['staff'])">None</a>&nbsp;&nbsp;

        </div>

    </td></tr>

    <tr><td align="center">

        <input class="button" type="submit" name="enable" value="Enable" 

            onClick=' return confirm("Are you sure you want to ENABLE selected user(s)?");'>

        <input class="button" type="submit" name="disable" value="Lock" 

            onClick=' return confirm("Are you sure you want to LOCK selected user(s)?");'>

        <input class="button" type="submit" name="delete" value="Delete" 

            onClick=' return confirm("Are you sure you want to DELETE selected user(s)?");'>

    </td></tr>

    <?

    endif;

    ?>

    </form>

 </table>



<script>

function toggleMFA(staffId, currentStatus) {

    if(confirm('Êtes-vous sûr de vouloir ' + (currentStatus ? 'désactiver' : 'activer') + ' la MFA pour cet utilisateur ?')) {

        var form = document.createElement('form');

        form.method = 'POST';

        form.action = 'admin.php?t=staff';

        

        var actionInput = document.createElement('input');

        actionInput.type = 'hidden';

        actionInput.name = 'action';

        actionInput.value = 'toggle_mfa';

        form.appendChild(actionInput);

        

        var staffIdInput = document.createElement('input');

        staffIdInput.type = 'hidden';

        staffIdInput.name = 'staff_id';

        staffIdInput.value = staffId;

        form.appendChild(staffIdInput);

        

        var statusInput = document.createElement('input');

        statusInput.type = 'hidden';

        statusInput.name = 'current_status';

        statusInput.value = currentStatus;

        form.appendChild(statusInput);

        

        document.body.appendChild(form);

        form.submit();

    }

}

</script>

