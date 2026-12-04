<?php
/*********************************************************************
    manager.php  —  Manager dashboard (Modern look)

    One page for the manager: what needs attention now, the team's
    load and hours, clients and contracts, unbilled work / leaks, and
    trends. Admins and department managers only.
**********************************************************************/
require('staff.inc.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

if (!$thisuser->isAdmin() && !$thisuser->isManager()) { header('Location: tickets.php'); exit; }

$days = (int)($_GET['days'] ?? 30);
if (!in_array($days, array(7, 30, 90, 365), true)) $days = 30;
$since = 'NOW() - INTERVAL '.$days.' DAY';
$T = TICKET_TABLE; $L = TIME_LOG_TABLE;
$h = 'CM::h';
$hrs = function($secs) { $m = (int)round($secs / 60); return intdiv($m, 60).'h'.str_pad($m % 60, 2, '0', STR_PAD_LEFT); };
$one = function($sql) { $r = db_query($sql); $row = $r ? db_fetch_row($r) : null; return $row ? $row[1] : 0; };   // queries select "1 AS id, value"
$rows = function($sql) { $out = array(); $r = db_query($sql); while ($r && ($x = db_fetch_array($r))) $out[] = $x; return $out; };
$listUrl = function($params) { return 'tickets.php?'.http_build_query($params); };

/* ---------------- right now ---------------- */
$open      = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='open'");
$unassigned= $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='open' AND staff_id=0");
$emergency = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='open' AND priority_id=4");
$replied   = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='open' AND working_status=13");
$untouched = $rows("SELECT ticket_id, ticketID, subject, staff_id, client_id, GREATEST(updated, IFNULL(lastmessage, created), IFNULL(lastresponse, created)) AS last
                    FROM $T WHERE status='open' AND GREATEST(updated, IFNULL(lastmessage, created), IFNULL(lastresponse, created)) < NOW() - INTERVAL 7 DAY ORDER BY last ASC");
$snoozed   = $one("SELECT 1 AS id, COUNT(*) FROM ost_cm_snooze sz JOIN $T ticket ON ticket.ticket_id=sz.ticket_id WHERE ticket.status='open'".CM::sqlOnlySnoozed());
$pendingSt = (int)CM::setting('autoclose_status');
$pending   = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='open' AND working_status=".$pendingSt);

// reply / solve targets over all open tickets
$openRows = $rows("SELECT ticket_id, ticketID, subject, staff_id, client_id, priority_id, working_status, status, source, created, isanswered, lastmessage, lastresponse FROM $T WHERE status='open'");
$late = array(); $lateBy = array();
foreach ($openRows as $r) {
    $s = CM::sla($r);
    if ($s && !$s['paused'] && $s['left'] < 0) {
        $late[] = $r + array('late' => -$s['left'], 'kind' => $s['kind']);
        $lateBy[(int)$r['staff_id']] = ($lateBy[(int)$r['staff_id']] ?? 0) + 1;
    }
}
usort($late, function($a, $b) { return ($a['kind']=='reply' ? 0 : 1) - ($b['kind']=='reply' ? 0 : 1) ?: $b['late'] - $a['late']; });   // waiting customers first

/* ---------------- open by work status ---------------- */
$byStatus = $rows("SELECT working_status, COUNT(*) AS n FROM $T WHERE status='open' GROUP BY working_status ORDER BY n DESC");

/* ---------------- team ---------------- */
$staff = $rows("SELECT staff_id, firstname, lastname, target FROM ".STAFF_TABLE." WHERE isactive=1 ORDER BY firstname, lastname");
$openBy   = array(); foreach ($rows("SELECT staff_id, COUNT(*) AS n FROM $T WHERE status='open' GROUP BY staff_id") as $r) $openBy[(int)$r['staff_id']] = (int)$r['n'];
$closedBy = array(); foreach ($rows("SELECT close_by, COUNT(*) AS n FROM $T WHERE status='closed' AND closed >= $since GROUP BY close_by") as $r) $closedBy[(int)$r['close_by']] = (int)$r['n'];
$hoursBy  = array(); foreach ($rows("SELECT staff_id, SUM(TIMESTAMPDIFF(SECOND, timein, timeout)) AS s, COUNT(*) AS n, SUM(CHAR_LENGTH(TRIM(description)) < 15) AS thin FROM $L WHERE timein >= $since AND timeout > timein GROUP BY staff_id") as $r) $hoursBy[(int)$r['staff_id']] = $r;
$todayBy  = array(); foreach ($rows("SELECT staff_id, SUM(TIMESTAMPDIFF(SECOND, timein, timeout)) AS s FROM $L WHERE timein >= '".date('Y-m-d')."' AND timeout > timein GROUP BY staff_id") as $r) $todayBy[(int)$r['staff_id']] = (int)$r['s'];
$onitBy   = array(); foreach ($rows("SELECT w.ticket_id, w.staff_id, t.ticketID, t.subject FROM ".TIME_WORKING_TABLE." w JOIN $T t ON t.ticket_id=w.ticket_id WHERE t.status='open'") as $r) $onitBy[(int)$r['staff_id']][] = $r;
// working days in the period (Mon-Fri) for hours/day
$workDays = 0; for ($i = 0; $i < $days; $i++) { $d = (int)date('N', strtotime("-$i day")); if ($d <= 5) $workDays++; }
$workDays = max(1, $workDays);
$team = array();
foreach ($staff as $s) {
    $id = (int)$s['staff_id'];
    $secs = (int)($hoursBy[$id]['s'] ?? 0);
    if (!$secs && empty($openBy[$id]) && empty($closedBy[$id]) && empty($onitBy[$id])) continue;   // inactive in the period
    $target = (int)$s['target']; if ($target <= 0 || $target > 12) $target = 0;                 // hours/day goal (Staff > target)
    $team[] = array('id'=>$id, 'name'=>trim($s['firstname'].' '.$s['lastname']), 'open'=>$openBy[$id] ?? 0, 'closed'=>$closedBy[$id] ?? 0,
        'secs'=>$secs, 'perday'=>$secs / 3600 / $workDays, 'target'=>$target, 'today'=>$todayBy[$id] ?? 0,
        'entries'=>(int)($hoursBy[$id]['n'] ?? 0), 'thin'=>(int)($hoursBy[$id]['thin'] ?? 0), 'late'=>$lateBy[$id] ?? 0, 'onit'=>$onitBy[$id] ?? array());
}
usort($team, function($a, $b) { return $b['secs'] - $a['secs']; });
$maxTeamSecs = max(1, max(array_column($team, 'secs') ?: array(1)));

/* ---------------- clients ---------------- */
$topClients = $rows("SELECT t.client_id, c.account_name, c.goal, SUM(TIMESTAMPDIFF(SECOND, l.timein, l.timeout)) AS s, COUNT(DISTINCT t.ticket_id) AS tickets
                     FROM $L l JOIN $T t ON t.ticket_id=l.ticket_id LEFT JOIN ".CLIENT_TABLE." c ON c.client_id=t.client_id
                     WHERE l.timein >= $since AND l.timeout > l.timein AND t.client_id > 0 GROUP BY t.client_id ORDER BY s DESC LIMIT 12");
$maxClientSecs = max(1, max(array_column($topClients, 's') ?: array(1)));
$overGoal = $rows("SELECT t.client_id, c.account_name, c.goal, SUM(TIMESTAMPDIFF(SECOND, l.timein, l.timeout)) AS s
                   FROM $L l JOIN $T t ON t.ticket_id=l.ticket_id JOIN ".CLIENT_TABLE." c ON c.client_id=t.client_id
                   WHERE l.timein >= '".date('Y-m-01')."' AND l.timeout > l.timein AND c.goal > 0
                   GROUP BY t.client_id HAVING s >= c.goal*3600*0.8 ORDER BY s/(c.goal*3600) DESC");
$recurring = $rows("SELECT ticket_id, ticketID, subject, client_id FROM $T WHERE status='open' AND working_status=37 ORDER BY created DESC LIMIT 10");
$sales     = $rows("SELECT ticket_id, ticketID, subject, client_id FROM $T WHERE status='open' AND working_status=36 ORDER BY created DESC LIMIT 10");

/* ---------------- money / leaks ---------------- */
$noTime = $rows("SELECT t.ticket_id, t.ticketID, t.subject, t.client_id, t.close_by, t.closed FROM $T t
                 WHERE t.status='closed' AND t.closed >= $since AND t.flatrate=0
                   AND NOT EXISTS (SELECT 1 FROM $L l WHERE l.ticket_id=t.ticket_id AND l.timeout > l.timein) ORDER BY t.closed DESC");
$unbilled = $rows("SELECT 1 AS id, COUNT(*) AS n, SUM(TIMESTAMPDIFF(SECOND, l.timein, l.timeout)) AS s FROM $L l
                   WHERE l.invoice_number_log='' AND l.timeout > l.timein AND l.timein < NOW() - INTERVAL 30 DAY AND l.timein >= NOW() - INTERVAL 1 YEAR");
$unbilledBy = $rows("SELECT t.client_id, c.account_name, SUM(TIMESTAMPDIFF(SECOND, l.timein, l.timeout)) AS s, COUNT(*) AS n FROM $L l JOIN $T t ON t.ticket_id=l.ticket_id LEFT JOIN ".CLIENT_TABLE." c ON c.client_id=t.client_id
                     WHERE l.invoice_number_log='' AND l.timeout > l.timein AND l.timein < NOW() - INTERVAL 30 DAY AND l.timein >= NOW() - INTERVAL 1 YEAR
                     GROUP BY t.client_id ORDER BY s DESC LIMIT 6");
$partSql = array(); for ($i = 1; $i <= 6; $i++) $partSql[] = "SUM(IF(part{$i}_name<>'', part{$i}_price, 0)) AS p$i, SUM(IF(part{$i}_name<>'', part{$i}_cost*GREATEST(part{$i}_qty,1), 0)) AS c$i";
$parts = $rows("SELECT 1 AS id, ".implode(', ', $partSql)." FROM $L WHERE timein >= $since");
$partsPrice = $partsCost = 0.0;
if ($parts) for ($i = 1; $i <= 6; $i++) { $partsPrice += (float)$parts[0]["p$i"]; $partsCost += (float)$parts[0]["c$i"]; }

/* ---------------- trends ---------------- */
$weeks = array();
for ($i = 11; $i >= 0; $i--) { $k = date('oW', strtotime("monday this week -$i week")); $weeks[$k] = array('label'=>date('j M', strtotime("monday this week -$i week")), 'in'=>0, 'out'=>0); }
foreach ($rows("SELECT YEARWEEK(created, 3) AS wk, COUNT(*) AS n FROM $T WHERE created >= NOW() - INTERVAL 13 WEEK GROUP BY wk") as $r) if (isset($weeks[$r['wk']])) $weeks[$r['wk']]['in'] = (int)$r['n'];
foreach ($rows("SELECT YEARWEEK(closed, 3) AS wk, COUNT(*) AS n FROM $T WHERE status='closed' AND closed >= NOW() - INTERVAL 13 WEEK GROUP BY wk") as $r) if (isset($weeks[$r['wk']])) $weeks[$r['wk']]['out'] = (int)$r['n'];
$maxWeek = max(1, max(array_map(function($w) { return max($w['in'], $w['out']); }, $weeks)));
$created = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE created >= $since");
$closedN = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE status='closed' AND closed >= $since");
$firstResp = $rows("SELECT t.ticket_id, TIMESTAMPDIFF(MINUTE, t.created, MIN(r.created)) AS m FROM $T t JOIN ".TICKET_RESPONSE_TABLE." r ON r.ticket_id=t.ticket_id
                    WHERE t.created >= $since AND t.source IN ('Email','Web') GROUP BY t.ticket_id");
$fr = array_filter(array_map('intval', array_column($firstResp, 'm')), function($m) { return $m >= 0; });
sort($fr);
$frMedian = $fr ? $fr[intdiv(count($fr), 2)] : null;
$resolve = $rows("SELECT ticket_id, TIMESTAMPDIFF(HOUR, created, closed) AS hh FROM $T WHERE status='closed' AND closed >= $since AND closed > created");
$rs = array_map('intval', array_column($resolve, 'hh')); sort($rs);
$rsMedian = $rs ? $rs[intdiv(count($rs), 2)] : null;
$reopened = $one("SELECT 1 AS id, COUNT(*) FROM $T WHERE reopened >= $since");
$sources = $rows("SELECT IF(source='', 'Not set', source) AS src, COUNT(*) AS n FROM $T WHERE created >= $since GROUP BY src ORDER BY n DESC");

$nav->setTabActive('tickets');
$nav->addSubMenu(array('desc'=>'Open tickets','href'=>'tickets.php','iconclass'=>'Ticket'));
$nav->addSubMenu(array('desc'=>'Onsite board','href'=>'onsite.php','iconclass'=>'Ticket'));
$nav->addSubMenu(array('desc'=>'Manager dashboard','href'=>'manager.php','iconclass'=>'Ticket'));
require_once(STAFFINC_DIR.'header.inc.php');
$tn = function($tid, $num, $subj) { return '<a href="tickets.php?id='.(int)$tid.'">#'.CM::h($num).'</a> '.CM::h(Format::truncate($subj, 70)); };
?>
<div class="cm-page">
    <h1>Manager dashboard</h1>
    <p class="cm-page-sub">Live numbers from the ticket system. Updated <?=date('D j M, H:i')?>.</p>

    <form class="cm-filters" method="get" action="manager.php">
        <label>Period for team, clients, money and trends
            <select name="days" onchange="this.form.submit()">
                <?php foreach (array(7=>'Last 7 days', 30=>'Last 30 days', 90=>'Last 90 days', 365=>'Last 12 months') as $d => $l) echo '<option value="'.$d.'"'.($d===$days?' selected':'').'>'.$l.'</option>'; ?>
            </select></label>
        <noscript><button class="cm-btn">Show</button></noscript>
    </form>

    <h2>Needs attention now</h2>
    <div class="cm-kpis">
        <a class="cm-kpi" href="tickets.php"><div class="cm-kpi-label">Open tickets</div><div class="cm-kpi-val"><?=(int)$open?></div><div class="cm-kpi-note"><?=(int)$snoozed?> snoozed</div></a>
        <?php $lateReply = count(array_filter($late, function($r){ return $r['kind']=='reply'; })); ?>
        <a class="cm-kpi <?=$lateReply?'cm-kpi-alert':'cm-kpi-good'?>" href="#late"><div class="cm-kpi-label">Customer waiting past reply target</div><div class="cm-kpi-val"><?=$lateReply?></div></a>
        <a class="cm-kpi <?=count($late)-$lateReply?'cm-kpi-warn':'cm-kpi-good'?>" href="#late"><div class="cm-kpi-label">Past solve target</div><div class="cm-kpi-val"><?=count($late)-$lateReply?></div><div class="cm-kpi-note">targets: Admin &gt; Settings &gt; Modern features</div></a>
        <a class="cm-kpi <?=$emergency?'cm-kpi-alert':''?>" href="<?=$h($listUrl(array('a'=>'search','status'=>'open','sort'=>'pri','order'=>'ASC','advance_search'=>'Search')))?>"><div class="cm-kpi-label">Emergency</div><div class="cm-kpi-val"><?=(int)$emergency?></div></a>
        <a class="cm-kpi <?=$unassigned?'cm-kpi-warn':''?>" href="tickets.php?status=unassigned"><div class="cm-kpi-label">Unassigned</div><div class="cm-kpi-val"><?=(int)$unassigned?></div></a>
        <a class="cm-kpi <?=$replied?'cm-kpi-warn':''?>" href="tickets.php?a=feedback"><div class="cm-kpi-label">Customer replied</div><div class="cm-kpi-val"><?=(int)$replied?></div><div class="cm-kpi-note">status &ldquo;Customer Replied&rdquo;</div></a>
        <a class="cm-kpi <?=$untouched?'cm-kpi-warn':''?>" href="#untouched"><div class="cm-kpi-label">No activity 7+ days</div><div class="cm-kpi-val"><?=count($untouched)?></div></a>
        <a class="cm-kpi" href="tickets.php?ws=<?=$pendingSt?>"><div class="cm-kpi-label">Pending closure</div><div class="cm-kpi-val"><?=(int)$pending?></div><div class="cm-kpi-note">auto-close <?=CM::setting('autoclose_enabled')==='1'?'on':'off'?></div></a>
    </div>

    <h2>Time clock</h2>
    <div class="cm-card">
        <?php $clockBoard = CM::punchBoard(); if (!$clockBoard) { ?><p class="cm-empty">Nobody used the time clock this week (button under the initials, top right).</p><?php } else { ?>
        <table class="cm-table"><thead><tr><th>Tech</th><th>Now</th><th class="num">Today</th><th class="num">This week</th></tr></thead><tbody>
        <?php foreach ($clockBoard as $c) { $st = $c['state']; ?>
            <tr><td><?=$h($c['name'])?></td>
                <td><?php if ($st['in']) { ?><span class="cm-tag <?=$st['stale']?'cm-tag-red':'cm-tag-green'?>">In since <?=$h($st['since'])?><?=$st['stale']?' &mdash; forgot to clock out?':''?></span><?php } else { ?><span class="cm-muted">Out</span><?php } ?></td>
                <td class="num"><?=$st['today'] >= 60 ? CM::span($st['today']) : '&mdash;'?></td>
                <td class="num"><?=$c['week'] >= 60 ? CM::span($c['week']) : '&mdash;'?></td></tr>
        <?php } ?></tbody></table>
        <?php } ?>
    </div>

    <h2>Open tickets by work status</h2>
    <div class="cm-card">
        <?php $tot = max(1, array_sum(array_column($byStatus, 'n'))); ?>
        <div class="cm-stack" role="img" aria-label="Open tickets by work status">
            <?php foreach ($byStatus as $s) { $ws = (int)$s['working_status']; $name = $ws ? getWorkStatus($ws) : 'No status'; $col = $ws ? getWorkColor($ws) : '#94A3B8'; ?>
                <a href="tickets.php?ws=<?=$ws?:''?>" style="flex:<?=(int)$s['n']?>;background:<?=$h($col)?>" title="<?=$h($name.': '.$s['n'].' ticket(s)')?>"><?=round($s['n']/$tot*100) >= 4 ? (int)$s['n'] : ''?></a>
            <?php } ?>
        </div>
        <div class="cm-legend">
            <?php foreach ($byStatus as $s) { $ws = (int)$s['working_status']; ?>
                <a href="tickets.php<?=$ws ? '?ws='.$ws : ''?>"><i style="background:<?=$h($ws ? getWorkColor($ws) : '#94A3B8')?>"></i><?=$h($ws ? getWorkStatus($ws) : 'No status')?> <b><?=(int)$s['n']?></b></a>
            <?php } ?>
        </div>
    </div>

    <div class="cm-grid2" style="margin-top:14px">
        <div class="cm-card" id="late">
            <h3>Past target <span class="cm-muted">&mdash; waiting customers first, then most late</span></h3>
            <?php if (!$late) { ?><p class="cm-empty">Nothing late. &#127881;</p><?php } else { ?>
            <table class="cm-table"><thead><tr><th>Ticket</th><th>Client</th><th>Tech</th><th class="num">Late</th></tr></thead><tbody>
            <?php foreach (array_slice($late, 0, 12) as $r) { ?>
                <tr><td><?=$tn($r['ticket_id'], $r['ticketID'], $r['subject'])?></td><td><?=$h(getAccountName($r['client_id']))?></td>
                    <td><?=$h(CM::staffName($r['staff_id']) ?: '—')?></td>
                    <td class="num"><span class="cm-tag cm-tag-red"><?=$r['kind']=='reply'?'Reply':'Solve'?> +<?=CM::span($r['late'])?></span></td></tr>
            <?php } ?></tbody></table>
            <?php if (count($late) > 12) echo '<p class="cm-muted cm-small">+'.(count($late)-12).' more</p>'; } ?>
        </div>
        <div class="cm-card" id="untouched">
            <h3>No activity for 7+ days</h3>
            <?php if (!$untouched) { ?><p class="cm-empty">None.</p><?php } else { ?>
            <table class="cm-table"><thead><tr><th>Ticket</th><th>Tech</th><th class="num">Idle</th></tr></thead><tbody>
            <?php foreach (array_slice($untouched, 0, 12) as $r) { ?>
                <tr><td><?=$tn($r['ticket_id'], $r['ticketID'], $r['subject'])?></td><td><?=$h(CM::staffName($r['staff_id']) ?: '—')?></td>
                    <td class="num"><?=floor((CM::dbNow() - strtotime($r['last'])) / 86400)?> days</td></tr>
            <?php } ?></tbody></table>
            <?php if (count($untouched) > 12) echo '<p class="cm-muted cm-small">+'.(count($untouched)-12).' more</p>'; } ?>
        </div>
    </div>

    <h2>Team <span class="cm-muted">&mdash; <?=$days?> days, <?=$workDays?> working days</span></h2>
    <div class="cm-card">
        <table class="cm-table">
            <thead><tr><th>Tech</th><th class="num">Open</th><th class="num">Late</th><th class="num">Closed</th><th>Hours logged</th><th class="num">Per day</th><th class="num">Today</th><th class="num" title="Time entries with almost no description">Thin notes</th><th>On it now</th></tr></thead>
            <tbody>
            <?php foreach ($team as $m) {
                $cls = $m['target'] ? ($m['perday'] >= $m['target'] ? 'good' : ($m['perday'] >= $m['target']*0.7 ? 'warn' : 'bad')) : ''; ?>
                <tr>
                    <td><a href="<?=$h($listUrl(array('a'=>'search','status'=>'open','staff_id'=>$m['id'],'advance_search'=>'Search')))?>"><?=$h($m['name'])?></a></td>
                    <td class="num"><?=$m['open']?></td>
                    <td class="num"><?=$m['late'] ? '<span class="cm-tag cm-tag-red">'.$m['late'].'</span>' : '0'?></td>
                    <td class="num"><?=$m['closed']?></td>
                    <td><div class="cm-hbar"><span class="cm-hbar-track"><span class="cm-hbar-fill" style="width:<?=round($m['secs']/$maxTeamSecs*100)?>%"></span></span><span class="cm-hbar-val"><?=$hrs($m['secs'])?></span></div></td>
                    <td class="num"><span class="<?=$cls ? 'cm-tag cm-tag-'.($cls=='good'?'green':($cls=='warn'?'amber':'red')) : ''?>" title="<?=$m['target'] ? 'Goal '.$m['target'].' h/day' : 'No daily goal set'?>"><?=number_format($m['perday'], 1)?>h<?=$m['target'] ? ' / '.$m['target'].'h' : ''?></span></td>
                    <td class="num"><?=$m['today'] ? $hrs($m['today']) : '—'?></td>
                    <td class="num"><?=$m['thin'] ? '<span class="cm-tag cm-tag-amber">'.$m['thin'].'</span>' : '0'?></td>
                    <td><?php foreach (array_slice($m['onit'], 0, 2) as $o) echo '<div class="cm-small">'.$tn($o['ticket_id'], $o['ticketID'], $o['subject']).'</div>'; ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
        <p class="cm-muted cm-small">Per day = hours logged &divide; working days. Goal = the &ldquo;target&rdquo; on the staff member (hours per day). Closed = tickets the tech closed.</p>
    </div>

    <h2>Clients <span class="cm-muted">&mdash; <?=$days?> days</span></h2>
    <div class="cm-grid2">
        <div class="cm-card">
            <h3>Most hours</h3>
            <table class="cm-table"><thead><tr><th>Client</th><th>Hours</th><th class="num">Tickets</th></tr></thead><tbody>
            <?php foreach ($topClients as $c) { ?>
                <tr><td><a href="<?=$h($listUrl(array('a'=>'search','status'=>'any','client_id'=>$c['client_id'],'advance_search'=>'Search')))?>"><?=$h($c['account_name'] ?: 'Client #'.$c['client_id'])?></a></td>
                    <td><div class="cm-hbar"><span class="cm-hbar-track"><span class="cm-hbar-fill" style="width:<?=round($c['s']/$maxClientSecs*100)?>%"></span></span><span class="cm-hbar-val"><?=$hrs($c['s'])?></span></div></td>
                    <td class="num"><?=(int)$c['tickets']?></td></tr>
            <?php } if (!$topClients) echo '<tr><td colspan="3" class="cm-empty">No time logged.</td></tr>'; ?>
            </tbody></table>
        </div>
        <div class="cm-card">
            <h3>Near or over their hours goal <span class="cm-muted">&mdash; this month</span></h3>
            <?php if (!$overGoal) { ?><p class="cm-empty">No client above 80% of its goal.</p><?php } else { ?>
            <table class="cm-table"><thead><tr><th>Client</th><th>Used of goal</th></tr></thead><tbody>
            <?php foreach ($overGoal as $c) { $pct = round($c['s'] / ($c['goal']*3600) * 100); ?>
                <tr><td><?=$h($c['account_name'])?></td>
                    <td><div class="cm-hbar"><span class="cm-hbar-track"><span class="cm-hbar-fill <?=$pct>=100?'bad':'warn'?>" style="width:<?=min(100,$pct)?>%"></span></span><span class="cm-hbar-val"><?=$hrs($c['s'])?> / <?=(float)$c['goal']?>h</span></div></td></tr>
            <?php } ?></tbody></table><?php } ?>
            <p class="cm-muted cm-small">Goal = &ldquo;Goal (in hours)&rdquo; on the client in Admin &gt; Clients.</p>
            <h3 style="margin-top:16px">Recurring issues &amp; sales opportunities <span class="cm-muted">&mdash; open</span></h3>
            <?php if (!$recurring && !$sales) echo '<p class="cm-empty">None.</p>'; ?>
            <?php foreach ($recurring as $r) echo '<div class="cm-small"><span class="cm-tag cm-tag-red">Recurring</span> '.$tn($r['ticket_id'], $r['ticketID'], $r['subject']).' &middot; '.$h(getAccountName($r['client_id'])).'</div>'; ?>
            <?php foreach ($sales as $r) echo '<div class="cm-small"><span class="cm-tag cm-tag-green">Sales</span> '.$tn($r['ticket_id'], $r['ticketID'], $r['subject']).' &middot; '.$h(getAccountName($r['client_id'])).'</div>'; ?>
        </div>
    </div>

    <h2>Money &amp; leaks</h2>
    <div class="cm-kpis">
        <div class="cm-kpi <?=$noTime?'cm-kpi-warn':'cm-kpi-good'?>"><div class="cm-kpi-label">Closed with no time logged</div><div class="cm-kpi-val"><?=count($noTime)?></div><div class="cm-kpi-note"><?=$days?> days, flat-rate excluded</div></div>
        <a class="cm-kpi <?=!empty($unbilled[0]['n'])?'cm-kpi-warn':''?>" href="admin.php?t=invoicing&amp;a=new"><div class="cm-kpi-label">Not invoiced, older than 30 days</div><div class="cm-kpi-val"><?=$hrs($unbilled[0]['s'] ?? 0)?></div><div class="cm-kpi-note"><?=(int)($unbilled[0]['n'] ?? 0)?> time entries (last 12 months)</div></a>
        <div class="cm-kpi"><div class="cm-kpi-label">Parts sold</div><div class="cm-kpi-val">$<?=number_format($partsPrice, 0)?></div><div class="cm-kpi-note"><?php if ($partsCost > 0) { ?>margin $<?=number_format($partsPrice - $partsCost, 0)?> (<?=$partsPrice > 0 ? round(($partsPrice-$partsCost)/$partsPrice*100) : 0?>%)<?php } else { ?>no part costs entered &rarr; margin unknown<?php } ?></div></div>
    </div>
    <div class="cm-grid2" style="margin-top:14px">
        <div class="cm-card">
            <h3>Closed with no time logged</h3>
            <?php if (!$noTime) { ?><p class="cm-empty">None.</p><?php } else { ?>
            <table class="cm-table"><thead><tr><th>Ticket</th><th>Client</th><th>Closed by</th></tr></thead><tbody>
            <?php foreach (array_slice($noTime, 0, 12) as $r) { ?>
                <tr><td><?=$tn($r['ticket_id'], $r['ticketID'], $r['subject'])?></td><td><?=$h(getAccountName($r['client_id']))?></td><td><?=$h(CM::staffName($r['close_by']) ?: '—')?></td></tr>
            <?php } ?></tbody></table>
            <?php if (count($noTime) > 12) echo '<p class="cm-muted cm-small">+'.(count($noTime)-12).' more</p>'; } ?>
        </div>
        <div class="cm-card">
            <h3>Not invoiced after 30 days &mdash; by client</h3>
            <?php if (!$unbilledBy) { ?><p class="cm-empty">Nothing waiting.</p><?php } else { ?>
            <table class="cm-table"><thead><tr><th>Client</th><th class="num">Entries</th><th class="num">Hours</th></tr></thead><tbody>
            <?php foreach ($unbilledBy as $c) { ?>
                <tr><td><?=$h($c['account_name'] ?: 'No company')?></td><td class="num"><?=(int)$c['n']?></td><td class="num"><?=$hrs($c['s'])?></td></tr>
            <?php } ?></tbody></table><?php } ?>
            <p class="cm-muted cm-small">Time entries with no invoice number yet (Invoicing &gt; New Invoice).</p>
        </div>
    </div>

    <h2>Trends</h2>
    <div class="cm-kpis">
        <div class="cm-kpi"><div class="cm-kpi-label">Created / closed</div><div class="cm-kpi-val"><?=(int)$created?> / <?=(int)$closedN?></div><div class="cm-kpi-note"><?=$days?> days &middot; backlog <?=$created > $closedN ? 'growing' : 'shrinking'?></div></div>
        <div class="cm-kpi"><div class="cm-kpi-label">First reply (median)</div><div class="cm-kpi-val"><?=$frMedian === null ? '—' : CM::span($frMedian*60)?></div><div class="cm-kpi-note">email &amp; web tickets</div></div>
        <div class="cm-kpi"><div class="cm-kpi-label">Time to close (median)</div><div class="cm-kpi-val"><?=$rsMedian === null ? '—' : CM::span($rsMedian*3600)?></div></div>
        <div class="cm-kpi"><div class="cm-kpi-label">Reopened</div><div class="cm-kpi-val"><?=(int)$reopened?></div><div class="cm-kpi-note"><?=$closedN ? round($reopened/$closedN*100) : 0?>% of closed</div></div>
    </div>
    <div class="cm-grid2" style="margin-top:14px">
        <div class="cm-card">
            <h3>Tickets per week <span class="cm-muted">&mdash; last 12 weeks</span></h3>
            <div class="cm-legend" style="margin:0 0 4px"><span><i class="cm-col-in"></i> Created</span><span><i class="cm-col-out"></i> Closed</span></div>
            <div class="cm-cols" role="img" aria-label="Tickets created and closed per week">
                <?php foreach ($weeks as $w) { ?>
                    <div class="cm-col" title="<?=$h('Week of '.$w['label'].': '.$w['in'].' created, '.$w['out'].' closed')?>">
                        <span class="cm-col-in" style="height:<?=round($w['in']/$maxWeek*100)?>%"></span>
                        <span class="cm-col-out" style="height:<?=round($w['out']/$maxWeek*100)?>%"></span>
                    </div>
                <?php } ?>
            </div>
            <div class="cm-col-lbl"><?php foreach ($weeks as $w) echo '<span>'.$h($w['label']).'</span>'; ?></div>
            <details style="margin-top:8px"><summary class="cm-small cm-muted">Show as table</summary>
                <table class="cm-table"><thead><tr><th>Week of</th><th class="num">Created</th><th class="num">Closed</th></tr></thead><tbody>
                <?php foreach ($weeks as $w) echo '<tr><td>'.$h($w['label']).'</td><td class="num">'.$w['in'].'</td><td class="num">'.$w['out'].'</td></tr>'; ?>
                </tbody></table></details>
        </div>
        <div class="cm-card">
            <h3>Where tickets come from <span class="cm-muted">&mdash; <?=$days?> days</span></h3>
            <?php $maxSrc = max(1, max(array_column($sources, 'n') ?: array(1))); ?>
            <table class="cm-table"><tbody>
            <?php foreach ($sources as $s) { ?>
                <tr><td style="width:110px"><?=$h($s['src'])?></td><td><div class="cm-hbar"><span class="cm-hbar-track"><span class="cm-hbar-fill" style="width:<?=round($s['n']/$maxSrc*100)?>%"></span></span><span class="cm-hbar-val"><?=(int)$s['n']?></span></div></td></tr>
            <?php } ?>
            </tbody></table>
        </div>
    </div>
</div>
<?php require_once(STAFFINC_DIR.'footer.inc.php'); ?>
