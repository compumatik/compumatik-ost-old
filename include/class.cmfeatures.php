<?php
/*********************************************************************
    class.cmfeatures.php

    Compumatik features for the Modern look (2026-12):
      - feature settings (ost_cm_setting)
      - "another tech is on this ticket" presence
      - snooze, work timer, saved views, @mentions
      - response / resolution targets per priority (SLA)
      - email signature on outgoing mail
      - onsite visits board, Claude AI ticket summary

    Tables come from db/migrations/2026-12-02_modern_features.sql.
    NOTE: db_query() adds DISTINCT to every leading SELECT, so the
    queries below always select a unique id column.
**********************************************************************/

class CM {

    /* ---------------- settings ---------------- */

    static $defaults = array(
        // Response / resolution targets in hours, per priority id (1 low, 2 normal, 3 high, 4 emergency)
        'sla_enabled'      => '1',
        // first-reply defaults = the due times the code already sets per priority (Ticket::setPriority)
        'sla_first_1'      => '6',  'sla_first_2' => '2',  'sla_first_3' => '0.5','sla_first_4' => '0.25',
        'sla_resolve_1'    => '120','sla_resolve_2' => '72','sla_resolve_3' => '24','sla_resolve_4' => '8',
        'sla_skip_status'  => '4,10,12,9,39',   // waiting on customer / approval / parts / onsite / hold: clock paused
        // Auto-close of "Pending Closure" tickets
        'autoclose_enabled'=> '0',
        'autoclose_status' => '34',
        'autoclose_days'   => '5',
        'autoclose_staff'  => '',
        'autoclose_email'  => '1',
        'autoclose_message'=> "<p>Hello %name,</p>\n<p>We haven't heard back from you, so we are closing ticket #%ticket (%subject).</p>\n<p>If the problem is not solved, simply reply to this email and the ticket will reopen.</p>\n<p>Thank you,<br>Compumatik support</p>",
        // Signature added to outgoing email
        'signature_enabled'=> '0',
        'signature_scope'  => 'customers',      // customers | all
        'signature_html'   => '',
        // Claude AI
        'ai_enabled'       => '0',
        'ai_api_key'       => '',
        'ai_model'         => 'claude-opus-5-5',
    );

    static function setting($name) {
        static $cache = null;
        if ($cache === null) {
            $cache = array();
            if (($res = @db_query('SELECT name, value FROM ost_cm_setting')))
                while ($row = db_fetch_row($res)) $cache[$row[0]] = $row[1];
        }
        if (array_key_exists($name, $cache)) return $cache[$name];
        return self::$defaults[$name] ?? '';
    }

    static function saveSetting($name, $value) {
        return db_query('INSERT INTO ost_cm_setting (name, value, updated) VALUES ('.db_input($name).','.self::q($value).', NOW())'
            .' ON DUPLICATE KEY UPDATE value=VALUES(value), updated=NOW()');
    }

    /* Quote a value WITHOUT db_input() (db_input strips HTML from editors and returns bare numbers). */
    static function q($v) {
        return "'".db_real_escape((string)$v)."'";
    }

    static function dbNow() {
        static $now = null;
        if ($now === null) {
            $r = db_query('SELECT 1 AS id, NOW()');
            $row = $r ? db_fetch_row($r) : null;
            $now = $row ? strtotime($row[1]) : time();
        }
        return $now;
    }

    /* The DB clock (MySQL NOW(), UTC here) and PHP's clock (America/New_York) differ.
       dbOffset() = seconds to add to a PHP timestamp to get DB time (rounded to 15 min). */
    static function dbOffset() {
        static $off = null;
        if ($off === null) $off = (int)(round((self::dbNow() - time()) / 900) * 900);
        return $off;
    }
    /* PHP-local timestamp -> 'Y-m-d H:i:s' in DB time */
    static function toDb($ts) { return date('Y-m-d H:i:s', $ts + self::dbOffset()); }
    /* DB datetime string (or DB-time timestamp) -> PHP-local timestamp, for display */
    static function fromDb($v) { $t = is_numeric($v) ? (int)$v : strtotime((string)$v); return $t ? $t - self::dbOffset() : 0; }
    static function showDb($v, $fmt = 'D j M, H:i') { $t = self::fromDb($v); return $t ? date($fmt, $t) : ''; }

    static function isModern() { return defined('UI_MODERN') && UI_MODERN; }

    static function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

    /* "2h 15m", "3d 4h" */
    static function span($seconds) {
        $s = abs((int)$seconds);
        if ($s < 3600)  return max(1, round($s/60)).'m';
        if ($s < 86400) { $h = floor($s/3600); $m = round(($s%3600)/60); return $h.'h'.($m ? ' '.$m.'m' : ''); }
        $d = floor($s/86400); $h = round(($s%86400)/3600); return $d.'d'.($h ? ' '.$h.'h' : '');
    }

    static function staffName($id) {
        $row = db_cached_row(STAFF_TABLE, 'staff_id', $id);
        return $row ? trim($row['firstname'].' '.$row['lastname']) : '';
    }

    /* ---------------- presence: who else is on the ticket ---------------- */

    static function ping($ticketId, $staffId, $mode) {
        $mode = ($mode === 'replying') ? 'replying' : 'viewing';
        db_query('INSERT INTO ost_cm_presence (ticket_id, staff_id, mode, since, last_seen) VALUES ('
            .(int)$ticketId.','.(int)$staffId.",'$mode', NOW(), NOW())"
            ." ON DUPLICATE KEY UPDATE since=IF(mode<>VALUES(mode) OR last_seen<NOW()-INTERVAL 2 MINUTE, NOW(), since), mode=VALUES(mode), last_seen=NOW()");
        if (mt_rand(1, 50) === 1) db_query('DELETE FROM ost_cm_presence WHERE last_seen < NOW() - INTERVAL 1 DAY');
    }

