<?php
#olfak
require('staff.inc.php');

$display1 = '';
$display2 = '';

if($_POST['ticket_id']){
	$staff = db_query('SELECT staff_id FROM '.TIME_WORKING_TABLE.' WHERE ticket_id="'.db_input($_POST['ticket_id']).'"');
	$ligne = mysqli_fetch_array($staff);
	if($ligne['staff_id'] == $_POST['staff_id'] && $_POST['staff_id'] && $_POST['start']){
		echo 'RELEASE TICKET?||#CCC||#C00';
	}elseif($ligne['staff_id'] == $_POST['staff_id'] && $_POST['staff_id'] && !$_POST['start']){
		//db_query('UPDATE '.TIME_WORKING_TABLE.' SET staff_id = "0" WHERE ticket_id="'.db_input($_POST['ticket_id']).'"');
		db_query('DELETE FROM '.TIME_WORKING_TABLE.' WHERE ticket_id="'.db_input($_POST['ticket_id']).'"');
		echo "ON IT||#000||#FFF";
	}elseif($_POST['staff_id'] && !$_POST['start']){
		db_query('INSERT INTO '.TIME_WORKING_TABLE.' (ticket_id, staff_id) VALUES ("'.db_input($_POST['ticket_id']).'", "'.db_input($_POST['staff_id']).'") ON DUPLICATE KEY UPDATE staff_id = "'.db_input($_POST['staff_id']).'"');
		echo 'RELEASE TICKET?||#CCC||#C00';
	}elseif($ligne['staff_id'] != $_POST['staff_id'] && $_POST['staff_id'] && $ligne['staff_id']){
		echo "".getStaffName($ligne['staff_id'])." is on it<span style='font-size:10px'></span>||#F60||#000";
	}else{
		echo "ON IT||#000||#FFF";
	}
	if($_POST['staff_id'] && !$_POST['start']) db_query('UPDATE '.TICKET_TABLE.' SET staff_id="'.db_input($_POST['staff_id']).'" WHERE ticket_id="'.db_input($_POST['ticket_id']).'"');
	  
}

?>