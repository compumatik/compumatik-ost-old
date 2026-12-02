<?php
/* Modern look: "Claude AI" tab on the ticket page — summary of the ticket + better subject with one-click replace. */
if(!defined('OSTSCPINC') || !is_object($thisuser) || !is_object($ticket)) die('Access Denied');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$ai_why = '';
$ai_ready = CM::aiReady($ai_why);
$ai_row = CM::aiGet($ticket->getId());
$ai_data = $ai_row ? json_decode($ai_row['summary'], true) : null;
$ai_canEdit = $thisuser->canEditTickets() || ($thisuser->isManager() && $ticket->getDeptId()==$thisuser->getDeptId()) || $ticket->getStaffId()==$thisuser->getId();
?>
<div id="claudeai" class="tabbertab" align="left">
    <h2>Claude AI</h2>
    <div class="cm-ai">
        <div class="cm-ai-head">
            <div>
                <strong>Ticket summary</strong>
                <span class="cm-muted cm-small" id="cm-ai-meta"><?php if ($ai_row) { ?>Made <?=CM::h(CM::showDb($ai_row['created']))?> by <?=CM::h(CM::staffName($ai_row['staff_id']))?><?php } ?></span>
            </div>
            <?php if ($ai_ready) { ?>
            <button type="button" class="cm-btn cm-btn-primary" id="cm-ai-go" onclick="cmAiSummary()"><?=$ai_row ? '&#8635; Summarize again' : '&#10024; Summarize this ticket'?></button>
            <?php } ?>
        </div>

        <?php if (!$ai_ready) { ?>
            <div class="cm-ai-off">
                <p><b>Claude AI is not set up yet.</b> <?=CM::h($ai_why)?></p>
                <?php if ($thisuser->isAdmin()) { ?><p><a href="admin.php?t=modern">Open the settings</a></p><?php } ?>
            </div>
        <?php } ?>

        <div id="cm-ai-status" class="cm-ai-status" role="status" aria-live="polite"></div>

        <div id="cm-ai-body"<?=$ai_data ? '' : ' hidden'?>>
            <p class="cm-ai-summary" id="cm-ai-summary"><?=nl2br(CM::h($ai_data['summary'] ?? ''))?></p>
            <div class="cm-ai-cols">
                <div><h4>Key points</h4><ul id="cm-ai-points"><?php foreach ((array)($ai_data['key_points'] ?? array()) as $p) echo '<li>'.CM::h($p).'</li>'; ?></ul></div>
                <div><h4>Next steps</h4><ul id="cm-ai-steps"><?php foreach ((array)($ai_data['next_steps'] ?? array()) as $p) echo '<li>'.CM::h($p).'</li>'; ?></ul></div>
            </div>
            <div class="cm-ai-subject">
                <h4>Subject</h4>
                <p class="cm-muted cm-small">Now: <span id="cm-ai-cur"><?=CM::h($ticket->getSubject())?></span></p>
                <div class="cm-ai-subject-row">
                    <input type="text" id="cm-ai-subj" maxlength="250" value="<?=CM::h($ai_data['suggested_subject'] ?? '')?>" aria-label="Suggested subject">
                    <?php if ($ai_canEdit) { ?><button type="button" class="cm-btn cm-btn-primary" onclick="cmAiReplace()">Replace subject</button><?php } ?>
                </div>
            </div>
        </div>
        <p class="cm-muted cm-small cm-ai-note">The ticket text (messages, replies, notes, time-log descriptions) is sent to Anthropic's Claude to make the summary. Check important facts in the ticket itself.</p>
    </div>
</div>
<script>
function cmAiSummary(){
    var btn = document.getElementById('cm-ai-go'), st = document.getElementById('cm-ai-status');
    btn.disabled = true; st.className = 'cm-ai-status'; st.textContent = 'Claude is reading the ticket… (10–60 seconds)';
    cmPost({a:'ai_summary'}, function(r){
        var d = r.data, esc = function(s){ var x = document.createElement('div'); x.textContent = s; return x.innerHTML; };
        document.getElementById('cm-ai-summary').innerHTML = esc(d.summary).replace(/\n/g, '<br>');
        document.getElementById('cm-ai-points').innerHTML = (d.key_points||[]).map(function(p){ return '<li>'+esc(p)+'</li>'; }).join('');
        document.getElementById('cm-ai-steps').innerHTML = (d.next_steps||[]).map(function(p){ return '<li>'+esc(p)+'</li>'; }).join('');
        document.getElementById('cm-ai-subj').value = d.suggested_subject || '';
        document.getElementById('cm-ai-meta').textContent = 'Made just now';
        document.getElementById('cm-ai-body').hidden = false;
        st.textContent = ''; btn.disabled = false; btn.innerHTML = '&#8635; Summarize again';
    }, function(err){ st.className = 'cm-ai-status cm-ai-error'; st.textContent = err; btn.disabled = false; });
}
function cmAiReplace(){
    var v = document.getElementById('cm-ai-subj').value.trim();
    if (!v) return;
    cmPost({a:'subject', subject:v}, function(){ location.reload(); });
}
</script>
