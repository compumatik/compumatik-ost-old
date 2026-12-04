<?php
/*********************************************************************
    login.php

    Client login (2026-12-04): email address -> 6-digit code by email -> in.
    Replaces the old "email + ticket number" login. Logic in
    include/class.clientotp.php, page in include/client/login.inc.php.

    Based on osTicket 1.6 login.php (Peter Rotich, GPL).
**********************************************************************/
require_once('main.inc.php');
if(!defined('INCLUDE_DIR')) die('Fatal Error');
if(!defined('CLIENTINC_DIR')) define('CLIENTINC_DIR',INCLUDE_DIR.'client/');
if(!defined('OSTCLIENTINC')) define('OSTCLIENTINC',TRUE); //make includes happy

require_once(INCLUDE_DIR.'class.client.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.clientotp.php');

$errors = array();
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$otp = $_SESSION['_client_otp'] ?? array();
if (!empty($_GET['change'])) { $otp = array(); unset($_SESSION['_client_otp']); }

$a = $_POST['a'] ?? '';
// already logged in (e.g. the code form was sent twice): go to the tickets
if (!empty($_SESSION['_client']['userID']) && !empty($_SESSION['_client']['key']) && in_array($a, array('verify', ''), true) && empty($_GET['change'])) {
    $__c = new ClientSession($_SESSION['_client']['userID'], $_SESSION['_client']['key']);
    if ($__c->getId() && $__c->isValid()) { header('Location: tickets.php'); exit; }
}
if (!$a && !empty($_POST['lemail'])) $a = 'send';   // old forms / bookmarks posting lemail

if ($a == 'send' || $a == 'resend') {
    $email = $a == 'resend' ? ($otp['email'] ?? '') : trim((string)($_POST['lemail'] ?? ''));
    $err = ClientOTP::request($email, $ip);
    if ($err === '') {
        $_SESSION['_client_otp'] = $otp = array('email'=>ClientOTP::normEmail($email), 'sent'=>time());
        $msg = $a == 'resend' ? 'A new code is on its way.' : '';
    } elseif ($a == 'resend' || (!empty($otp['email']) && ClientOTP::normEmail($email) == $otp['email'])) {
        $errors['err'] = $err;                   // stay on the code step
    } else {
        $errors['err'] = $err; $otp = array(); unset($_SESSION['_client_otp']);
        $loginEmail = $email;
    }
} elseif ($a == 'verify' && !empty($otp['email'])) {
    $r = ClientOTP::verify($otp['email'], $_POST['code'] ?? '', $ip);
    if (is_array($r)) {
        $email = $otp['email'];
        unset($_SESSION['_client_otp']);
        session_regenerate_id(true);             // new session id at login
        $user = new ClientSession($email, $r['ticket']);
        $_SESSION['_client'] = array();
        $_SESSION['_client']['userID'] = $email;
        $_SESSION['_client']['key']    = $r['ticket'];   // the client session is tied to one of their tickets (old design)
        $_SESSION['_client']['token']  = $user->getSessionToken();
        $_SESSION['_client']['status'] = '1';
        $_SESSION['_client']['email_status'] = '1';
        $_SESSION['TZ_OFFSET'] = $cfg->getTZoffset();
        $_SESSION['daylight']  = $cfg->observeDaylightSaving();
        Sys::log(LOG_DEBUG, 'User login', sprintf('%s logged in with an email code [%s]', $email, $ip));
        header('Location: tickets.php');
        exit;
    }
    $errors['err'] = $r;
} elseif ($a == 'verify') {
    $errors['err'] = 'Your login took too long. Please enter your email again.';
}

// code step: only while the last code can still be valid
$step = (!empty($otp['email']) && time() - (int)$otp['sent'] < ClientOTP::TTL + 60) ? 'code' : 'email';
$loginmsg = '';
require(CLIENTINC_DIR.'header.inc.php');
require(CLIENTINC_DIR.'login.inc.php');
require(CLIENTINC_DIR.'footer.inc.php');
