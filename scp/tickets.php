<?php

// Time Worked buttons: seconds (same as Post Reply). Old forms sent hours (<10) or minutes (<60) - still accepted.
if(!function_exists('ost_timelog_seconds')) { function ost_timelog_seconds($v) { $v=(int)$v; if($v<=0) return 0; if($v<10) return $v*3600; if($v<60) return $v*60; return min($v, 24*3600+1); } }

/*************************************************************************

    tickets.php

    

    Handles all tickets related actions.

 

    Peter Rotich <peter@osticket.com>

    Copyright (c)  2006-2010 osTicket

    http://www.osticket.com



    Released under the GNU General Public License WITHOUT ANY WARRANTY.

    See LICENSE.TXT for details.



    vim: expandtab sw=4 ts=4 sts=4:

    $Id: $

**********************************************************************/

require('staff.inc.php');

require_once(INCLUDE_DIR.'class.ticket.php');

require_once(INCLUDE_DIR.'class.dept.php');

require_once(INCLUDE_DIR.'class.banlist.php');



$page='';

$ticket=null; //clean start.

//LOCKDOWN...See if the id provided is actually valid and if the user has access.

if(!$errors && ($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['ticket_id']) && is_numeric($id)) {

    $deptID=0;

    $ticket= new Ticket($id);

    if(!$ticket or !$ticket->getDeptId())

        $errors['err']='Unknown ticket ID#'.$id; //Sucker...invalid id

    elseif(!$thisuser->isAdmin()  && (!$thisuser->canAccessDept($ticket->getDeptId()) && $thisuser->getId()!=$ticket->getStaffId()))

        $errors['err']='Access denied. Contact admin if you believe this is in error';



    if(!$errors && $ticket->getId()==$id)

        $page='viewticket.inc.php'; //Default - view



    if(!$errors && $_REQUEST['a']=='edit') { //If it's an edit  check permission.

        if($thisuser->canEditTickets() || ($thisuser->isManager() && $ticket->getDeptId()==$thisuser->getDeptId()))

            $page='editticket.inc.php';

        else

            $errors['err']='Access denied. You are not allowed to edit this ticket. Contact admin if you believe this is in error';

    }



}elseif($_REQUEST['a']=='open') {

    //TODO: Check perm here..

    $page='newticket.inc.php';

	

}elseif($_REQUEST['a']=='clients') {

    //TODO: Check perm here..

    $page='clients_4_staff.inc.php';

	

}elseif($_REQUEST['a']=='merge') {

	

    //TODO: Check perm here..

    $page='mergeticket.inc.php';

}elseif($_REQUEST['a']=='quick') {

    //TODO: Check perm here..

    $page='quickticket.inc.php';

	

}

//At this stage we know the access status. we can process the post.

