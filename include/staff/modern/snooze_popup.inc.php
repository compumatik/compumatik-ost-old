<?php
/*********************************************************************
    modern/snooze_popup.inc.php   (Modern look, every staff page except Admin)

    "Snooze is up" reminder: when a ticket this tech snoozed is due again
    (time up, or the customer wrote), a pop-up asks them to acknowledge it.
    It stays (on every page, checked again every minute) until they press
    "OK, got it", open the ticket, or snooze it again.
**********************************************************************/
if (!defined('UI_MODERN') || !UI_MODERN || defined('ADMINPAGE') || !is_object($thisuser) || !$thisuser->isStaff()) return;
require_once(INCLUDE_DIR.'class.cmfeatures.php');
$cm_due = CM::dueSnoozes($thisuser->getId());
?>
<div id="cm-snoozeup" class="cm-snoozeup" role="alertdialog" aria-modal="false" aria-labelledby="cm-snoozeup-title" hidden>
    <div class="cm-snoozeup-head">
        <span id="cm-snoozeup-title">&#9203; Snooze is up</span>
        <button type="button" class="cm-snoozeup-x" onclick="cmSnoozeUp.hide()" aria-label="Hide for now (it comes back on the next page)">&times;</button>
    </div>
    <div id="cm-snoozeup-list"></div>
</div>
<script>
(function(){
    var box = document.getElementById('cm-snoozeup'), list = document.getElementById('cm-snoozeup-list'), hiddenByUser = false, shown = '';
    function esc(s){ return String(s == null ? '' : s).replace(/[&<>"']/g, function(c){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
    function post(data, ok){
        var x = new XMLHttpRequest();
        x.open('POST', 'modern.ajax.php', true);
        x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        x.onload = function(){
            var r = null; try { r = JSON.parse(x.responseText); } catch(e) {}
            if (x.status === 200 && r && !r.error) { if (ok) ok(r); }
            else alert((r && r.error) || 'Request failed');
        };
        x.send(Object.keys(data).map(function(k){ return encodeURIComponent(k)+'='+encodeURIComponent(data[k]); }).join('&'));
    }
    function render(due){
        var key = JSON.stringify(due || []);
        if (!due || !due.length) { box.hidden = true; list.innerHTML = ''; shown = ''; return; }
        if (key !== shown) hiddenByUser = false;   // something new: show it again
        shown = key;
        list.innerHTML = due.map(function(d){
            var why = d.customer ? '<b>The customer wrote</b> &mdash; woke up early (was snoozed until '+esc(d.until)+')'
                                 : 'Snoozed until <b>'+esc(d.until)+'</b> &mdash; time is up';
            return '<div class="cm-snoozeup-item" data-id="'+d.ticket_id+'">'
                 + '<a class="cm-snoozeup-tk" href="tickets.php?id='+d.ticket_id+'" data-act="open">#'+esc(d.number)+' &middot; '+esc(d.subject)+'</a>'
                 + '<div class="cm-snoozeup-client">'+esc(d.client)+'</div>'
                 + '<div class="cm-snoozeup-why">'+why+'</div>'
                 + '<div class="cm-snoozeup-btns">'
                 +   '<button type="button" class="cm-btn cm-btn-primary" data-act="ack">OK, got it</button>'
                 +   '<button type="button" class="cm-btn" data-act="open">Open ticket</button>'
                 +   '<select class="cm-btn" data-act="again" aria-label="Snooze again"><option value="">Snooze again&hellip;</option>'
                 +     '<option value="15m">15 minutes</option><option value="1h">1 hour</option><option value="4h">4 hours</option><option value="tomorrow">Tomorrow 8:00</option><option value="monday">Next Monday 8:00</option></select>'
                 + '</div></div>';
        }).join('');
        box.hidden = hiddenByUser;
    }
    list.addEventListener('click', function(e){
        var el = e.target.closest('[data-act]'), item = e.target.closest('.cm-snoozeup-item');
        if (!el || !item || el.tagName === 'SELECT') return;
        var id = item.getAttribute('data-id');
        if (el.getAttribute('data-act') === 'ack') { post({a:'snooze_ack', ticket_id:id}, function(r){ render(r.due); }); }
        if (el.getAttribute('data-act') === 'open') {
            e.preventDefault();
            post({a:'snooze_ack', ticket_id:id}, function(){ location.href = 'tickets.php?id='+id; });
        }
    });
    list.addEventListener('change', function(e){
        if (!e.target.matches('select[data-act="again"]') || !e.target.value) return;
        var id = e.target.closest('.cm-snoozeup-item').getAttribute('data-id');
        post({a:'snooze', ticket_id:id, when:e.target.value}, function(){ check(); });
    });
    function check(){
        // top-bar chips of snoozes that just ran out go away (the pop-up takes over)
        document.querySelectorAll('.cm-top-snooze[data-until]').forEach(function(a){ if (+a.getAttribute('data-until') <= Date.now()) a.remove(); });
        if (!document.hidden) post({a:'snooze_due'}, function(r){ render(r.due); });
    }
    // live countdown on the top-bar snooze chips; a chip that reaches 0 goes away and the pop-up check runs
    function cd(s){ function p(n){ return (n < 10 ? '0' : '') + n; }
        if (s < 60) return s + 's'; if (s < 3600) return Math.floor(s/60) + 'm ' + p(s%60) + 's';
        if (s < 86400) return Math.floor(s/3600) + 'h ' + p(Math.floor((s%3600)/60)) + 'm';
        return Math.floor(s/86400) + 'd ' + Math.floor((s%86400)/3600) + 'h'; }
    setInterval(function(){
        var ended = false;
        document.querySelectorAll('.cm-top-snooze[data-until]').forEach(function(a){
            var left = Math.floor((+a.getAttribute('data-until') - Date.now()) / 1000), el = a.querySelector('.cm-cd');
            if (left <= 0) { a.remove(); ended = true; return; }
            // snooze chips: minutes only; seconds + blinking in the last minute
            if (el) el.textContent = left < 60 ? left + 's' : (left < 3600 ? Math.ceil(left / 60) + 'm' : cd(left));
            a.classList.toggle('cm-last-min', left < 60);
        });
        if (ended) setTimeout(check, 1500);
        // running work timers in the ticket lists count up
        document.querySelectorAll('.cm-pill-timer[data-start] .cm-up').forEach(function(el){
            el.textContent = cd(Math.floor((Date.now() - +el.parentNode.getAttribute('data-start')) / 1000));
        });
    }, 1000);
    window.cmSnoozeUp = { hide: function(){ hiddenByUser = true; box.hidden = true; }, check: check };
    render(<?=json_encode($cm_due, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>);
    setInterval(check, 60000);
    document.addEventListener('visibilitychange', function(){ if (!document.hidden) check(); });
})();
</script>
