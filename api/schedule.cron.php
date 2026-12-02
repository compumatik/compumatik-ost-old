<?php
/*************************************************************************
    schedule.cron.php
	#olfak
//preg_match("/\b-1\b/i", $ligne['minutes'])
**********************************************************************/

// Run from cron on the command line only:  php /path/api/schedule.cron.php
// (was reachable by anyone over the web and created tickets / sent mail)
if(PHP_SAPI !== 'cli') { header('HTTP/1.1 403 Forbidden'); exit('Forbidden'); }
// Change to this directory so the relative includes below work under cron
chdir(__DIR__);

if(!file_exists('../main.inc.php')) die('Fatal error..get tech support');
define('ROOT_PATH','../'); //Path to the root dir.
require_once('../main.inc.php');
if(!defined('INCLUDE_DIR')) die('Fatal error');

if(!file_exists('../scp/functions.inc.php')) die('Fatal error..get tech support');
require_once('../scp/functions.inc.php');

/*Some more include defines specific to staff only */
define('STAFFINC_DIR',INCLUDE_DIR.'staff/');
define('SCP_DIR',str_replace('//','/',dirname(__FILE__).'/'));

require_once(INCLUDE_DIR.'class.staff.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.dept.php');
require_once(INCLUDE_DIR.'class.banlist.php');
require_once(INCLUDE_DIR.'class.email.php');



$headers = "MIME-Version: 1.0" . "\r\n";
$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
$headers .= 'From: <support@compumatik.com>' . "\r\n";



//Working Status
// (Modern features) while auto-close is on, keep the "Pending Closure" status: api/cm_automation.cron.php closes those tickets
require_once(INCLUDE_DIR.'class.cmfeatures.php');
$__keep = CM::setting('autoclose_enabled')==='1' ? ' AND working_status<>'.(int)CM::setting('autoclose_status') : '';
db_query('UPDATE '.TICKET_TABLE.' SET working_status=0, updated=NOW() WHERE working_status>0'.$__keep.' AND updated<"'.date("Y-m-d H:i:s", strtotime("-7 day")).'"');



$schedule=db_query('SELECT * FROM '.TICKET_SCHEDULE_TABLE.' WHERE status<>"0" ORDER BY next ASC ');
while($ligne = mysqli_fetch_array($schedule)){
		$date = intval(date("YmdHis"));
		$next = intval(str_replace('-', '', str_replace(':', '', str_replace(' ', '', $ligne['next']))));
		//echo 'OK'.$next;
		if($date > $next && $next && $date) {
			$errors = array();
			$ticket=null;
			$var = array(
				'name' => $ligne['name'],
				'email' => $ligne['email'],
				'subject' => $ligne['subject'],
				'message' => 'Ticket created by automatic scheduler',
				'client_id' => $ligne['client_id'],
				'staffId' => $ligne['staff_id'],
				'alertstaff' => $ligne['alertstaff'],
				'onbehalfof' => $ligne['onbehalfof'],
				'flatrate' => $ligne['flatrate'],
				'flatprice' => $ligne['flatprice'],
				'deptId' => $ligne['dept_id'],
				'source' => $ligne['source'],
				'pri' => $ligne['priority_id'],
				'cc' => $ligne['cc'],
				'name' => $ligne['name']
			);
			if($ticket=Ticket::create($var,$errors,'staff',false,false,false)) {
				$msgId=$ticket->getLastMsgId();
            	$issue=$ticket->replaceTemplateVars($ligne['issue']);
				if($msgId){
					$sql = 'INSERT INTO '.TICKET_RESPONSE_TABLE.' SET created=NOW() '.
                ',ticket_id='.db_input($ticket->getId()).
                ',msg_id='.db_input($msgId).
                ',response='.db_input(Format::striptags($ligne['issue'])).
                ',staff_id='.db_input($ligne['creator']).
                ',staff_name='.db_input(getStaffFullName($ligne['creator']));
					db_query($sql);
				}
				$ticket->markUnAnswered();
                $msg .= '<div>Ticket '.$ticket->getId().'created successfully</div>';
				
				scheduleNext($ligne['ticket_id']);
            	
				#$ticket->reload();
				#$ticket->postNote('Schedule Ticket','Ticket created by automatic scheduler',false);
				//$ticket->postMessage('Ticket created by automatic scheduler',$ligne['source']);
				//$respId=$ticket->postResponse($msgId,$issue,'none',null,false);
             }else {
			 	$temp = "";
				foreach($errors as $value) $temp .= $value.'<br />';
                $msg .= '<div>Error for scheduled Ticket '.$ligne['ticket_id'].': '.$temp.'</div>';
             }
			echo $msg;
		}
}/**/
				

$reminder=db_query('SELECT ticket_id FROM '.TICKET_TABLE.' WHERE isreminded=1 AND reminder<>"0000-00-00 00:00:00"');
while($ligne = mysqli_fetch_array($reminder)){
		if(strtotime($ligne['reminder'])<=time()) {
			$sql='UPDATE '.TICKET_TABLE.' SET updated=NOW(), isreminded = 0 WHERE ticket_id='.db_input($ligne['ticket_id']);
			if(!db_query($sql))	 $errors['err']='Error(s) occured. Unable to post the note.'; 
			else{
				//send reminder
				$headers = "From: noreply@compumatik.com\r\n";
				$headers .= "Reply-To: noreply@compumatik.com\r\n";
				//$headers .= "CC: susan@example.com\r\n";
				$headers .= "MIME-Version: 1.0\r\n";
				$headers .= "Content-Type: text/html; charset=ISO-8859-1\r\n";
				$ticket= new Ticket($ligne['ticket_id']);
				$subject = "Reminder - Ticket #".$ticket->getExtId();
				$staff=$ticket->getStaff();
				$body = '<html><body>
<p>This is a reminder for ticket #'.$ticket->getExtId().' assigned to you.</p>

<p>Subject: <strong>'.$ticket->getSubject().'</strong></p>

<p><a href="'.OST_URL.'/scp/tickets.php?id='.$ligne['ticket_id'].'" target="_blank">'.OST_URL.'/scp/tickets.php?id='.$ligne['ticket_id'].'</a></p>

<p>To view/respond to the ticket, please login to the support ticket system.</p>

<p>Your friendly Customer Support System - Powered by COMPUMATIK.</p>
</body></html>';
				if($staff->getEmail()) {
					if(defined('MAIL_SANDBOX') && MAIL_SANDBOX)  // test server: capture instead of sending
						@file_put_contents(MAIL_SANDBOX_LOG, sprintf("==== %s\nTO: %s\nSUBJECT: %s\n\n%s\n\n", date('c'), $staff->getEmail(), $subject, $body), FILE_APPEND|LOCK_EX);
					else
						mail($staff->getEmail(), $subject, $body, $headers);
				}
				
			}
		}
}


?>
