<?php
/*********************************************************************
    tickets.modern.inc.php

    Modern look: ticket list on the left, the selected ticket on the right
    (the normal ticket page, loaded in a frame, so every feature still works).
    Included by tickets.inc.php; uses its $tickets_res, $pageNav, $showing,
    $results_type and $qstr. "Table" switches back to the full table
    (tickets.php?...&view=table) for bulk actions.
**********************************************************************/
if(!defined('OSTSCPINC') || !is_object($thisuser)) die('Access Denied');

$mrows = array();
while ($tickets_res && ($__r = db_fetch_array($tickets_res))) $mrows[] = $__r;
prefetchTotalTimes(array_column($mrows, 'ticket_id'));

$self_qs = $_GET; unset($self_qs['view'], $self_qs['sel']);
$table_url = 'tickets.php?'.http_build_query($self_qs + array('view' => 'table'));
$selected = isset($_GET['sel']) ? (int)$_GET['sel'] : 0;
if (!$selected && $mrows) $selected = (int)$mrows[0]['ticket_id'];

function ost_modern_when($datetime) {
    $ts = strtotime($datetime);
    if (!$ts) return '';
    if (date('Y-m-d', $ts) === date('Y-m-d')) return date('H:i', $ts);
    if (date('Y', $ts) === date('Y')) return date('M j', $ts);
    return date('M j, Y', $ts);
}
?>
<style>#basic{display:none}</style><?php /* the bar below has the quick search */ ?>
<div class="ost-listbar">
    <h1><?=Format::htmlchars($results_type)?></h1>
    <span class="ost-count"><?=$showing?></span>
    <form action="tickets.php" method="get" role="search">
        <label for="ost-q" style="position:absolute;left:-9999px">Search tickets</label>
        <input type="text" id="ost-q" name="query" placeholder="Search ticket #, subject, client, email…" value="<?=Format::htmlchars($_REQUEST['query'] ?? '')?>">
        <input type="hidden" name="a" value="search">
        <input type="hidden" name="basic_search" value="Search">
        <button type="submit" class="ost-btn">Search</button>
        <a class="ost-btn" href="#" onclick="var a=document.getElementById('advance'); if(a){a.style.display=(a.style.display=='block'?'none':'block');} return false;">Advanced</a>
        <a class="ost-btn" href="<?=Format::htmlchars($table_url)?>" title="Full table with bulk actions">Table</a>
    </form>
</div>

<div class="ost-split">
    <div class="ost-list" role="list">
    <?php if (!$mrows) { ?>
        <div class="ost-pager">No tickets here.</div>
    <?php }
    foreach ($mrows as $row) {
        $tid = (int)$row['ticket_id'];
        $who = getAccountName($row['client_id']) ?: $row['name'];
        $staff = $row['staff_id'] ? getStaffName($row['staff_id']) : 'Unassigned';
        $unread = !strcasecmp($row['status'], 'open') && !$row['isanswered'];
        $ws = $row['working_status'] ? getWorkStatus($row['working_status']) : '';
        $pri = $row['priority_color'] ? $row['priority_color'] : '#CBD5E1';
    ?>
        <a role="listitem" class="ost-item<?=$tid === $selected ? ' sel' : ''?><?=$unread ? ' unread' : ''?>" href="tickets.php?id=<?=$tid?>" data-tid="<?=$tid?>">
            <span class="dot" style="background:<?=Format::htmlchars($pri)?>" title="Priority: <?=Format::htmlchars($row['priority_desc'])?>"></span>
            <span class="body">
                <span class="top"><span class="who"><?=Format::htmlchars($who)?></span><span class="when"><?=ost_modern_when($row['created'])?></span></span>
                <span class="subj"><?=Format::htmlchars($row['subject'])?></span>
                <span class="meta">
                    <span>#<?=Format::htmlchars($row['ticketID'])?></span>
                    <span><?=Format::htmlchars($staff)?></span>
                    <span><?=getTotalTime($tid)?></span>
                    <?php if ($row['lock_id']) { ?><span title="Someone has this ticket open">Locked</span><?php } ?>
                    <?php if ($row['attachments']) { ?><span title="Has attachments">Attachment</span><?php } ?>
                    <?php if ($ws) { ?><span class="ost-tag" style="background:<?=Format::htmlchars(getWorkColor($row['working_status']))?>"><?=Format::htmlchars($ws)?></span><?php } ?>
                </span>
            </span>
        </a>
    <?php } ?>
    <?php if ($pageNav && $pageNav->getNumPages() > 1) { ?>
        <div class="ost-pager">Page: <?=$pageNav->getPageLinks()?></div>
    <?php } ?>
    </div>
    <div class="ost-preview">
        <?php if ($selected) { ?>
        <a class="ost-btn ost-open-full" id="ost-open-full" href="tickets.php?id=<?=$selected?>" target="_top">Open full page</a>
        <iframe id="ost-preview-frame" title="Ticket preview" src="tickets.php?id=<?=$selected?>"></iframe>
        <?php } else { ?>
        <div class="ost-empty">Select a ticket</div>
        <?php } ?>
    </div>
</div>

<script type="text/javascript">
(function(){
    var frame = document.getElementById('ost-preview-frame');
    var full = document.getElementById('ost-open-full');
    var items = document.querySelectorAll('.ost-item[data-tid]');
    function previewVisible(){ return frame && frame.offsetParent !== null; }
    items.forEach(function(a){
        a.addEventListener('click', function(e){
            if (!previewVisible() || e.ctrlKey || e.metaKey || e.shiftKey) return; // phones / new tab: normal link
            e.preventDefault();
            var tid = a.getAttribute('data-tid');
            items.forEach(function(x){ x.classList.remove('sel'); });
            a.classList.add('sel');
            frame.src = 'tickets.php?id=' + tid;
            if (full) full.href = 'tickets.php?id=' + tid;
            try { var u = new URL(location.href); u.searchParams.set('sel', tid); history.replaceState(null, '', u); } catch (x) {}
        });
    });
})();
</script>
