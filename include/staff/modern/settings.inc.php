<?php
/* Admin Panel > Settings > Modern features */
if(!defined('OSTADMININC') || !$thisuser || !$thisuser->isAdmin()) die('Access Denied');
require_once(INCLUDE_DIR.'class.cmfeatures.php');

$S = function($k) { return CM::setting($k); };
$pris = array(4=>'Emergency', 3=>'High', 2=>'Normal', 1=>'Low');
$statuses = array();
$res = db_query('SELECT id, description FROM '.STATUS_TABLE.' ORDER BY description ASC');
while ($res && ($r = db_fetch_array($res))) if ($r['id']) $statuses[(int)$r['id']] = $r['description'];
$skip = array_map('intval', explode(',', $S('sla_skip_status')));
$staffOpts = array();
$res = db_query('SELECT staff_id, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive=1 ORDER BY firstname, lastname');
while ($res && ($r = db_fetch_array($res))) $staffOpts[(int)$r['staff_id']] = trim($r['firstname'].' '.$r['lastname']);
$hasKey = trim($S('ai_api_key')) !== '';
$libOk = is_file(INCLUDE_DIR.'anthropic/vendor/autoload.php');
$pendingClose = db_count('SELECT COUNT(*) FROM '.TICKET_TABLE.' WHERE status="open" AND working_status='.(int)$S('autoclose_status'));
?>
<div class="cm-page cm-settings">
<h1>Modern features</h1>
<p class="cm-page-sub">Settings for the features of the Modern look. The Classic look is not changed.</p>
<?php if (!empty($_GET['msg'])) { ?><p id="infomessage"><?=CM::h($_GET['msg'])?></p><?php } ?>

<form action="admin.php?t=modern" method="post">
<input type="hidden" name="t" value="modern">

