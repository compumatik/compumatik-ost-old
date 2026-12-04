<?php
if(!defined('OSTCLIENTINC') || !is_object($thisclient) || !is_object($ticket)) die('Kwaheri'); //bye..see ya
//Double check access one last time...
if( strcasecmp($thisclient->getEmail(),$ticket->getEmail()) && !preg_match("/\b".$ticket->getAccountId()."\b/i", getStaffLevel($thisclient->getEmail())) ) die('Access Denied');
require_once(INCLUDE_DIR.'class.cmfeatures.php');   // CM::cleanHtml for the thread

/* Client ticket view — Modern look (2026-12-04). Queries are the ones of the old page. */
$info=($_POST && $errors)?Format::input($_POST):array();
$dept = $ticket->getDept();
$dept=($dept && $dept->isPublic())?$dept:$cfg->getDefaultDept();   // don't leak internal dept names
$isOpen = $ticket->isOpen();

// billed time to date (same rule as before: only entries with an invoice number)
$total_duration='';
$l=db_query('SELECT id, timein, timeout, invoice_number_log FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.(int)$ticket->getId().'" ');
while($l && ($ligne = mysqli_fetch_array($l))) if($ligne['invoice_number_log']) $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

// thread text: see CM::threadHtml (cleaned, trimmed, quoted history folded)
$cpClean = function($html) { return CM::threadHtml($html); };
$cpInitials = function($name) {
    $w = preg_split('/\s+/', trim(preg_replace('/[^\p{L}\s]/u', ' ', (string)$name)));
    $i = mb_strtoupper(mb_substr($w[0] ?? '', 0, 1).mb_substr($w[count($w) - 1] ?? '', 0, 1));
    return $i !== '' ? (count($w) > 1 ? $i : mb_substr($i, 0, 1)) : '?';
};
$cpClientName = trim((string)$ticket->getName()) ?: $ticket->getEmail();
?>
<p class="cp-back"><a href="tickets.php<?=!empty($_GET['company'])?'?company=1':''?>">&larr; All my tickets</a></p>

<div class="cp-ticket-head">
    <div>
        <div class="cp-muted cp-small">Ticket #<?=Format::htmlchars($ticket->getExtId())?></div>
        <h1><?=Format::htmlchars($ticket->getSubject())?></h1>
    </div>
    <span class="cp-status cp-status-<?=$isOpen?'open':'closed'?> cp-status-lg"><?=$isOpen?'Open':'Closed'?></span>
</div>

<dl class="cp-facts">
    <div><dt>Department</dt><dd><?=Format::htmlchars($dept->getName())?></dd></div>
    <div><dt>Created</dt><dd><?=Format::db_datetime($ticket->getCreateDate())?></dd></div>
    <div><dt>Time to date</dt><dd><?=$total_duration ? Format::htmlchars($total_duration) : '&mdash;'?></dd></div>
    <div><dt>Contact</dt><dd><?=Format::htmlchars($ticket->getName())?><br><span class="cp-muted"><?=Format::htmlchars($ticket->getEmail())?></span>
        <?php if($ticket->getPhoneNumber()) { ?><br><span class="cp-muted"><?=Format::phone($ticket->getPhoneNumber())?></span><?php } ?></dd></div>
</dl>

<?php if(!empty($errors['err'])) { ?><p class="cp-alert cp-alert-err" role="alert"><?=$errors['err']?></p>
<?php } elseif(!empty($msg)) { ?><p class="cp-alert cp-alert-ok" role="status"><?=Format::htmlchars($msg)?></p><?php } ?>

<h2 class="cp-h2">Conversation</h2>
<ol class="cp-thread">
<?php
$respID = 0;
$sql='SELECT msg.*, count(attach_id) as attachments  FROM '.TICKET_MESSAGE_TABLE.' msg '.
    ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE.' attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type=\'M\' '.
    ' WHERE  msg.ticket_id='.db_input($ticket->getId()).
    ' GROUP BY msg.msg_id ORDER BY created';
$msgres = db_query($sql);
while ($msgres && ($msg_row = db_fetch_array($msgres))):
    // inline pictures of this message (cid: -> attachment3.php)
    $images = array();
    $res_images=db_query('SELECT attach_id, file_name FROM '.TICKET_ATTACHMENT_TABLE. ' WHERE deleted=0 AND ticket_id='.db_input($ticket->getId()).' AND ref_id='.db_input($msg_row['msg_id']).' AND ref_type='.db_input('M'));
    while($res_images && (list($attach_id, $file_name)=db_fetch_row($res_images))){
        $extension = strtolower(substr($file_name,-3));
        if(in_array($extension, array('gif','png','jpg'))){
            $hash=MD5($ticket->getId()*$msg_row['msg_id'].session_id());
            $images[$file_name] = 'attachment3.php?id='.$attach_id.'&ref='.$hash.'';
        }
    }
    foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);
    ?>
    <?php if (trim(strip_tags($msg_row['message'])) === 'Ticket created by staff' && !$msg_row['attachments']) { ?>
    <li class="cp-sys">Ticket opened by Compumatik &middot; <?=Format::db_daydatetime($msg_row['created'])?></li>
    <?php } else { ?>
    <li class="cp-msg cp-msg-client">
        <span class="cp-av" aria-hidden="true"><?=Format::htmlchars($cpInitials($cpClientName))?></span>
        <div class="cp-msg-main">
            <div class="cp-msg-head"><span class="cp-msg-who"><?=Format::htmlchars($cpClientName)?></span><time><?=Format::db_daydatetime($msg_row['created'])?></time></div>
            <?php if($msg_row['attachments']>0) { ?><div class="cp-msg-files"><?=$ticket->getAttachmentStr($msg_row['msg_id'],'M')?></div><?php } ?>
            <div class="cp-msg-body"><?=$cpClean($msg_row['message'])?></div>
        </div>
    </li>
    <?php } ?>
    <?php
    $sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.creation,count(attach_id) as attachments, log.reason, log.assistance, log.invoice_number_log FROM '.TICKET_RESPONSE_TABLE.' resp '.
        ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ".
        ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".
        ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($ticket->getId()).
        ' GROUP BY resp.response_id ORDER BY resp.created';
    $resp = db_query($sql);
    while ($resp && ($resp_row = db_fetch_array($resp))) {
        $respID=$resp_row['response_id'];
        $name=$cfg->hideStaffName()?'Compumatik':Format::htmlchars($resp_row['staff_name']);
        $work='';
        if($resp_row['invoice_number_log']) {
            $t1=db_fetch_array(db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" and reason_id='.db_input($resp_row['reason'])));
            $t2=db_fetch_array(db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" and reason_id='.db_input($resp_row['assistance'])));
            $work = trim(($t2['reason_name'] ?? '').' - '.($t1['reason_name'] ?? ''), ' -');
        } ?>
    <li class="cp-msg cp-msg-staff">
        <span class="cp-av cp-av-staff" aria-hidden="true"><?=Format::htmlchars($cpInitials(strip_tags($name)))?></span>
        <div class="cp-msg-main">
            <div class="cp-msg-head"><span class="cp-msg-who"><?=$name?> <span class="cp-tag-co">Compumatik</span></span><time><?=Format::db_daydatetime($resp_row['created'])?></time></div>
            <?php if($resp_row['invoice_number_log']) { ?><div class="cp-msg-work"><?=Format::htmlchars($work)?><?=$work?' &middot; ':''?><b><?=Format::htmlchars(duration($resp_row['timein'], $resp_row['timeout']))?></b></div><?php } ?>
            <?php if($resp_row['attachments']>0) { ?><div class="cp-msg-files"><?=$ticket->getAttachmentStr($respID,'R')?></div><?php } ?>
            <div class="cp-msg-body"><?=getConfidentiality($resp_row['log_id'])?'<p class="cp-confidential">*** Confidential content ***</p>':$cpClean($resp_row['response'])?></div>
        </div>
    </li>
    <?php }
endwhile; ?>
</ol>

<section class="cp-card cp-reply" id="reply">
    <h2 class="cp-h2">Add a message</h2>
    <?php if(!$isOpen) { ?><p class="cp-alert cp-alert-info">This ticket is closed. Sending a message will reopen it.</p><?php } ?>
    <?php if($_POST && !empty($errors['err'])) { ?><p class="cp-alert cp-alert-err" role="alert"><?=$errors['err']?></p><?php } ?>
    <form action="view.php?id=<?=(int)$ticket->getExtId()?>#reply" name="reply" method="post" enctype="multipart/form-data" class="cp-form">
        <input type="hidden" name="id" value="<?=Format::htmlchars($ticket->getExtId())?>">
        <input type="hidden" name="respid" value="<?=(int)$respID?>">
        <input type="hidden" name="a" value="postmessage">
        <input type="hidden" name="mail" value="<?=Format::htmlchars($thisclient->getEmail())?>">
        <label for="message">Your message <?php if(!empty($errors['message'])) { ?><span class="cp-err">&mdash; <?=Format::htmlchars($errors['message'])?></span><?php } ?></label>
        <textarea name="message" id="message" rows="6" required><?=($_POST && $errors) ? Format::htmlchars($_POST['message'] ?? '') : ''?></textarea>
        <?php if($cfg->allowOnlineAttachments()) { ?>
        <label for="attachment">Attach a file <span class="cp-muted">(optional)</span> <?php if(!empty($errors['attachment'])) { ?><span class="cp-err">&mdash; <?=Format::htmlchars($errors['attachment'])?></span><?php } ?></label>
        <input type="file" name="attachment" id="attachment">
        <?php } ?>
        <div class="cp-actions">
            <button class="cp-btn cp-btn-primary" type="submit">Send message</button>
            <a class="cp-btn cp-btn-ghost" href="tickets.php">Cancel</a>
        </div>
    </form>
</section>
