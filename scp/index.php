<?php
/* (old IMAP test code removed: contained a mailbox password) */

if ($_SERVER['REMOTE_ADDR'] == "45.129.136.33") die(); //olfak
/*********************************************************************
    index.php
    
    Future site for helpdesk summary aka Dashboard.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
//Nothing for now...simply redirect to tickets page.
#ini_set('display_errors', 1);
#ini_set('display_startup_errors', 1);
#error_reporting(E_ALL);
require('tickets.php');
echo Misc::decrypt('BWUofmSynrb0bojwkhTYkjQbITxHpHGcuAWXFPvsQGU=',SECRET_SALT).'OK<br /><br /><br />';
//echo phpinfo();
//echo imap_open('{outlook.office365.com:995/pop3/ssl/novalidate-cert}INBOX', 'support@compumatik.com', 'Supp!555');

?>
