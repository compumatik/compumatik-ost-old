


  


<link rel="stylesheet" href="js/jodit/jodit.fat.min.css?v=4.19.14">
<script type="text/javascript" src="js/jodit/jodit.fat.min.js?v=4.19.14"></script>
<style>
.jodit-container{width:100% !important;background:#fff}
.jodit-wysiwyg{font-family:Verdana,Arial,sans-serif;font-size:13px}
</style>
<script type="text/javascript">
/* Rich-text editor (Jodit, MIT, hosted locally) on the reply / ticket / KB boxes.
   Jodit works on these old pages without a DOCTYPE (quirks mode). */
window.ostEditors = {};
(function(){
    if (!window.Jodit) return;
    var ids = ['response','description','issue','answer','_temp_container','_office_container',
               '_servers_container','_internet_container','_voip_container','_contacts_container',
               '_passwords_container','_procedures_container','_backup_container'];
    var seen = {};
    document.querySelectorAll('textarea').forEach(function(t){
        if (ids.indexOf(t.id) < 0) return;
        if (seen[t.id]) t.id = t.id + '_' + (++seen[t.id]);   // duplicate ids (ticket view)
        else seen[t.id] = 1;
        try {
            ostEditors[t.id] = Jodit.make(t, {
                language: 'en',
                minHeight: 220, height: 'auto', maxHeight: 650,
                toolbarAdaptive: false, toolbarSticky: false,
                buttons: 'undo,redo,|,paragraph,fontsize,|,bold,italic,underline,strikethrough,|,' +
                         'brush,|,left,center,right,|,ul,ol,outdent,indent,|,link,table,hr,|,' +
                         'eraser,source,fullsize',
                showCharsCounter: false, showWordsCounter: false, showXPathInStatusbar: false,
                spellcheck: true,
                askBeforePasteHTML: false, askBeforePasteFromWord: false,
                defaultActionOnPaste: 'insert_clear_html',
                uploader: { insertImageAsBase64URI: false },   // no huge pasted screenshots in emails
                sourceEditor: 'area', beautifyHTML: false,      // don't load Ace / beautifier from CDNs
                disablePlugins: 'speech-recognize,ai-assistant,powered-by-jodit,about'
            });
        } catch (e) { if (window.console) console.error('editor', t.id, e); }
    });
})();

/* Used by canned responses (scp.js) */
function ostEditorFor(textarea){
    return (textarea && window.ostEditors) ? (ostEditors[textarea.id] || null) : null;
}
</script>
<script type="text/javascript" src="js/tabber.js"></script>
<?php /**/ ?>


</div> 
</div>
<div id="footer"><!--Copyright &copy; 2006-<?=date('Y')?>&nbsp;osTicket.com. &nbsp;All Rights Reserved. -->

COMPUMATIK INC - 6120 Côte St Luc Rd, Montreal, QC H3X 2G9 - T: (514) 990-1416 - F: (514) 485-6552 - <a href="mailto:support@compumatik.com">support@compumatik.com</a><strong></strong>

</div>
<?if(is_object($thisuser) && $thisuser->isStaff()) {?>
<div>
    <!-- Do not remove <img src="autocron.php" alt="" width="1" height="1" border="0" /> or your auto cron will cease to function -->
    <img src="autocron.php" alt="" width="1" height="1" border="0" />
    <!-- Do not remove <img src="autocron.php" alt="" width="1" height="1" border="0" /> or your auto cron will cease to function -->
</div>
<?}?>
</div>
<?php include(__DIR__.'/modern/snooze_popup.inc.php'); /* Modern only: "Snooze is up" reminder */ ?>
</body>
</html>
