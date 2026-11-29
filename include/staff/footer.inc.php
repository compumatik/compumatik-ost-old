


<?php /*
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.4.0/css/font-awesome.min.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/froala_editor.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/froala_style.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/plugins/code_view.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/plugins/image_manager.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/plugins/image.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/plugins/table.css">
<link rel="stylesheet" href="https://os.compumatik.com/scp/froala2/css/plugins/video.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.3.0/codemirror.min.css">
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.3.0/codemirror.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.3.0/mode/xml/xml.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/froala_editor.pkgd.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/align.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/colors.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/code_beautifier.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/code_view.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/draggable.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/image.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/image_manager.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/link.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/lists.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/paragraph_format.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/paragraph_style.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/table.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/video.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/url.min.js"></script>
<script type="text/javascript" src="https://os.compumatik.com/scp/froala2/js/plugins/entities.min.js"></script>  
<script>
	new FroalaEditor('#response, #description, #issue, #answer, #_temp_container, #_office_container, #_servers_container, #_internet_container, #_voip_container, #_contacts_container, #_passwords_container, #_procedures_container, #_backup_container', {
    language: 'en_ca,fr',
  })
</script>
*/ ?>

  

<?php /*
<link href="https://os.compumatik.com/scp/bootstrap-wysiwyg/index.css" rel="stylesheet">
<link href="https://os.compumatik.com/scp/bootstrap-wysiwyg/external/google-code-prettify/prettify.css" rel="stylesheet">
<link href="https://netdna.bootstrapcdn.com/twitter-bootstrap/2.3.1/css/bootstrap-combined.no-icons.min.css" rel="stylesheet">
<link href="https://netdna.bootstrapcdn.com/twitter-bootstrap/2.3.1/css/bootstrap-responsive.min.css" rel="stylesheet">
<link href="https://netdna.bootstrapcdn.com/font-awesome/3.0.2/css/font-awesome.css" rel="stylesheet">
<script src="https://ajax.googleapis.com/ajax/libs/jquery/1.9.0/jquery.min.js"></script>
<script src="https://netdna.bootstrapcdn.com/twitter-bootstrap/2.3.1/js/bootstrap.min.js"></script>
<script src="https://os.compumatik.com/scp/bootstrap-wysiwyg/external/jquery.hotkeys.js"></script>
<script src="https://os.compumatik.com/scp/bootstrap-wysiwyg/external/google-code-prettify/prettify.js"></script>
<script src="https://os.compumatik.com/scp/bootstrap-wysiwyg/bootstrap-wysiwyg.js"></script>
<script>
  $(function(){
    function initToolbarBootstrapBindings() {
      var fonts = ['Serif', 'Sans', 'Arial', 'Arial Black', 'Courier', 
            'Courier New', 'Comic Sans MS', 'Helvetica', 'Impact', 'Lucida Grande', 'Lucida Sans', 'Tahoma', 'Times',
            'Times New Roman', 'Verdana'],
            fontTarget = $('[title=Font]').siblings('.dropdown-menu');
      $.each(fonts, function (idx, fontName) {
          fontTarget.append($('<li><a data-edit="fontName ' + fontName +'" style="font-family:\''+ fontName +'\'">'+fontName + '</a></li>'));
      });
	};
	function showErrorAlert (reason, detail) {
		var msg='';
		if (reason==='unsupported-file-type') { msg = "Unsupported format " +detail; }
		else {
			console.log("error uploading file", reason, detail);
		}
		$('<div class="alert"> <button type="button" class="close" data-dismiss="alert">&times;</button>'+ 
		 '<strong>File upload error</strong> '+msg+' </div>').prependTo('#alerts');
	};
    initToolbarBootstrapBindings();  
	$('#response').wysiwyg({ fileUploadError: showErrorAlert} );
  });
</script>
*/ ?>



<script type="text/javascript" src="https://os.compumatik.com/scp/nicEdit/nicEdit.js"></script> 
<script type="text/javascript">
bkLib.onDomLoaded(function() {
	
	if (document.getElementById('response')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('response');
	
    if (document.getElementById('description')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('description');
	
	if (document.getElementById('issue')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('issue');
	
    if (document.getElementById('answer')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('answer');
	
    if (document.getElementById('_temp_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_temp_container');
	
    if (document.getElementById('_office_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_office_container');
	
    if (document.getElementById('_servers_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_servers_container');
	
    if (document.getElementById('_internet_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_internet_container');
	
    if (document.getElementById('_voip_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_voip_container');
	
    if (document.getElementById('_contacts_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_contacts_container');
	
    if (document.getElementById('_passwords_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_passwords_container');
	
    if (document.getElementById('_procedures_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_procedures_container');
	
    if (document.getElementById('_backup_container')) new nicEditor({fullPanel : true, iconsPath : 'https://os.compumatik.com/scp/nicEdit/nicEditorIcons.gif'}).panelInstance('_backup_container');
	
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
