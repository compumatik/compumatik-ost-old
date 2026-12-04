<?php
/*********************************************************************
    class.clientotp.php

    Client portal login with a 6-digit code sent by email (replaces the
    old "email + ticket number" login, 2026-12-04).

    - A code is only sent to an active contact (ost_contacts.contact_status=1)
      of a company that is not inactive (ost_clients.status<>0) and who has
      at least one ticket the old client session can be tied to.
    - The page always answers the same way ("if this email is registered,
      we sent a code") so the form can't be used to find client emails.
    - Codes: 10 minutes, single use, 5 wrong tries max, stored as an HMAC
      (never in clear). Sending is limited per email and per IP address.
    - Table ost_cm_client_otp (db/migrations/2026-12-04_client_otp.sql).
**********************************************************************/

class ClientOTP {

    const TTL          = 600;   // seconds a code is valid
    const MAX_TRIES    = 5;     // wrong codes before the code is cancelled
    const RESEND_AFTER = 60;    // seconds between two codes for the same email
    const MAX_PER_HOUR = 5;     // codes per email per hour
    const MAX_IP_HOUR  = 20;    // codes per IP address per hour

    static function q($v) { return "'".db_real_escape((string)$v)."'"; }

    static function normEmail($email) { return strtolower(trim((string)$email)); }

    static function hash($email, $code) {
        return hash_hmac('sha256', self::normEmail($email).'|'.$code, defined('SECRET_SALT') ? SECRET_SALT : 'ost-client-otp');
    }

    /* Ticket number the client session is tied to (the old login used one), or null if
       this email may not log in: active contact, active company, at least one ticket. */
    static function sessionTicket($email) {
        $e = self::normEmail($email);
        if (!Validator::is_email($e)) return null;
        $ok = db_count('SELECT COUNT(*) FROM '.CONTACT_TABLE.' c LEFT JOIN '.CLIENT_TABLE.' cl ON cl.client_id=c.client_id'
            .' WHERE c.contact_email='.self::q($e).' AND c.contact_status="1" AND (cl.client_id IS NULL OR cl.status IS NULL OR cl.status<>"0")');
        if (!$ok) return null;
        // own latest ticket
        $res = db_query('SELECT ticket_id, ticketID FROM '.TICKET_TABLE.' WHERE email='.self::q($e).' ORDER BY created DESC LIMIT 1');
        if ($res && ($r = db_fetch_array($res))) return $r['ticketID'];
        // company manager without own tickets: latest ticket of one of their companies
        if (($ids = getStaffLevel($e))) {
            $ids = implode(',', array_filter(array_map('intval', explode(',', $ids))));
            if ($ids) {
                $res = db_query('SELECT ticket_id, ticketID FROM '.TICKET_TABLE.' WHERE client_id IN ('.$ids.') ORDER BY created DESC LIMIT 1');
                if ($res && ($r = db_fetch_array($res))) return $r['ticketID'];
            }
        }
        return null;
    }

    /* Ask for a code. Returns '' when the (generic) "code sent" page should show,
       or an error text for rate limits (same text whether the email exists or not). */
    static function request($email, $ip) {
        $e = self::normEmail($email);
        if (!Validator::is_email($e)) return 'Please enter a valid email address.';
        $ipCount = db_count('SELECT COUNT(*) FROM ost_cm_client_otp WHERE ip='.self::q($ip).' AND created > NOW() - INTERVAL 1 HOUR');
        if ($ipCount >= self::MAX_IP_HOUR) return 'Too many requests from your network. Please try again in an hour.';
        $last = db_count('SELECT IFNULL(MAX(UNIX_TIMESTAMP(created)),0) FROM ost_cm_client_otp WHERE email='.self::q($e));
        $hour = db_count('SELECT COUNT(*) FROM ost_cm_client_otp WHERE email='.self::q($e).' AND created > NOW() - INTERVAL 1 HOUR');
        $dbNow = db_count('SELECT UNIX_TIMESTAMP()');
        if ($last && $dbNow - $last < self::RESEND_AFTER) return 'A code was just sent. Please wait a minute before asking for a new one.';
        if ($hour >= self::MAX_PER_HOUR) return 'Too many codes asked for this email. Please try again in an hour.';

        $ticket = self::sessionTicket($e);
        // a row is written either way (rate limits work the same for unknown emails); only real clients get mail
        $code = $ticket ? sprintf('%06d', random_int(0, 999999)) : '';
        db_query('UPDATE ost_cm_client_otp SET used=1 WHERE email='.self::q($e).' AND used=0');   // older codes stop working
        db_query('INSERT INTO ost_cm_client_otp (email, code_hash, created, expires, ip, valid) VALUES ('
            .self::q($e).','.self::q($ticket ? self::hash($e, $code) : '').', NOW(), NOW() + INTERVAL '.self::TTL.' SECOND,'.self::q($ip).','.($ticket ? 1 : 0).')');
        if ($ticket) {
            self::mail($e, $code);
            Sys::log(LOG_DEBUG, 'Client login code sent', $e.' ['.$ip.']');
        } else {
            Sys::log(LOG_WARNING, 'Client login code refused', $e.' is not an active client contact ['.$ip.']');
        }
        return '';
    }