    static function leave($ticketId, $staffId) {
        db_query('DELETE FROM ost_cm_presence WHERE ticket_id='.(int)$ticketId.' AND staff_id='.(int)$staffId);
    }

    /* Other techs on this ticket right now: viewers/repliers (last 45 s) + whoever pressed ON IT. */
    static function others($ticketId, $myId) {
        $out = array();
        $res = db_query('SELECT staff_id, mode, TIMESTAMPDIFF(SECOND, since, NOW()) AS secs FROM ost_cm_presence'
            .' WHERE ticket_id='.(int)$ticketId.' AND staff_id<>'.(int)$myId.' AND last_seen > NOW() - INTERVAL 45 SECOND');
        while ($res && ($r = db_fetch_array($res)))
            $out[(int)$r['staff_id']] = array('name'=>self::staffName($r['staff_id']), 'mode'=>$r['mode'], 'secs'=>(int)$r['secs'], 'onit'=>false);
        $res = db_query('SELECT ticket_id, staff_id FROM '.TIME_WORKING_TABLE.' WHERE ticket_id='.(int)$ticketId.' AND staff_id<>'.(int)$myId);
        while ($res && ($r = db_fetch_array($res))) {
            $sid = (int)$r['staff_id'];
            if (!$sid) continue;
            if (!isset($out[$sid])) $out[$sid] = array('name'=>self::staffName($sid), 'mode'=>'', 'secs'=>0, 'onit'=>true);
            else $out[$sid]['onit'] = true;
        }
        return array_values($out);
    }

