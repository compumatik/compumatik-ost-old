


  


<script type="text/javascript" src="js/tinymce/tinymce.min.js"></script>
<script type="text/javascript">
/* Rich-text editor (TinyMCE 6, MIT, hosted locally) on the reply / ticket / KB boxes */
(function(){
    var ids = ['response','description','issue','answer','_temp_container','_office_container',
               '_servers_container','_internet_container','_voip_container','_contacts_container',
               '_passwords_container','_procedures_container','_backup_container'];
    var seen = {};
    document.querySelectorAll('textarea').forEach(function(t){
        if (ids.indexOf(t.id) < 0) return;
        if (seen[t.id]) t.id = t.id + '_' + (++seen[t.id]);   // duplicate ids (ticket view)
        else seen[t.id] = 1;
        t.classList.add('ost-rte');
    });
    if (!document.querySelector('textarea.ost-rte')) return;
    tinymce.init({
        selector: 'textarea.ost-rte',
        promotion: false, branding: false, menubar: false,
        plugins: 'lists advlist autolink link table code charmap searchreplace fullscreen autoresize',
        toolbar: 'undo redo | blocks fontsize | bold italic underline strikethrough | forecolor backcolor | ' +
                 'alignleft aligncenter alignright | bullist numlist outdent indent | link table | ' +
                 'removeformat code fullscreen',
        min_height: 220, max_height: 600, autoresize_bottom_margin: 10,
        width: '100%',
        entity_encoding: 'raw',          // keep accents as-is (no &eacute;)
        convert_urls: false,
        browser_spellcheck: true, contextmenu: false,   // browser spell-check on right click
        paste_data_images: false,        // no huge base64 screenshots in emails
        content_style: 'body{font-family:Verdana,Arial,sans-serif;font-size:13px;margin:8px}',
        setup: function(ed){
            ed.on('change input undo redo SetContent', function(){ ed.save(); });
        }
    });
})();

/* Used by canned responses (scp.js) */
function ostEditorFor(textarea){
    return (textarea && window.tinymce) ? tinymce.get(textarea.id) : null;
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
</body>
</html>