<fieldset>
    <legend>Reply &amp; solve targets</legend>
    <label class="cm-row"><input type="checkbox" name="sla_enabled" value="1"<?=$S('sla_enabled')==='1'?' checked':''?>> Show the targets on the ticket list and on the ticket page</label>
    <p class="cm-help"><b>Reply</b>: time to answer the customer (counted from the ticket creation, or from the customer's last message).
        <b>Solve</b>: time to close the ticket after creation. In hours, 0 = no target. Calendar hours (nights and weekends count).</p>
    <table class="cm-table" style="max-width:520px">
        <thead><tr><th>Priority</th><th class="num">Reply within (h)</th><th class="num">Solve within (h)</th></tr></thead>
        <tbody>
        <?php foreach ($pris as $id => $name) { ?>
            <tr><td><?=$name?></td>
                <td class="num"><input type="number" step="0.25" min="0" name="sla_first_<?=$id?>" value="<?=CM::h($S('sla_first_'.$id))?>" aria-label="<?=$name?> reply hours"></td>
                <td class="num"><input type="number" step="1" min="0" name="sla_resolve_<?=$id?>" value="<?=CM::h($S('sla_resolve_'.$id))?>" aria-label="<?=$name?> solve hours"></td></tr>
        <?php } ?>
        </tbody>
    </table>
    <p class="cm-help">The reply targets start at the due times the system already sets when a priority is chosen (Emergency 15 min, High 30 min, Normal 2 h, Low 6 h).</p>
    <p class="cm-help" style="margin-top:12px"><b>Pause the solve clock</b> while the ticket has one of these work statuses:</p>
    <div class="cm-row">
        <?php foreach ($statuses as $id => $d) { ?>
            <label><input type="checkbox" name="sla_skip_status[]" value="<?=$id?>"<?=in_array($id, $skip, true)?' checked':''?>> <?=CM::h($d)?></label>
        <?php } ?>
    </div>
</fieldset>

<fieldset>
    <legend>Auto-close &ldquo;Pending Closure&rdquo; tickets</legend>
    <label class="cm-row"><input type="checkbox" name="autoclose_enabled" value="1"<?=$S('autoclose_enabled')==='1'?' checked':''?>> Turn on auto-close</label>
    <div class="cm-row">
        <label class="cm-f">Work status that means &ldquo;pending closure&rdquo;
            <select name="autoclose_status"><?php foreach ($statuses as $id => $d) echo '<option value="'.$id.'"'.((int)$S('autoclose_status')===$id?' selected':'').'>'.CM::h($d).'</option>'; ?></select></label>
        <label class="cm-f">Close after (days without any activity)
            <input type="number" name="autoclose_days" min="1" max="60" value="<?=CM::h($S('autoclose_days'))?>"></label>
        <label class="cm-f">Closed by (author of the closing message)
            <select name="autoclose_staff"><option value="">&mdash; choose &mdash;</option><?php foreach ($staffOpts as $id => $n) echo '<option value="'.$id.'"'.((int)$S('autoclose_staff')===$id?' selected':'').'>'.CM::h($n).'</option>'; ?></select></label>
    </div>
    <label class="cm-row"><input type="checkbox" name="autoclose_email" value="1"<?=$S('autoclose_email')==='1'?' checked':''?>> Email the closing message to the customer (otherwise it is only saved on the ticket)</label>
    <label class="cm-f" for="autoclose_message">Closing message (HTML). You can use %name, %ticket, %subject.</label>
    <textarea id="autoclose_message" name="autoclose_message" rows="7"><?=CM::h($S('autoclose_message'))?></textarea>
    <p class="cm-help">Checked every 15 minutes. Right now <?=(int)$pendingClose?> open ticket(s) have this status. &ldquo;Activity&rdquo; = any update, customer message or reply on the ticket.
        The nightly reset of work statuses (after 7 days) skips this status while auto-close is on.</p>
</fieldset>

<fieldset>
    <legend>Email signature</legend>
    <label class="cm-row"><input type="checkbox" name="signature_enabled" value="1"<?=$S('signature_enabled')==='1'?' checked':''?>> Add this signature at the bottom of every email that goes out</label>
    <div class="cm-row">
        <label><input type="radio" name="signature_scope" value="customers"<?=$S('signature_scope')!=='all'?' checked':''?>> Only emails to customers</label>
        <label><input type="radio" name="signature_scope" value="all"<?=$S('signature_scope')==='all'?' checked':''?>> All emails (also alerts to staff)</label>
    </div>
    <label class="cm-f" for="signature_html">Signature (HTML &mdash; e.g. your logo, address, and a &ldquo;Review us on Google&rdquo; link)</label>
    <textarea id="signature_html" name="signature_html" rows="8" oninput="document.getElementById('cm-sig-prev').innerHTML=this.value"><?=CM::h($S('signature_html'))?></textarea>
    <p class="cm-help">Example: <code>&lt;p&gt;Happy with our service? &lt;a href="https://g.page/r/YOUR-ID/review"&gt;Leave us a Google review&lt;/a&gt; &#11088;&lt;/p&gt;</code></p>
    <div class="cm-help">Preview:</div>
    <div class="cm-preview" id="cm-sig-prev"><?=$S('signature_html')?></div>
</fieldset>

<fieldset>
    <legend>Claude AI (ticket summary tab)</legend>
    <label class="cm-row"><input type="checkbox" name="ai_enabled" value="1"<?=$S('ai_enabled')==='1'?' checked':''?>> Turn on the &ldquo;Claude AI&rdquo; tab on tickets</label>
    <div class="cm-row">
        <label class="cm-f">Anthropic API key <?=$hasKey ? '(saved &mdash; leave empty to keep it)' : '(not set)'?>
            <input type="password" name="ai_api_key" value="" autocomplete="off" size="50" placeholder="<?=$hasKey ? '••••••••••••' : 'sk-ant-...'?>"></label>
        <label class="cm-f">Model
            <input type="text" name="ai_model" value="<?=CM::h($S('ai_model'))?>" size="22"></label>
        <?php if ($hasKey) { ?><label><input type="checkbox" name="ai_key_remove" value="1"> Remove the saved key</label><?php } ?>
    </div>
    <p class="cm-help">Anthropic PHP library: <?=$libOk ? '<span class="cm-tag cm-tag-green">installed</span>' : '<span class="cm-tag cm-tag-red">not installed</span> &mdash; see include/anthropic/README.txt (one Composer command on the server).'?></p>
    <p class="cm-help">When a tech clicks &ldquo;Summarize&rdquo;, the ticket text is sent to Anthropic. Nothing is sent automatically.</p>
</fieldset>

<p><input type="submit" class="button cm-btn cm-btn-primary" value="Save settings"></p>
</form>
</div>
