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
//if(!$thisuser->canManageKb() && !$thisuser->isadmin()) die('Access denied');

$page='';
$answer=null; //clean start.

if($_POST):
    $errors=array();
    switch(strtolower($_POST['a'])):
    /*case 'categories':
		foreach($_POST['categories'] as $c=>$v) if($c) $res=db_query('UPDATE '.KBASE_CATEGORIES_TABLE.' SET title = '.db_input(Format::striptags($_POST['categories'][$c])).', actif = '.db_input($_POST['actif'][$c]?1:0).' WHERE id = '.db_input($c));
		if(strlen($_POST['new'])) $res=db_query('INSERT INTO '.KBASE_CATEGORIES_TABLE.' (title, actif) VALUES ('.db_input(Format::striptags($_POST['new'])).', 1)');
		header("location:kbase.php?a=categories&msg=Categories Successfully Updated");
        break;*/
    case 'edit':
		if($_POST['delete'] && $_POST['id']){
			@db_query('DELETE FROM '.KBASE_TABLE.' WHERE id = '.db_input($_POST['id']));
            header("location:kbase.php?msg=Content Successfully Deleted");
        }elseif($_POST['id']){
        	if(!$_POST['name']) $errors['name']='Name is required';
        	//if(empty($_POST['categories_id'])) $errors['categories_id']='Category is required';
        	if(!$_POST['description']) $errors['description']='Description is required';
        	if(!$errors){
				$res=db_query('UPDATE '.KBASE_TABLE.' SET name = '.db_input(Format::striptags($_POST['name'])).', categories_id = '.db_input(implode(',', $_POST['categories_id'])).', description = '.db_input($_POST['description']).', updated = NOW(), staff_id = '.db_input($thisuser->id).' WHERE id = '.db_input($_POST['id']));
            	if($res) header("location:kbase.php?msg=Content Successfully Updated");
            	else $errors['err']='Internal update error occured. Try again';
        	}else{
				foreach($errors as $value) $errors['err'] .= $value.'<br />';
            	$errors['err']=$errors['err']?$errors['err']:'Error(s) occured. Try again';
        	}
        }
        break;
    case 'add':
        if(!$_POST['name']) $errors['name']='Name is required';
        //if(empty($_POST['categories_id'])) $errors['categories_id']='Category is required';
        if(!$_POST['description']) $errors['description']='Description is required';
        if(!$errors){
			$res=db_query('INSERT INTO '.KBASE_TABLE.' (name, categories_id, description, created, updated, staff_id) VALUES ('.db_input(Format::striptags($_POST['name'])).', '.db_input(implode(',', $_POST['categories_id'])).', '.db_input($_POST['description']).', NOW(), NOW(), '.db_input($thisuser->id).')');
            if($res) header("location:kbase.php?msg=Content Successfully Added");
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


$inc='kbase.inc.php';
$nav->setTabActive('z1_kbase');
$nav->addSubMenu(array('desc'=>'Add New','href'=>'kbase.php?a=add','iconclass'=>'newPremade'));
$nav->addSubMenu(array('desc'=>'Edit','href'=>'kbase.php?a=edit','iconclass'=>'premade'));
//$nav->addSubMenu(array('desc'=>'Categories','href'=>'kbase.php?a=categories','iconclass'=>'Ticket'));
require_once(STAFFINC_DIR.'header.inc.php');
require_once(STAFFINC_DIR.$inc);
require_once(STAFFINC_DIR.'footer.inc.php');

?>
