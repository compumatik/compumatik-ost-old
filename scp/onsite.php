<?php
/*********************************************************************
    onsite.php  —  Onsite visits board (Modern look)

    Week grid (Mon-Fri x technician). Tickets waiting on an onsite visit
    are listed under "To schedule"; drag one onto a tech/day (or use
    "Plan") to book it. Visits are stored in ost_cm_onsite.
**********************************************************************/
require('staff.inc.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$wk = (int)($_GET['w'] ?? 0);
$wk = max(-26, min(26, $wk));
$monday = strtotime('monday this week', time()) + $wk * 7 * 86400;
$days = array(); for ($i = 0; $i < 5; $i++) $days[] = strtotime("+$i day", $monday);
$from = date('Y-m-d 00:00:00', $days[0]); $to = date('Y-m-d 23:59:59', $days[4]);
$WAIT_STATUS = 9;   // "8. Waiting on Scheduled Onsite"

// visits this week
$visits = array();
$res = db_query('SELECT o.ticket_id, o.visit_date, o.staff_id, o.note, t.ticketID, t.subject, t.client_id, t.status FROM ost_cm_onsite o JOIN '.TICKET_TABLE.' t ON t.ticket_id=o.ticket_id'
    .' WHERE o.visit_date BETWEEN '.CM::q($from).' AND '.CM::q($to).' ORDER BY o.visit_date');
while ($res && ($r = db_fetch_array($res))) $visits[(int)$r['staff_id']][date('Y-m-d', strtotime($r['visit_date']))][] = $r;

// techs: every active staff member (visits for staff that left still show under their id)
$techs = array();
$res = db_query('SELECT staff_id, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive=1 ORDER BY firstname, lastname');
while ($res && ($r = db_fetch_array($res))) $techs[(int)$r['staff_id']] = trim($r['firstname'].' '.$r['lastname']);
foreach (array_keys($visits) as $sid) if ($sid && !isset($techs[$sid])) $techs[$sid] = CM::staffName($sid) ?: 'Staff #'.$sid;
$techs = array(0 => 'Not assigned') + $techs;

// to schedule: open tickets waiting on onsite, or with an "On Site" time log planned, without a visit booked
$todo = array();
$res = db_query('SELECT t.ticket_id, t.ticketID, t.subject, t.client_id, t.staff_id, t.created FROM '.TICKET_TABLE.' t'
    .' WHERE t.status="open" AND t.working_status='.$WAIT_STATUS
    .' AND NOT EXISTS (SELECT 1 FROM ost_cm_onsite o WHERE o.ticket_id=t.ticket_id AND o.visit_date >= '.CM::q(date('Y-m-d 00:00:00')).') ORDER BY t.created');
while ($res && ($r = db_fetch_array($res))) $todo[] = $r;

$nav->setTabActive('tickets');
$nav->addSubMenu(array('desc'=>'Open tickets','href'=>'tickets.php','iconclass'=>'Ticket'));
$nav->addSubMenu(array('desc'=>'Onsite board','href'=>'onsite.php','iconclass'=>'Ticket'));
if($thisuser->isAdmin() || $thisuser->isManager()) $nav->addSubMenu(array('desc'=>'Manager dashboard','href'=>'manager.php','iconclass'=>'Ticket'));
require_once(STAFFINC_DIR.'header.inc.php');
$card = function($r, $visit) {
    $client = getAccountName($r['client_id']);
    $out = '<div class="cm-visit" draggable="true" data-tid="'.(int)$r['ticket_id'].'" data-staff="'.(int)($r['staff_id'] ?? 0).'"'
         .' title="'.CM::h('#'.$r['ticketID'].' '.$r['subject']).'">';
    if ($visit) $out .= '<span class="cm-muted">'.date('H:i', strtotime($r['visit_date'])).'</span>';
    $out .= '<b>'.CM::h($client ?: 'No company').'</b><a href="tickets.php?id='.(int)$r['ticket_id'].'">#'.CM::h($r['ticketID']).'</a> '.CM::h(Format::truncate($r['subject'], 60));
    if ($visit && $r['note'] !== '') $out .= '<div class="cm-muted">'.CM::h($r['note']).'</div>';
    $out .= '<div class="cm-visit-actions"><button type="button" class="cm-linkbtn" onclick="cmPlan('.(int)$r['ticket_id'].', this)">'.($visit ? 'Change' : 'Plan').'</button>'
         .($visit ? ' &middot; <button type="button" class="cm-linkbtn" onclick="cmUnplan('.(int)$r['ticket_id'].')">Remove</button>' : '').'</div>';
    return $out.'</div>';
};
?>
<style>
.cm-linkbtn { background: none; border: 0; padding: 0; color: var(--ost-blue-dark); cursor: pointer; font: 600 11.5px Inter, sans-serif; text-decoration: underline; }
.cm-visit-actions { margin-top: 3px; }
.cm-plan { position: fixed; inset: 0; background: rgba(15,23,42,.45); display: flex; align-items: center; justify-content: center; z-index: 300; }
.cm-plan form { background: var(--ost-card); color: var(--ost-ink); border-radius: 12px; padding: 18px 20px; width: min(420px, 92vw); display: flex; flex-direction: column; gap: 10px; box-shadow: 0 20px 50px rgba(0,0,0,.3); }
.cm-plan label { display: flex; flex-direction: column; gap: 4px; font-size: 12.5px; color: var(--ost-muted); }
.cm-plan input, .cm-plan select { padding: 7px 9px; border: 1px solid var(--ost-line); border-radius: 8px; background: var(--ost-card); color: var(--ost-ink); font-size: 14px; }
</style>
<div class="cm-page">
    <h1>Onsite board</h1>
    <p class="cm-page-sub">Week of <?=date('l j F Y', $days[0])?>. Drag a ticket onto a technician and a day, or click <b>Plan</b>.</p>
    <div class="cm-filters">
        <a class="cm-btn" href="onsite.php?w=<?=$wk-1?>">&larr; Previous week</a>
        <?php if ($wk) { ?><a class="cm-btn" href="onsite.php">This week</a><?php } ?>
        <a class="cm-btn" href="onsite.php?w=<?=$wk+1?>">Next week &rarr;</a>
    </div>

    <h2>To schedule <span class="cm-muted">&mdash; open tickets in &ldquo;<?=CM::h(getWorkStatus($WAIT_STATUS))?>&rdquo; with no visit booked</span></h2>
    <div class="cm-unsched" id="cm-todo">
        <?php foreach ($todo as $r) echo $card($r, false); if (!$todo) echo '<p class="cm-empty">Nothing waiting.</p>'; ?>
    </div>

    <h2>Visits</h2>
    <div class="cm-board-wrap">
    <div class="cm-board">
        <div class="cm-bh">Technician</div>
        <?php foreach ($days as $d) { ?><div class="cm-bh<?=date('Y-m-d',$d)===date('Y-m-d')?' today':''?>"><?=date('D j M', $d)?></div><?php } ?>
        <?php foreach ($techs as $sid => $name) {
            $hasAny = !empty($visits[$sid]);
            if ($sid === 0 && !$hasAny) continue; ?>
            <div class="cm-btech"><span class="cm-avatar"><?=CM::h(strtoupper(implode('', array_map(function($p){ return mb_substr($p,0,1); }, array_slice(preg_split('/\s+/', $name), 0, 2)))))?></span><?=CM::h($name)?></div>
            <?php foreach ($days as $d) { $key = date('Y-m-d', $d); ?>
                <div class="cm-slot" data-staff="<?=$sid?>" data-day="<?=$key?>">
                    <?php foreach ($visits[$sid][$key] ?? array() as $v) echo $card($v, true); ?>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
    </div>
    <p class="cm-muted cm-small">Dropping a ticket on a day books it at 9:00 &mdash; use <b>Change</b> to set the time or add a note. This board is new: tell us what to add (map, travel time, client address...).</p>
</div>

<div class="cm-plan" id="cm-plan" hidden>
    <form onsubmit="cmPlanSave(event)">
        <strong>Plan onsite visit</strong>
        <input type="hidden" name="ticket_id">
        <label>Date and time<input type="datetime-local" name="visit_date" required></label>
        <label>Technician<select name="staff_id"><option value="0">Not assigned</option><?php foreach ($techs as $sid => $n) if ($sid) echo '<option value="'.$sid.'">'.CM::h($n).'</option>'; ?></select></label>
        <label>Note (optional)<input type="text" name="note" maxlength="250" placeholder="e.g. bring new switch"></label>
        <div style="display:flex;gap:8px;justify-content:flex-end"><button type="button" class="cm-btn cm-btn-ghost" onclick="document.getElementById('cm-plan').hidden=true">Cancel</button><button class="cm-btn cm-btn-primary">Save</button></div>
    </form>
</div>

<script>
(function(){
    function post(data, ok){ $.ajax({url:'modern.ajax.php', type:'POST', data:data, dataType:'json',
        success:function(r){ if(r.error) alert(r.error); else ok(r); },
        error:function(x){ var m='Request failed'; try{ m=JSON.parse(x.responseText).error||m; }catch(e){} alert(m); }}); }
    var drag = null;
    document.addEventListener('dragstart', function(e){ var c = e.target.closest && e.target.closest('.cm-visit'); if(!c) return; drag = c; e.dataTransfer.setData('text/plain', c.dataset.tid); });
    document.querySelectorAll('.cm-slot').forEach(function(s){
        s.addEventListener('dragover', function(e){ e.preventDefault(); s.classList.add('drop'); });
        s.addEventListener('dragleave', function(){ s.classList.remove('drop'); });
        s.addEventListener('drop', function(e){
            e.preventDefault(); s.classList.remove('drop');
            var tid = e.dataTransfer.getData('text/plain'); if(!tid) return;
            var time = '09:00';
            if (drag) { var t = drag.querySelector('.cm-muted'); if (t && /^\d\d:\d\d$/.test(t.textContent)) time = t.textContent; }
            post({a:'onsite_set', ticket_id:tid, visit_date:s.dataset.day+' '+time, staff_id:s.dataset.staff, note:''}, function(){ location.reload(); });
        });
    });
    window.cmPlan = function(tid, btn){
        var f = document.querySelector('#cm-plan form'), card = btn.closest('.cm-visit'), slot = btn.closest('.cm-slot');
        f.ticket_id.value = tid;
        var day = slot ? slot.dataset.day : '<?=date('Y-m-d', max(time(), $days[0]))?>';
        var t = card.querySelector('.cm-muted'); var time = (t && /^\d\d:\d\d$/.test(t.textContent)) ? t.textContent : '09:00';
        f.visit_date.value = day + 'T' + time;
        f.staff_id.value = slot ? slot.dataset.staff : (card.dataset.staff || 0);
        document.getElementById('cm-plan').hidden = false;
        f.visit_date.focus();
    };
    window.cmPlanSave = function(e){
        e.preventDefault(); var f = e.target;
        post({a:'onsite_set', ticket_id:f.ticket_id.value, visit_date:f.visit_date.value.replace('T',' '), staff_id:f.staff_id.value, note:f.note.value}, function(){ location.reload(); });
    };
    window.cmUnplan = function(tid){ if(confirm('Remove this visit from the board?')) post({a:'onsite_clear', ticket_id:tid}, function(){ location.reload(); }); };
    document.addEventListener('keydown', function(e){ if(e.key==='Escape') document.getElementById('cm-plan').hidden = true; });
})();
</script>
<?php require_once(STAFFINC_DIR.'footer.inc.php'); ?>
