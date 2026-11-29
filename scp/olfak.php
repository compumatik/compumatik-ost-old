<?php

if(!file_exists('../main.inc.php')) die('Fatal error..get tech support');
define('ROOT_PATH','../'); //Path to the root dir.
require_once('../main.inc.php');
if(!defined('INCLUDE_DIR')) die('Fatal error');



/*Some more include defines specific to staff only */
define('STAFFINC_DIR',INCLUDE_DIR.'staff/');
define('SCP_DIR',str_replace('//','/',dirname(__FILE__).'/'));
 
 

/* include what is needed on staff control panel 2014-10-10 19:43:23 */
require_once(INCLUDE_DIR.'class.staff.php');
require_once(INCLUDE_DIR.'class.nav.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.dept.php');
require_once(INCLUDE_DIR.'class.banlist.php');

$string = 'Workstation error: [[OLYMPIA DE MONTREAL]], PATRICK-HP';
echo @getStringBetween($string, '[[', ']]');


exit;

/*
$date = '2014-10-01 14:30:00';
$id = 25277;
$update='UPDATE '.TICKET_TABLE.' SET created = "'.$date.'", updated = "'.$date.'", closed = "'.$date.'" WHERE ticket_id='.$id;
$message ='UPDATE '.TICKET_MESSAGE_TABLE.' SET created = "'.$date.'" WHERE ticket_id='.$id;
$response ='UPDATE '.TICKET_RESPONSE_TABLE.' SET created = "'.$date.'" WHERE ticket_id='.$id;
db_query($update);
db_query($message);
db_query($response);
*/

echo 'OK';


?>
