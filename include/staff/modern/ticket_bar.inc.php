<?php
/* Modern look, top of the ticket page:
   - BIG banner when another technician is on this ticket (viewing / replying / ON IT)
   - reply/solve target chip, snooze, work timer
   - better-subject suggestion with one-click replace
   Included from viewticket.inc.php only when UI_MODERN. */
if(!defined('OSTSCPINC') || !is_object($thisuser) || !is_object($ticket)) die('Access Denied');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$cm_tid    = (int)$ticket->getId();
$cm_me     = (int)$thisuser->getId();
CM::ping($cm_tid, $cm_me, 'viewing');
CM::markMentionsSeen($cm_me, $cm_tid);
$cm_others = CM::others($cm_tid, $cm_me);
CM::ackSnooze($cm_tid, $cm_me);  // opening the ticket counts as acknowledging a finished snooze (no "Snooze is up" pop-up for it)
$cm_snooze = $ticket->isOpen() ? CM::getSnooze($cm_tid) : null;
$cm_timer  = CM::timerGet($cm_me, $cm_tid);
$cm_row    = db_cached_row(TICKET_TABLE, 'ticket_id', $cm_tid);
$cm_onsite = CM::onsite($cm_tid);

// subject suggestions: Claude's (if a summary exists) or the quick clean-up (RE:/FW:/CAPS)
$cm_ai     = CM::aiGet($cm_tid);
$cm_suggest = '';
$cm_suggest_src = '';
if ($cm_ai && $cm_ai['suggested_subject'] && trim($cm_ai['suggested_subject']) !== trim($ticket->getSubject())) {
    $cm_suggest = $cm_ai['suggested_subject']; $cm_suggest_src = 'Claude AI';
} elseif (($c = CM::cleanSubject($ticket->getSubject())) !== '' && $c !== trim($ticket->getSubject())) {
    $cm_suggest = $c; $cm_suggest_src = 'clean-up';
}
$cm_canEdit = $thisuser->canEditTickets() || ($thisuser->isManager() && $ticket->getDeptId()==$thisuser->getDeptId()) || $ticket->getStaffId()==$cm_me;
?>
<div id="cm-presence" class="cm-presence" role="alert" aria-live="assertive"<?=$cm_others ? '' : ' hidden'?>></div>

<div class="cm-ticketbar">
    <?php
    // "Back to <list>": the list the tech opened this ticket from (Open, My Tickets, a search...)
    $cm_back = defined('CM_LAST_LIST') ? CM_LAST_LIST : 'tickets.php'; $cm_back_name = 'tickets';
    if (function_exists('cm_chip_matches') && is_array($__sm = $nav->getSubMenu()))
        foreach ($__sm as $__it) if (cm_chip_matches($__it['href'], $cm_back)) { $cm_back_name = trim(preg_replace('/\s*\(\d+\)\s*$/', '', strip_tags($__it['desc']))); break; }
    if (strpos($cm_back, 'a=search') !== false) $cm_back_name = 'search results';
    ?>
    <a class="cm-btn cm-btn-ghost cm-back" href="<?=CM::h($cm_back)?>">&larr; Back to <?=CM::h($cm_back_name)?></a>
    <?php if ($cm_row && $ticket->isOpen()) echo CM::slaChip($cm_row, true); ?>

    <?php if ($ticket->isOpen()) { ?>
    <div class="cm-snooze">
        <?php if ($cm_snooze) { ?>
            <span class="cm-pill cm-pill-snoozed" title="Hidden from the ticket lists until then (comes back early if the customer writes)">&#9203; Snoozed until <?=CM::h(CM::showDb($cm_snooze['until']))?></span>
            <button type="button" class="cm-btn cm-btn-ghost" onclick="cmUnsnooze()">Wake up now</button>
        <?php } else { ?>
            <details class="cm-menu">
                <summary class="cm-btn" title="Hide this ticket from the lists until later">&#9203; Snooze</summary>
                <div class="cm-menu-list">
                    <button type="button" onclick="cmSnooze('15m')">15 minutes</button>
                    <button type="button" onclick="cmSnooze('1h')">1 hour</button>
                    <button type="button" onclick="cmSnooze('4h')">4 hours</button>
                    <button type="button" onclick="cmSnooze('tomorrow')">Tomorrow 8:00</button>
                    <button type="button" onclick="cmSnooze('monday')">Next Monday 8:00</button>
                    <button type="button" onclick="cmSnooze('week')">In one week</button>
                    <label class="cm-menu-custom">Pick a date
                        <input type="datetime-local" id="cm-snooze-custom" min="<?=date('Y-m-d\TH:i')?>">
                    </label>
                    <button type="button" class="cm-btn-primary" onclick="cmSnooze('custom', document.getElementById('cm-snooze-custom').value)">Snooze until that date</button>
                    <small>Comes back by itself at that time, or as soon as the customer writes.</small>
                </div>
            </details>
        <?php } ?>
    </div>
    <?php } ?>

    <div class="cm-timer" id="cm-timer" data-secs="<?=$cm_timer ? (int)$cm_timer['secs'] : -1?>">
        <button type="button" class="cm-btn" id="cm-timer-start" onclick="cmTimer('start')"<?=$cm_timer?' hidden':''?> title="Start counting your work time on this ticket">&#9654; Start timer</button>
        <span class="cm-timer-run"<?=$cm_timer?'':' hidden'?>>
            <span class="cm-timer-dot" aria-hidden="true"></span><span id="cm-timer-clock">0:00:00</span>
            <button type="button" class="cm-btn cm-btn-primary" onclick="cmTimer('stop')" title="Stop and fill in the Time Log">&#9632; Stop &amp; log time</button>
            <button type="button" class="cm-btn cm-btn-ghost" onclick="cmTimer('cancel')" title="Throw this timer away">Cancel</button>
        </span>
    </div>

    <?php if ($cm_onsite) { ?>
    <a class="cm-pill cm-pill-onsite" href="onsite.php" title="On the onsite schedule board">&#128663; Onsite <?=CM::h(date('D j M, H:i', strtotime($cm_onsite['visit_date'])))?><?=$cm_onsite['staff_id'] ? ' &middot; '.CM::h(CM::staffName($cm_onsite['staff_id'])) : ''?></a>
    <?php } ?>
