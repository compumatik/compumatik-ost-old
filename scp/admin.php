<?php 
/*********************************************************************
    admin.php

    Handles all admin related pages....everything admin!

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
require('staff.inc.php');
//Make sure the user is admin type LOCKDOWN BABY!
if(!$thisuser or !$thisuser->isadmin()){
    header('Location: index.php');
    require('index.php'); // just in case!
    exit;
}


//Some security related warnings - bitch until fixed!!! :)
if(defined('THIS_VERSION') && strcasecmp($cfg->getVersion(),THIS_VERSION)) {
    $sysnotice=sprintf('The script is version %s while the database is version %s.',THIS_VERSION,$cfg->getVersion());
    if(file_exists('../setup/'))
        $sysnotice.=' Possibly caused by incomplete <a href="../setup/upgrade.php">upgrade</a>.';
    $errors['err']=$sysnotice; 
}elseif(!$cfg->isHelpDeskOffline()) {

    if(file_exists('../setup/')){
        $sysnotice='Please take a minute to delete <strong>setup/install</strong> directory for security reasons.';
    }else{

        if(CONFIG_FILE && file_exists(CONFIG_FILE) && is_writable(CONFIG_FILE)) {
            //Confirm for real that the file is writable by group or world.
            clearstatcache(); //clear the cache!
            $perms = @fileperms(CONFIG_FILE);
            if(($perms & 0x0002) || ($perms & 0x0010)) { 
                $sysnotice=sprintf('Please change permission of config file (%s) to remove write access. e.g <i>chmod 644 %s</i>',
                                basename(CONFIG_FILE),basename(CONFIG_FILE));
            }
        }

    }
    if(!$sysnotice && ini_get('register_globals'))
        $sysnotice='Please consider turning off register globals if possible';
}

//Access checked out OK...lets do the do 
define('OSTADMININC',TRUE); //checked by admin include files
define('ADMINPAGE',TRUE);   //Used by the header to swap menus.

//Files we might need.
//TODO: Do on-demand require...save some mem.
if(!class_exists('Ticket')) require_once(INCLUDE_DIR.'class.ticket.php');
if(!class_exists('Dept')) if(!class_exists('Dept')) require_once(INCLUDE_DIR.'class.dept.php');
if(!class_exists('Email')) require_once(INCLUDE_DIR.'class.email.php');
if(!class_exists('Mailfetch')) require_once(INCLUDE_DIR.'class.mailfetch.php');

//Affichage des prints/echo éventuels (ex: debug SQL depuis calendar.php)
if (ob_get_length()) {
    $debug = ob_get_clean();
    if (trim($debug)) {
        echo '<div style="background:#222;color:#0f0;padding:10px;font-size:14px;"><b>DEBUG SQL AJAX :</b><br><pre style="color:#0f0;">'.htmlspecialchars($debug).'</pre></div>';
    }
    ob_start();
}

//Handle a POST.
if($_POST && $_REQUEST['t'] && !$errors):
    //print_r($_POST);
    //WELCOME TO THE HOUSE OF PAIN.
    $errors=array(); //do it anyways.

    switch(strtolower($_REQUEST['t'])):
		case 'statuses':
			foreach($_POST as $cle=>$value){
				$pieces = explode('_', $cle);
				if($pieces[1]>0 && $pieces[0]=='delete' && $value==1) db_query('DELETE FROM ' . STATUS_TABLE . ' WHERE id = ' . db_input($pieces[1]));
			}
			foreach($_POST as $cle=>$value){
				$pieces = explode('_', $cle);
				if($pieces[1]>0 && $pieces[0]=='status' && strlen(trim($value)) ) db_query('UPDATE ' . STATUS_TABLE . ' SET description = '.db_input(trim($value)).', color = '.db_input(trim($_POST['color_'.$pieces[1]])).'  WHERE id = ' . db_input($pieces[1]));
				elseif($pieces[1]=='new' && $pieces[0]=='status' && strlen(trim($value)) ) db_query('INSERT IGNORE INTO ' . STATUS_TABLE . ' (description, color) VALUES ('.db_input(trim($value)).', '.db_input(trim($_POST['color_'.$pieces[1]])).')');
			}
			header("location:admin.php?t=statuses");
            break;
        case 'pref':
            //Do the dirty work behind the scenes.
            if($cfg->updatePref($_POST,$errors)){
                $msg='Preferences Updated Successfully';
                $cfg->reload();
            }else{
                $errors['err']=$errors['err']?$errors['err']:'Internal Error';
            }
            break;
        case 'attach':
            if($_POST['allow_attachments'] or $_POST['upload_dir']) {

                if($_POST['upload_dir']) //get the real path.
                    $_POST['upload_dir'] = realpath($_POST['upload_dir']);

                if(!$_POST['upload_dir'] or !is_writable($_POST['upload_dir'])) {
                    $errors['upload_dir']='Directory must be valid and writeable';
                    if($_POST['allow_attachments'])
                        $errors['allow_attachments']='Invalid upload dir';
                }elseif(!ini_get('file_uploads')) {
                    $errors['allow_attachments']='The \'file_uploads\' directive is disabled in php.ini';
                }
                
                if(!is_numeric($_POST['max_file_size']))
                    $errors['max_file_size']='Maximum file size required';

                if(!$_POST['allowed_filetypes'])
                    $errors['allowed_filetypes']='Allowed file extentions required';
            }
            if(!$errors) {
               $sql= 'UPDATE '.CONFIG_TABLE.' SET allow_attachments='.db_input(isset($_POST['allow_attachments'])?1:0).
                    ',upload_dir='.db_input($_POST['upload_dir']). 
                    ',max_file_size='.db_input($_POST['max_file_size']).
                    ',allowed_filetypes='.db_input(strtolower(preg_replace("/\n\r|\r\n|\n|\r/", '',trim($_POST['allowed_filetypes'])))).
                    ',email_attachments='.db_input(isset($_POST['email_attachments'])?1:0).
                    ',allow_email_attachments='.db_input(isset($_POST['allow_email_attachments'])?1:0).
                    ',allow_online_attachments='.db_input(isset($_POST['allow_online_attachments'])?1:0).
                    ',allow_online_attachments_onlogin='.db_input(isset($_POST['allow_online_attachments_onlogin'])?1:0).
                    ' WHERE id='.$cfg->getId();
               //echo $sql;
               if(db_query($sql)) {
                   $cfg->reload();
                   $msg='Attachments settings updated';
               }else{
                    $errors['err']='Update error!';
               }
            }else {
                $errors['err']='Error occured. See error messages below.';
                    
            }
            break;
        case 'api':
            if(!class_exists('Api')) include_once(INCLUDE_DIR.'class.api.php');
            switch(strtolower($_POST['do'])) {
                case 'add':
                    if(Api::add(trim($_POST['ip']),$errors))
                        $msg='Key created successfully for '.Format::htmlchars($_POST['ip']);
                    elseif(!$errors['err'])
                        $errors['err']='Error adding the IP. Try again';
                    break;
                case 'update_phrase':
                    if(Api::setPassphrase(trim($_POST['phrase']),$errors))
                        $msg='API passphrase updated successfully';
                    elseif(!$errors['err'])
                        $errors['err']='Error updating passphrase. Try again';
                    break;
                case 'mass_process':
                    if(!$_POST['ids'] || !is_array($_POST['ids'])) {
                        $errors['err']='You must select at least one entry to process';
                    }else{
                        $count=count($_POST['ids']);
                        $ids=implode(',',$_POST['ids']);
                        if($_POST['enable'] || $_POST['disable']) {
                            $resp=db_query('UPDATE '.API_KEY_TABLE.' SET isactive='.db_input($_POST['enable']?1:0).' WHERE id IN ('.$ids.')');
                                
                            if($resp && ($i=db_affected_rows())){
                                $msg="$i of $count selected key(s) updated";
                            }else {
                                $errors['err']='Unable to delete selected keys.';
                             }
                        }elseif($_POST['delete']){
                            $resp=db_query('DELETE FROM '.API_KEY_TABLE.'  WHERE id IN ('.$ids.')');
                            if($resp && ($i=db_affected_rows())){
                                $msg="$i of $count selected key(s) deleted";
                            }else{
                                $errors['err']='Unable to delete selected key(s). Try again';
                            }
                        }else {
                            $errors['err']='Unknown command';
                        }
                    }
                    break;
                default:
                    $errors['err']='Unknown action '.$_POST['do'];
            }
            break;
        case 'banlist': //BanList.
            if(!class_exists('Banlist')) require_once(INCLUDE_DIR.'class.banlist.php');
            switch(strtolower($_POST['a'])) {
                case 'add':
                    if(!$_POST['email'] || !Validator::is_email($_POST['email']))
                        $errors['err']='Please enter a valid email.';
                    elseif(BanList::isbanned($_POST['email']))

                        $errors['err']='Email already banned';
                    else{
                        if(BanList::add($_POST['email'],$thisuser->getName()))
                            $msg='Email added to banlist';
                        else
                            $errors['err']='Unable to add email to banlist. Try again';
                    }
                    break;
                case 'remove':
                    if(!$_POST['ids'] || !is_array($_POST['ids'])) {
                        $errors['err']='You must select at least one email';
                    }else{
                        //TODO: move mass remove to Banlist class when needed elsewhere...at the moment this is the only place.
                        $sql='DELETE FROM '.BANLIST_TABLE.' WHERE id IN ('.implode(',',$_POST['ids']).')';
                        if(db_query($sql) && ($num=db_affected_rows()))
                            $msg="$num of $count selected emails removed from banlist";
                        else
                            $errors['err']='Unable to make remove selected emails. Try again.';
                    }
                    break;
                default:
                    $errors['err']='Uknown banlist command!';
            }
            break;
        case 'email':
            if(!class_exists('Email')) require_once(INCLUDE_DIR.'class.email.php');
            $do=strtolower($_POST['do']);
            switch($do){
                case 'update':
                    $email = new Email($_POST['email_id']);
                    if($email && $email->getId()) {
                        if($email->update($_POST,$errors))
                            $msg='Email updated successfully';
                        elseif(!$errors['err'])
                            $errors['err']='Error updating email';
                    }else{
                        $errors['err']='Internal error';
                    }
                    break;
                case 'create':
                    if(Email::create($_POST,$errors))
                        $msg='Email added successfully';
                    elseif(!$errors['err'])
                         $errors['err']='Unable to add email. Internal error';
                    break;
                case 'mass_process':
                    if(!$_POST['ids'] || !is_array($_POST['ids'])) {
                        $errors['err']='You must select at least one email to process';
                    }else{
                        $count=count($_POST['ids']);
                        $ids=implode(',',$_POST['ids']);
                        $sql='SELECT count(dept_id) FROM '.DEPT_TABLE.' WHERE email_id IN ('.$ids.') OR autoresp_email_id IN ('.$ids.')';
                        list($depts)=db_fetch_row(db_query($sql));
                        if($depts>0){
                            $errors['err']='One or more of the selected emails is being used by a Dept. Remove association first.';    
                        }elseif($_POST['delete']){
                            $i=0;
                            foreach($_POST['ids'] as $k=>$v) {
                                if(Email::deleteEmail($v)) $i++;
                            }
                            if($i>0){
                                $msg="$i of $count selected email(s) deleted";
                            }else{
                                $errors['err']='Unable to delete selected email(s).';
                            }
                        }else{
                            $errors['err']='Unknown command';
                        }
                    }
                    break;
                default:
                    $errors['err']='Unknown topic action!';
            }
            break;
        case 'templates':
           if(!class_exists('Msgtpl')) include_once(INCLUDE_DIR.'class.msgtpl.php'); 
            $do=strtolower($_POST['do']);
            switch($do){
                case 'add':
                case 'create':
                    if(($tid=Template::create($_POST,$errors))){
                        $msg='Template created successfully';
                    }elseif(!$errors['err']){
                        $errors['err']='Error creating the template - try again';
                    }
                    break;
                case 'update':
                    $template=null;
                    if($_POST['id'] && is_numeric($_POST['id'])) {
                        $template= new Template($_POST['id']);
                        if(!$template || !$template->getId()) {
                            $template=null;
                            $errors['err']='Unknown template'.$id;
                  
                        }elseif($template->update($_POST,$errors)){
                            $msg='Template updated successfully';
                        }elseif(!$errors['err']){
                            $errors['err']='Error updating the template. Try again';
                        }
                    }
                    break;
                case 'mass_process':
                    if(!$_POST['ids'] || !is_array($_POST['ids'])) {
                        $errors['err']='You must select at least one template';
                    }elseif(in_array($cfg->getDefaultTemplateId(),$_POST['ids'])){
                        $errors['err']='You can not delete default template';
                    }else{
                        $count=count($_POST['ids']);
                        $ids=implode(',',$_POST['ids']);
                        $sql='SELECT count(dept_id) FROM '.DEPT_TABLE.' WHERE tpl_id IN ('.$ids.')';
                        list($tpl)=db_fetch_row(db_query($sql));
                        if($tpl>0){
                            $errors['err']='One or more of the selected templates is being used by a Dept. Remove association first.';
                        }elseif($_POST['delete']){
                            $sql='DELETE FROM '.EMAIL_TEMPLATE_TABLE.' WHERE tpl_id IN ('.$ids.') AND tpl_id!='.db_input($cfg->getDefaultTemplateId());
                            if(($result=db_query($sql)) && ($i=db_affected_rows()))
                                $msg="$i of $count selected templates(s) deleted";
                            else
                                $errors['err']='Unable to delete selected templates(s).';
                        }else{
                            $errors['err']='Unknown command';
                        }
                    }
                    break;
                default:
                    $errors['err']='Unknown action';
                    //print_r($_POST);
            }
            break;
    case 'topics':
        if(!class_exists('Topic')) require_once(INCLUDE_DIR.'class.topic.php');
        $do=strtolower($_POST['do']);
        switch($do){
            case 'update':
                $topic = new Topic($_POST['topic_id']);
                if($topic && $topic->getId()) {
                    if($topic->update($_POST,$errors))
                        $msg='Topic updated successfully';
                    elseif(!$errors['err'])
                        $errors['err']='Error updating the topic';
                }else{
                    $errors['err']='Internal error';
                }
                break;
            case 'create':
                if(Topic::create($_POST,$errors))
                    $msg='Help topic created successfully';
                elseif(!$errors['err'])
                    $errors['err']='Unable to create the topic. Internal error';
                break;
            case 'mass_process':
                if(!$_POST['tids'] || !is_array($_POST['tids'])) {
                    $errors['err']='You must select at least one topic';
                }else{
                    $count=count($_POST['tids']);
                    $ids=implode(',',$_POST['tids']);
                    if($_POST['enable']){
                        $sql='UPDATE '.TOPIC_TABLE.' SET isactive=1, updated=NOW() WHERE topic_id IN ('.$ids.') AND isactive=0 ';
                        if(db_query($sql) && ($num=db_affected_rows()))
                            $msg="$num of $count selected services enabled";
                        else
                            $errors['err']='Unable to complete the action.';
                    }elseif($_POST['disable']){
                        $sql='UPDATE '.TOPIC_TABLE.' SET isactive=0, updated=NOW() WHERE topic_id IN ('.$ids.') AND isactive=1 ';
                        if(db_query($sql) && ($num=db_affected_rows()))
                            $msg="$num of $count selected topics disabled";
                        else
                            $errors['err']='Unable to disable selected topics';
                    }elseif($_POST['delete']){
                        $sql='DELETE FROM '.TOPIC_TABLE.' WHERE topic_id IN ('.$ids.')';        
                        if(db_query($sql) && ($num=db_affected_rows()))
                            $msg="$num of $count selected topics deleted!";
                        else
                            $errors['err']='Unable to delete selected topics';
                    }
                }
                break;
            default:
                $errors['err']='Unknown topic action!';
        }
        break;
    case 'groups':
        if(!class_exists('Group')) include_once(INCLUDE_DIR.'class.group.php');
        $do=strtolower($_POST['do']);
        switch($do){
            case 'update':
                if(Group::update($_POST['group_id'],$_POST,$errors)){
                    $msg='Group '.Format::htmlchars($_POST['group_name']).' updated successfully';
                }elseif(!$errors['err']) {
                    $errors['err']='Error(s) occured. Try again.';
                }
                break;
            case 'create':
                if(($gID=Group::create($_POST,$errors))){
                    $msg='Group '.Format::htmlchars($_POST['group_name']).' created successfully';
                }elseif(!$errors['err']) {
                    $errors['err']='Error(s) occured. Try again.';
                }
                break;
            default:
                //ok..at this point..look WMA.
                if($_POST['grps'] && is_array($_POST['grps'])) {
                    $ids=implode(',',$_POST['grps']);
                    $selected=count($_POST['grps']);
                    if(isset($_POST['activate_grps'])) {
                        $sql='UPDATE '.GROUP_TABLE.' SET group_enabled=1,updated=NOW() WHERE group_enabled=0 AND group_id IN('.$ids.')';
                        db_query($sql);
                        $msg=db_affected_rows()." of  $selected selected groups Enabled";
                    }elseif(in_array($thisuser->getDeptId(),$_POST['grps'])) {
                          $errors['err']="Trying to 'Disable' or 'Delete' your group? Doesn't make any sense!";
                    }elseif(isset($_POST['disable_grps'])) {
                        $sql='UPDATE '.GROUP_TABLE.' SET group_enabled=0, updated=NOW() WHERE group_enabled=1 AND group_id IN('.$ids.')';
                        db_query($sql);
                        $msg=db_affected_rows()." of  $selected selected groups Disabled"; 
                    }elseif(isset($_POST['delete_grps'])) {
                        $res=db_query('SELECT staff_id FROM '.STAFF_TABLE.' WHERE group_id IN('.$ids.')');
                        if(!$res || db_num_rows($res)) { //fail if any of the selected groups has users.
                            $errors['err']='One or more of the selected groups have users. Only empty groups can be deleted.';
                        }else{
                            db_query('DELETE FROM '.GROUP_TABLE.' WHERE group_id IN('.$ids.')');    
                            $msg=db_affected_rows()." of  $selected selected groups Deleted";
                        }
                    }else{
                         $errors['err']='Uknown command!';
                    }
                    
                }else{
                    $errors['err']='No groups selected.';
                }
        }
    break;
    case 'staff':
        if(!class_exists('Staff')) include_once(INCLUDE_DIR.'class.staff.php');
        
        // Gérer l'action toggle_mfa
        if($_POST['action'] == 'toggle_mfa' && $_POST['staff_id']) {
            $staff_id = (int)$_POST['staff_id'];
            $current_status = (int)$_POST['current_status'];
            $new_status = $current_status ? 0 : 1;
            
            $sql = "UPDATE ".STAFF_TABLE." SET mfa_enabled = ".db_input($new_status)." WHERE staff_id = ".db_input($staff_id);
            if(db_query($sql)) {
                $msg = $new_status ? 'MFA activé pour l\'utilisateur' : 'MFA désactivé pour l\'utilisateur';
            } else {
                $errors['err'] = 'Erreur lors de la mise à jour du statut MFA';
            }
        }
        
        $do=strtolower($_POST['do']);
        switch($do){
            case 'update':
                $staff = new Staff($_POST['staff_id']);
                if($staff && $staff->getId()) {
                    if($staff->update($_POST,$errors))
                        $msg='Staff profile updated successfully';
                    elseif(!$errors['err'])
                        $errors['err']='Error updating the user';
                }else{
                    $errors['err']='Internal error';
                }
                break;
            case 'create':
                if(($uID=Staff::create($_POST,$errors)))
                    $msg=Format::htmlchars($_POST['firstname'].' '.$_POST['lastname']).' added successfully';
                elseif(!$errors['err'])
                    $errors['err']='Unable to add the user. Internal error';
                break;
            case 'mass_process':
                //ok..at this point..look WMA.
                if($_POST['uids'] && is_array($_POST['uids'])) {
                    $ids=implode(',',$_POST['uids']);
                    $selected=count($_POST['uids']);
                    if(isset($_POST['enable'])) {
                        $sql='UPDATE '.STAFF_TABLE.' SET isactive=1,updated=NOW() WHERE isactive=0 AND staff_id IN('.$ids.')';
                        db_query($sql);
                        $msg=db_affected_rows()." of  $selected selected users enabled";
                    
                    }elseif(in_array($thisuser->getId(),$_POST['uids'])) {
                        //sucker...watch what you are doing...why don't you just DROP the DB?
                        $errors['err']='You can not lock or delete yourself!';  
                    }elseif(isset($_POST['disable'])) {
                        $sql='UPDATE '.STAFF_TABLE.' SET isactive=0, updated=NOW() '.
                            ' WHERE isactive=1 AND staff_id IN('.$ids.') AND staff_id!='.$thisuser->getId();
                        db_query($sql);
                        $msg=db_affected_rows()." of  $selected selected users locked";
                        //Release tickets assigned to the user?? NO? could be a temp thing 
                        // May be auto-release if not logged in for X days? 
                    }elseif(isset($_POST['delete'])) {
                        db_query('DELETE FROM '.STAFF_TABLE.' WHERE staff_id IN('.$ids.') AND staff_id!='.$thisuser->getId());
                        $msg=db_affected_rows()." of  $selected selected users deleted";
                        //Demote the user 
                        db_query('UPDATE '.DEPT_TABLE.' SET manager_id=0 WHERE manager_id IN('.$ids.') ');
                        db_query('UPDATE '.TICKET_TABLE.' SET staff_id=0 WHERE staff_id IN('.$ids.') ');
                    }else{
                        $errors['err']='Uknown command!';
                    }
                }else{
                    $errors['err']='No users selected.';
                }
            break;
            default:
                $errors['err']='Uknown command!';
        }
    break;
    case 'dept':
        // if(!class_exists('Dept')) include_once(INCLUDE_DIR.'class.dept.php'); // Supprimé - déjà inclus ligne 59
        $do=strtolower($_POST['do']);
        switch($do){
            case 'update':
                $dept = new Dept($_POST['dept_id']);
                if($dept && $dept->getId()) {
                    if($dept->update($_POST,$errors))
                        $msg='Dept updated successfully';
                    elseif(!$errors['err'])
                        $errors['err']='Error updating the department';
                }else{
                    $errors['err']='Internal error';
                }
                break;
            case 'create':
                if(($deptID=Dept::create($_POST,$errors)))
                    $msg=Format::htmlchars($_POST['dept_name']).' added successfully';
                elseif(!$errors['err'])
                    $errors['err']='Unable to add department. Internal error';
                break;
            case 'mass_process':
                if(!$_POST['ids'] || !is_array($_POST['ids'])) {
                    $errors['err']='You must select at least one department';
                }elseif(!$_POST['public'] && in_array($cfg->getDefaultDeptId(),$_POST['ids'])) {
                    $errors['err']='You can not disable/delete a default department. Remove default Dept and try again.';
                }else{
                    $count=count($_POST['ids']);
                    $ids=implode(',',$_POST['ids']);
                    if($_POST['public']){
                        $sql='UPDATE '.DEPT_TABLE.' SET ispublic=1 WHERE dept_id IN ('.$ids.')';  
                        if(db_query($sql) && ($num=db_affected_rows()))
                            $warn="$num of $count selected departments made public";
                        else
                            $errors['err']='Unable to make depts public.';
                    }elseif($_POST['private']){
                        $sql='UPDATE '.DEPT_TABLE.' SET ispublic=0 WHERE dept_id IN ('.$ids.') AND dept_id!='.db_input($cfg->getDefaultDeptId());
                        if(db_query($sql) && ($num=db_affected_rows())) {
                            $warn="$num of $count selected departments made private";
                        }else
                            $errors['err']='Unable to make selected department(s) private. Possibly already private!';
                            
                    }elseif($_POST['delete']){
                        //Deny all deletes if one of the selections has members in it.
                        $sql='SELECT count(staff_id) FROM '.STAFF_TABLE.' WHERE dept_id IN ('.$ids.')';
                        list($members)=db_fetch_row(db_query($sql));
                        $sql='SELECT count(topic_id) FROM '.TOPIC_TABLE.' WHERE dept_id IN ('.$ids.')';
                        list($topics)=db_fetch_row(db_query($sql));
                        if($members){
                            $errors['err']='Can not delete Dept. with members. Move staff first.';
                        }elseif($topic){
                             $errors['err']='Can not delete Dept. associated with a help topics. Remove association first.';
                        }else{
                            //We have to deal with individual selection because of associated tickets and users.
                            $i=0;
                            foreach($_POST['ids'] as $k=>$v) {
                                if($v==$cfg->getDefaultDeptId()) continue; //Don't delete default dept. Triple checking!!!!!
                                if(Dept::delete($v)) $i++;
                            }
                            if($i>0){
                                $warn="$i of $count selected departments deleted";
                            }else{
                                $errors['err']='Unable to delete selected departments.';
                            }
                        }
                    }
                }
            break;            
            default:
                $errors['err']='Unknown Dept action';
        }
    break;
	
    case 'dashboard':
		$do=strtolower($_POST['do']);
        switch($do){
            case 'timelog':
				if(!trim($_POST['staff_id'])) $errors['err'].='Missing Technician!<br/>';
				if(!$_POST['timeout']) $errors['err'].='Endtime is required<br />';
				if(!trim($_POST['assistance'])) $errors['err'].='Missing Assistance Mode!<br/>';
				if(!trim($_POST['reason'])) $errors['err'].='Missing Log Reason!<br/>';
				if(!trim($_POST['description'])) $errors['err'].='Missing Work Performed!<br/>';
				
				$timelogged = ($_POST['hour']*3600) + ($_POST['min']*60);
				if($timelogged>24*3600) $errors['err'].='Work Performed is more than 24h!<br/>';
			
				if(!$errors) {
					$timeout = $_POST['timeout'];
					$timelogged = ($_POST['hour']*3600) + ($_POST['min']*60);
					if(($_POST['assistance']==12 || $_POST['assistance']==16) && ($_POST['trip']==14 || $_POST['trip']==13)) $timelogged += 1800;
					list($dat, $tim) = explode(' ', $timeout);
					list($year1, $month1, $day1) = explode('-', $dat);
					list($hour1, $minute1, $second1) = explode(':', $tim);
					$timestamp1 = mktime ($hour1, $minute1, $second1, $month1, $day1, $year1) - $timelogged;
					$timein = date("Y-m-d H:i:s", $timestamp1);
					if($_POST['log_id']){
						$outsourced = '';
						if(trim($_POST['outsource_name'])) $outsourced = trim($_POST['outsource_name']).'||'.trim($_POST['outsource_invoice']);
						if($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']){
						    if($_POST['current_creation']){
						        $sql_msg ='SELECT msg_id FROM '.TICKET_MESSAGE_TABLE.' WHERE  ticket_id='.db_input($_POST['new_ticket_id']).' AND created<='.db_input($_POST['current_creation']).' ORDER BY created DESC LIMIT 1';
						        $res_msg=db_query($sql_msg); if($res_msg && db_num_rows($res_msg)) list($id_msg)=db_fetch_row($res_msg);
						    } 
						    if(!$id_msg){
						        $sql_msg ='SELECT msg_id FROM '.TICKET_MESSAGE_TABLE.' WHERE  ticket_id='.db_input($_POST['new_ticket_id']).' ORDER BY created DESC LIMIT 1';
						        $res_msg=db_query($sql_msg); if($res_msg && db_num_rows($res_msg)) list($id_msg)=db_fetch_row($res_msg);
						    }
						    //echo $id_msg.$_POST['new_ticket_id'];
						}
						$sql = 'UPDATE '.TIME_LOG_TABLE.' SET staff_id="'.db_real_escape($_POST['staff_id']).'" '.
                    	', outsource="'.db_real_escape($outsourced).'" '.
                    	', timein="'.db_real_escape($timein).'" '.
                    	', timeout="'.db_real_escape($timeout).'" '.
                    	', reason="'.db_real_escape($_POST['reason']).'" '.
                    	', assistance="'.db_real_escape($_POST['assistance']).'" '.
                    	//', description='.db_input(Format::striptags($_POST['description'])).' '.
                    	', description='.db_input($_POST['description']).' '.
                    	', trip="'.db_real_escape(($_POST['assistance']==12 || $_POST['assistance']==16 ? $_POST['trip'] : 0)).'" '.
                    	', timelogged="'.db_real_escape($timelogged).'" '.
							
                 ', part1_name="'.db_real_escape($_POST['part1_name']!='Name'?$_POST['part1_name']:'').'" '.
				 ', part1_qty="'.db_real_escape($_POST['part1_qty']>0?$_POST['part1_qty']:0).'" '.
				 ', part1_unitprice="'.db_real_escape($_POST['part1_unitprice']>0?$_POST['part1_unitprice']:0).'" '.
				 ', part1_price="'.db_real_escape($_POST['part1_price']>0?$_POST['part1_price']:0).'" '.
                 ', part1_description="'.db_real_escape($_POST['part1_description']!='Comments'?$_POST['part1_description']:'').'" '.
							
                 ', part2_name="'.db_real_escape($_POST['part2_name']!='Name'?$_POST['part2_name']:'').'" '.
				 ', part2_qty="'.db_real_escape($_POST['part2_qty']>0?$_POST['part2_qty']:0).'" '.
				 ', part2_unitprice="'.db_real_escape($_POST['part2_unitprice']>0?$_POST['part2_unitprice']:0).'" '.
                 ', part2_price="'.db_real_escape($_POST['part2_price']>0?$_POST['part2_price']:0).'" '.
                 ', part2_description="'.db_real_escape($_POST['part2_description']!='Comments'?$_POST['part2_description']:'').'" '.
							
                 ', part3_name="'.db_real_escape($_POST['part3_name']!='Name'?$_POST['part3_name']:'').'" '.
				 ', part3_qty="'.db_real_escape($_POST['part3_qty']>0?$_POST['part3_qty']:0).'" '.
				 ', part3_unitprice="'.db_real_escape($_POST['part3_unitprice']>0?$_POST['part3_unitprice']:0).'" '.
                 ', part3_price="'.db_real_escape($_POST['part3_price']>0?$_POST['part3_price']:0).'" '.
                 ', part3_description="'.db_real_escape($_POST['part3_description']!='Comments'?$_POST['part3_description']:'').'" '.
							
                 ', part4_name="'.db_real_escape($_POST['part4_name']!='Name'?$_POST['part4_name']:'').'" '.
				 ', part4_qty="'.db_real_escape($_POST['part4_qty']>0?$_POST['part4_qty']:0).'" '.
				 ', part4_unitprice="'.db_real_escape($_POST['part4_unitprice']>0?$_POST['part4_unitprice']:0).'" '.
                 ', part4_price="'.db_real_escape($_POST['part4_price']>0?$_POST['part4_price']:0).'" '.
                 ', part4_description="'.db_real_escape($_POST['part4_description']!='Comments'?$_POST['part4_description']:'').'" '.
							
                 ', part5_name="'.db_real_escape($_POST['part5_name']!='Name'?$_POST['part5_name']:'').'" '.
				 ', part5_qty="'.db_real_escape($_POST['part5_qty']>0?$_POST['part5_qty']:0).'" '.
				 ', part5_unitprice="'.db_real_escape($_POST['part5_unitprice']>0?$_POST['part5_unitprice']:0).'" '.
                 ', part5_price="'.db_real_escape($_POST['part5_price']>0?$_POST['part5_price']:0).'" '.
                 ', part5_description="'.db_real_escape($_POST['part5_description']!='Comments'?$_POST['part5_description']:'').'" '.
							
                 ', part6_name="'.db_real_escape($_POST['part6_name']!='Name'?$_POST['part6_name']:'').'" '.
				 ', part6_qty="'.db_real_escape($_POST['part6_qty']>0?$_POST['part6_qty']:0).'" '.
				 ', part6_unitprice="'.db_real_escape($_POST['part6_unitprice']>0?$_POST['part6_unitprice']:0).'" '.
                 ', part6_price="'.db_real_escape($_POST['part6_price']>0?$_POST['part6_price']:0).'" '.
                 ', part6_description="'.db_real_escape($_POST['part6_description']!='Comments'?$_POST['part6_description']:'').'" '.
							
                    	($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']?', ticket_id="'.db_real_escape($_POST['new_ticket_id']).'" ':'').
                    	($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']?', ticket_id_old="'.db_real_escape($_POST['current_ticket_id']).'" ':'').
                    	' WHERE id="'.$_POST['log_id'].'"';
                    	
						$sql2 = 'UPDATE '.TICKET_RESPONSE_TABLE.' SET response='.db_input(Format::striptags($_POST['description'])).' WHERE log_id = '.db_input($_POST['log_id']);
						if($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']) $sql2 = 'UPDATE '.TICKET_RESPONSE_TABLE.' SET response='.db_input(Format::striptags($_POST['description'])).', msg_id='.db_input(Format::striptags($id_msg)).', ticket_id='.db_input(Format::striptags($_POST['new_ticket_id'])).', ticket_id_old='.db_input(Format::striptags($_POST['current_ticket_id'])).' WHERE log_id = '.db_input($_POST['log_id']);
						
						
						if(db_query($sql) && db_query($sql2)) {
							$msg='Log '.$_POST['log_id'].' updated successfully';
							
							//RSS
							$sql3 = "SELECT sent, response_id FROM ".TICKET_RESPONSE_TABLE." WHERE log_id = ".db_input($_POST['log_id']);
							if(($resp3=db_query($sql3)) && db_num_rows($resp3) && list($sent, $response_id)=db_fetch_row($resp3)) $rss = SendToRss($sent?'response':'timelog', $response_id, 'update');
							
							if($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']) Sys::log(LOG_DEBUG,'Timelog moved (admin)', 'new_ticket_id: '.$_POST['new_ticket_id'].'; old_ticket_id: '.$_POST['current_ticket_id'].'; old_msg_id: '.$_POST['current_msg_id']);
						
						
							if($_POST['new_ticket_id']!=$_POST['current_ticket_id']&&$_POST['current_ticket_id']&&$_POST['new_ticket_id']) $sql4 = 'UPDATE '.TIME_LOG_TABLE.' SET invoice_number_log="", invoice_number_part1="", invoice_number_part2="", invoice_number_part3="", invoice_number_part4="", invoice_number_part5="", invoice_number_part6="", invoice_number_trip="" WHERE id = '.db_input($_POST['log_id']);
							$resp4=db_query($sql4);
							
							header("location:admin.php?t=dashboard&a=works&id=".$_POST['log_id']."&msg=".$msg);
						}else $errors['err']='Insertion/Update error!';
               		}
					else  $errors['err']='Error Missing log#';
				}
                break;
            case 'schedule':
                if(schedule($_POST,$errors)) {
                    $msg='Scheduled Ticket '.($_POST['ticket_id']?'udapted':'created').' successfully';
					header("location:admin.php?t=dashboard&a=scheduled&msg=".$msg);
                }elseif(!$errors['err']) {
                    $errors['err']='Unable to create the ticket. Correct the error(s) and try again';
                }
                break;
            case 'scheduled':
				$sql = 'UPDATE '.TICKET_SCHEDULE_TABLE.' SET status="0" WHERE ticket_id='.db_input($_POST['delete']);
                if($_POST['delete'] && db_query($sql)) {
                    $msg='Scheduled Ticket deleted successfully';
					header("location:admin.php?t=dashboard&a=scheduled&msg=".$msg);
                }elseif(!$errors['err']) {
                    $errors['err']='Unable to delete the ticket.';
                }
                break;
            case 'statistics':
                $nav->setTabActive('statistics');
                $nav->addSubMenu(array('desc'=>'Client Statistics Global','href'=>'admin.php?t=statistics','iconclass'=>'departments'));
                $nav->addSubMenu(array('desc'=>'Client Statistics Solo','href'=>'admin.php?t=statistics&a=client_solo','iconclass'=>'user'));
                $nav->addSubMenu(array('desc'=>'Technician Statistics Global','href'=>'admin.php?t=statistics&a=technicians','iconclass'=>'users'));
                $nav->addSubMenu(array('desc'=>'Technician Statistics Solo','href'=>'admin.php?t=statistics&a=technician_solo','iconclass'=>'user'));
                $page='statistics.inc.php';
                break;
            case 'calendar':
                $nav->setTabActive('calendar');
                $page='calendar.inc.php';
                break;
				
				
		}
    break;
	
    case 'clients':
		$do=strtolower($_POST['do']);
        switch($do){
            case 'gfi':
				//if(!$_POST['email']) $errors['err'].='Email is required<br />';
				if(!$_POST['start']) $errors['err'].='Start delimiter is required<br />';
				if(!$_POST['end']) $errors['err'].='End delimiter is required<br />';
				if(!$errors) {
					$sql= 'UPDATE '.CLIENT_GFI.' SET email='.db_input(trim($_POST['email'])).
                    	',email2='.db_input(trim($_POST['email2'])). 
                    	',email3='.db_input(trim($_POST['email3'])). 
                    	',start='.db_input(trim($_POST['start'])). 
                    	',end='.db_input(trim($_POST['end'])).
                    	' WHERE id="1"';
					if(db_query($sql)) $msg='Parser parameters updated successfully';
					else  $errors['err']='Insertion/Update error!';
				}
                break;
            case 'manager':
				if(!$_POST['account_id']) $errors['err'].='Account ID is required<br />';
				if(!$_POST['account_name']) $errors['err'].='Account Name is required<br />';
				if(!$_POST['address']) $errors['err'].='Client Address is required<br />';
				if(!$_POST['phone1']) $errors['err'].='Client Primary Phone is required<br />';
				if(!$_POST['email']) $errors['err'].='Client Email is required<br />';
				$contract_id = implode(',', $_POST['contract_id']);
				$contract = serialize($_POST['contract']);
				if(!$errors) {
					if($_POST['client_id']) $sql= 'UPDATE '.CLIENT_TABLE.' SET account_id='.db_input($_POST['account_id']).
                    	',account_name='.db_input($_POST['account_name']). 
                    	',gfi_id='.db_input($_POST['gfi_id']). 
                    	',atera_id='.db_input($_POST['atera_id']). 
                    	',address='.db_input(strtoupper(trim($_POST['address']))).
                    	',phone1='.db_input($_POST['phone1']).
                    	',phone2='.db_input($_POST['phone2']).
                    	',fax='.db_input($_POST['fax']).
                    	',web='.db_input($_POST['web']).
                    	',email='.db_input($_POST['email']).
                    	',referral='.db_input($_POST['referral']).
                    	',status='.db_input($_POST['status']).
                    	',default_techs='.db_input($_POST['default_techs']).
                    	',trip='.db_input($_POST['trip']).
                    	',contract_id='.db_input($contract_id).
                    	',contract='.db_input($contract).
                    	',goal='.db_input($_POST['goal']).
                    	',guardz='.db_input($_POST['guardz']).
                    	',voip='.db_input($_POST['voip']).
                    	',storage='.db_input($_POST['storage']).
                    	' WHERE client_id="'.$_POST['client_id'].'"';
					else $sql= 'INSERT INTO '.CLIENT_TABLE.' (account_id, gfi_id, atera_id, account_name, address, phone1, phone2, fax, web, email, referral, status, default_techs, trip, contract_id, contract, goal, guardz, voip, storage) VALUES ('.db_input($_POST['account_id']).
                    	', '.db_input($_POST['gfi_id']). 
                    	', '.db_input($_POST['atera_id']). 
                    	', '.db_input($_POST['account_name']). 
                    	', '.db_input(strtoupper(trim($_POST['address']))). 
                    	', '.db_input($_POST['phone1']). 
                    	', '.db_input($_POST['phone2']). 
                    	', '.db_input($_POST['fax']). 
                    	', '.db_input($_POST['web']). 
                    	', '.db_input($_POST['email']). 
                    	', '.db_input($_POST['referral']). 
                    	', '.db_input($_POST['status']). 
                    	', '.db_input($_POST['default_techs']).
                    	', '.db_input($_POST['trip']).
                    	', '.db_input($contract_id).
                    	', '.db_input($contract).
                    	', '.db_input($_POST['goal']).
                    	', '.db_input($_POST['guardz']).
                    	', '.db_input($_POST['voip']).
                    	', '.db_input($_POST['storage']).
                    	')';
						//echo $sql;
					if(db_query($sql)) {
						if(!$_POST['client_id']) $client_id = db_insert_id();
						else $client_id = $_POST['client_id'];
						#foreach($_POST as $c=>$v) echo $c.' '.$v.'<br/>';
						for($j=1; $j<30; $j++) {//echo $_POST['contact_status'.$j];
							//if($_POST["del".$j]) db_query('DELETE FROM '.CONTACT_TABLE.' WHERE contact_id="'.$_POST["del".$j].'"');
							if($_POST["del".$j]) db_query('UPDATE '.CONTACT_TABLE.' SET contact_status = "3" WHERE contact_id="'.$_POST["del".$j].'"');
							elseif($_POST["contact_first".$j] && $_POST["contact_last".$j] && $_POST["contact_email".$j] && $_POST["contact_id".$j]) db_query('UPDATE '.CONTACT_TABLE.' SET contact_first='.db_input($_POST['contact_first'.$j]).', contact_last='.db_input($_POST['contact_last'.$j]).', contact_title='.db_input($_POST['contact_title'.$j]).', contact_email='.db_input($_POST['contact_email'.$j]).', contact_phone='.db_input($_POST['contact_phone'.$j]).', contact_status="'.$_POST['contact_status'.$j].'", contact_level="'.$_POST['contact_level'.$j].'" WHERE contact_id = "'. $_POST["contact_id".$j].'" ');
							elseif($_POST["contact_first".$j] && $_POST["contact_last".$j] && $_POST["contact_email".$j]) db_query('INSERT INTO '.CONTACT_TABLE.' (contact_first, contact_last, contact_title, contact_email, contact_phone, client_id, contact_status, contact_level) VALUES ('.db_input($_POST['contact_first'.$j]). ', '.db_input($_POST['contact_last'.$j]). ', '.db_input($_POST['contact_title'.$j]). ', '.db_input($_POST['contact_email'.$j]). ', '.db_input($_POST['contact_phone'.$j]). ', '.db_input($client_id). ', "'.$_POST['contact_status'.$j].'", "'.$_POST['contact_level'.$j].'")');
						}
						if($_POST['client_id']) $msg='Account '.strtoupper($_POST['account_name']).' updated successfully';
						else $msg='Account '.strtoupper($_POST['account_name']).' created successfully';
               		}
					else  $errors['err']='Insertion/Update error!';
				}
                break;
            case 'plans':
				if(!$_POST['contract_name']) $errors['err'].='Contract Name is required<br />';
				#if(!$_POST['included_remote']) $errors['err'].='Included Remote Assistance Hours is required<br />';
				if(!$errors) {
					$contract_assitance = implode(',', $_POST['contract_assitance']);
					$contract_reason = implode(',', $_POST['contract_reason']);
					if($_POST['contract_id']) $sql= 'UPDATE '.SERVICE_PLANS_TABLE.' SET contract_name='.db_input($_POST['contract_name']).
                    	', contract_nicename='.db_input($_POST['contract_nicename']).
                    	', contract_assistance='.db_input($contract_assitance).
                    	', contract_reason='.db_input($contract_reason).
                    	', contract_hours='.db_input($_POST['contract_hours']).
                    	', contract_description='.db_input($_POST['contract_description']).
                    	' WHERE contract_id="'.$_POST['contract_id'].'"';
					else $sql= 'INSERT INTO '.SERVICE_PLANS_TABLE.' (contract_name, contract_nicename, contract_assistance, contract_reason, contract_hours, contract_description) VALUES (
						'.db_input($_POST['contract_name']).','
                    	.db_input($_POST['contract_nicename']).','
                    	.db_input($contract_assitance).','
                    	.db_input($contract_reason).','
                    	.db_input($_POST['contract_hours']).','
                    	.db_input($_POST['contract_description']).
                    	')';
					if(db_query($sql)) {
						if($_POST['contract_id']) $msg='Service Plan '.strtoupper($_POST['contract_name']).' updated successfully';
						else $msg='Service Plan '.strtoupper($_POST['contract_name']).' created successfully';
               		}
					else  $errors['err']='Insertion/Update error!';
				}
				
				/*if(!$_POST['regular_remote_price']) $errors['err'].='Regular Remote Assistance Price is required<br />';
				if(!$_POST['overtime_remote_price']) $errors['err'].='Overtime Remote Assistance Price is required<br />';
				if(!$_POST['regular_onsite_price']) $errors['err'].='Regular Onsite Price is required<br />';
				if(!$_POST['overtime_onsite_price']) $errors['err'].='Overtime Onsite Price is required<br />';
				if(!$errors) {
					if($_POST['contract_id']) $sql= 'UPDATE '.SERVICE_PLANS_TABLE.' SET contract_name='.db_input($_POST['contract_name']).
                    	',included_onsite='.db_input($_POST['included_onsite']). 
                    	',included_remote='.db_input(strtolower(trim($_POST['included_remote']))).
                    	',regular_remote_price='.db_input($_POST['regular_remote_price']).
                    	',overtime_remote_price='.db_input($_POST['overtime_remote_price']).
                    	',regular_onsite_price='.db_input($_POST['regular_onsite_price']).
                    	',overtime_onsite_price='.db_input($_POST['overtime_onsite_price']).
                    	' WHERE contract_id="'.$_POST['contract_id'].'"';
					else $sql= 'INSERT INTO '.SERVICE_PLANS_TABLE.' (contract_name, included_onsite, included_remote, regular_remote_price, overtime_remote_price, regular_onsite_price, overtime_onsite_price) VALUES ('.db_input($_POST['contract_name']).
                    	', '.db_input($_POST['included_onsite']). 
                    	', '.db_input($_POST['included_remote']). 
                    	', '.db_input($_POST['regular_remote_price']). 
                    	', '.db_input($_POST['overtime_remote_price']). 
                    	', '.db_input($_POST['regular_onsite_price']). 
                    	', '.db_input($_POST['overtime_onsite_price']).
                    	')';
					if(db_query($sql)) {
						if($_POST['contract_id']) $msg='Service Plan '.strtoupper($_POST['contract_name']).' updated successfully';
						else $msg='Service Plan '.strtoupper($_POST['contract_name']).' created successfully';
               		}
					else  $errors['err']='Insertion/Update error!';
				}*/
                break;
		}
	
    case 'invoicing':
		$do=strtolower($_POST['do']);
        switch($do){
            case 'bill':
				if(!$_POST['invoice_year'] || !$_POST['invoice_month']) $errors['err'].='Invoice Number is required<br />';
				if(!$errors) {
					$_POST['invoice_number'] = $invoice_number = $_POST['invoice_year'].$_POST['invoice_month'];
					foreach($_POST as $cle=>$value){
						if(substr($value, 0, 2)=='no'){
							$pieces = explode('_', $cle);
							$pieces2 = explode('_', $value);
							if($pieces[0]=='trip' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part1' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part2' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part3' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part4' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part5' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part6' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='log' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
							//elseif($pieces[0]=='flate' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_log = "noinvoice-'.$pieces2[1].'", invoice_number_trip = "noinvoice-'.$pieces2[1].'", invoice_number_part1 = "noinvoice-'.$pieces2[1].'", invoice_number_part2 = "noinvoice-'.$pieces2[1].'", invoice_number_part3 = "noinvoice-'.$pieces2[1].'" WHERE id = ' . db_input($pieces[1]));
						}elseif($value>0 && $value!='later'){
							$pieces = explode('_', $cle);
							$invoice_number=$_POST['invoice_year'].$_POST['invoice_month'];
							if($pieces[0]=='trip' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part1' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part2' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part3' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part4' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part5' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='part6' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							elseif($pieces[0]=='log' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
							//elseif($pieces[0]=='flate' && $pieces[1]) db_query('UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_log = ' . db_input($invoice_number.'-'.$value) . ', invoice_number_trip = ' . db_input($invoice_number.'-'.$value) . ', invoice_number_part1 = ' . db_input($invoice_number.'-'.$value) . ', invoice_number_part2 = ' . db_input($invoice_number.'-'.$value) . ', invoice_number_part3 = ' . db_input($invoice_number.'-'.$value) . ' WHERE id = ' . db_input($pieces[1]));
						}
					}
					header("location:admin.php?t=invoicing&a=".$_REQUEST['a']."&client_id=".$_REQUEST['client_id']."&from=".$_REQUEST['from']."&to=".$_REQUEST['to']."&submit=SHOW");
				}
                break;
            case 'bill_edit':
				foreach($_POST as $cle=>$value){
					$value = trim($value);
					$pieces = explode('_', $cle);
					$query = '';
					if(strtolower($value)=='noinvoice' || strtolower($value)=='reset'){
						$temp = '';
						if(strtolower($value)=='noinvoice') $temp = 'noinvoice-'.$pieces[2];
						if($pieces[0]=='trip' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part1' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part2' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part3' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part4' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part5' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part6' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='log' && $pieces[1]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
					}
					elseif(strtolower($pieces[3])=='new' && $value!=$_POST[str_replace('new', 'old', $cle)] && $_POST[str_replace('new', 'old', $cle)]){
						$temp = $value;
						if($pieces[0]=='trip' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part1' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part2' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part3' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part4' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part5' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='part6' && $pieces[1] && $pieces[2]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
						elseif($pieces[0]=='log' && $pieces[1]) $query = 'UPDATE ' . TIME_LOG_TABLE . ' SET invoice_number_'.$pieces[0].' = ' . db_input($temp) . ' WHERE id = ' . db_input($pieces[1]);
					}
					if($query) db_query($query);
				}
				//header("location:admin.php?t=invoicing&a=edit&client_id=".$_POST['client_id']."");
                break;
		}
    break;
			
			
    default:
        $errors['err']='Uknown command!';
    endswitch;
endif;

//================ADMIN MAIN PAGE LOGIC==========================
//Process requested tab.
$thistab=strtolower($_REQUEST['t']?$_REQUEST['t']:'dashboard');
$inc=$page=''; //No outside crap please!
$submenu=array();
switch($thistab){
    //Preferences & settings
    case 'settings':
    case 'pref':
    case 'attach':
    case 'syslog':
    case 'api':
	case 'statuses':
        $nav->setTabActive('settings');
        $nav->addSubMenu(array('desc'=>'Preferences','href'=>'admin.php?t=pref','iconclass'=>'preferences'));
        $nav->addSubMenu(array('desc'=>'Attachments','href'=>'admin.php?t=attach','iconclass'=>'attachment'));
        $nav->addSubMenu(array('desc'=>'API','href'=>'admin.php?t=api','iconclass'=>'api'));
        $nav->addSubMenu(array('desc'=>'🔑 API Keys','href'=>'api_key_generator.php','iconclass'=>'api','title'=>'Générateur de clés API'));
        $nav->addSubMenu(array('desc'=>'System Logs','href'=>'admin.php?t=syslog','iconclass'=>'syslogs'));
        $nav->addSubMenu(array('desc'=>'Statuses','href'=>'admin.php?t=statuses','iconclass'=>'closedTickets'));
        switch($thistab):
        case 'settings':     
        case 'pref':        
            $page='preference.inc.php';
            break;
        case 'attach':
            $page='attachment.inc.php';
            break;           
        case 'syslog':        
            $page='syslogs.inc.php';
            break;       
        case 'api':
            $page='api.inc.php';  
            break;          
        case 'statuses':
            $page='statuses.inc.php';
        endswitch;
        break;   
    case 'dashboard':
        $nav->setTabActive('dashboard');
        $nav->addSubMenu(array('desc'=>'Dashboard','href'=>'admin.php?t=dashboard','iconclass'=>'departmentspreferences'));
        $nav->addSubMenu(array('desc'=>'All Tickets','href'=>'admin.php?t=dashboard&a=all','iconclass'=>'syslogs'));
        //$nav->addSubMenu(array('desc'=>'Unassigned Tickets','href'=>'admin.php?t=dashboard&a=pending','iconclass'=>'banList'));
        //$nav->addSubMenu(array('desc'=>'Open Tickets','href'=>'admin.php?t=dashboard&a=open','iconclass'=>'Ticket'));
        //$nav->addSubMenu(array('desc'=>'Closed Tickets','href'=>'admin.php?t=dashboard&a=closed','iconclass'=>'closedTickets'));
        $nav->addSubMenu(array('desc'=>'Time Entries','href'=>'admin.php?t=dashboard&a=works','iconclass'=>'preferences'));
        $nav->addSubMenu(array('desc'=>'Scheduled a new Ticket','href'=>'admin.php?t=dashboard&a=schedule','iconclass'=>'newTicket'));
        $nav->addSubMenu(array('desc'=>'Scheduled Tickets','href'=>'admin.php?t=dashboard&a=scheduled','iconclass'=>'closedTickets'));
		$page='dashboard.inc.php';
        break;
    case 'email':
    case 'templates':
    case 'banlist':
        $nav->setTabActive('emails');
        $nav->addSubMenu(array('desc'=>'Email Addresses','href'=>'admin.php?t=email','iconclass'=>'emailSettings'));
        $nav->addSubMenu(array('desc'=>'Add New Email','href'=>'admin.php?t=email&a=new','iconclass'=>'newEmail'));
        $nav->addSubMenu(array('desc'=>'Templates','href'=>'admin.php?t=templates','title'=>'Email Templates','iconclass'=>'emailTemplates')); 
        $nav->addSubMenu(array('desc'=>'Banlist','href'=>'admin.php?t=banlist','title'=>'Banned Email','iconclass'=>'banList')); 
        switch(strtolower($_REQUEST['t'])){
            case 'templates':
                $page='templates.inc.php';
                $template=null;
                if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['email_id']) && is_numeric($id)) {
                    if(!class_exists('Msgtpl')) include_once(INCLUDE_DIR.'class.msgtpl.php');
                    $template= new Template($id);
                    if(!$template || !$template->getId()) {
                        $template=null;
                        $errors['err']='Unable to fetch info on template ID#'.$id;
                    }else {
                        $page='template.inc.php';
                    }
                }
                break;
            case 'banlist':
                $page='banlist.inc.php';
                break;
            case 'email':
            default:
                if(!class_exists('Email')) include_once(INCLUDE_DIR.'class.email.php');
                $email=null;
                if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['email_id']) && is_numeric($id)) {
                    $email= new Email($id,false);
                    if(!$email->load()) {
                        $email=null;
                        $errors['err']='Unable to fetch info on email ID#'.$id;
                    }
                }
                $page=($email or ($_REQUEST['a']=='new' && !$emailID))?'email.inc.php':'emails.inc.php';
        }
        break;
    case 'topics':
        if(!class_exists('Topic')) require_once(INCLUDE_DIR.'class.topic.php');
        $topic=null;
        $nav->setTabActive('topics');
        $nav->addSubMenu(array('desc'=>'Help Topics','href'=>'admin.php?t=topics','iconclass'=>'helpTopics'));
        $nav->addSubMenu(array('desc'=>'Add New Topic','href'=>'admin.php?t=topics&a=new','iconclass'=>'newHelpTopic'));
        if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['topic_id']) && is_numeric($id)) {
            $topic= new Topic($id);
            if(!$topic->load() && $topic->getId()==$id) {
                $topic=null;
                $errors['err']='Unable to fetch info on topic #'.$id;
            }
        }
        $page=($topic or ($_REQUEST['a']=='new' && !$topicID))?'topic.inc.php':'helptopics.inc.php';
        break;
    //Departments
    case 'dept': //lazy
    case 'depts':
    //Staff (users, groups and teams)
    case 'grp':
    case 'groups':
    case 'staff':
        $group=null;
        //Tab and Nav options.
        $nav->setTabActive('staff');
        $nav->addSubMenu(array('desc'=>'Staff Members','href'=>'admin.php?t=staff','iconclass'=>'users'));
        $nav->addSubMenu(array('desc'=>'Add New User','href'=>'admin.php?t=staff&a=new','iconclass'=>'newuser'));
        $nav->addSubMenu(array('desc'=>'User Groups','href'=>'admin.php?t=groups','iconclass'=>'groups'));
        $nav->addSubMenu(array('desc'=>'Add New Group','href'=>'admin.php?t=groups&a=new','iconclass'=>'newgroup'));
        $nav->addSubMenu(array('desc'=>'Departments','href'=>'admin.php?t=depts','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Add New Dept.','href'=>'admin.php?t=depts&a=new','iconclass'=>'newDepartment'));
        $nav->addSubMenu(array('desc'=>'MFA','href'=>'admin_mfa_wrapper.php?action=edit&id=1','iconclass'=>'settings','title'=>'Configuration MFA'));
        $page='';
        switch($thistab){
            case 'grp':
            case 'groups':
                if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['group_id']) && is_numeric($id)) {
                    $res=db_query('SELECT * FROM '.GROUP_TABLE.' WHERE group_id='.db_input($id));
                    if(!$res or !db_num_rows($res) or !($group=db_fetch_array($res)))
                        $errors['err']='Unable to fetch info on group ID#'.$id;
                }
                $page=($group or ($_REQUEST['a']=='new' && !$gID))?'group.inc.php':'groups.inc.php';
                break;
            case 'staff':
                $page='staffmembers.inc.php';
                if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['staff_id']) && is_numeric($id)) {
                    $staff = new Staff($id);
                    if(!$staff || !is_object($staff) || $staff->getId()!=$id) {
                        $staff=null;
                        $errors['err']='Unable to fetch info on rep ID#'.$id;
                    }
                }
                $page=($staff or ($_REQUEST['a']=='new' && !$uID))?'staff.inc.php':'staffmembers.inc.php';
                break;
            case 'depts':
                $dept=null;
        		if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['dept_id']) && is_numeric($id)) {
            		$dept= new Dept($id);
            		if(!$dept || !$dept->getId()) {
                		$dept=null;
                		$errors['err']='Unable to fetch info on Dept ID#'.$id;
            		}
        		}
        		$page=($dept or ($_REQUEST['a']=='new' && !$deptID))?'dept.inc.php':'depts.inc.php';
                break;
            default:
                $page='staffmembers.inc.php';
        }
        break;
    /*#olfak
	//Departments
    case 'dept': //lazy
    case 'depts':
        $dept=null;
        if(($id=$_REQUEST['id']?$_REQUEST['id']:$_POST['dept_id']) && is_numeric($id)) {
            $dept= new Dept($id);
            if(!$dept || !$dept->getId()) {
                $dept=null;
                $errors['err']='Unable to fetch info on Dept ID#'.$id;
            }
        }
        $page=($dept or ($_REQUEST['a']=='new' && !$deptID))?'dept.inc.php':'depts.inc.php';
        $nav->setTabActive('depts');
        $nav->addSubMenu(array('desc'=>'Departments','href'=>'admin.php?t=depts','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Add New Dept.','href'=>'admin.php?t=depts&a=new','iconclass'=>'newDepartment'));
        break;*/
    case 'clients':
        $clients=null;
		$id=$_REQUEST['id'];
        $page='clients.inc.php';
        $nav->setTabActive('clients');
        $nav->addSubMenu(array('desc'=>'Clients','href'=>'admin.php?t=clients','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Contacts Report','href'=>'admin.php?t=clients&a=contacts','iconclass'=>'closedTickets'));
        $nav->addSubMenu(array('desc'=>'Add New Client','href'=>'admin.php?t=clients&a=new','iconclass'=>'newDepartment'));
        $nav->addSubMenu(array('desc'=>'Client Manager','href'=>'admin.php?t=clients&a=manager','iconclass'=>'preferences'));
        $nav->addSubMenu(array('desc'=>'Service Plans','href'=>'admin.php?t=clients&a=plans','iconclass'=>'users'));
        //$nav->addSubMenu(array('desc'=>'GFI Parser','href'=>'admin.php?t=clients&a=gfi','iconclass'=>'preferences'));
        break;
    case 'reports':
        $clients=null;
		$id=$_REQUEST['id'];
        $page='reports.inc.php';
        $nav->setTabActive('reports');
        $nav->addSubMenu(array('desc'=>'Ticket External Report','href'=>'admin.php?t=reports&a=external','iconclass'=>'newDepartment'));
        $nav->addSubMenu(array('desc'=>'Ticket Internal Report','href'=>'admin.php?t=reports&a=internal','iconclass'=>'closedTickets'));
        $nav->addSubMenu(array('desc'=>'Clients Report','href'=>'admin.php?t=reports&a=client','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Staff Members Report','href'=>'admin.php?t=reports&a=staff','iconclass'=>'users'));
        $nav->addSubMenu(array('desc'=>'Miscellaneous','href'=>'admin.php?t=reports&a=miscellaneous','iconclass'=>'preferences'));
        $nav->addSubMenu(array('desc'=>'Service Plans Report','href'=>'admin.php?t=reports&a=services','iconclass'=>'newTicket'));
        break;
    case 'invoicing':
        $clients=null;
		$id=$_REQUEST['id'];
        
        // Gestion de l'action update_field pour les champs éditables
        if($_REQUEST['a'] == 'update_field' && $_POST) {
            $field = $_POST['field'];
            $value = $_POST['value'];
            $client_id = $_POST['client_id'];
            
            // Validation des champs autorisés
            $allowed_fields = array('voip', 'guardz', 'storage');
            if(in_array($field, $allowed_fields) && $client_id) {
                $sql = 'UPDATE '.CLIENT_TABLE.' SET '.$field.'='.db_input($value).' WHERE client_id="'.$client_id.'"';
                if(db_query($sql)) {
                    echo 'success';
                } else {
                    echo 'error';
                }
            } else {
                echo 'invalid_field';
            }
            exit;
        }
        
        // Hack pour charger directement monthly_update.inc.php si action=monthly
        if($_REQUEST['a'] == 'monthly') {
            $page='monthly_update.inc.php';
        } else {
            $page='invoicing.inc.php';
        }
        $nav->setTabActive('invoicing');
        $nav->addSubMenu(array('desc'=>'New Invoice','href'=>'admin.php?t=invoicing&a=new','iconclass'=>'newTicket'));
        $nav->addSubMenu(array('desc'=>'Invoice Reports','href'=>'admin.php?t=invoicing&a=browse','iconclass'=>'closedTickets'));
        $nav->addSubMenu(array('desc'=>'To Invoice','href'=>'admin.php?t=invoicing&a=to_invoice','iconclass'=>'newDepartment'));
        $nav->addSubMenu(array('desc'=>'Edit Invoice','href'=>'admin.php?t=invoicing&a=edit','iconclass'=>'preferences'));
        $nav->addSubMenu(array('desc'=>'Invoices List','href'=>'admin.php?t=invoicing&a=list','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Monthly update','href'=>'admin.php?t=invoicing&a=monthly','iconclass'=>'users'));
        $nav->addSubMenu(array('desc'=>'ATERA','href'=>'admin.php?t=invoicing&a=atera','iconclass'=>'users'));
        $nav->addSubMenu(array('desc'=>'Flat Rate','href'=>'admin.php?t=invoicing&a=flaterate_check','iconclass'=>'groups'));
        $nav->addSubMenu(array('desc'=>'Verification','href'=>'admin.php?t=invoicing&a=verification','iconclass'=>'preferences'));
        break;
    case 'statistics':
        $nav->setTabActive('statistics');
        $nav->addSubMenu(array('desc'=>'Client Statistics Global','href'=>'admin.php?t=statistics','iconclass'=>'departments'));
        $nav->addSubMenu(array('desc'=>'Client Statistics Solo','href'=>'admin.php?t=statistics&a=client_solo','iconclass'=>'user'));
        $nav->addSubMenu(array('desc'=>'Technician Statistics Global','href'=>'admin.php?t=statistics&a=technicians','iconclass'=>'users'));
        $nav->addSubMenu(array('desc'=>'Technician Statistics Solo','href'=>'admin.php?t=statistics&a=technician_solo','iconclass'=>'user'));
        $page='statistics.inc.php';
        break;
    case 'calendar':
        $nav->setTabActive('calendar');
        $page='calendar.inc.php';
        break;
    case 'cache':
        if(!$thisuser->isAdmin()) {
            $errors['err']='Access Denied';
        } else {
            $cache = new AteraCache();
            
            if($_POST['do'] == 'clear') {
                $client_id = $_POST['client_id'] ?? null;
                if($client_id) {
                    clearAteraCache($client_id);
                    $msg = "Cache cleared for client $client_id";
                } else {
                    clearAteraCache();
                    $msg = "All cache cleared";
                }
            } elseif($_POST['do'] == 'update') {
                $result = $cache->updateAllClients();
                $msg = "Cache updated: {$result['updated']} clients, {$result['errors']} errors";
            } elseif($_POST['do'] == 'cleanup') {
                $cleaned = $cache->cleanupOldCache();
                $msg = "Cache cleanup completed: $cleaned entries removed";
            }
            
            $stats = $cache->getStats();
            $client_stats = $cache->getClientStats();
            
            $page='cache.inc.php';
            $nav->setTabActive('cache');
        }
        break;
    // (default)
    default:
        $page='pref.inc.php';
}
//========================= END ADMIN PAGE LOGIC ==============================//

$inc=($page)?STAFFINC_DIR.$page:'';
//Now lets render the page...
require(STAFFINC_DIR.'header.inc.php');
?>
<div>
    <?if($errors['err']) {?>
        <p align="center" id="errormessage"><?=$errors['err']?></p>
    <?}elseif($msg) {?>
        <p align="center" id="infomessage"><?=$msg?></p>
    <?}elseif($warn) {?>
        <p align="center" id="warnmessage"><?=$warn?></p>
    <?}?>
</div>
<table width="100%" border="0" cellspacing="0" cellpadding="1">
    <tr><td>
        <div style="margin:0 5px 5px 5px;">
        <?
            if($inc && file_exists($inc)){
                require($inc);
            }else{
                ?>
                <p align="center">
                    <font class="error">Problems loading requested admin page. (<?=Format::htmlchars($thistab)?>)</font>
                    <br>Possibly access denied, if you believe this is in error please get technical support.
                </p>
            <?}?>
        </div>
    </td></tr>
</table>
<?
include_once(STAFFINC_DIR.'footer.inc.php');
?>