    /* For the list: ticket_id => [names] of techs that have it open now. */
    static function presenceForTickets(array $ids) {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) return array();
        $out = array();
        $res = db_query('SELECT ticket_id, staff_id, mode FROM ost_cm_presence WHERE ticket_id IN ('.implode(',', $ids).') AND last_seen > NOW() - INTERVAL 45 SECOND');
        while ($res && ($r = db_fetch_array($res)))
            $out[(int)$r['ticket_id']][] = self::staffName($r['staff_id']).($r['mode']=='replying' ? ' (replying)' : '');
        return $out;
    }

    /* ---------------- snooze ---------------- */

    static function snooze($ticketId, $staffId, $until) {
        return db_query('INSERT INTO ost_cm_snooze (ticket_id, until, staff_id, created) VALUES ('.(int)$ticketId.','.self::q($until).','.(int)$staffId.', NOW())'
            .' ON DUPLICATE KEY UPDATE until=VALUES(until), staff_id=VALUES(staff_id), created=NOW()');
    }

    static function unsnooze($ticketId) {
        return db_query('DELETE FROM ost_cm_snooze WHERE ticket_id='.(int)$ticketId);
    }

    /* Active snooze row or null. A customer message after the snooze wakes the ticket up. */
    static function getSnooze($ticketId) {
        $res = db_query('SELECT s.ticket_id, s.until, s.staff_id, s.created FROM ost_cm_snooze s JOIN '.TICKET_TABLE.' t ON t.ticket_id=s.ticket_id'
            .' WHERE s.ticket_id='.(int)$ticketId.' AND s.until > NOW() AND (t.lastmessage IS NULL OR t.lastmessage <= s.created) AND t.status="open"');
        return ($res && ($r = db_fetch_array($res))) ? $r : null;
    }

    /* SQL condition (alias `ticket`) that hides snoozed tickets. */
    static function sqlNotSnoozed() {
        return ' AND NOT EXISTS (SELECT 1 FROM ost_cm_snooze sz WHERE sz.ticket_id=ticket.ticket_id AND sz.until > NOW()'
              .' AND (ticket.lastmessage IS NULL OR ticket.lastmessage <= sz.created)) ';
    }

    static function sqlOnlySnoozed() {
        return ' AND EXISTS (SELECT 1 FROM ost_cm_snooze sz WHERE sz.ticket_id=ticket.ticket_id AND sz.until > NOW()'
              .' AND (ticket.lastmessage IS NULL OR ticket.lastmessage <= sz.created)) ';
    }

    static function snoozeMap(array $ids) {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) return array();
        $out = array();
        // same rule as sqlNotSnoozed(): a customer message after the snooze ends it early
        $res = db_query('SELECT sz.ticket_id, sz.until FROM ost_cm_snooze sz JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id'
            .' WHERE sz.ticket_id IN ('.implode(',', $ids).') AND sz.until > NOW() AND (ticket.lastmessage IS NULL OR ticket.lastmessage <= sz.created)');
        while ($res && ($r = db_fetch_row($res))) $out[(int)$r[0]] = $r[1];
        return $out;
    }

    /* Snoozes of this tech that have ended (time up, or the customer wrote) and are not
       acknowledged yet. The row stays in ost_cm_snooze until the tech clicks OK in the
       "Snooze is up" pop-up (or presses "Wake up now"); the cron removes leftovers. */
    static function dueSnoozes($staffId) {
        $out = array();
        $res = db_query('SELECT sz.ticket_id, ticket.ticketID, ticket.subject, ticket.name, sz.until, sz.created,'
            .' IF(ticket.lastmessage IS NOT NULL AND ticket.lastmessage > sz.created AND sz.until > NOW(), 1, 0) AS customer'
            .' FROM ost_cm_snooze sz JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id'
            .' WHERE sz.staff_id='.(int)$staffId.' AND ticket.status="open"'
            .' AND (sz.until <= NOW() OR (ticket.lastmessage IS NOT NULL AND ticket.lastmessage > sz.created))'
            .' ORDER BY sz.until LIMIT 20');
        while ($res && ($r = db_fetch_array($res)))
            $out[] = array('ticket_id'=>(int)$r['ticket_id'], 'number'=>$r['ticketID'], 'subject'=>$r['subject'], 'client'=>$r['name'],
                           'until'=>self::showDb($r['until']), 'customer'=>(int)$r['customer']);
        return $out;
    }

    /* "OK, got it" in the pop-up: only removes the row if it is really over (not re-snoozed meanwhile). */
    static function ackSnooze($ticketId, $staffId) {
        return db_query('DELETE sz FROM ost_cm_snooze sz JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id'
            .' WHERE sz.ticket_id='.(int)$ticketId.' AND sz.staff_id='.(int)$staffId
            .' AND (sz.until <= NOW() OR (ticket.lastmessage IS NOT NULL AND ticket.lastmessage > sz.created) OR ticket.status<>"open")');
    }

    /* Turn a snooze choice (local time) into a datetime in DB time (compared with NOW()). */
    static function snoozeUntil($choice, $custom = '') {
        $now = time();
        switch ($choice) {
            case '15m':      $t = $now + 900; break;
            case '1h':       $t = $now + 3600; break;
            case '4h':       $t = $now + 4*3600; break;
            case 'tomorrow': $t = strtotime('tomorrow 08:00', $now); break;
            case 'monday':   $t = strtotime('next monday 08:00', $now); break;
            case 'week':     $t = strtotime(date('Y-m-d', $now + 7*86400).' 08:00'); break;
            case 'custom':   $t = strtotime((string)$custom); if (!$t || $t <= $now) return null; break;
            default: return null;
        }
        return self::toDb($t);
    }

    /* ---------------- timer ---------------- */

    static function timerStart($staffId, $ticketId) {
        return db_query('INSERT IGNORE INTO ost_cm_timer (staff_id, ticket_id, started) VALUES ('.(int)$staffId.','.(int)$ticketId.', NOW())');
    }

    /* Returns seconds elapsed (0 if no timer) and removes the timer when $stop. */
    static function timerGet($staffId, $ticketId) {
        $res = db_query('SELECT ticket_id, started, TIMESTAMPDIFF(SECOND, started, NOW()) FROM ost_cm_timer WHERE staff_id='.(int)$staffId.' AND ticket_id='.(int)$ticketId);
        $r = $res ? db_fetch_row($res) : null;
        return $r ? array('started'=>$r[1], 'secs'=>(int)$r[2]) : null;
    }

    /* Running work timers on these tickets (any tech): ticket_id => [ [staff_id, name, secs], ... ] */
    static function timerMap(array $ids) {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) return array();
        $out = array();
        $res = db_query('SELECT ticket_id, staff_id, TIMESTAMPDIFF(SECOND, started, NOW()) AS secs FROM ost_cm_timer WHERE ticket_id IN ('.implode(',', $ids).') ORDER BY started');
        while ($res && ($r = db_fetch_array($res)))
            $out[(int)$r['ticket_id']][] = array((int)$r['staff_id'], self::staffName($r['staff_id']), max(0, (int)$r['secs']));
        return $out;
    }

    static function timerStop($staffId, $ticketId) {
        $t = self::timerGet($staffId, $ticketId);
        db_query('DELETE FROM ost_cm_timer WHERE staff_id='.(int)$staffId.' AND ticket_id='.(int)$ticketId);
        return $t;
    }

    static function myRunningTimers($staffId) {
        $out = array();
        $res = db_query('SELECT tm.ticket_id, t.ticketID, t.subject, TIMESTAMPDIFF(SECOND, tm.started, NOW()) AS secs FROM ost_cm_timer tm JOIN '.TICKET_TABLE.' t ON t.ticket_id=tm.ticket_id WHERE tm.staff_id='.(int)$staffId.' ORDER BY tm.started');
        while ($res && ($r = db_fetch_array($res))) $out[] = $r;
        return $out;
    }

    /* My snoozed tickets that are still asleep (top bar chips), soonest first. */
    static function mySnoozes($staffId) {
        $out = array();
        $res = db_query('SELECT sz.ticket_id, ticket.ticketID, ticket.subject, ticket.name, client.account_name, sz.until FROM ost_cm_snooze sz JOIN '.TICKET_TABLE.' ticket ON ticket.ticket_id=sz.ticket_id'
            .' LEFT JOIN '.CLIENT_TABLE.' client ON client.client_id=ticket.client_id'
            .' WHERE sz.staff_id='.(int)$staffId.' AND ticket.status="open" AND sz.until > NOW()'
            .' AND (ticket.lastmessage IS NULL OR ticket.lastmessage <= sz.created) ORDER BY sz.until');
        while ($res && ($r = db_fetch_array($res))) $out[] = $r;
        return $out;
    }

    /* "45s", "12m 05s", "2h 05m", "3d 4h" — time left on a snooze chip (same format as the JS countdown) */
    static function countdown($secs, $noSeconds = false) {
        $s = max(0, (int)$secs);
        if ($s < 60)    return $s.'s';
        if ($s < 3600)  return $noSeconds ? ceil($s/60).'m' : floor($s/60).'m '.sprintf('%02d', $s%60).'s';
        if ($s < 86400) return floor($s/3600).'h '.sprintf('%02d', floor(($s%3600)/60)).'m';
        return floor($s/86400).'d '.floor(($s%86400)/3600).'h';
    }

    /* ---------------- response / resolution targets ---------------- */

    /* Returns null, or array(kind=>'reply'|'resolve', due=>unix, left=>seconds (negative = late), paused=>bool) */
    static function sla($row, $now = null) {
        if (self::setting('sla_enabled') !== '1') return null;
        if (strcasecmp($row['status'] ?? 'open', 'open')) return null;
        $now = $now ?: self::dbNow();
        $pri = (int)($row['priority_id'] ?? 2);
        $created = strtotime($row['created']);
        if (!$created) return null;
        $paused = in_array((string)(int)($row['working_status'] ?? 0), array_map('trim', explode(',', self::setting('sla_skip_status'))), true);
        // Reply target only when the customer is waiting on us: a ticket the customer sent (Email/Web),
        // or a customer message that came after our last reply. Phone / staff-made tickets only get the solve target.
        $custWrote = !empty($row['lastmessage']) && !empty($row['lastresponse']) && strtotime($row['lastmessage']) > strtotime($row['lastresponse']);
        $fromCust  = in_array(($row['source'] ?? ''), array('Email', 'Web'), true);
        if (empty($row['isanswered']) && ($custWrote || ($fromCust && empty($row['lastresponse'])))) {
            $start = $custWrote ? strtotime($row['lastmessage']) : $created;
            $h = (float)self::setting('sla_first_'.$pri);
            if ($h <= 0) return null;
            $due = $start + (int)round($h*3600);
            return array('kind'=>'reply', 'due'=>$due, 'left'=>$due-$now, 'paused'=>false);
        }
        $h = (float)self::setting('sla_resolve_'.$pri);
        if ($h <= 0) return null;
        $due = $created + (int)round($h*3600);
        return array('kind'=>'resolve', 'due'=>$due, 'left'=>$due-$now, 'paused'=>$paused);
    }

    static function slaChip($row, $big = false) {
        $s = self::sla($row);
        if (!$s) return '';
        $what = $s['kind']=='reply' ? 'Reply' : 'Solve';
        if ($s['paused'])
            return '<span class="cm-sla cm-sla-paused" title="Clock paused: waiting on customer / parts / onsite">'.$what.' &middot; paused</span>';
        if ($s['left'] < 0) {
            // a customer waiting for an answer is red; an old ticket past its solve time is amber
            $cls = $s['kind']=='reply' ? 'cm-sla-late' : 'cm-sla-warn'; $txt = $what.' late '.self::span(-$s['left']);
        } else {
            $cls = $s['left'] < 3600 ? 'cm-sla-soon' : ($s['left'] < 4*3600 ? 'cm-sla-warn' : 'cm-sla-ok');
            $txt = $what.' in '.self::span($s['left']);
        }
        $title = ($s['kind']=='reply' ? 'Answer the customer' : 'Resolve the ticket').' by '.self::showDb($s['due']);
        return '<span class="cm-sla '.$cls.($big ? ' cm-sla-big' : '').'" title="'.self::h($title).'">'.self::h($txt).'</span>';
    }

    /* ---------------- saved views ---------------- */

    static function views($staffId) {
        $out = array();
        $res = db_query('SELECT view_id, name, query FROM ost_cm_view WHERE staff_id='.(int)$staffId.' ORDER BY sort, view_id');
        while ($res && ($r = db_fetch_array($res))) $out[] = $r;
        return $out;
    }

    /* Only keep list parameters we know (no a=, id=, etc.) */
    static function cleanViewQuery($qs) {
        parse_str((string)$qs, $p);
        $keep = array('a','status','query','dept','staff_id','client_id','startDate','endDate','stype','sort','order','limit','advance_search','basic_search','ws','pri','cm');
        $out = array();
        foreach ($keep as $k) if (isset($p[$k]) && $p[$k] !== '' && is_string($p[$k])) $out[$k] = $p[$k];
        if (isset($out['a']) && $out['a'] !== 'search') unset($out['a']);
        return http_build_query($out);
    }

    /* ---------------- @mentions ---------------- */

    /* Finds @firstname, @username or @first.last in a note; stores + emails each mentioned tech. */
    static function handleMentions($ticket, $fromStaff, $title, $note) {
        $text = html_entity_decode(strip_tags(str_replace(array('<br>','<br />','</p>'), "\n", (string)$note)), ENT_QUOTES, 'UTF-8');
        if (strpos($text.$title, '@') === false) return array();
        if (!preg_match_all('/(?<![\w.])@([A-Za-z][\w.\-]{1,40})/u', $title."\n".$text, $m)) return array();
        $want = array_unique(array_map('strtolower', $m[1]));
        $found = array();
        $res = db_query('SELECT staff_id, username, firstname, lastname, email FROM '.STAFF_TABLE.' WHERE isactive=1');
        while ($res && ($s = db_fetch_array($res))) {
            $keys = array(strtolower($s['username']), strtolower($s['firstname']), strtolower($s['firstname'].'.'.$s['lastname']), strtolower($s['firstname'].$s['lastname']));
            foreach ($want as $w) {
                $w = rtrim($w, '.-');
                if (in_array($w, $keys, true) && (int)$s['staff_id'] != (int)$fromStaff->getId()) $found[(int)$s['staff_id']] = $s;
            }
        }
        if (!$found) return array();
        global $cfg;
        $excerpt = mb_substr(trim(preg_replace('/\s+/', ' ', $text)), 0, 250);
        $url = rtrim(defined('OST_URL') ? OST_URL : ($cfg ? $cfg->getUrl() : ''), '/').'/scp/tickets.php?id='.$ticket->getId();
        foreach ($found as $sid => $s) {
            db_query('INSERT INTO ost_cm_mention (ticket_id, from_staff, to_staff, excerpt, created) VALUES ('
                .(int)$ticket->getId().','.(int)$fromStaff->getId().','.(int)$sid.','.self::q($excerpt).', NOW())');
            if ($cfg && ($email = $cfg->getDefaultEmail()) && $s['email']) {
                $subj = $fromStaff->getName().' mentioned you on ticket #'.$ticket->getExtId();
                $body = '<p><b>'.self::h($fromStaff->getName()).'</b> mentioned you in an internal note on ticket '
                      .'<a href="'.self::h($url).'">#'.self::h($ticket->getExtId()).' - '.self::h($ticket->getSubject()).'</a>:</p>'
                      .'<blockquote style="border-left:3px solid #0277C0;padding-left:10px;color:#333">'.nl2br(self::h($excerpt)).'</blockquote>';
                $GLOBALS['__cm_internal_mail'] = true;   // no customer signature on staff alerts
                $email->send($s['email'], $subj, $body);
                $GLOBALS['__cm_internal_mail'] = false;
            }
        }
        return $found;
    }

    static function unseenMentions($staffId) {
        $out = array();
        $res = db_query('SELECT m.mention_id, m.ticket_id, t.ticketID, t.subject, m.from_staff, m.excerpt, m.created FROM ost_cm_mention m JOIN '.TICKET_TABLE.' t ON t.ticket_id=m.ticket_id'
            .' WHERE m.to_staff='.(int)$staffId.' AND m.seen IS NULL ORDER BY m.created DESC LIMIT 20');
        while ($res && ($r = db_fetch_array($res))) $out[] = $r;
        return $out;
    }

    static function markMentionsSeen($staffId, $ticketId) {
        db_query('UPDATE ost_cm_mention SET seen=NOW() WHERE to_staff='.(int)$staffId.' AND ticket_id='.(int)$ticketId.' AND seen IS NULL');
    }

    /* ---------------- email signature ---------------- */

    static function isStaffEmail($addr) {
        $addr = strtolower(trim((string)$addr));
        if ($addr === '') return false;
        static $staff = null;
        if ($staff === null) {
            $staff = array();
            $res = db_query('SELECT staff_id, email FROM '.STAFF_TABLE);
            while ($res && ($r = db_fetch_row($res))) $staff[strtolower(trim($r[1]))] = true;
        }
        return isset($staff[$addr]);
    }

    /* Called by Email::send()/sendmail(): appends the company signature when it is turned on. */
    static function applySignature($message, $to) {
        if (!empty($GLOBALS['__cm_internal_mail'])) return $message;
        if (self::setting('signature_enabled') !== '1') return $message;
        $sig = trim(self::setting('signature_html'));
        if ($sig === '' || strpos($message, '<!-- cm-signature -->') !== false) return $message;
        if (self::setting('signature_scope') !== 'all') {
            foreach ((array)(is_array($to) ? $to : preg_split('/\s*,\s*/', (string)$to)) as $addr) {
                if (preg_match('/<([^>]+)>/', $addr, $mm)) $addr = $mm[1];
                if (self::isStaffEmail($addr)) return $message;
            }
        }
        $block = '<!-- cm-signature --><div class="cm-signature" style="margin-top:18px;padding-top:10px;border-top:1px solid #ddd">'.$sig.'</div>';
        // replies are wrapped as  <!-- olfak-separator -->[reply line] ...template + reply... <!-- olfak-separator -->
        // -> put the signature before the LAST marker, i.e. right after the reply text
        $sep = '<!-- olfak-separator -->';
        if (substr_count($message, $sep) >= 2 && ($p = strrpos($message, $sep)) !== false) return substr($message, 0, $p).$block.substr($message, $p);
        return $message.$block;
    }

    /* ---------------- onsite board ---------------- */

    static function onsite($ticketId) {
        $res = db_query('SELECT ticket_id, visit_date, staff_id, note FROM ost_cm_onsite WHERE ticket_id='.(int)$ticketId);
        return ($res && ($r = db_fetch_array($res))) ? $r : null;
    }

    /* ---------------- Claude AI ---------------- */

    static function aiReady(&$why = '') {
        if (self::setting('ai_enabled') !== '1') { $why = 'Claude AI is turned off (Admin Panel > Settings > Modern features).'; return false; }
        if (trim(self::setting('ai_api_key')) === '') { $why = 'No Anthropic API key saved yet (Admin Panel > Settings > Modern features).'; return false; }
        $auto = INCLUDE_DIR.'anthropic/vendor/autoload.php';
        if (!is_file($auto)) { $why = 'The Anthropic PHP library is not installed yet (include/anthropic/vendor). See include/anthropic/README.txt.'; return false; }
        return true;
    }

    static function aiGet($ticketId) {
        $res = db_query('SELECT ticket_id, summary, suggested_subject, model, staff_id, created FROM ost_cm_ai WHERE ticket_id='.(int)$ticketId);
        return ($res && ($r = db_fetch_array($res))) ? $r : null;
    }

    /* Plain-text thread of a ticket (messages, replies, internal notes, time logs) for the AI prompt. */
    static function ticketThread($ticket, $maxChars = 120000) {
        $tid = (int)$ticket->getId();
        $items = array();
        $clean = function($html) {
            $t = preg_replace('/<!-- olfak-separator -->.*$/s', '', (string)$html);
            $t = preg_replace('#<(br|/p|/div|/li|/tr)\b[^>]*>#i', "\n", $t);
            $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
            $t = preg_replace("/[ \t]+/", ' ', $t);
            return trim(preg_replace("/\n{3,}/", "\n\n", $t));
        };
        $res = db_query('SELECT msg_id, created, message FROM '.TICKET_MESSAGE_TABLE.' WHERE ticket_id='.$tid.' ORDER BY created');
        while ($res && ($r = db_fetch_array($res))) $items[] = array($r['created'], 'CUSTOMER', $clean($r['message']));
        $res = db_query('SELECT response_id, created, staff_name, response FROM '.TICKET_RESPONSE_TABLE.' WHERE ticket_id='.$tid.' ORDER BY created');
        while ($res && ($r = db_fetch_array($res))) $items[] = array($r['created'], 'TECH REPLY ('.$r['staff_name'].')', $clean($r['response']));
        $res = db_query('SELECT note_id, created, source, title, note FROM '.TICKET_NOTE_TABLE.' WHERE ticket_id='.$tid.' ORDER BY created');
        while ($res && ($r = db_fetch_array($res))) {
            if (strcasecmp($r['source'], 'system') === 0) continue;
            $items[] = array($r['created'], 'INTERNAL NOTE ('.$r['source'].')', trim($r['title']."\n".$clean($r['note'])));
        }
        $res = db_query('SELECT id, timein, timeout, description FROM '.TIME_LOG_TABLE.' WHERE ticket_id='.$tid.' AND confidential=0 ORDER BY timein');
        while ($res && ($r = db_fetch_array($res))) $items[] = array($r['timein'], 'TIME LOG (work performed)', $clean($r['description']));
        usort($items, function($a, $b) { return strcmp($a[0], $b[0]); });
        $out = '';
        foreach ($items as $it) $out .= '['.$it[0].'] '.$it[1].":\n".$it[2]."\n\n";
        if (mb_strlen($out) > $maxChars) // keep the start (the problem) and the end (latest state)
            $out = mb_substr($out, 0, (int)($maxChars*0.4))."\n\n[... middle of the thread left out ...]\n\n".mb_substr($out, -(int)($maxChars*0.6));
        return $out;
    }

    /* Asks Claude for a summary + a better subject. Returns array or sets $err. */
    static function aiSummarize($ticket, $staffId, &$err) {
        if (!self::aiReady($err)) return null;
        require_once INCLUDE_DIR.'anthropic/vendor/autoload.php';
        $thread = self::ticketThread($ticket);
        $model = trim(self::setting('ai_model')) ?: 'claude-opus-5-5';
        $prompt = "You help the technicians of Compumatik, an IT support company (MSP) in Montreal, work on support tickets.\n"
            ."Read the ticket below and answer in the language the customer mostly uses (English or French).\n\n"
            ."- summary: what the customer needs, what was done so far, where it stands now. 3 to 6 short sentences, plain text.\n"
            ."- key_points: important facts a tech must know (devices, names, deadlines, passwords are NEVER repeated).\n"
            ."- next_steps: what should happen next, most important first (can be empty if the ticket is done).\n"
            ."- suggested_subject: a clear, specific subject for this ticket (max 90 characters, no 'RE:'/'FW:', no ticket number). "
            ."If the current subject is already clear and specific, return it unchanged.\n\n"
            ."Current subject: ".$ticket->getSubject()."\nCustomer company: ".$ticket->getAccountName()."\n\n<ticket_thread>\n".$thread."</ticket_thread>";
        try {
            $client = new \Anthropic\Client(apiKey: trim(self::setting('ai_api_key')));
            $message = $client->messages->create(
                model: $model,
                maxTokens: 16000,
                messages: [['role' => 'user', 'content' => $prompt]],
                outputConfig: [
                    'effort' => 'low',
                    'format' => [
                        'type' => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'summary' => ['type' => 'string'],
                                'key_points' => ['type' => 'array', 'items' => ['type' => 'string']],
                                'next_steps' => ['type' => 'array', 'items' => ['type' => 'string']],
                                'suggested_subject' => ['type' => 'string'],
                            ],
                            'required' => ['summary', 'key_points', 'next_steps', 'suggested_subject'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
            );
        } catch (\Throwable $e) {
            error_log('CLAUDE AI ERROR: '.get_class($e).': '.$e->getMessage());
            $err = 'Claude AI request failed: '.$e->getMessage();
            return null;
        }
        if ($message->stopReason === 'refusal') { $err = 'Claude declined to summarize this ticket.'; return null; }
        $data = null;
        foreach ($message->content as $block) {
            if ($block->type === 'text') { $data = json_decode($block->text, true); break; }
        }
        if (!is_array($data) || !isset($data['summary'])) { $err = 'Claude AI returned an unexpected answer.'; return null; }
        // the DB connection is utf8 (3 bytes): drop emoji and other 4-byte characters
        $strip = function($s) { return preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', (string)$s); };
        $data = array(
            'summary' => $strip($data['summary']),
            'key_points' => array_map($strip, (array)$data['key_points']),
            'next_steps' => array_map($strip, (array)$data['next_steps']),
            'suggested_subject' => mb_substr(trim($strip($data['suggested_subject'])), 0, 250),
        );
        db_query('REPLACE INTO ost_cm_ai (ticket_id, summary, suggested_subject, model, staff_id, created) VALUES ('
            .(int)$ticket->getId().','.self::q(json_encode($data, JSON_UNESCAPED_UNICODE)).','.self::q($data['suggested_subject']).','
            .self::q($model).','.(int)$staffId.', NOW())');
        return $data;
    }

    /* Quick subject clean-up without AI: strips RE:/FW:/TR:, [EXT], ticket tags, extra spaces (wording is left to Claude). */
    static function cleanSubject($subject) {
        $s = trim((string)$subject);
        do {
            $before = $s;
            $s = preg_replace('/^\s*(re|fw|fwd|tr|ref|réf|aw|wg)\s*(\[\d+\])?\s*:\s*/iu', '', $s);
            $s = preg_replace('/^\s*\[(ext|external|externe)\]\s*/iu', '', $s);
        } while ($s !== $before);
        $s = preg_replace('/\[\s*ticket\s*#?\s*\d+\s*\]/iu', '', $s);
        $s = trim(preg_replace('/\s{2,}/', ' ', $s), " -:\t");
        return $s;
    }

    static function setSubject($ticket, $newSubject, $staff) {
        $new = trim(mb_substr((string)$newSubject, 0, 250));
        if ($new === '' || $new === $ticket->getSubject()) return false;
        $old = $ticket->getSubject();
        if (!db_query('UPDATE '.TICKET_TABLE.' SET subject='.self::q($new).', updated=NOW() WHERE ticket_id='.(int)$ticket->getId())) return false;
        $ticket->logActivity('Subject changed', 'Subject changed by '.$staff->getName().'<br>From: '.self::h($old).'<br>To: '.self::h($new), false);
        return true;
    }

    /* ---------------- To Do (scp/todo.php) ----------------
       ost_cm_todo: one row per tech (staff_id = the tech, private) + one shared row (staff_id = 0).
       `version` goes up on every save so two techs can't silently overwrite the shared box. */

    static function todoGet($staffId) {
        $res = db_query('SELECT staff_id, body, version, updated, updated_by FROM ost_cm_todo WHERE staff_id='.(int)$staffId);
        $r = ($res && ($r = db_fetch_array($res))) ? $r : null;
        if (!$r) return array('body'=>'', 'version'=>0, 'updated'=>'', 'by'=>'');
        return array('body'=>(string)$r['body'], 'version'=>(int)$r['version'],
                     'updated'=>$r['updated'] ? self::showDb($r['updated']) : '', 'by'=>$r['updated_by'] ? self::staffName($r['updated_by']) : '');
    }

    /* Save if $version is still the current one; returns array(ok, current row). */
    static function todoSave($staffId, $html, $version, $by) {
        $html = self::cleanHtml($html);
        if (strlen($html) > 1000000) return array(false, array('error'=>'Too long'));
        $staffId = (int)$staffId; $version = (int)$version;
        if ($version == 0)
            db_query('INSERT IGNORE INTO ost_cm_todo (staff_id, body, version, updated, updated_by) VALUES ('.$staffId.','.self::q($html).',1,NOW(),'.(int)$by.')');
        else
            db_query('UPDATE ost_cm_todo SET body='.self::q($html).', version=version+1, updated=NOW(), updated_by='.(int)$by
                .' WHERE staff_id='.$staffId.' AND version='.$version);
        $ok = db_affected_rows() > 0;
        return array($ok, self::todoGet($staffId));
    }

    /* Allow-list HTML cleaner for what the editor sends (the shared box is shown to every tech). */
    static function cleanHtml($html, $allowImg = false) {
        $html = trim((string)$html);
        if ($html === '') return '';
        $allowed = array('p','br','b','strong','i','em','u','s','strike','sub','sup','ul','ol','li','a','span','div','font',
                         'h1','h2','h3','h4','blockquote','pre','code','hr','table','thead','tbody','tr','td','th');
        if ($allowImg) $allowed[] = 'img';   // client ticket view: inline pictures from emails (attachment3.php / https)
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="cm-root">'.$html.'</div>', LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('cm-root');
        if (!$root) return '';
        $walk = function($node) use (&$walk, $allowed) {
            for ($c = $node->firstChild; $c; $c = $next) {
                $next = $c->nextSibling;
                if ($c->nodeType == XML_COMMENT_NODE || $c->nodeType == XML_PI_NODE) { $node->removeChild($c); continue; }
                if ($c->nodeType != XML_ELEMENT_NODE) continue;
                $tag = strtolower($c->nodeName);
                if (in_array($tag, array('script','style','iframe','object','embed','form','input','button','textarea','select','svg','math','link','meta','head','title'))) {
                    $node->removeChild($c); continue;
                }
                $walk($c);
                if (!in_array($tag, $allowed)) {          // unknown tag: keep its content
                    while ($c->firstChild) $node->insertBefore($c->firstChild, $c);
                    $node->removeChild($c); continue;
                }
                foreach (iterator_to_array($c->attributes) as $at) {
                    $n = strtolower($at->name); $v = trim($at->value);
                    $keep = false;
                    if ($n == 'href' && $tag == 'a') $keep = (bool)preg_match('#^(https?:|mailto:|tel:|/|\#)#i', $v);
                    elseif ($n == 'style') {
                        $parts = array();
                        foreach (explode(';', $v) as $d) {
                            if (!preg_match('/^\s*(color|background-color|text-align|font-size|font-weight|font-style|text-decoration|padding-left|margin-left)\s*:\s*([#\w\s.,%()-]+)$/i', $d, $m)) continue;
                            if (preg_match('/url|expression|javascript/i', $m[2])) continue;
                            $parts[] = strtolower($m[1]).': '.trim($m[2]);
                        }
                        if ($parts) { $at->value = implode('; ', $parts); $keep = true; }
                    }
                    elseif (in_array($n, array('colspan','rowspan'))) $keep = ctype_digit($v);
                    elseif ($n == 'color' && $tag == 'font') $keep = (bool)preg_match('/^#?\w+$/', $v);
                    elseif ($n == 'target' && $tag == 'a') $keep = ($v == '_blank');
                    elseif ($tag == 'img' && $n == 'src') $keep = (bool)preg_match('#^(attachment3\.php\?[\w=&;.-]+|https://)#i', $v);
                    elseif ($tag == 'img' && in_array($n, array('alt','width','height'))) $keep = ($n == 'alt' || ctype_digit($v));
                    if (!$keep) $c->removeAttribute($at->name);
                }
                if ($tag == 'a' && $c->hasAttribute('target')) $c->setAttribute('rel', 'noopener noreferrer');
            }
        };
        $walk($root);
        $out = '';
        foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
        return $out;
    }

    /* ---------------- Time clock (punch in / out under the DA menu) ---------------- */

    static function punchOpen($staffId) {
        $res = db_query('SELECT id, punch_in FROM ost_cm_punch WHERE staff_id='.(int)$staffId.' AND punch_out IS NULL ORDER BY punch_in DESC LIMIT 1');
        return ($res && ($r = db_fetch_array($res))) ? $r : null;
    }

    /* Clock in if out, clock out if in. Returns the new state. */
    static function punchToggle($staffId) {
        $open = self::punchOpen($staffId);
        if ($open) db_query('UPDATE ost_cm_punch SET punch_out=NOW() WHERE id='.(int)$open['id']);
        else       db_query('INSERT INTO ost_cm_punch (staff_id, punch_in) VALUES ('.(int)$staffId.', NOW())');
        return self::punchState($staffId);
    }

    /* Seconds clocked in between two PHP-local timestamps (open shift counts up to now). */
    static function punchSecs($staffId, $from, $to) {
        $now = time(); $to = min($to, $now); $secs = 0;
        $res = db_query('SELECT id, punch_in, punch_out FROM ost_cm_punch WHERE staff_id='.(int)$staffId
            .' AND punch_in < '.self::q(self::toDb($to)).' AND (punch_out IS NULL OR punch_out > '.self::q(self::toDb($from)).')');
        while ($res && ($r = db_fetch_array($res))) {
            $a = max($from, self::fromDb($r['punch_in']));
            $b = min($to, $r['punch_out'] ? self::fromDb($r['punch_out']) : $now);
            if ($b > $a) $secs += $b - $a;
        }
        return $secs;
    }

    /* For the DA widget: in/out, since when, today's total. */
    static function punchState($staffId) {
        $open = self::punchOpen($staffId);
        $today = strtotime('today');
        $in = $open ? self::fromDb($open['punch_in']) : 0;
        return array('in' => $open ? 1 : 0,
                     'since' => $open ? date($in < $today ? 'D H:i' : 'H:i', $in) : '',
                     'stale' => ($open && time() - $in > 14 * 3600) ? 1 : 0,   // forgot to clock out?
                     'today' => self::punchSecs($staffId, $today, $today + 86400));
    }

    /* Manager dashboard: every active tech, in/out now, today, this week (Mon-now). */
    static function punchBoard() {
        $today = strtotime('today'); $monday = strtotime('monday this week');
        $out = array();
        $res = db_query('SELECT staff_id, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive=1 ORDER BY firstname, lastname');
        while ($res && ($r = db_fetch_array($res))) {
            $st = self::punchState($r['staff_id']);
            $week = self::punchSecs($r['staff_id'], $monday, time());
            if (!$st['in'] && !$week) continue;          // didn't use the clock this week
            $out[] = array('name'=>trim($r['firstname'].' '.$r['lastname']), 'state'=>$st, 'week'=>$week);
        }
        return $out;
    }

    /* ---------------- client portal thread text ---------------- */

    /* Message/response HTML for the client ticket view: cleaned, empty lines at the start/end
       removed (also inside wrapper divs), 3+ line breaks squeezed, and the quoted earlier
       conversation ("On ... wrote:", "De :", "-----Original Message-----") folded away. */
    static function threadHtml($html) {
        $html = (string)$html;
        if (strip_tags($html) === $html) {      // plain text (web messages, some replies)
            $t = trim(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            return nl2br(htmlspecialchars($t, ENT_QUOTES, 'UTF-8'));
        }
        $out = self::trimHtml(self::cleanHtml($html, true));
        // each marker separately (one big alternation hits PCRE's backtrack limit on long Outlook mails); earliest wins
        $markers = array(
            '~<blockquote~i',
            '~-{2,}\s*(?:Original Message|Message d.origine|Forwarded message|Message transf)~i',
            '~Begin forwarded message|D[ée]but du message (?:r[ée]exp[ée]di[ée]|transf[ée]r[ée])~iu',
            '~(?:<br\s*/?>|<div[^>]*>|<p[^>]*>|<hr[^>]*>|\n)\s*(?:<[^>]{1,300}>\s*){0,6}(?:From|De|Envoy[ée]|Sent)(?:\s|&nbsp;|\x{00A0}){0,3}:~iu',
            '~(?:<br\s*/?>|<div[^>]*>|<p[^>]*>|\n)\s*(?:<[^>]{1,300}>\s*){0,6}(?:On|Le)\s[^<\n]{6,200}(?:<[^>]{1,300}>[^<\n]{0,200}){0,4}(?:wrote|a\s+[ée]crit)(?:\s|&nbsp;|\x{00A0}){0,3}:~iu',
        );
        $pos = null;
        foreach ($markers as $re) if (preg_match($re, $out, $m, PREG_OFFSET_CAPTURE) && ($pos === null || $m[0][1] < $pos)) $pos = $m[0][1];
        if ($pos !== null) {
            $before = trim(html_entity_decode(strip_tags(substr($out, 0, $pos)), ENT_QUOTES | ENT_HTML5, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0");
            if (mb_strlen($before) >= 2) {
                $head = self::trimHtml(self::cleanHtml(substr($out, 0, $pos), true));
                $tail = self::cleanHtml(substr($out, $pos), true);
                if (trim(strip_tags($tail)) !== '')
                    $out = $head.'<details class="cp-quote"><summary>Show earlier messages</summary>'.$tail.'</details>';
            }
        }
        return $out;
    }

    /* Remove empty leading/trailing nodes (whitespace, <br>, empty blocks), at any depth. */
    static function trimHtml($html) {
        if (trim((string)$html) === '') return '';
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="cm-root">'.$html.'</div>', LIBXML_NONET);
        libxml_clear_errors();
        $root = $doc->getElementById('cm-root');
        if (!$root) return $html;
        $isEmpty = function($n) {
            if ($n->nodeType == XML_TEXT_NODE) return trim(str_replace("\xC2\xA0", ' ', $n->nodeValue)) === '';
            if ($n->nodeType != XML_ELEMENT_NODE) return true;
            if (in_array(strtolower($n->nodeName), array('img','table','hr'))) return false;
            if ($n->getElementsByTagName('img')->length) return false;
            return trim(str_replace("\xC2\xA0", ' ', $n->textContent)) === '';
        };
        $trim = function($node, $first) use (&$trim, $isEmpty) {
            while (($c = $first ? $node->firstChild : $node->lastChild)) {
                if ($isEmpty($c)) { $node->removeChild($c); continue; }
                if ($c->nodeType == XML_ELEMENT_NODE) $trim($c, $first);
                break;
            }
        };
        $trim($root, true); $trim($root, false);
        $out = '';
        foreach ($root->childNodes as $c) $out .= $doc->saveHTML($c);
        return (string)preg_replace('~(?:<br\s*/?>\s*){3,}~i', '<br><br>', $out);
    }
}
