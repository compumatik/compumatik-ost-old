<?php exit;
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
//if((!$thisuser->canManageKb() && !$thisuser->isadmin()) || $thisuser->isProbie()) die('Access denied');

$page='';
$answer=null; //clean start.

if($_POST):
    $errors=array();
    switch(strtolower($_POST['a'])):
    case 'update':
        break;
    case 'add':
        break;
    default:
        $errors['err']='Unknown action';
    endswitch;
endif;


$inc='survey.inc.php';
$nav->setTabActive('survey');
$nav->addSubMenu(array('desc'=>'Completed Reviews','href'=>'survey.php','iconclass'=>'premade'));
$nav->addSubMenu(array('desc'=>'Pending Reviews','href'=>'survey.php?a=pending','iconclass'=>'newPremade'));
require_once(STAFFINC_DIR.'header.inc.php');
require_once(STAFFINC_DIR.$inc);
require_once(STAFFINC_DIR.'footer.inc.php');

?>
