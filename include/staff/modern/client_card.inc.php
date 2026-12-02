<?php
/* Modern look: client panel on the ticket page (replaces the Classic "Open Tickets" + "Services Plans" boxes).
   Same data, laid out as cards: hours this month, contracts with what they cover, open tickets, recent tickets. */
if(!defined('OSTSCPINC') || !is_object($thisuser) || !is_object($ticket)) die('Access Denied');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$cc_cid = (int)$ticket->getAccountId();
$cc_client = $cc_cid ? db_cached_row(CLIENT_TABLE, 'client_id', $cc_cid) : null;
$cc_grp = db_cached_row(STAFF_TABLE, 'staff_id', $thisuser->getId());
$cc_canSeeOthers = $cc_grp && (int)$cc_grp['group_id'] < 5;   // same rule as the Classic panel

// hours logged for this client this month (and last month for comparison)
$cc_month = $cc_last = 0;
if ($cc_cid) {
    $r = db_query('SELECT 1 AS id,'
        .' SUM(IF(tl.timein >= '.CM::q(date('Y-m-01')).', TIMESTAMPDIFF(SECOND, tl.timein, tl.timeout), 0)),'
        .' SUM(IF(tl.timein <  '.CM::q(date('Y-m-01')).', TIMESTAMPDIFF(SECOND, tl.timein, tl.timeout), 0))'
        .' FROM '.TIME_LOG_TABLE.' tl JOIN '.TICKET_TABLE.' t ON t.ticket_id=tl.ticket_id'
        .' WHERE t.client_id='.$cc_cid.' AND tl.timein >= '.CM::q(date('Y-m-01', strtotime('first day of last month'))).' AND tl.timeout > tl.timein');
    if ($r && ($row = db_fetch_row($r))) { $cc_month = (int)$row[1]; $cc_last = (int)$row[2]; }
}
$cc_goal = $cc_client ? (float)$cc_client['goal'] : 0;     // "Goal (in hours)" from Admin > Clients
$cc_pct = $cc_goal > 0 ? min(100, round($cc_month / 3600 / $cc_goal * 100)) : 0;
$cc_hfmt = function($s) { $m = (int)round($s / 60); return intdiv($m, 60).'h '.str_pad($m % 60, 2, '0', STR_PAD_LEFT); };

// contracts and the assistance modes they cover
$cc_contracts = array();
$cc_modes = array();
if ($cc_cid && ($ids = getAccountContract($cc_cid)) && preg_match('/^[\d,\s]+$/', $ids)) {
    $res = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_name');
    while ($res && ($r = db_fetch_array($res))) $cc_modes[(int)$r['reason_id']] = ucwords($r['reason_name']);
    $res = db_query('SELECT contract_id, contract_name, contract_assistance FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ('.trim($ids, ', ').') ORDER BY contract_name');
    while ($res && ($r = db_fetch_array($res))) $cc_contracts[] = array('name'=>trim($r['contract_name']), 'covers'=>array_map('intval', array_filter(explode(',', $r['contract_assistance']))));
}

