<?php
/*********************************************************************
    login.php

    Handles staff authentication/logins

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
require_once('../main.inc.php');
if(!defined('INCLUDE_DIR')) die('Fatal Error. Kwaheri!');

if(!class_exists('Staff')) require_once(INCLUDE_DIR.'class.staff.php');
if(!class_exists('Mfa')) require_once(INCLUDE_DIR.'class.mfa.php');

// Initialize variables
$errors = array();
$msg = '';

// Fix: Check if session auth structure exists before accessing
if(!isset($_SESSION['_staff'])) $_SESSION['_staff'] = array();
if(!isset($_SESSION['_staff']['auth'])) $_SESSION['_staff']['auth'] = array();

$msg = isset($_SESSION['_staff']['auth']['msg']) ? $_SESSION['_staff']['auth']['msg'] : '';
$msg = $msg ? $msg : 'Authentication Required!';

if($_POST && (!empty($_POST['username']) && !empty($_POST['passwd']))){
    $_SESSION['_staff']['auth']['mfa_pending'] = false;
    $msg='Invalid login ;)';
    
    // Fix: Check if laststrike exists before accessing
    if(isset($_SESSION['_staff']['laststrike']) && $_SESSION['_staff']['laststrike']) {
        if((time()-$_SESSION['_staff']['laststrike'])<$cfg->getStaffLoginTimeout()) {
            $msg='Excessive failed login attempts';
            $errors['err']='You\'ve reached maximum failed login attempts allowed.';
        }else{
            $_SESSION['_staff']['laststrike']=null;
            $_SESSION['_staff']['strikes']=0;
        }
    }
    
    if(!$errors && ($user=new StaffSession($_POST['username'])) && $user->getId() && $user->check_passwd($_POST['passwd'])){
        // Check if MFA is enabled for this user
        if(class_exists('StaffMFA') && StaffMFA::isEnabled($user->getId())) {
            $mfa = new StaffMFA($user->getId());
            $mfa_email = $user->getEmail();
            
            if($mfa->sendCode($mfa_email)) {
                $_SESSION['_staff']['auth']['mfa_pending'] = true;
                $_SESSION['_staff']['auth']['mfa_user_id'] = $user->getId();
                $_SESSION['_staff']['auth']['username'] = $_POST['username'];
                $msg = 'Please check your email for the authentication code';
            } else {
                $errors['err'] = 'Unable to send authentication code. Please try again.';
            }
        } else {
            // No MFA required, proceed with login
            doLogin($user);
        }
    }
    
    if(!isset($_SESSION['_staff']['auth']['mfa_pending']) || !$_SESSION['_staff']['auth']['mfa_pending']) {
        $_SESSION['_staff']['strikes'] = (isset($_SESSION['_staff']['strikes']) ? $_SESSION['_staff']['strikes'] : 0) + 1;
        if(!$errors && $_SESSION['_staff']['strikes']>$cfg->getStaffMaxLogins()) {
            $msg='Access Denied';
            $errors['err']='Forgot your login info? Contact IT Dept.';
            $_SESSION['_staff']['laststrike']=time();
            $alert='Excessive login attempts by a staff member?'."\n".
                   'Username: '.$_POST['username']."\n".'IP: '.$_SERVER['REMOTE_ADDR']."\n".'TIME: '.date('M j, Y, g:i a T')."\n\n".
                   'Attempts #'.$_SESSION['_staff']['strikes']."\n".'Timeout: '.($cfg->getStaffLoginTimeout()/60)." minutes \n\n";
            Sys::log(LOG_ALERT,'Excessive login attempts (staff)',$alert,($cfg->alertONLoginError()));
        
            $alert='Username: '.$_POST['username']."\n".'IP: '.$_SERVER['REMOTE_ADDR'].
                   "\n".'TIME: '.date('M j, Y, g:i a T')."\n\n".'Attempts #'.$_SESSION['_staff']['strikes'];
            Sys::log(LOG_WARNING,'Failed login attempt (staff)',$alert);
        }
    }
} elseif($_POST && !empty($_POST['mfa_code'])) {
    // Verify MFA code
    if(isset($_SESSION['_staff']['auth']['mfa_pending']) && $_SESSION['_staff']['auth']['mfa_pending'] && 
       isset($_SESSION['_staff']['auth']['mfa_user_id']) && $_SESSION['_staff']['auth']['mfa_user_id']) {
        $mfa = new StaffMFA($_SESSION['_staff']['auth']['mfa_user_id']);
        if($mfa->verifyCode($_POST['mfa_code'])) {
            // Enregistrer la vérification MFA réussie
            StaffMFA::recordMFACheck($_SESSION['_staff']['auth']['mfa_user_id']);
            
            $user = new StaffSession($_SESSION['_staff']['auth']['username']);
            doLogin($user);
        } else {
            $msg = 'Invalid authentication code';
            $errors['mfa'] = 'Please try again';
        }
    } else {
        $msg = 'Authentication Required!!';
        $errors['err'] = 'Session expired. Please login again.';
    }
} elseif($_POST && $_POST['do'] == 'resend_mfa') {
    // Resend MFA code
    if(isset($_SESSION['_staff']['auth']['mfa_pending']) && $_SESSION['_staff']['auth']['mfa_pending'] && 
       isset($_SESSION['_staff']['auth']['mfa_user_id']) && $_SESSION['_staff']['auth']['mfa_user_id']) {
        $mfa = new StaffMFA($_SESSION['_staff']['auth']['mfa_user_id']);
        $staff = new Staff($_SESSION['_staff']['auth']['mfa_user_id']);
        $mfa_email = StaffMFA::getMFAEmail($_SESSION['_staff']['auth']['mfa_user_id']) ?: $staff->getEmail();
        
        if($mfa->generateCode() && $mfa->sendCode($mfa_email)) {
            $msg = 'Un nouveau code a été envoyé à votre adresse email';
        } else {
            $msg = 'Erreur lors de l\'envoi du code';
            $errors['err'] = 'Impossible d\'envoyer le code d\'authentification. Veuillez réessayer.';
        }
    } else {
        $msg = 'Authentication Required!!!';
        $errors['err'] = 'Session expired. Please login again.';
    }
}

function doLogin($user) {
    global $cfg, $thisuser;
    
    db_query('UPDATE '.STAFF_TABLE.' SET lastlogin=NOW() WHERE staff_id='.db_input($user->getId()));
    
    // Fix: Check if dest exists before accessing
    $dest = isset($_SESSION['_staff']['auth']['dest']) ? $_SESSION['_staff']['auth']['dest'] : 'index.php';
    
    $_SESSION['_staff']=array();
    $_SESSION['_staff']['userID']=$user->getUserName();
    $user->refreshSession();
    $_SESSION['TZ_OFFSET']=$user->getTZoffset();
    $_SESSION['daylight']=$user->observeDaylight();
    
    // Fix: Set global thisuser before including other files
    $thisuser = $user;
    
    Sys::log(LOG_DEBUG,'Staff login',sprintf("%s logged in [%s]",$user->getUserName(),$_SERVER['REMOTE_ADDR']));
    $dest=($dest && (!strstr($dest,'login.php') && !strstr($dest,'ajax.php')))?$dest:'index.php';
    session_write_close();
    
    // Fix: Only regenerate session ID if session is active
    if(session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id();
    }
    
    @header("Location: $dest");
    require_once('index.php');
    exit;
}

define("OSTSCPINC",TRUE);
$login_err=($_POST)?true:false;
require_once(INCLUDE_DIR.'staff/login.tpl.php');
?>