if($_POST && !$errors):



    if($ticket && $ticket->getId()) {

        //More tea please.

        $errors=array();

        $lock=$ticket->getLock(); //Ticket lock if any

        $statusKeys=array('open'=>'Open','Reopen'=>'Open','Close'=>'Closed');

        switch(strtolower($_POST['a'])):

        case 'reminder':

			if($ticket->isClosed())

                 $errors['err']='Reminder can NOT be set on a closed ticket';

             elseif(strtotime($_POST['reminder'])===false)

                 $errors['err']='Reminder duedate';

             elseif(strtotime($_POST['reminder'])<=time())

                 $errors['err']='Reminder must be in the future';

			 else{

				$sql='UPDATE '.TICKET_TABLE.' SET updated=NOW(), isreminded = 1, reminder='.db_input(date('Y-m-d',Misc::dbtime($_POST['reminder'])).' 00:00:00').' WHERE ticket_id='.db_input($ticket->getId());

				if(!db_query($sql))	 $errors['err']='Error(s) occured. Unable to post the note.'; 

				else header("location:tickets.php?id=".$_POST['ticket_id']."&msg=Reminder set");

			}

			break;

        case 'postspecialnote':

			$sql='UPDATE '.TICKET_TABLE.' SET specialnote='.db_input($_POST['specialnote']).' WHERE ticket_id='.db_input($ticket->getId());

			if(!db_query($sql))	 $errors['err']='Error(s) occured. Unable to post the note.'; 

			else{ 


				header("location:tickets.php?id=".$_POST['ticket_id']."&msg=Special Note Posted#specialnote");

            }

			break;

        case '3rdparty':

			if(!trim($_POST['outsource_name'])) $errors['err'].='Missing Outsourced Tech or Company Name!<br/>';

			$outsource = trim($_POST['outsource_name']).'||'.trim($_POST['outsource_invoice']);

        case 'log':

            $fields=array();

			$fields['duedate']  = array('type'=>'date',     'required'=>0, 'error'=>'Invalid date - must be YY-MM-DD');

			#if($_POST['timechoice']==1 && (!$_POST['timeout1'] || (!$_POST['hour'] && !$_POST['min']))) $errors['err'].='Missing Time!<br/>';

			#elseif($_POST['timechoice']==2 && (!$_POST['timeout2'] || !$_POST['timelog'])) $errors['err'].='Missing Time!<br/>';

			if(!trim($_POST['description'])) $errors['err'].='Missing Work Performed!<br/>';

			if(!trim($_POST['assistance'])) $errors['err'].='Missing Assistance Mode!<br/>';

			if(!trim($_POST['reason'])) $errors['err'].='Missing Log Reason!<br/>';

			if(!$_POST['working_status']) $errors['err'].='Missing Working Status!<br/>';

			if(!$_POST['ticket_parts_status'] 

				&& ($_POST['part1_name']=='Name' || !trim($_POST['part1_name'])) 

				&& ($_POST['part2_name']=='Name' || !trim($_POST['part2_name'])) 

				&& ($_POST['part3_name']=='Name' || !trim($_POST['part3_name'])) 

				&& ($_POST['part4_name']=='Name' || !trim($_POST['part4_name'])) 

				&& ($_POST['part5_name']=='Name' || !trim($_POST['part5_name'])) 

				&& ($_POST['part6_name']=='Name' || !trim($_POST['part6_name'])) 

				&& ($_POST['assistance']==11 || $_POST['assistance']==12 || $_POST['assistance']==16) 

				) $errors['err'].='Please confirm there is no parts used or delivered onsite!<br/>';

				

			if($_POST['timechoice']==1) $timelogged = ($_POST['hour']*3600) + ($_POST['min']*60);

			elseif($_POST['timechoice']==2) $timelogged = ost_timelog_seconds($_POST['timelog']);

			if($timelogged>24*3600) $errors['err'].='Work Performed is more than 24h!<br/>';

			

            //Use locks to avoid double replies

            if($lock && $lock->getStaffId()!=$thisuser->getId()) $errors['err']='Action Denied. Ticket is locked by someone else!';

            //Make sure the email is not banned

            if(!$errors && BanList::isbanned($ticket->getEmail())) $errors['err']='Email is in banlist. Must be removed to reply';

			//Due Date

			$duedate = false;

			if(($_POST['duedate']!=$_POST['old_duedate'] || $_POST['time']!=$_POST['old_time']) && $_POST['duedate']){

             if($ticket->isClosed()){

                 //olfak$errors['err'].='Duedate can NOT be set on a closed ticket<br/>';

             }elseif(strtotime($_POST['duedate'].' '.$_POST['time'])===false)

                 $errors['err'].='Invalid duedate<br/>';

             elseif(strtotime($_POST['duedate'].' '.$_POST['time'])<=time())

                 $errors['err'].='Due date must be in the future<br/>';

			 else $duedate = true;

         	}

            //Summary & Solution if($_POST['ticket_status']=='Close' && (!$_POST['ticket_summary'] || !$_POST['ticket_solution'])) $errors['err'].='Missing Problem Summary and Solution!';

            //If no error...do the do.

            if(!$errors){

				if($_POST['timechoice']==1){ 

					$timeout = $_POST['timeout1'];

					$timelogged = ($_POST['hour']*3600) + ($_POST['min']*60);

				}elseif($_POST['timechoice']==2){ 

					$timeout = $_POST['timeout2'];

					$timelogged = ost_timelog_seconds($_POST['timelog']);

				}

				//$min = 15*60;

				if(($_POST['assistance']==12 || $_POST['assistance']==16) && ($_POST['trip']==14 || $_POST['trip']==13)) $timelogged += 1800;

				$min = 0;

				if($timelogged < $min) $timelogged = $min;

				list($dat, $tim) = explode(' ', $timeout);

				list($year1, $month1, $day1) = explode('-', $dat);

				list($hour1, $minute1, $second1) = explode(':', $tim);

				$timestamp1 = mktime ($hour1, $minute1, $second1, $month1, $day1, $year1) - $timelogged;

				$timein = date("Y-m-d H:i:s", $timestamp1);

				$log = 'INSERT INTO '.TIME_LOG_TABLE.'(staff_id, outsource, ticket_id, timein, timeout, reason, assistance, description, trip, timelogged, part1_name, part1_qty, part1_unitprice, part1_price, part1_cost, part1_description, part2_name, part2_qty, part2_unitprice, part2_price, part2_cost, part2_description, part3_name, part3_qty, part3_unitprice, part3_price, part3_cost, part3_description, part4_name, part4_qty, part4_unitprice, part4_price, part4_cost, part4_description, part5_name, part5_qty, part5_unitprice, part5_price, part5_cost, part5_description, part6_name, part6_qty, part6_unitprice, part6_price, part6_cost, part6_description, creation, confidential) VALUES (

				"'.db_input($_POST['staff_id']).'",

				"'.db_real_escape($outsource).'",

				"'.db_input($_POST['ticket_id']).'",

				"'.db_real_escape($timein).'",

				"'.db_real_escape($timeout).'",

				"'.db_input($_POST['reason']).'",

				"'.db_input($_POST['assistance']).'",

				"'.db_real_escape($_POST['description']).'",

				"'.db_input(($_POST['assistance']==12 || $_POST['assistance']==16 ? $_POST['trip'] : 0)).'",

				"'.db_input($timelogged).'",

				"'.db_real_escape($_POST['part1_name']!='Name'?$_POST['part1_name']:'').'",

				"'.db_input($_POST['part1_qty']>0?$_POST['part1_qty']:0).'",

				"'.db_input($_POST['part1_unitprice']>0?$_POST['part1_unitprice']:0).'",

				"'.db_input($_POST['part1_price']>0?$_POST['part1_price']:0).'",

				"'.db_input($_POST['part1_cost']>0?$_POST['part1_cost']:0).'",

				"'.db_real_escape($_POST['part1_description']!='Comments'?$_POST['part1_description']:'').'",

				"'.db_real_escape($_POST['part2_name']!='Name'?$_POST['part2_name']:'').'",

				"'.db_input($_POST['part2_qty']>0?$_POST['part2_qty']:0).'",

				"'.db_input($_POST['part2_unitprice']>0?$_POST['part2_unitprice']:0).'",

				"'.db_input($_POST['part2_price']>0?$_POST['part2_price']:0).'",

				"'.db_input($_POST['part2_cost']>0?$_POST['part2_cost']:0).'",

				"'.db_real_escape($_POST['part2_description']!='Comments'?$_POST['part2_description']:'').'",

				"'.db_real_escape($_POST['part3_name']!='Name'?$_POST['part3_name']:'').'",

				"'.db_input($_POST['part3_qty']>0?$_POST['part3_qty']:0).'",

				"'.db_input($_POST['part3_unitprice']>0?$_POST['part3_unitprice']:0).'",

				"'.db_input($_POST['part3_price']>0?$_POST['part3_price']:0).'",

				"'.db_input($_POST['part3_cost']>0?$_POST['part3_cost']:0).'",

				"'.db_real_escape($_POST['part3_description']!='Comments'?$_POST['part3_description']:'').'",

				

				"'.db_real_escape($_POST['part4_name']!='Name'?$_POST['part4_name']:'').'",

				"'.db_input($_POST['part4_qty']>0?$_POST['part4_qty']:0).'",

				"'.db_input($_POST['part4_unitprice']>0?$_POST['part4_unitprice']:0).'",

				"'.db_input($_POST['part4_price']>0?$_POST['part4_price']:0).'",

				"'.db_input($_POST['part4_cost']>0?$_POST['part4_cost']:0).'",

				"'.db_real_escape($_POST['part4_description']!='Comments'?$_POST['part4_description']:'').'",

				

				

				"'.db_real_escape($_POST['part5_name']!='Name'?$_POST['part5_name']:'').'",

				"'.db_input($_POST['part5_qty']>0?$_POST['part5_qty']:0).'",

				"'.db_input($_POST['part5_unitprice']>0?$_POST['part5_unitprice']:0).'",

				"'.db_input($_POST['part5_price']>0?$_POST['part5_price']:0).'",

				"'.db_input($_POST['part5_cost']>0?$_POST['part5_cost']:0).'",

				"'.db_real_escape($_POST['part5_description']!='Comments'?$_POST['part5_description']:'').'",

				

				

				"'.db_real_escape($_POST['part6_name']!='Name'?$_POST['part6_name']:'').'",

				"'.db_input($_POST['part6_qty']>0?$_POST['part6_qty']:0).'",

				"'.db_input($_POST['part6_unitprice']>0?$_POST['part6_unitprice']:0).'",

				"'.db_input($_POST['part6_price']>0?$_POST['part6_price']:0).'",

				"'.db_input($_POST['part6_cost']>0?$_POST['part6_cost']:0).'",

				"'.db_real_escape($_POST['part6_description']!='Comments'?$_POST['part6_description']:'').'",

				

				"'.db_real_escape($_POST['timeout2']).'",

				"0")'; // confidential: option removed 2026-12-02 (old entries keep their flag)

				if(db_query($log)) {

					$logid = db_insert_id();

					$msg='Time Log Posted Successfully';

					$_SESSION['msg']='Time Log Posted Successfully';

					$wasOpen=$ticket->isOpen();

					//$ticket->setSolution($_POST['ticket_solution']);

    				//$ticket->setSummary($_POST['ticket_summary']);

					//Set status if any.

                	if(isset($_POST['ticket_status']) && $_POST['ticket_status']) {

                   		if($ticket->setStatus($_POST['ticket_status']) && $ticket->reload()) {

                       		$note=sprintf('%s %s the ticket on reply',$thisuser->getName(),$ticket->isOpen()?'reopened':'closed');

                       		$ticket->logActivity('Ticket status changed to '.($ticket->isOpen()?'Open':'Closed'),$note, false);

                   		}

                	}

					$ticket->setWorkingStatus($_POST['working_status']);

					if($_POST['e']=='yes') {

						$cc = array_unique(array_merge(explode(',',$_POST['cc1']), explode(',',$_POST['cc2'])));

						$respId=$ticket->postResponse($_POST['msg_id'], $_POST['description'], $_POST['signature'],false,true,$cc);

						db_query('UPDATE '.TICKET_RESPONSE_TABLE.' SET log_id = '.db_input($logid).' WHERE response_id='.db_input($respId));

                		$ticket->reload();

                		//Mark the ticket answered.

                		$ticket->markAnswered();

					}else{

						$respId=$ticket->postResponse($_POST['msg_id'], $_POST['description'], $_POST['signature'],false,false);

						db_query('UPDATE '.TICKET_RESPONSE_TABLE.' SET log_id = '.db_input($logid).', sent = "0" WHERE response_id='.db_input($respId));

                		$ticket->reload();

					}

					//Due Date

					if($duedate) db_query('UPDATE '.TICKET_TABLE.' SET updated=NOW(), isoverdue=0, duedate='.db_input(date('Y-m-d H:i',strtotime($_POST['duedate'].' '.$_POST['time']))).' WHERE ticket_id='.db_input($_POST['ticket_id']));

					db_query('UPDATE '.TICKET_TABLE.' SET updated=NOW() WHERE ticket_id='.db_input($_POST['ticket_id']));

					header("location:tickets.php?id=".$_POST['ticket_id']."&msg=Time Log Posted#".strtolower($_POST['a']));

				}else $errors['err'].='Unable to post the Time Log.<br/>';



				

				#if(!$errors && ($respId=$ticket->postResponse($_POST['msg_id'],$_POST['response'],$_POST['signature']))){

                #$msg='Time Log Posted Successfully';

                /*//Set status if any.

                

                $ticket->reload();

                //Mark the ticket answered if OPEN.

                if($ticket->isopen()){

                    $ticket->markAnswered();

                }elseif($wasOpen) { //Closed on response???

                    $page=$ticket=null; //Going back to main listing.

                }*/

            }

            break;

        case 'reply':

            $fields=array();

            $fields['msg_id']       	= array('type'=>'int',  'required'=>1, 'error'=>'Missing message ID<br/>');

            $fields['assistance']       = array('type'=>'int',  'required'=>1, 'error'=>'Missing Assistance Mode<br/>');

            $fields['reason']     		= array('type'=>'text', 'required'=>1, 'error'=>'Missing Log Reason<br/>');

            $fields['response']     	= array('type'=>'text', 'required'=>1, 'error'=>'Response message required<br/>');

			$fields['duedate']  		= array('type'=>'date', 'required'=>0, 'error'=>'Invalid date - must be YY-MM-DD');

			

			if(!$_POST['working_status']) $errors['err'].='Missing ticket status!<br/>';

			

			if(!$_POST['ticket_parts_status']

				&& ($_POST['assistance']==11 || $_POST['assistance']==12 || $_POST['assistance']==16) ) $errors['err'].='Please confirm there is no parts used or delivered onsite!<br/>';

			

			//if(!trim($_POST['description'])) $errors['err'].='Missing Work Performed!<br/>';

			

            $params = new Validator($fields);

            if(!$params->validate($_POST)){

                $errors=array_merge($errors,$params->errors());

            }

            //Use locks to avoid double replies

            if($lock && $lock->getStaffId()!=$thisuser->getId())

                $errors['err'].='Action Denied. Ticket is locked by someone else!';



            //Check attachments restrictions.

            if($_FILES['attachment'] && $_FILES['attachment']['size']) {

                if(!$_FILES['attachment']['name'] || !$_FILES['attachment']['tmp_name'])

                    $errors['attachment']='Invalid attachment';

                elseif(!$cfg->canUploadFiles()) //TODO: saved vs emailed attachments...admin config??

                    $errors['attachment']='upload dir invalid. Contact admin.';

                elseif(!$cfg->canUploadFileType($_FILES['attachment']['name']))

                    $errors['attachment']='Invalid file type';

            }



            //Make sure the email is not banned

            if(!$errors && BanList::isbanned($ticket->getEmail()))

                $errors['err'].='Email is in banlist. Must be removed to reply';

				

			//Due Date

			$duedate = false;

			if(($_POST['duedate']!=$_POST['old_duedate'] || $_POST['time']!=$_POST['old_time']) && $_POST['duedate']){

             if($ticket->isClosed()){

                 //olfak$errors['duedate']='Duedate can NOT be set on a closed ticket';

             }elseif(strtotime($_POST['duedate'].' '.$_POST['time'])===false)

                 $errors['duedate']='Invalid duedate'; 

             elseif(strtotime($_POST['duedate'].' '.$_POST['time'])<=time())

                 $errors['duedate']='Due date must be in the future';

			 else $duedate = true;

         	}

				

			$timelogged = $_POST['timelog'];

			if($timelogged>24*3600) $errors['err'].='Work Performed is more than 24h!<br/>';



            //Summary & Solution

            //if($_POST['ticket_status']=='Close' && (!$_POST['ticket_summary'] || !$_POST['ticket_solution'])) $errors['err'].='Missing Problem Summary and Solution!';

				


			

            //If no error...do the do.

			$cc = array_unique(array_merge(

				array_map('trim',array_filter( explode(',', str_replace(';',',',$_POST['cc1'])) )),

				array_map('trim',array_filter( explode(',', str_replace(';',',',$_POST['cc2'])) ))

				//explode(';',$_POST['cc1']), 

				//explode(';',$_POST['cc2'])

			));

			//print_r($cc);exit;

            if(!$errors){

				

			  if($respId=$ticket->postResponse($_POST['msg_id'],$_POST['response'],$_POST['signature'],$_FILES['attachment'],true,$cc)){

				

				$msg='Response Posted Successfully';

				

				//$timeout = $_POST['timeout2'];

				$timeout = date("Y-m-d H:i:s");

				$timelogged = $_POST['timelog'];

				if(($_POST['assistance']==12 || $_POST['assistance']==16)  && ($_POST['trip']==14 || $_POST['trip']==13)) $timelogged += 1800;

				

				list($dat, $tim) = explode(' ', $timeout);

				list($year1, $month1, $day1) = explode('-', $dat);

				list($hour1, $minute1, $second1) = explode(':', $tim);

				$timestamp1 = mktime ($hour1, $minute1, $second1, $month1, $day1, $year1) - $timelogged;

				$timein = date("Y-m-d H:i:s", $timestamp1);

				$log = 'INSERT INTO '.TIME_LOG_TABLE.'(staff_id, ticket_id, timein, timeout, reason, assistance, description, trip, timelogged, part1_name, part1_price, part1_description, part2_name, part2_price, part2_description, part3_name, part3_price, part3_description, part4_name, part4_price, part4_description, part5_name, part5_price, part5_description, part6_name, part6_price, part6_description, creation, confidential) VALUES (

				"'.db_input($_POST['staff_id']).'",

				"'.db_input($_POST['ticket_id']).'",

				"'.db_real_escape($timein).'",

				"'.db_real_escape($timeout).'",

				"'.db_input($_POST['reason']).'",

				"'.db_input($_POST['assistance']).'",

				"'.db_real_escape($_POST['response']).'",

				"'.db_input(($_POST['assistance']==12 || $_POST['assistance']==16 ? $_POST['trip'] : 0)).'",

				"'.db_input($timelogged).'",

				"'.db_real_escape($_POST['part1_name']!='Name'?$_POST['part1_name']:'').'",

				"'.db_input($_POST['part1_price']>0?$_POST['part1_price']:0).'",

				"'.db_real_escape($_POST['part1_description']!='Comments'?$_POST['part1_description']:'').'",

				"'.db_real_escape($_POST['part2_name']!='Name'?$_POST['part2_name']:'').'",

				"'.db_input($_POST['part2_price']>0?$_POST['part2_price']:0).'",

				"'.db_real_escape($_POST['part2_description']!='Comments'?$_POST['part2_description']:'').'",

				"'.db_real_escape($_POST['part3_name']!='Name'?$_POST['part3_name']:'').'",

				"'.db_input($_POST['part3_price']>0?$_POST['part3_price']:0).'",

				"'.db_real_escape($_POST['part3_description']!='Comments'?$_POST['part3_description']:'').'",

				

				"'.db_real_escape($_POST['part4_name']!='Name'?$_POST['part4_name']:'').'",

				"'.db_input($_POST['part4_price']>0?$_POST['part4_price']:0).'",

				"'.db_real_escape($_POST['part4_description']!='Comments'?$_POST['part4_description']:'').'",

				

				"'.db_real_escape($_POST['part5_name']!='Name'?$_POST['part5_name']:'').'",

				"'.db_input($_POST['part5_price']>0?$_POST['part5_price']:0).'",

				"'.db_real_escape($_POST['part5_description']!='Comments'?$_POST['part5_description']:'').'",

				

				"'.db_real_escape($_POST['part6_name']!='Name'?$_POST['part6_name']:'').'",

				"'.db_input($_POST['part6_price']>0?$_POST['part6_price']:0).'",

				"'.db_real_escape($_POST['part6_description']!='Comments'?$_POST['part6_description']:'').'",

				

				"'.db_real_escape($_POST['timeout2']).'",

				"0")'; // confidential: option removed 2026-12-02 (old entries keep their flag)

				db_query($log);

				$logid = db_insert_id();

				db_query('UPDATE '.TICKET_RESPONSE_TABLE.' SET log_id = '.db_input($logid).' WHERE response_id='.db_input($respId));

                

				//$ticket->setSolution($_POST['ticket_solution']);

    			//$ticket->setSummary($_POST['ticket_summary']);

	

					

				//Due Date

				if($duedate) db_query('UPDATE '.TICKET_TABLE.' SET updated=NOW(), isoverdue=0, duedate='.db_input(date('Y-m-d H:i',strtotime($_POST['duedate'].' '.$_POST['time']))).' WHERE ticket_id='.db_input($_POST['ticket_id']));

				

				db_query('UPDATE '.TICKET_TABLE.' SET updated=NOW() WHERE ticket_id='.db_input($_POST['ticket_id']));

				

				//Working Status

				if($_POST['working_status']) db_query('UPDATE '.TICKET_TABLE.' SET working_status='.db_input($_POST['working_status']).', updated=NOW() WHERE ticket_id='.db_input($_POST['ticket_id']));

                 

                //Set status if any.

                $wasOpen=$ticket->isOpen();

                if(isset($_POST['ticket_status']) && $_POST['ticket_status']) {

                   if($ticket->setStatus($_POST['ticket_status']) && $ticket->reload()) {

                       $note=sprintf('%s %s the ticket on reply',$thisuser->getName(),$ticket->isOpen()?'reopened':'closed');

                       $ticket->logActivity('Ticket status changed to '.($ticket->isOpen()?'Open':'Closed'),$note, false);

                   }

                }

                //Finally upload attachment if any

                if($_FILES['attachment'] && $_FILES['attachment']['size']){

                    $ticket->uploadAttachment($_FILES['attachment'],$respId,'R');

                }

                $ticket->reload();

                //Mark the ticket answered if OPEN.

                if($ticket->isopen()){

                    $ticket->markAnswered();

                }elseif($wasOpen) { //Closed on response???

                    $page=$ticket=null; //Going back to main listing.

                }

				


				

				header("location:tickets.php?id=".$_POST['ticket_id']."&msg=Time Log Posted Successfully#reply");

				

			  }else $errors['err'].='Unable to post the response.<br/>';

			  

            }

            break;

        case 'transfer':

            $fields=array();

            $fields['dept_id']      = array('type'=>'int',  'required'=>1, 'error'=>'Select Department');

            $fields['message']      = array('type'=>'text',  'required'=>0, 'error'=>'Note/Message required');

            $params = new Validator($fields);

            if(!$params->validate($_POST)){

                $errors=array_merge($errors,$params->errors());

            }



            if(!$errors && ($_POST['dept_id']==$ticket->getDeptId()))

                $errors['dept_id']='Ticket already in the Dept.';

       

            if(!$errors && !$thisuser->canTransferTickets())

                $errors['err']='Action Denied. You are not allowed to transfer tickets.';

            

            if(!$errors && $ticket->transfer($_POST['dept_id'])){

                 $olddept=$ticket->getDeptName();

                 $ticket->reload(); //dept manager changed!

                //Send out alerts?? - for now yes....part of internal note!

                $title='Dept. Transfer from '.$olddept.' to '.$ticket->getDeptName();

                $ticket->postNote($title,$_POST['message']);

                $msg='Ticket transfered to '.$ticket->getDeptName().' Dept.';

                if(!$thisuser->canAccessDept($_POST['dept_id']) && $ticket->getStaffId()!=$thisuser->getId()) { //Check access.

                    //Staff doesn't have access to the new department.

                    $page='tickets.inc.php';

                    $ticket=null;

                }

				header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."#transfer");

            }elseif(!$errors['err']){

                $errors['err']='Unable to complete the transfer';

            }

            break;

        case 'assign':

            $fields=array();

            $fields['staffId']          = array('type'=>'int',  'required'=>1, 'error'=>'Select assignee');

            $fields['assign_message']   = array('type'=>'text',  'required'=>0, 'error'=>'Message required');

            $params = new Validator($fields);

            if(!$params->validate($_POST)){

                $errors=array_merge($errors,$params->errors());

            }

            if(!$errors && $ticket->isAssigned()){

                if($_POST['staffId']==$ticket->getStaffId())

                    $errors['staffId']='Ticket already assigned to the staff.';

            }

            //if already assigned.

            if(!$errors && $ticket->isAssigned()) { //Re assigning.

                //Already assigned to the user?

                if($_POST['staffId']==$ticket->getStaffId())

                    $errors['staffId']='Ticket already assigned to the staff.';

                //Admin, Dept manager (any) or current assigneee ONLY can reassign

                if(!$thisuser->isadmin()  && !$thisuser->isManager() && $thisuser->getId()!=$ticket->getStaffId())

                    $errors['err']='Ticket already assigned. You do not have permission to re-assign assigned tickets';

            }

            if(!$errors && $ticket->assignStaff($_POST['staffId'],$_POST['assign_message'])){

                $staff=$ticket->getStaff();

                $msg='Ticket Assigned to '.($staff?$staff->getName():'staff');

                //Remove all the logs and go back to index page.

                TicketLock::removeStaffLocks($thisuser->getId(),$ticket->getId());

                $page='tickets.inc.php';

                $ticket=null;

				header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."#assign");

            }elseif(!$errors['err']) {

                $errors['err']='Unable to assign the ticket';

            }

            break; 

        case 'postnote':

            $fields=array();

            $fields['title']    = array('type'=>'string',   'required'=>1, 'error'=>'Title required');

            $fields['note']     = array('type'=>'string',   'required'=>1, 'error'=>'Note message required');

            $params = new Validator($fields);

            if(!$params->validate($_POST))

                $errors=array_merge($errors,$params->errors());



            if(!$errors && $ticket->postNote($_POST['title'],$_POST['note'])){

                $msg='Internal note posted';
                if(defined('UI_MODERN') && UI_MODERN) { // @mentions (Modern look)
                    require_once(INCLUDE_DIR.'class.cmfeatures.php');
                    if(($__m = CM::handleMentions($ticket, $thisuser, $_POST['title'], $_POST['note'])))
                        $msg.=' - notified: '.implode(', ', array_map(function($x){ return $x['firstname']; }, $__m));
                }

                if(isset($_POST['ticket_status']) && $_POST['ticket_status']){

                    if($ticket->setStatus($_POST['ticket_status']) && $ticket->reload()){

                        $msg.=' and status set to '.($ticket->isClosed()?'closed':'open');

                        if($ticket->isClosed())

                            $page=$ticket=null; //Going back to main listing.

                    }

                }

				header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."#notes");

            }elseif(!$errors['err']) {

                $errors['err']='Error(s) occured. Unable to post the note.';

            }

            break;

        case 'update':

            $page='editticket.inc.php';

            if(!$ticket || !$thisuser->canEditTickets())

                $errors['err']='Perm. Denied. You are not allowed to edit tickets';

            elseif($ticket->update($_POST,$errors)){

                $msg='Ticket updated';

                $page='viewticket.inc.php';

				header("location:tickets.php?id=".$_POST['id']."&msg=".$msg."");

            }elseif(!$errors['err']) {

                $errors['err']='Error(s) occured! Try again.';

            }

            break;

        case 'process':

            $isdeptmanager=($ticket->getDeptId()==$thisuser->getDeptId())?true:false;

            switch(strtolower($_POST['do'])):

                case 'change_priority':

                    if(!$thisuser->canManageTickets() && !$thisuser->isManager()){

                        $errors['err']='Perm. Denied. You are not allowed to change ticket\'s priority';

                    }elseif(!$_POST['ticket_priority'] or !is_numeric($_POST['ticket_priority'])){

                        $errors['err']='You must select priority';

                    }

                    if(!$errors){

                        if($ticket->setPriority($_POST['ticket_priority'])){

                            $msg='Priority Changed';

                            $ticket->reload();

                            $note='Ticket priority set to "'.$ticket->getPriority().'" by '.$thisuser->getName();

                            //olfak$ticket->logActivity('Priority Changed',$note);

							header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                        }else{

                            $errors['err']='Problems changing priority. Try again';

                        }

                    }

                    break;

                case 'close':

                    if(!$thisuser->isadmin() && !$thisuser->canCloseTickets()){

                        $errors['err']='Perm. Denied. You are not allowed to close tickets.';

                    }

					//elseif(!$_POST['ticket_summary'] || !$_POST['ticket_solution']){ $errors['err']='Missing Problem Summary and Solution!'; }

					else{

                        if($ticket->close()){

							

							//$ticket->setSolution($_POST['ticket_solution']);

    						//$ticket->setSummary($_POST['ticket_summary']);

	

                            $msg="Ticket status set to CLOSED";

                            $note='Ticket closed without response by '.$thisuser->getName();

                            $ticket->logActivity('Ticket Closed',$note);

                            $page=$ticket=null; //Going back to main listing.

							header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                        }else{

                            $errors['err']='Problems closing the ticket. Make sure that the ticket is assigned and try again.';

                        }

                    }

                    break;

                case 'reopen':

                    //if they can close...then assume they can reopen.

                    if(!$thisuser->isadmin() && !$thisuser->canCloseTickets()){

                        $errors['err']='Perm. Denied. You are not allowed to reopen tickets.';

                    }else{

                        if($ticket->reopen()){

                            $msg="Ticket status set to OPEN";

                            $note='Ticket reopened (without comments)';

                            if($_POST['ticket_priority']) {

                                $ticket->setPriority($_POST['ticket_priority']);

                                $ticket->reload();

                                $note.=' and status set to '.$ticket->getPriority();

                            }

                            $note.=' by '.$thisuser->getName();

                            $ticket->logActivity('Ticket Reopened',$note);

							header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                        }else{

                            $errors['err']='Problems reopening the ticket. Try again';

                        }

                    }

                    break;

                case 'release':

                    if(!($staff=$ticket->getStaff()))

                        $errors['err']='Ticket is not assigned!';

                    elseif($ticket->release()) {

                        $msg='Ticket released (unassigned) from '.$staff->getName().' by '.$thisuser->getName();;

                        $ticket->logActivity('Ticket unassigned',$msg);

						header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                    }else

                        $errors['err']='Problems releasing the ticket. Try again';

                    break;

                case 'overdue':

                    //Mark the ticket as overdue

                    if(!$thisuser->isadmin() && !$thisuser->isManager()){

                        $errors['err']='Perm. Denied. You are not allowed to flag tickets overdue';

                    }else{

                        if($ticket->markOverdue()){

                            $msg='Ticket flagged as overdue';

                            $note=$msg;

                            if($_POST['ticket_priority']) {

                                $ticket->setPriority($_POST['ticket_priority']);

                                $ticket->reload();

                                $note.=' and status set to '.$ticket->getPriority();

                            }

                            $note.=' by '.$thisuser->getName();

                            //olfak$ticket->logActivity('Ticket Marked Overdue',$note);

							header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                        }else{

                            $errors['err']='Problems marking the the ticket overdue. Try again';

                        }

                    }

                    break;

                case 'banemail':

                    if(!$thisuser->isadmin() && !$thisuser->canManageBanList()){

                        $errors['err']='Perm. Denied. You are not allowed to ban emails';

                    }elseif(Banlist::add($ticket->getEmail(),$thisuser->getName())){

                        $msg='Email ('.$ticket->getEmail().') added to banlist';

                        if($ticket->isOpen() && $ticket->close()) {

                            $msg.=' & ticket status set to closed';

                            $ticket->logActivity('Ticket Closed',$msg);

                            $page=$ticket=null; //Going back to main listing.

                        }

						header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                    }else{

                        $errors['err']='Unable to add the email to banlist';

                    }

                    break;

                case 'unbanemail':

                    if(!$thisuser->isadmin() && !$thisuser->canManageBanList()){

                        $errors['err']='Perm. Denied. You are not allowed to remove emails from banlist.';

                    }elseif(Banlist::remove($ticket->getEmail())){

                        $msg='Email removed from banlist';

						header("location:tickets.php?id=".$_POST['ticket_id']."&msg=".$msg."");

                    }else{

                        $errors['err']='Unable to remove the email from banlist. Try again.';

                    }

                    break;

                case 'delete': // Dude what are you trying to hide? bad customer support??

                    if(!$thisuser->isadmin() && !$thisuser->canDeleteTickets()){

                        $errors['err']='Perm. Denied. You are not allowed to DELETE tickets!!';

                    }else{

                        if($ticket->delete()){

                            $page='tickets.inc.php'; //ticket is gone...go back to the listing.

                            $msg='Ticket Deleted Forever';

                            $ticket=null; //clear the object.

							header("location:tickets.php?msg=".$msg."");

                        }else{

                            #$errors['err']='Problems deleting the ticket. Try again';

                            #olfak

							$errors['err']='Problems deleting the ticket. Please make sure that the ticket is not related to any log and Try again';

                        }

                    }

                    break;

        		case 'merge':

                    if(!$thisuser->isadmin() && !$thisuser->canDeleteTickets()){

                        $errors['err']='Perm. Denied. You are not allowed to DELETE tickets!!';

                    }elseif(!$ticket->getId() || !$_POST['merged']){

                        $errors['err']='Perm. Denied. You are not allowed to DELETE tickets!!';

                    }else{

						//$sql='UPDATE '.TIME_WORKING_TABLE.' SET ticket_id='.db_input($ticket->getId()).' WHERE ticket_id='.db_input($_POST['merged']);

						$sql1='UPDATE '.TIME_LOG_TABLE.' SET ticket_id='.db_input($ticket->getId()).', ticket_id_old='.db_input($_POST['merged']).' WHERE ticket_id='.db_input($_POST['merged']);

						$sql2='UPDATE '.TICKET_ATTACHMENT_TABLE.' SET ticket_id='.db_input($ticket->getId()).', ticket_id_old='.db_input($_POST['merged']).' WHERE ticket_id='.db_input($_POST['merged']);

						$sql3='UPDATE '.TICKET_RESPONSE_TABLE.' SET ticket_id='.db_input($ticket->getId()).', ticket_id_old='.db_input($_POST['merged']).' WHERE ticket_id='.db_input($_POST['merged']);

						$sql4='UPDATE '.TICKET_MESSAGE_TABLE.' SET ticket_id='.db_input($ticket->getId()).', ticket_id_old='.db_input($_POST['merged']).' WHERE ticket_id='.db_input($_POST['merged']);

						

						if(!db_query($sql1) || !db_query($sql2) || !db_query($sql3) || !db_query($sql4)) $errors['err']='Error(s) occured. Unable to merge tickets.'; 

						else{

							db_query('INSERT INTO '.TICKET_NOTE_TABLE.' (ticket_id, staff_id, source, title, note, created) VALUES ('.db_input($_POST['merged']).', '.db_input($thisuser->getId()).', '.db_input($thisuser->getName()).', '.db_input('Ticket merged with Ticket #'.$ticket->getExtId()).', '.db_input('Ticket merged with ticket #'.$ticket->getExtId().' by '.$thisuser->getName()).', '.db_input(date("Y-m-d H:i:s")).') ');

							db_query('UPDATE '.TICKET_TABLE.' SET status="closed", closed='.db_input(date("Y-m-d H:i:s")).' WHERE ticket_id='.db_input($_POST['merged']));

						}

                    }

					if(!$errors) header("location:tickets.php?id=".$ticket->getId()."&msg=Tickets Successfully Merged");

            		break;

        		        case 'working':

					if($_POST['working_status']){

						$pieces = explode('_', $_POST['working_status']);

						if($pieces[1]>0 && $pieces[0]=='status'){

							$ticket->setWorkingStatus($pieces[1]);

                            error_log("Status Updated: ".$pieces[1]);

							header("location:tickets.php?id=".$ticket->getId()."&msg=Status Updated");

						} else $errors['err']='You must select action to perform';

					} else $errors['err']='You must select action to perform';

					if(!$errors) header("location:tickets.php?id=".$ticket->getId()."&msg=Status Updated");

            		break;

        case 'update_status':

					if($_POST['ticket_status']){

						$new_status_id = intval($_POST['ticket_status']);

						if($new_status_id > 0){

							$ticket->setWorkingStatus($new_status_id);

							$ticket->reload(); // Recharger l'objet ticket

							error_log("Status Updated to: ".$new_status_id." for ticket: ".$ticket->getId());

							header("location:tickets.php?id=".$ticket->getId()."&msg=Status Updated");

						} else {

							$errors['err']='Invalid status selected';

						}

					} else {

						$errors['err']='You must select a status';

					}

					if(!$errors) header("location:tickets.php?id=".$ticket->getId()."&msg=Status Updated");

            		break;

				default:

            endswitch;


            break;

        endswitch;

        if($ticket && is_object($ticket))

            $ticket->reload();//Reload ticket info following post processing

    }elseif($_POST['a']) {

        switch($_POST['a']) {

            case 'mass_process':

                if(!$thisuser->canManageTickets())

                    $errors['err']='You do not have permission to mass manage tickets. Contact admin for such access';    

                elseif(!$_POST['tids'] || !is_array($_POST['tids']))

                    $errors['err']='No tickets selected. You must select at least one ticket.';

                elseif(($_POST['reopen'] || $_POST['close']) && !$thisuser->canCloseTickets())

                    $errors['err']='You do not have permission to close/reopen tickets';

                elseif($_POST['delete'] && !$thisuser->canDeleteTickets())

                    $errors['err']='You do not have permission to delete tickets';

                elseif(!$_POST['tids'] || !is_array($_POST['tids']))

                    $errors['err']='You must select at least one ticket';

        

                if(!$errors) {

                    $count=count($_POST['tids']);

                    if(isset($_POST['reopen'])){

                        $i=0;

                        $note='Ticket reopened by '.$thisuser->getName();

                        foreach($_POST['tids'] as $k=>$v) {

                            $t = new Ticket($v);

                            if($t && @$t->reopen()) {

                                $i++;

                                $t->logActivity('Ticket Reopened',$note,false,'System');

                            }

                        }

                        $msg="$i of $count selected tickets reopened";

						header("location:tickets.php?msg=".$msg."");

                    }elseif(isset($_POST['close'])){

                        $i=0;

                        $note='Ticket closed without response by '.$thisuser->getName();

                        foreach($_POST['tids'] as $k=>$v) {

                            $t = new Ticket($v);

                            if($t && @$t->close()){ 

                                $i++;

                                $t->logActivity('Ticket Closed',$note,false,'System');

                            }

                        }

                        $msg="$i of $count selected tickets closed";

						header("location:tickets.php?msg=".$msg."");

                    }elseif(isset($_POST['overdue'])){

                        $i=0;

                        $note='Ticket flagged as overdue by '.$thisuser->getName();

                        foreach($_POST['tids'] as $k=>$v) {

                            $t = new Ticket($v);

                            if($t && !$t->isoverdue())

                                if($t->markOverdue()) { 

                                    $i++;

                                    //olfak$t->logActivity('Ticket Marked Overdue',$note,false,'System');

                                }

                        }

                        $msg="$i of $count selected tickets marked overdue";

						header("location:tickets.php?msg=".$msg."");

                    }elseif(isset($_POST['delete'])){

                        $i=0;

                        foreach($_POST['tids'] as $k=>$v) {

                            $t = new Ticket($v);

                            if($t && @$t->delete()) $i++;

                        }

                        $msg="$i of $count selected tickets deleted";

						header("location:tickets.php?msg=".$msg."");

                    }

                }

                break;

            case 'open':

                $ticket=null;

                //TODO: check if the user is allowed to create a ticket.

                if(($ticket=Ticket::create_by_staff($_POST,$errors))) {

                    $ticket->reload();

                    $msg='Ticket created';

                    if($thisuser->canAccessDept($ticket->getDeptId()) || $ticket->getStaffId()==$thisuser->getId()) {

                        //View the sucker

                        $page='viewticket.inc.php';

                    }else {

                        //Staff doesn't have access to the newly created ticket's department.

                        $page='tickets.inc.php';

                        $ticket=null;

                    }

					header("location:tickets.php?id=".$ticket->getId()."&msg=".$msg."");

                }elseif(!$errors['err']) {

                    $errors['err']='Unable to create the ticket. Correct the error(s) and try again';

                }

                break;

            case 'quick':

                $ticket=null;

				if(!trim($_POST['description'])) $errors['err'].='Missing Work Performed!<br/>';

				if(!trim($_POST['assistance'])) $errors['err'].='Missing Assistance Mode!<br/>';

				if(!trim($_POST['reason'])) $errors['err'].='Missing Log Reason!<br/>';

				if(!$_POST['staffId']) $errors['err'].='Missing Staff ID!<br/>';

				

				$timelogged = $_POST['timelog'];

				if($timelogged>24*3600) $errors['err'].='Work Performed is more than 24h!<br/>';



				$_POST['subject'] .= $_POST['description'];

                if(($ticket=Ticket::create_by_staff($_POST,$errors))) {

                    $ticket->reload();

					if($ticket->getId()) {

						$duedate = false;

						$timeout = $_POST['timeout2'];

						$timelogged = $_POST['timelog'];

						if(($_POST['assistance']==12 || $_POST['assistance']==16) && ($_POST['trip']==14 || $_POST['trip']==13)) $timelogged += 1800;

						$min = 0;

						if($timelogged < $min) $timelogged = $min;

						list($dat, $tim) = explode(' ', $timeout);

						list($year1, $month1, $day1) = explode('-', $dat);

						list($hour1, $minute1, $second1) = explode(':', $tim);

						$timestamp1 = mktime ($hour1, $minute1, $second1, $month1, $day1, $year1) - $timelogged;

						$timein = date("Y-m-d H:i:s", $timestamp1);

						$log = 'INSERT INTO '.TIME_LOG_TABLE.'(staff_id, ticket_id, timein, timeout, reason, assistance, description, trip, timelogged, creation) VALUES (

							"'.db_input($_POST['staffId']).'",

							"'.db_input($ticket->getId()).'",

							"'.db_real_escape($timein).'",

							"'.db_real_escape($timeout).'",

							"'.db_input($_POST['reason']).'",

							"'.db_input($_POST['assistance']).'",

							"'.db_real_escape($_POST['description']).'",

							"'.db_input(($_POST['assistance']==12 || $_POST['assistance']==16 ? $_POST['trip'] : 0)).'",

							"'.db_input($timelogged).'",

							"'.db_real_escape($_POST['timeout2']).'")';

						if(db_query($log)) {

							$logid = db_insert_id();

							$msg='Time Log Posted Successfully';

							$_SESSION['msg']='Time Log Posted Successfully';

							$wasOpen=$ticket->isOpen();

                			if(isset($_POST['ticket_status']) && $_POST['ticket_status']) {

                   				if($ticket->setStatus($_POST['ticket_status']) && $ticket->reload()) {

                       				$note=sprintf('%s %s the ticket on reply',$thisuser->getName(),$ticket->isOpen()?'reopened':'closed');

                       				$ticket->logActivity('Ticket status changed to '.($ticket->isOpen()?'Open':'Closed'),$note, false);

                   				}

                			}

							$ticket->setWorkingStatus($_POST['working_status']);

							$msg_id = $ticket->getLastMsgId2();

							$respId=$ticket->postResponse($msg_id, $_POST['description'], $_POST['signature'],false,false);

							db_query('UPDATE '.TICKET_RESPONSE_TABLE.' SET log_id = '.db_input($logid).', sent = "0" WHERE response_id='.db_input($respId));

                			$ticket->reload();

							header("location:tickets.php?id=".$ticket->getId()."&msg=Time Log Posted#".strtolower($_POST['a']));

                		}

					}else $errors['err'].='Unable to post the Time Log.<br/>';

                    

					$msg='Ticket created';

                    if($thisuser->canAccessDept($ticket->getDeptId()) || $ticket->getStaffId()==$thisuser->getId()) {

                        //View the sucker

                        $page='viewticket.inc.php';

                    }else {

                        //Staff doesn't have access to the newly created ticket's department.

                        $page='tickets.inc.php';

                        $ticket=null;

                    }

					header("location:tickets.php?id=".$ticket->getId()."&msg=".$msg."");

                }elseif(!$errors['err']) {

                    $errors['err']='Unable to create the ticket. Correct the error(s) and try again';

                }

                break;

        }

    }

    $crap='';