// other open tickets + recent closed ones of this client
$cc_open = $cc_recent = array();
if ($cc_cid) {
    $res = db_query('SELECT t.ticket_id, t.ticketID, t.subject, t.staff_id, t.working_status, t.priority_id, t.created, t.isanswered, t.lastmessage, t.lastresponse, t.status'
        .' FROM '.TICKET_TABLE.' t WHERE t.client_id='.$cc_cid.' AND t.status="open" ORDER BY t.created DESC LIMIT 15');
    while ($res && ($r = db_fetch_array($res))) $cc_open[] = $r;
    $res = db_query('SELECT t.ticket_id, t.ticketID, t.subject, t.staff_id, t.closed FROM '.TICKET_TABLE.' t'
        .' WHERE t.client_id='.$cc_cid.' AND t.status="closed" ORDER BY t.closed DESC LIMIT 5');
    while ($res && ($r = db_fetch_array($res))) $cc_recent[] = $r;
}
$cc_initials = function($sid) { $n = CM::staffName($sid); if (!$n) return '—'; $p = preg_split('/\s+/', $n); return strtoupper(mb_substr($p[0],0,1).(isset($p[1]) ? mb_substr($p[1],0,1) : '')); };
?>
<tr><td colspan="2" class="cm-cc-cell">
<section class="cm-cc" aria-label="Client">
    <div class="cm-cc-card cm-cc-hours">
        <h3>Hours this month</h3>
        <?php if (!$cc_cid) { ?>
            <p class="cm-muted">No company on this ticket.</p>
        <?php } else { ?>
            <div class="cm-cc-big"><?=$cc_hfmt($cc_month)?><?php if ($cc_goal > 0) { ?><span class="cm-muted"> / <?=rtrim(rtrim(number_format($cc_goal, 2, '.', ''), '0'), '.')?>h goal</span><?php } ?></div>
            <?php if ($cc_goal > 0) { ?>
            <div class="cm-bar" role="progressbar" aria-valuenow="<?=$cc_pct?>" aria-valuemin="0" aria-valuemax="100" aria-label="Hours used of goal"><span class="<?=$cc_pct>=100?'cm-bar-over':($cc_pct>=80?'cm-bar-warn':'')?>" style="width:<?=$cc_pct?>%"></span></div>
            <?php } ?>
            <p class="cm-muted">Last month: <?=$cc_hfmt($cc_last)?></p>
            <p class="cm-cc-links">
                <a href="tickets.php?a=search&amp;query=&amp;status=any&amp;staff_id=any&amp;client_id=<?=$cc_cid?>&amp;stype=LIKE&amp;sort=date&amp;order=DESC&amp;advance_search=Search" target="_blank">All tickets</a>
                <?php if ($thisuser->isAdmin()) { ?> &middot; <a href="admin.php?t=clients&amp;a=manager&amp;id=<?=$cc_cid?>" target="_blank">Client file</a><?php } ?>
            </p>
        <?php } ?>
    </div>

    <div class="cm-cc-card cm-cc-plans">
        <h3>Service plans</h3>
        <?php if (!$cc_contracts) { ?>
            <p class="cm-muted">No service plan &mdash; all work is billable.</p>
        <?php } else { ?>
            <table class="cm-cc-plan-table">
                <thead><tr><th scope="col">Plan</th><?php foreach ($cc_modes as $mid => $mname) { ?><th scope="col"><?=CM::h($mname)?></th><?php } ?></tr></thead>
                <tbody>
                <?php foreach ($cc_contracts as $c) { ?>
                    <tr><th scope="row"><?=CM::h($c['name'])?></th>
                    <?php foreach ($cc_modes as $mid => $mname) { $yes = in_array($mid, $c['covers'], true); ?>
                        <td class="<?=$yes?'cm-yes':'cm-no'?>" title="<?=CM::h($mname.($yes ? ': covered' : ': billable'))?>"><?=$yes?'&#10003;':'&ndash;'?></td>
                    <?php } ?></tr>
                <?php } ?>
                </tbody>
            </table>
            <p class="cm-muted cm-small">&#10003; covered by the plan &nbsp; &ndash; billable</p>
        <?php } ?>
    </div>

    <?php if ($cc_canSeeOthers) { ?>
    <div class="cm-cc-card cm-cc-open">
        <h3>Open tickets <span class="cm-count"><?=count($cc_open)?></span></h3>
        <?php if (!$cc_open) { ?><p class="cm-muted">None.</p><?php } ?>
        <ul class="cm-cc-list">
        <?php foreach ($cc_open as $o) { $self = (int)$o['ticket_id'] === (int)$ticket->getId(); ?>
            <li<?=$self?' class="cm-self"':''?>>
                <span class="cm-avatar" title="<?=CM::h(CM::staffName($o['staff_id']) ?: 'Unassigned')?>"><?=CM::h($cc_initials($o['staff_id']))?></span>
                <?php if ($self) { ?><span class="cm-cc-subj"><b>#<?=CM::h($o['ticketID'])?></b> <?=CM::h($o['subject'])?> <em>(this ticket)</em></span>
                <?php } else { ?><a class="cm-cc-subj" href="tickets.php?id=<?=(int)$o['ticket_id']?>"><b>#<?=CM::h($o['ticketID'])?></b> <?=CM::h($o['subject'])?></a><?php } ?>
                <?php if ($o['working_status']) { ?><span class="ost-label ost-label-strong" style="background:<?=CM::h(getWorkColor($o['working_status']))?>"><?=CM::h(getWorkStatus($o['working_status']))?></span><?php } ?>
            </li>
        <?php } ?>
        </ul>
    </div>
    <?php } ?>

    <div class="cm-cc-card cm-cc-recent">
        <h3>Recently closed</h3>
        <?php if (!$cc_recent) { ?><p class="cm-muted">None.</p><?php } ?>
        <ul class="cm-cc-list">
        <?php foreach ($cc_recent as $o) { ?>
            <li><span class="cm-date"><?=CM::h($o['closed'] ? CM::showDb($o['closed'], 'd M') : '')?></span>
                <a class="cm-cc-subj" href="tickets.php?id=<?=(int)$o['ticket_id']?>"><b>#<?=CM::h($o['ticketID'])?></b> <?=CM::h($o['subject'])?></a>
                <span class="cm-avatar cm-avatar-sm" title="<?=CM::h(CM::staffName($o['staff_id']))?>"><?=CM::h($cc_initials($o['staff_id']))?></span></li>
        <?php } ?>
        </ul>
    </div>
</section>
</td></tr>
