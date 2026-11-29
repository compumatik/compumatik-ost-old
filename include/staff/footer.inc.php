


  


<script type="text/javascript" src="nicEdit/nicEdit.js"></script> 
<script type="text/javascript">
bkLib.onDomLoaded(function() {
	
	if (document.getElementById('response')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('response');
	
    if (document.getElementById('description')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('description');
	
	if (document.getElementById('issue')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('issue');
	
    if (document.getElementById('answer')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('answer');
	
    if (document.getElementById('_temp_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_temp_container');
	
    if (document.getElementById('_office_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_office_container');
	
    if (document.getElementById('_servers_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_servers_container');
	
    if (document.getElementById('_internet_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_internet_container');
	
    if (document.getElementById('_voip_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_voip_container');
	
    if (document.getElementById('_contacts_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_contacts_container');
	
    if (document.getElementById('_passwords_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_passwords_container');
	
    if (document.getElementById('_procedures_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_procedures_container');
	
    if (document.getElementById('_backup_container')) new nicEditor({fullPanel : true, iconsPath : 'nicEdit/nicEditorIcons.gif'}).panelInstance('_backup_container');
	
});

$(window).load(function() {
    $('.nicEdit-panelContain').parent().attr('style', 'width: 100% !important;');
    $('.nicEdit-main').parent().attr('style', 'width: 100% !important; border: 1px solid #CCC;');
    $('.nicEdit-main').attr('style', 'width: 99%; margin: 4px; min-height: 95px; overflow: hidden;');
});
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
