<?php
/*********************************************************************
    modern.ajax.php

    JSON endpoints for the Modern-look features: presence heartbeat,
    snooze, work timer, saved views, bulk actions, subject change,
    Claude AI summary, onsite board. POST only (CSRF header checked
    by include/class.csrf.php like every other staff POST).
**********************************************************************/
require('staff.inc.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store');

function cm_out($data, $code = 200) {
    if ($code != 200) http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') cm_out(array('error'=>'POST only'), 405);
if (!$thisuser || !$thisuser->isStaff()) cm_out(array('error'=>'Not logged in'), 403);

$a = (string)($_POST['a'] ?? '');
$me = (int)$thisuser->getId();

/* Load a ticket the current tech is allowed to see. */
function cm_ticket($id) {
    global $thisuser;
    $id = (int)$id;
    if ($id <= 0) cm_out(array('error'=>'No ticket'), 400);
    $t = new Ticket($id);
    if (!$t || !$t->getId()) cm_out(array('error'=>'Unknown ticket'), 404);
    if (!$thisuser->isAdmin() && !$thisuser->canAccessDept($t->getDeptId()) && $thisuser->getId() != $t->getStaffId())
        cm_out(array('error'=>'Access denied'), 403);
    return $t;
}

switch ($a) {

    /* ---- presence: heartbeat from the ticket page, returns the other techs on it ---- */
    case 'ping':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        CM::ping($t->getId(), $me, $_POST['mode'] ?? 'viewing');
        CM::markMentionsSeen($me, $t->getId());
        cm_out(array('others'=>CM::others($t->getId(), $me)));

    case 'leave':
        CM::leave((int)($_POST['ticket_id'] ?? 0), $me);
        cm_out(array('ok'=>1));

    /* ---- snooze ---- */
    case 'snooze':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        if (!$t->isOpen()) cm_out(array('error'=>'Only open tickets can be snoozed'), 400);
        $until = CM::snoozeUntil($_POST['when'] ?? '', $_POST['custom'] ?? '');
        if (!$until) cm_out(array('error'=>'Pick a time in the future'), 400);
        CM::snooze($t->getId(), $me, $until);
        $t->logActivity('Ticket snoozed', 'Snoozed by '.$thisuser->getName().' until '.CM::showDb($until, 'D j M Y, H:i'), false);
        cm_out(array('ok'=>1, 'until'=>$until, 'label'=>CM::showDb($until)));

    case 'unsnooze':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        CM::unsnooze($t->getId());
        cm_out(array('ok'=>1));

    /* ---- "Snooze is up" pop-up (every Modern page) ---- */
    case 'snooze_due':
        cm_out(array('due'=>CM::dueSnoozes($me)));

    case 'snooze_ack':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        CM::ackSnooze($t->getId(), $me);
        cm_out(array('ok'=>1, 'due'=>CM::dueSnoozes($me)));

    /* ---- To Do page: private box (scope=mine) and shared team box (scope=shared) ---- */
    case 'todo_get':
        cm_out(array('todo'=>CM::todoGet(($_POST['scope'] ?? '') === 'shared' ? 0 : $me)));

    case 'todo_save':
        $owner = ($_POST['scope'] ?? '') === 'shared' ? 0 : $me;
        list($ok, $row) = CM::todoSave($owner, (string)($_POST['html'] ?? ''), (int)($_POST['version'] ?? 0), $me);
        if (!empty($row['error'])) cm_out(array('error'=>$row['error']), 400);
        cm_out(array('ok'=>$ok ? 1 : 0, 'conflict'=>$ok ? 0 : 1, 'todo'=>$row));

    /* ---- time clock under the DA menu ---- */
    case 'punch':
        cm_out(array('ok'=>1, 'clock'=>CM::punchToggle($me)));

    case 'punch_state':
        cm_out(array('clock'=>CM::punchState($me)));

    /* ---- work timer ---- */
    case 'timer_start':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        CM::timerStart($me, $t->getId());
        $tm = CM::timerGet($me, $t->getId());
        cm_out(array('ok'=>1, 'secs'=>$tm ? $tm['secs'] : 0));

    case 'timer_stop':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        $tm = CM::timerStop($me, $t->getId());
        if (!$tm) cm_out(array('error'=>'No timer running'), 400);
        // round UP to the next 15 minutes (minimum 15) like the Time Log buttons
        $mins = max(15, (int)ceil($tm['secs'] / 900) * 15);
        cm_out(array('ok'=>1, 'secs'=>$tm['secs'], 'started'=>$tm['started'], 'rounded_minutes'=>$mins,
                     'hour'=>intdiv($mins, 60), 'min'=>$mins % 60, 'end'=>date('Y-m-d H:i:s')));

    case 'timer_cancel':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        CM::timerStop($me, $t->getId());
        cm_out(array('ok'=>1));

    /* ---- saved views ---- */
    case 'view_save':
        $name = trim(mb_substr((string)($_POST['name'] ?? ''), 0, 40));
        $q = CM::cleanViewQuery($_POST['query'] ?? '');
        if ($name === '') cm_out(array('error'=>'Give the view a name'), 400);
        if (db_count('SELECT COUNT(*) FROM ost_cm_view WHERE staff_id='.$me) >= 12) cm_out(array('error'=>'Maximum 12 saved views'), 400);
        db_query('INSERT INTO ost_cm_view (staff_id, name, query, sort, created) VALUES ('.$me.','.CM::q($name).','.CM::q($q).', 0, NOW())');
        cm_out(array('ok'=>1));

    case 'view_delete':
        db_query('DELETE FROM ost_cm_view WHERE view_id='.(int)($_POST['view_id'] ?? 0).' AND staff_id='.$me);
        cm_out(array('ok'=>1));

    /* ---- subject change (quick replace) ---- */
    case 'subject':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        if (!$thisuser->canEditTickets() && !($thisuser->isManager() && $t->getDeptId()==$thisuser->getDeptId()) && $t->getStaffId()!=$me)
            cm_out(array('error'=>'You are not allowed to edit this ticket'), 403);
        $new = trim((string)($_POST['subject'] ?? ''));
        if ($new === '') cm_out(array('error'=>'Empty subject'), 400);
        CM::setSubject($t, $new, $thisuser);
        cm_out(array('ok'=>1, 'subject'=>$new));

    /* ---- Claude AI summary ---- */
    case 'ai_summary':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        @set_time_limit(180);
        $err = '';
        $data = CM::aiSummarize($t, $me, $err);
        if (!$data) cm_out(array('error'=>$err ?: 'Failed'), 500);
        cm_out(array('ok'=>1, 'data'=>$data, 'current_subject'=>$t->getSubject()));

    /* ---- onsite board ---- */
    case 'onsite_set':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        $ts = strtotime((string)($_POST['visit_date'] ?? ''));
        if (!$ts) cm_out(array('error'=>'Pick a date'), 400);
        $staff = (int)($_POST['staff_id'] ?? 0);
        db_query('REPLACE INTO ost_cm_onsite (ticket_id, visit_date, staff_id, note, updated) VALUES ('.(int)$t->getId().','.CM::q(date('Y-m-d H:i:s', $ts)).','
            .$staff.','.CM::q(mb_substr((string)($_POST['note'] ?? ''), 0, 250)).', NOW())');
        cm_out(array('ok'=>1));

    case 'onsite_clear':
        $t = cm_ticket($_POST['ticket_id'] ?? 0);
        db_query('DELETE FROM ost_cm_onsite WHERE ticket_id='.(int)$t->getId());
        cm_out(array('ok'=>1));

    /* ---- bulk actions from the ticket list ---- */
    case 'bulk':
        if (!$thisuser->canManageTickets()) cm_out(array('error'=>'You are not allowed to manage tickets in bulk'), 403);
        $ids = array_slice(array_filter(array_map('intval', (array)($_POST['tids'] ?? array()))), 0, 200);
        if (!$ids) cm_out(array('error'=>'No tickets selected'), 400);
        $op = (string)($_POST['op'] ?? '');
        $val = (string)($_POST['value'] ?? '');
        $done = 0;
        foreach ($ids as $id) {
            $t = new Ticket($id);
            if (!$t || !$t->getId()) continue;
            if (!$thisuser->isAdmin() && !$thisuser->canAccessDept($t->getDeptId()) && $me != $t->getStaffId()) continue;
            switch ($op) {
                case 'assign':
                    $sid = (int)$val;
                    if ($sid === -1) $sid = $me;
                    if ($sid > 0 && $t->getStaffId() != $sid) {
                        db_query('UPDATE '.TICKET_TABLE.' SET staff_id='.$sid.', updated=NOW() WHERE ticket_id='.$id);
                        $t->logActivity('Ticket assigned', 'Assigned to '.CM::staffName($sid).' by '.$thisuser->getName().' (bulk)', false);
                        $done++;
                    }
                    break;
                case 'status':
                    if ((int)$val > 0 && $t->setWorkingStatus((int)$val)) $done++;
                    break;
                case 'priority':
                    if ((int)$val >= 1 && (int)$val <= 4 && $t->setPriority((int)$val)) $done++;
                    break;
                case 'snooze':
                    if ($t->isOpen() && ($until = CM::snoozeUntil($val))) {
                        CM::snooze($id, $me, $until);
                        $t->logActivity('Ticket snoozed', 'Snoozed by '.$thisuser->getName().' until '.CM::showDb($until, 'D j M Y, H:i').' (bulk)', false);
                        $done++;
                    }
                    break;
                default:
                    cm_out(array('error'=>'Unknown action'), 400);
            }
        }
        cm_out(array('ok'=>1, 'done'=>$done, 'total'=>count($ids)));
}

cm_out(array('error'=>'Unknown request'), 400);