endif;

//Navigation 

$submenu=array();

/*quick stats...*/

$sql='SELECT count(open.ticket_id) as open, count(answered.ticket_id) as answered,count(overdue.ticket_id) as overdue, count(assigned.ticket_id) as assigned, count(unassigned.ticket_id) as unassigned '.

     ' FROM '.TICKET_TABLE.' ticket '.

     'LEFT JOIN '.TICKET_TABLE.' open ON open.ticket_id=ticket.ticket_id AND open.status=\'open\' AND open.isanswered=0 '.

     'LEFT JOIN '.TICKET_TABLE.' answered ON answered.ticket_id=ticket.ticket_id AND answered.status=\'open\' AND answered.isanswered=1 '.

     'LEFT JOIN '.TICKET_TABLE.' overdue ON overdue.ticket_id=ticket.ticket_id AND overdue.status=\'open\' AND overdue.isoverdue=1 '.

     'LEFT JOIN '.TICKET_TABLE.' unassigned ON unassigned.ticket_id=ticket.ticket_id AND unassigned.status=\'open\' AND unassigned.staff_id=0 '.

     'LEFT JOIN '.TICKET_TABLE.' assigned ON assigned.ticket_id=ticket.ticket_id AND assigned.status=\'open\' AND assigned.staff_id='.db_input($thisuser->getId());