</div>

<?php if ($cm_suggest !== '' && $cm_canEdit) { ?>
<div class="cm-subject-suggest" id="cm-subject-suggest">
    <span class="cm-subject-label"><?=$cm_suggest_src=='Claude AI' ? '&#10024; Better subject (Claude AI):' : 'Cleaner subject:'?></span>
    <input type="text" id="cm-subject-new" value="<?=CM::h($cm_suggest)?>" maxlength="250" aria-label="New subject">
    <button type="button" class="cm-btn cm-btn-primary" onclick="cmReplaceSubject()">Replace</button>
    <button type="button" class="cm-btn cm-btn-ghost" onclick="document.getElementById('cm-subject-suggest').hidden=true">Dismiss</button>
</div>
<?php } ?>

<script>
(function(){
    var TID = <?=$cm_tid?>;
    function post(data, ok, fail){
        data.ticket_id = TID;
        $.ajax({url:'modern.ajax.php', type:'POST', data:data, dataType:'json',
            success: function(r){ if (r && r.error) { (fail||alert)(r.error); } else if (ok) ok(r||{}); },
            error: function(x){ var m = 'Request failed'; try { m = JSON.parse(x.responseText).error || m; } catch(e){} (fail||alert)(m); }});
    }
    window.cmPost = post;

    /* ---------- presence banner ---------- */
    function esc(s){ return String(s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function mins(s){ s = Math.max(0, s|0); return s < 60 ? 'just now' : (s < 3600 ? Math.round(s/60)+' min' : Math.floor(s/3600)+' h '+Math.round((s%3600)/60)+' min'); }
    function render(others){
        var box = document.getElementById('cm-presence');
        if (!others || !others.length) { box.hidden = true; box.innerHTML = ''; document.title = document.title.replace(/^\(!\) /,''); return; }
        var replying = others.some(function(o){ return o.mode === 'replying'; });
        var lines = others.map(function(o){
            var what = o.mode === 'replying' ? 'is <b>REPLYING</b> to this ticket right now'
                     : o.mode === 'viewing' ? 'has this ticket <b>OPEN</b> right now'
                     : 'is <b>ON IT</b> (pressed "On it")';
            var extra = (o.mode && o.onit) ? ' &middot; on it' : '';
            return '<div class="cm-presence-line"><span class="cm-presence-name">'+esc(o.name || 'Another tech')+'</span> '+what+extra
                 + (o.mode ? ' <span class="cm-presence-since">('+mins(o.secs)+')</span>' : '') + '</div>';
        }).join('');
        box.className = 'cm-presence' + (replying ? ' cm-presence-replying' : '');
        box.innerHTML = '<div class="cm-presence-icon" aria-hidden="true">&#9888;</div><div class="cm-presence-text">'
            + '<div class="cm-presence-title">' + (replying ? 'STOP &mdash; another technician is replying' : 'Another technician is on this ticket') + '</div>'
            + lines + '<div class="cm-presence-hint">Talk to them before you reply, so the customer does not get two answers.</div></div>';
        box.hidden = false;
        if (document.title.indexOf('(!) ') !== 0) document.title = '(!) ' + document.title;
    }
    render(<?=json_encode($cm_others, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP)?>);

    var typingUntil = 0;
    function markTyping(){ typingUntil = Date.now() + 90000; }
    document.addEventListener('keydown', function(e){
        var t = e.target;
        if (!t || !t.closest) return;
        if (t.closest('#reply, #log, #3rdparty, #notes, .jodit-container')) markTyping();
    }, true);
    var lastMode = 'viewing';
    function ping(){
        if (document.hidden) return;
        var mode = Date.now() < typingUntil ? 'replying' : 'viewing';
        post({a:'ping', mode:mode}, function(r){ render(r.others); }, function(){});
        lastMode = mode;
    }
    setInterval(ping, 15000);
    setInterval(function(){ var m = Date.now() < typingUntil ? 'replying' : 'viewing'; if (m !== lastMode) ping(); }, 3000);
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) ping(); });

    /* ---------- snooze ---------- */
    window.cmSnooze = function(when, custom){
        if (when === 'custom' && !custom) { alert('Pick a date and time first.'); return; }
        post({a:'snooze', when:when, custom:custom||''}, function(){ location.href = 'tickets.php?msg=' + encodeURIComponent('Ticket snoozed'); });
    };
    window.cmUnsnooze = function(){ post({a:'unsnooze'}, function(){ location.reload(); }); };

    /* ---------- timer ---------- */
    var tbox = document.getElementById('cm-timer'), secs = parseInt(tbox.getAttribute('data-secs'), 10), t0 = Date.now(), tick = null;
    function fmt(s){ var h = Math.floor(s/3600), m = Math.floor((s%3600)/60), x = s%60; return h+':'+(m<10?'0':'')+m+':'+(x<10?'0':'')+x; }
    function runClock(){
        if (tick) clearInterval(tick);
        if (secs < 0) return;
        t0 = Date.now() - secs*1000;
        var upd = function(){ document.getElementById('cm-timer-clock').textContent = fmt(Math.floor((Date.now()-t0)/1000)); };
        upd(); tick = setInterval(upd, 1000);
    }
    function showRun(on){
        document.getElementById('cm-timer-start').hidden = on;
        tbox.querySelector('.cm-timer-run').hidden = !on;
    }
    runClock();
    window.cmTimer = function(what){
        if (what === 'start') return post({a:'timer_start'}, function(r){ secs = r.secs||0; showRun(true); runClock(); });
        if (what === 'cancel') { if (!confirm('Throw this timer away?')) return; return post({a:'timer_cancel'}, function(){ secs = -1; clearInterval(tick); showRun(false); }); }
        post({a:'timer_stop'}, function(r){
            secs = -1; clearInterval(tick); showRun(false);
            fillTimeLog(r);
        });
    };
    function fillTimeLog(r){
        // open the Time Log tab and set "Time Worked" to the timer (rounded up to 15 min)
        var links = document.querySelectorAll('.tabbernav a');
        for (var i = 0; i < links.length; i++) if (/time log/i.test(links[i].textContent)) { links[i].click(); break; }
        var f = document.forms['logg'];
        if (!f) { alert('Timer: ' + r.hour + 'h ' + r.min + 'min'); return; }
        var exact = f.querySelector('input[name=timechoice][value="1"]');
        if (exact) { exact.checked = true; if (window.timing) try { timing(); } catch(e){} }
        if (f.timeout1) f.timeout1.value = r.end;
        if (f.hour) f.hour.value = String(r.hour);
        if (f.min)  f.min.value  = String(r.min);
        var note = document.getElementById('cm-timer-note');
        if (!note) { note = document.createElement('div'); note.id = 'cm-timer-note'; note.className = 'cm-timer-note'; f.insertBefore(note, f.firstChild); }
        note.textContent = 'Timer: ' + fmt(r.secs) + ' worked → filled in as ' + r.hour + 'h ' + (r.min<10?'0':'') + r.min + 'min. Write what you did and post.';
        f.scrollIntoView({behavior:'smooth', block:'start'});
    }

    /* ---------- subject ---------- */
    window.cmReplaceSubject = function(){
        var v = document.getElementById('cm-subject-new').value.trim();
        if (!v) return;
        post({a:'subject', subject:v}, function(){ location.reload(); });
    };
})();
</script>
