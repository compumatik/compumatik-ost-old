<?php
//if(strpos($_SERVER['REMOTE_ADDR'], "45.129.136.33") === 0){ die(); } //olfak
if ($_SERVER['REMOTE_ADDR'] == "45.129.136.33" || $_SERVER['REMOTE_ADDR'] == "141.98.9.25") die(); //olfak
/*********************************************************************
    index.php

    Helpdesk landing page. Please customize it to fit your needs.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
require('client.inc.php');
//We are only showing landing page to users who are not logged in.
if($thisclient && is_object($thisclient) && $thisclient->isValid()) {
	//olfak
	$home = 1;
    
	require('tickets.php');
    exit;
}

require(CLIENTINC_DIR.'header.inc.php');
?>
<section class="cp-hero">
    <h1>How can we help?</h1>
    <p>Every request gets a ticket number so you can follow it and read all our answers in one place.</p>
</section>
<div class="cp-grid2">
    <section class="cp-card">
        <div class="cp-card-icon" aria-hidden="true">&#9993;</div>
        <h2>Open a new ticket</h2>
        <p>Email us with as much detail as you can. A short subject that describes the problem helps us a lot.</p>
        <p><a class="cp-btn cp-btn-primary" href="mailto:support@compumatik.com">Email support@compumatik.com</a></p>
        <p class="cp-small cp-muted">To add to an existing ticket, reply to our email and keep the ticket number in the subject.</p>
    </section>
    <section class="cp-card">
        <div class="cp-card-icon" aria-hidden="true">&#128274;</div>
        <h2>See your tickets</h2>
        <p>Enter your email and we&rsquo;ll send you a 6-digit code to log in. No password needed.</p>
        <form class="cp-form" action="login.php" method="post">
            <input type="hidden" name="a" value="send">
            <label for="cp-home-email">Email address</label>
            <input type="email" id="cp-home-email" name="lemail" autocomplete="email" inputmode="email" required placeholder="you@company.com">
            <button type="submit" class="cp-btn cp-btn-primary cp-btn-block">Email me a code</button>
        </form>
    </section>
</div>
<?require(CLIENTINC_DIR.'footer.inc.php'); ?>