if(!$thisuser->isAdmin()){

    $sql.=' WHERE ticket.dept_id IN('.implode(',',$thisuser->getDepts()).') OR ticket.staff_id='.db_input($thisuser->getId());

}

//$stats=db_fetch_array(db_query($sql));

//print_r($stats);





//olfak

if(!$thisuser->isAdmin()) $sql =' AND (dept_id IN('.implode(',',$thisuser->getDepts()).') OR staff_id='.db_input($thisuser->getId()).')';

else $sql = '';

$open = db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status=\'open\' AND isanswered=0'.$sql); 

$answered = db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status=\'open\' AND isanswered=1'.$sql); 

$overdue = db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status=\'open\' AND isoverdue=1'.$sql);

$unassigned = db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status=\'open\' AND staff_id=0'.$sql);

$assigned = db_query('SELECT count(ticket_id) FROM '.TICKET_TABLE.' WHERE status=\'open\' AND staff_id='.db_input($thisuser->getId()).' '.$sql); 

list($stats['open'])=db_fetch_row($open);

list($stats['answered'])=db_fetch_row($answered); 

list($stats['overdue'])=db_fetch_row($overdue); 

list($stats['unassigned'])=db_fetch_row($unassigned);

list($stats['assigned'])=db_fetch_row($assigned);