    /* Check a code. Returns the ticket number for the session, or an error text. */
    static function verify($email, $code, $ip) {
        $e = self::normEmail($email);
        $code = preg_replace('/\D/', '', (string)$code);
        $res = db_query('SELECT id, code_hash, attempts, valid, UNIX_TIMESTAMP(expires) - UNIX_TIMESTAMP() AS left_s FROM ost_cm_client_otp'
            .' WHERE email='.self::q($e).' AND used=0 ORDER BY id DESC LIMIT 1');
        $row = ($res && ($r = db_fetch_array($res))) ? $r : null;
        if (!$row || (int)$row['left_s'] <= 0) return 'This code has expired. Please ask for a new one.';
        if ((int)$row['attempts'] >= self::MAX_TRIES) return 'Too many wrong codes. Please ask for a new one.';
        db_query('UPDATE ost_cm_client_otp SET attempts=attempts+1 WHERE id='.(int)$row['id']);
        if (strlen($code) != 6 || !$row['valid'] || !hash_equals((string)$row['code_hash'], self::hash($e, $code))) {
            $left = self::MAX_TRIES - (int)$row['attempts'] - 1;
            Sys::log(LOG_WARNING, 'Failed login attempt (client)', $e.' wrong code ['.$ip.']');
            if ($left <= 0) { db_query('UPDATE ost_cm_client_otp SET used=1 WHERE id='.(int)$row['id']); return 'Too many wrong codes. Please ask for a new one.'; }
            return 'That code is not right. '.$left.' tr'.($left == 1 ? 'y' : 'ies').' left.';
        }
        db_query('UPDATE ost_cm_client_otp SET used=1 WHERE id='.(int)$row['id']);
        $ticket = self::sessionTicket($e);   // check again: contact may have been turned off meanwhile
        if (!$ticket) return 'Your access is not active. Please contact Compumatik.';
        return array('ticket'=>$ticket);
    }

    static function mail($email, $code) {
        global $cfg;
        if (!$cfg || !($mailer = $cfg->getDefaultEmail())) return false;
        $body = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:15px;color:#1E293B">'
              .'<p>Hello,</p><p>Here is your code to log in to the Compumatik support center:</p>'
              .'<p style="font-size:30px;font-weight:bold;letter-spacing:6px;color:#015A92;margin:18px 0">'.$code.'</p>'
              .'<p>It works once and expires in 10 minutes.</p>'
              .'<p style="color:#5B6676;font-size:13px">If you did not ask for this code, you can ignore this email: nobody can log in without it.</p></div>';
        $GLOBALS['__cm_internal_mail'] = true;   // no marketing signature on login codes
        $ok = $mailer->send($email, $code.' is your Compumatik support login code', $body);
        $GLOBALS['__cm_internal_mail'] = false;
        return $ok;
    }

    /* Old rows (cron) */
    static function purge() {
        db_query('DELETE FROM ost_cm_client_otp WHERE created < NOW() - INTERVAL 2 DAY');
    }
}
?>
