<?php


require('staff.inc.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.dept.php');
require_once(INCLUDE_DIR.'class.banlist.php');

$resp = db_query('SELECT * FROM '.TIME_LOG_TABLE.' ');
$i = $j = $zero = 0;
while ($resp_row = db_fetch_array($resp)) {
	$check = db_query('SELECT * FROM '.TICKET_RESPONSE_TABLE.' WHERE log_id = '.db_input($resp_row['id']).' ');
	$check_row = db_fetch_array($check);
	if($check_row['response_id']){
		//echo $resp_row['id'].'<br />';
		$i++;
	}else{
		$msg = db_query('SELECT msg_id FROM '.TICKET_MESSAGE_TABLE.' WHERE created < '.db_input($resp_row['creation']).' AND ticket_id='.db_input($resp_row['ticket_id']).' ORDER BY msg_id DESC ');
		$msg_row = db_fetch_array($msg);
		//if($msg_row['msg_id']) continue;
		if(!$msg_row['msg_id']) $msg_row['msg_id']=$zero;
        $sql= 'INSERT INTO '.TICKET_RESPONSE_TABLE.' SET created='.db_input($resp_row['creation']).
                ',ticket_id='.db_input($resp_row['ticket_id']).
                ',response='.db_input(Format::striptags($resp_row['description'])).
                ',staff_id='.db_input($resp_row['staff_id']).
                ',sent='.db_input($zero).
                ',msg_id='.db_input($msg_row['msg_id']).
                ',log_id='.db_input($resp_row['id']).
                ',staff_name='.db_input(getStaffFullName($resp_row['staff_id']));
		echo $sql.'<br /><br />';
        //db_query($sql);
		//echo db_insert_id().'<br />';
		$j++;
	}
}
echo 'Total Existing: '.$i.'<br />';
echo 'Total Missing: '.$j.' - 282 - 971 to 1252 (129)<br /><br />';

$resp = db_query('SELECT * FROM '.TICKET_RESPONSE_TABLE.' WHERE msg_id=0 AND response_id>=971 AND response_id<=1252 ORDER BY ticket_id ASC');
while ($resp_row = db_fetch_array($resp)) {
	$msg = db_query('SELECT msg_id FROM '.TICKET_RESPONSE_TABLE.' WHERE response_id<> '.db_input($resp_row['response_id']).' AND ticket_id='.db_input($resp_row['ticket_id']).' ');
	$list = array();
	while($msg_row = db_fetch_array($msg)) array_push($list,$msg_row['msg_id']);
	$list = array_unique($list);
	$size = count($list);
	$list = implode(',', array_unique($list));
	if($list) echo $resp_row['response_id'].' - '.$resp_row['ticket_id'].' - '.$list.' - '.$size.'<br />';
	//if($size==1 && $list) db_query('UPDATE '.TICKET_RESPONSE_TABLE.' SET msg_id='.db_input($list).' WHERE response_id='.db_input($resp_row['response_id']).' ');
}			
			
?>