$nav->setTabActive('tickets');



if($cfg->showAnsweredTickets()) {

    if($thisuser->isHimself()) $nav->addSubMenu(array('desc'=>'Open ('.($stats['assigned']).')','title'=>'Open Tickets', 'href'=>'tickets.php', 'iconclass'=>'Ticket'));

	else $nav->addSubMenu(array('desc'=>'Open ('.($stats['open']+$stats['answered']).')','title'=>'Open Tickets', 'href'=>'tickets.php', 'iconclass'=>'Ticket'));

}else{

    if($stats['open'])  {

		if($thisuser->isHimself()) $nav->addSubMenu(array('desc'=>'Open ('.$stats['assigned'].')','title'=>'Open Tickets', 'href'=>'tickets.php', 'iconclass'=>'Ticket'));

		else $nav->addSubMenu(array('desc'=>'Open ('.$stats['open'].')','title'=>'Open Tickets', 'href'=>'tickets.php', 'iconclass'=>'Ticket'));

    }

	

    if($stats['answered']) {

        if($thisuser->isHimself()) $nav->addSubMenu(array('desc'=>'Answered ('.$stats['assigned'].')','title'=>'Answered Tickets', 'href'=>'tickets.php?status=answered', 'iconclass'=>'answeredTickets')); 

		else $nav->addSubMenu(array('desc'=>'Answered ('.$stats['answered'].')','title'=>'Answered Tickets', 'href'=>'tickets.php?status=answered', 'iconclass'=>'answeredTickets')); 

    }

}



