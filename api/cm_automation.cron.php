<?php
/*********************************************************************
    cm_automation.cron.php   (command line only, every 15 minutes)

    Modern-look automation:
      - Auto-close: open tickets whose work status is "Pending Closure"
        (Admin > Settings > Modern features) with no activity for N days
        get the closing message (emailed if chosen) and are closed.
      - Clean-up of old presence rows and of finished snoozes
        (closed tickets, or never acknowledged in 30 days).
    Does nothing for auto-close until it is turned on in the settings.

    php -d short_open_tag=1 /var/www/ostold/old/api/cm_automation.cron.php
**********************************************************************/
if (PHP_SAPI !== 'cli') { header('HTTP/1.1 403 Forbidden'); exit('Forbidden'); }
// CLI has no web server variables; main.inc.php / Misc expect some
$_SERVER += array('REMOTE_ADDR'=>'127.0.0.1', 'HTTPS'=>'on', 'SERVER_PORT'=>'443', 'SERVER_NAME'=>'localhost', 'HTTP_HOST'=>'localhost', 'SCRIPT_NAME'=>'/api/cm_automation.cron.php');
chdir(__DIR__);
define('ROOT_PATH', '../');
require_once('../main.inc.php');
if (!defined('INCLUDE_DIR')) die('Fatal error');
require_once('../scp/functions.inc.php');
define('STAFFINC_DIR', INCLUDE_DIR.'staff/');
require_once(INCLUDE_DIR.'class.staff.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.dept.php');
require_once(INCLUDE_DIR.'class.email.php');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$dry = in_array('--dry-run', $argv ?? array(), true);
$log = function($m) { echo date('Y-m-d H:i:s').' '.$m."\n"; };

/* Staff member used as the author of automatic replies (postResponse needs a "logged in" staff). */
class CMCronStaff extends Staff {
    function getIP() { return '127.0.0.1'; }
}

// presence rows older than a day
db_query('DELETE FROM ost_cm_presence WHERE last_seen < NOW() - INTERVAL 1 DAY');
// client login codes older than 2 days
require_once(INCLUDE_DIR.'class.clientotp.php');
if (!$dry) ClientOTP::purge();

// snoozes: drop rows of tickets that are closed/gone, and ended snoozes nobody acknowledged in 30 days
if (!$dry) {
    db_query('DELETE sz FROM ost_cm_snooze sz LEFT JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id'
        .' WHERE ticket.ticket_id IS NULL OR ticket.status<>"open" OR sz.until < NOW() - INTERVAL 30 DAY');
}

if (CM::setting('autoclose_enabled') === '1' || $dry) { // --dry-run: show what would close, even while turned off
    $statusId = (int)CM::setting('autoclose_status');
    $days     = max(1, (int)CM::setting('autoclose_days'));
    $staffId  = (int)CM::setting('autoclose_staff');
    $sendMail = CM::setting('autoclose_email') === '1';
    $tpl      = (string)CM::setting('autoclose_message');

    $thisuser = new CMCronStaff($staffId);
    if ((!$staffId || !$thisuser->getId()) && !$dry) {
        $log('auto-close: no valid "Closed by" staff member set - skipped');
    } else {
        $GLOBALS['thisuser'] = $thisuser;
        $res = db_query('SELECT ticket_id, ticketID FROM '.TICKET_TABLE
            .' WHERE status="open" AND working_status='.$statusId
            .' AND GREATEST(updated, IFNULL(lastmessage, created), IFNULL(lastresponse, created), created) < NOW() - INTERVAL '.$days.' DAY'
            .' ORDER BY ticket_id LIMIT 50');
        $n = 0;
        while ($res && ($row = db_fetch_array($res))) {
            $t = new Ticket($row['ticket_id']);
            if (!$t->getId() || !$t->isOpen()) continue;
            $body = str_replace(array('%name', '%ticket', '%subject'),
                                array(CM::h($t->getName()), CM::h($t->getExtId()), CM::h($t->getSubject())), $tpl);
            if ($dry) { $log('auto-close (dry run): would close #'.$t->getExtId()); continue; }
            if (trim(strip_tags($body)) !== '')
                $t->postResponse($t->getLastMsgId2(), $body, 'none', false, $sendMail);
            if ($t->close()) {
                $t->logActivity('Ticket auto-closed', 'Closed automatically after '.$days.' day(s) in "'.getWorkStatus($statusId).'" without activity'
                    .($sendMail ? ' - closing message emailed to the customer.' : '.'), false);
                $n++;
                $log('auto-close: closed #'.$t->getExtId());
            }
        }
        if ($n) $log("auto-close: $n ticket(s) closed");
    }
}
