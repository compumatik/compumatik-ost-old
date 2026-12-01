<?php
/*********************************************************************
    theme.php

    Switch the staff interface between the Classic and Modern look.
    The choice is saved per staff member (ost_staff.ui_theme).
**********************************************************************/
require('staff.inc.php');

$theme = (isset($_GET['set']) && $_GET['set'] === 'modern') ? 'modern' : 'classic';
db_query('UPDATE '.STAFF_TABLE.' SET ui_theme='.db_input($theme).' WHERE staff_id='.(int)$thisuser->getId());

// Go back to the page we came from, but only to a page of this staff panel.
$back = isset($_GET['back']) ? (string)$_GET['back'] : '';
if (!preg_match('/^[a-z0-9_]+\.php(\?[^\r\n]*)?$/i', $back) || preg_match('/^(theme|logout|login)\.php/i', $back))
    $back = 'index.php';
header('Location: '.$back);
exit;