if($stats['assigned']) {

    if(!$sysnotice && $stats['assigned']>10)

        $sysnotice=$stats['assigned'].' assigned to you!';



    $nav->addSubMenu(array('desc'=>'My Tickets ('.$stats['assigned'].')','title'=>'Assigned Tickets',

                    'href'=>'tickets.php?status=assigned','iconclass'=>'assignedTickets'));

}

$nav->addSubMenu(array('desc'=>'Feedback Received','href'=>'tickets.php?a=feedback','iconclass'=>'overdueTickets'));

if($stats['unassigned'] && !$thisuser->isHimself()) {

    $nav->addSubMenu(array('desc'=>'Unassigned Tickets ('.$stats['unassigned'].')','title'=>'Unassigned Tickets',

                    'href'=>'tickets.php?status=unassigned','iconclass'=>'banList'));

}



if($stats['overdue'] && !$thisuser->isHimself()) {

    $nav->addSubMenu(array('desc'=>'Overdue ('.$stats['overdue'].')','title'=>'Stale Tickets',

                    'href'=>'tickets.php?status=overdue','iconclass'=>'overdueTickets'));



    // if(!$sysnotice && $stats['overdue']>10)

    //    $sysnotice=$stats['overdue'] .' overdue tickets!';

}



$nav->addSubMenu(array('desc'=>'Closed Tickets','title'=>'Closed Tickets', 'href'=>'tickets.php?status=closed', 'iconclass'=>'closedTickets'));

