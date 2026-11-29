<?php
/*********************************************************************
    kb.php

    Knowledge Base handle

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $ 
**********************************************************************/

require('staff.inc.php');
if((!$thisuser->canManageKb() && !$thisuser->isadmin()) || $thisuser->isProbie()) die('Access denied');

$page='';
$answer=null; //clean start.

if($_POST):
    $errors=array();
    switch(strtolower($_POST['a'])):
    case 'update':
    case 'add':
        if(!$_POST['client_id']) $errors['client_id']='Account required';
        if(!$_POST['title']) $errors['title']='Title required';
        if(!$_POST['description'] && !$_POST['description2'] && !$_POST['description3'] && !$_POST['description4'] && !$_POST['description5'] && !$_POST['description6'] && !$_POST['description7'] && !$_POST['description8']) $errors['description']='Description required';
        if(!$errors){
            
			//$res=db_query('INSERT INTO '.NOTE_TABLE.' (client_id, title, description, description2, description3, description4, created, updated) VALUES ('.db_input($_POST['client_id']).', '.db_input(Format::striptags($_POST['title'])).', '.db_input(Format::striptags($_POST['description'])).', '.db_input(Format::striptags($_POST['description2'])).', '.db_input(Format::striptags($_POST['description3'])).', '.db_input(Format::striptags($_POST['description4'])).', NOW(), NOW()) ON DUPLICATE KEY UPDATE updated=NOW(), title='.db_input(Format::striptags($_POST['title'])).', description='.db_input(Format::striptags($_POST['description'])).', description2='.db_input(Format::striptags($_POST['description2'])).', description3='.db_input(Format::striptags($_POST['description3'])).', description4='.db_input(Format::striptags($_POST['description4'])).'' );
            
			$res=db_query('INSERT INTO '.NOTE_TABLE.' (client_id, title, description, description2, description3, description4, description5, description6, description7, description8, created, updated) VALUES ('.db_input($_POST['client_id']).', '.db_input(Format::striptags($_POST['title'])).', '.db_input($_POST['description']).', '.db_input($_POST['description2']).', '.db_input($_POST['description3']).', '.db_input($_POST['description4']).', '.db_input($_POST['description5']).', '.db_input($_POST['description6']).', '.db_input($_POST['description7']).', '.db_input($_POST['description8']).', NOW(), NOW()) ON DUPLICATE KEY UPDATE updated=NOW(), title='.db_input(Format::striptags($_POST['title'])).', description='.db_input($_POST['description']).', description2='.db_input($_POST['description2']).', description3='.db_input($_POST['description3']).', description4='.db_input($_POST['description4']).', description5='.db_input($_POST['description5']).', description6='.db_input($_POST['description6']).', description7='.db_input($_POST['description7']).', description8='.db_input($_POST['description8']).'' );
			
            /*if(!$_POST['id']){ //create
				$sql=' (client_id, title, description, created, updated) VALUES ('.db_input($_POST['client_id']).', '.db_input(Format::striptags($_POST['title'])).', '.db_input(Format::striptags($_POST['description'])).', NOW(), NOW())';
                $res=db_query('INSERT INTO '.NOTE_TABLE.' '.$sql.' ');
                if(!$res or !($noteID=db_insert_id()))
                    $errors['err']='Unable to create the note. Internal error';
                else header("location:knowledge.php?msg=Note Successfully Added");
            }else{ //update
				$sql=' SET updated=NOW(), client_id='.db_input($_POST['client_id']). ', title='.db_input(Format::striptags($_POST['title'])).', description='.db_input(Format::striptags($_POST['description']));
                $res=db_query('UPDATE '.NOTE_TABLE.' '.$sql.' WHERE id='.db_input($_POST['id']));
                if($res && db_affected_rows()) header("location:knowledge.php?msg=Note Successfully Updated");
                else $errors['err']='Internal update error occured. Try again';
            }*/
			if($res) header("location:knowledge.php?id=".$_POST['client_id']."&msg=Note Successfully Updated");
            else $errors['err']='Internal update error occured. Try again';
        }else{
			foreach($errors as $value) $errors['err'] .= $value.'<br />';
            $errors['err']=$errors['err']?$errors['err']:'Error(s) occured. Try again';
        }
        break;
    default:
        $errors['err']='Unknown action';
    endswitch;
endif;


$inc='knowledge.inc.php';
$nav->setTabActive('kbase');
$nav->addSubMenu(array('desc'=>'Notes','href'=>'knowledge.php','iconclass'=>'premade'));
$nav->addSubMenu(array('desc'=>'New Note','href'=>'knowledge.php?a=add','iconclass'=>'newPremade'));
require_once(STAFFINC_DIR.'header.inc.php');
require_once(STAFFINC_DIR.$inc);
require_once(STAFFINC_DIR.'footer.inc.php');

?>