/* Modern look only: snoozed tickets, onsite board, manager dashboard */
if(defined('UI_MODERN') && UI_MODERN) {
    require_once(INCLUDE_DIR.'class.cmfeatures.php');
    $__snz = db_count('SELECT COUNT(*) FROM ost_cm_snooze sz JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id WHERE ticket.status="open"'.CM::sqlOnlySnoozed()
        .($thisuser->isHimself() ? ' AND ticket.staff_id='.(int)$thisuser->getId() : ''));
    $nav->addSubMenu(array('desc'=>'Snoozed ('.(int)$__snz.')','title'=>'Snoozed tickets (hidden from the lists until their time)', 'href'=>'tickets.php?status=snoozed', 'iconclass'=>'Ticket'));
    $nav->addSubMenu(array('desc'=>'Onsite board','title'=>'Onsite visits schedule', 'href'=>'onsite.php', 'iconclass'=>'Ticket'));
    if($thisuser->isAdmin() || $thisuser->isManager())
        $nav->addSubMenu(array('desc'=>'Manager dashboard','title'=>'Manager dashboard', 'href'=>'manager.php', 'iconclass'=>'Ticket'));
}





if($thisuser->canCreateTickets()) {

    $nav->addSubMenu(array('desc'=>'Quick Track','href'=>'tickets.php?a=quick','iconclass'=>'newTicket')); 

    $nav->addSubMenu(array('desc'=>'New Ticket','href'=>'tickets.php?a=open','iconclass'=>'newTicket'));   

    /*$nav->addSubMenu(array('desc'=>'Merge Tickets','href'=>'tickets.php?a=merge','iconclass'=>'userPref'));*/

	

	$nav->addSubMenu(array('desc'=>'Clients','href'=>'tickets.php?a=clients','iconclass'=>'departments'));

}



	

//Render the page...

$inc=$page?$page:'tickets.inc.php';

/* Modern look: remember the list the tech is working in (Open, My Tickets, a search, page/sort...)
   so the ticket view keeps that chip highlighted and "back to the list" returns to it. */
if (defined('UI_MODERN') && UI_MODERN && !$_POST) {
    $__q = $_GET; $__msg = $__q['msg'] ?? null; unset($__q['msg']);
    if ($inc == 'tickets.inc.php') {
        $__last = $_SESSION['cm_last_list'] ?? '';
        // a redirect to the plain list after an action (delete, bulk, snooze...) goes back to where the tech was
        if ($__msg !== null && !$__q && $__last && $__last != 'tickets.php') {
            header('Location: '.$__last.(strpos($__last, '?') === false ? '?' : '&').'msg='.urlencode($__msg));
            exit;
        }
        $_SESSION['cm_last_list'] = 'tickets.php'.($__q ? '?'.http_build_query($__q) : '');
    }
    define('CM_LAST_LIST', $_SESSION['cm_last_list'] ?? 'tickets.php');
    unset($__q, $__msg, $__last);
}



//If we're on tickets page...set refresh rate if the user has it configured. No refresh on search and POST to avoid repost.

if(!$_POST && $_REQUEST['a']!='search' && !strcmp($inc,'tickets.inc.php') && ($min=$thisuser->getRefreshRate())){ 

    define('AUTO_REFRESH',1);

}



require_once(STAFFINC_DIR.'header.inc.php');

require_once(STAFFINC_DIR.$inc); 

//echo STAFFINC_DIR.$inc;

require_once(STAFFINC_DIR.'footer.inc.php');


?>

