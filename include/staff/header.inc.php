<? if(!defined('OSTSCPINC') || !is_object($thisuser) || !$thisuser->isStaff() || !is_object($nav)) die('Access Denied'); ?>
<html>
<head>
<meta http-equiv="content-type" content="text/html; charset=UTF-8">
<meta name="referrer" content="origin-when-cross-origin">
<?php
if(defined('AUTO_REFRESH') && is_numeric(AUTO_REFRESH_RATE) && AUTO_REFRESH_RATE>0){ //Refresh rate
echo '<meta http-equiv="refresh" content="'.AUTO_REFRESH_RATE.'" />';
}
//echo phpinfo();
?>
<title><?php echo defined('DEMO_LABEL')?DEMO_LABEL.' - ':''; ?>osTicket :: Staff Control Panel</title>
<link rel="icon" href="../images/C-favicon.jpg" type="image/x-icon">
<link rel="stylesheet" href="css/main.css?date=20180927" media="screen">
<link rel="stylesheet" href="css/style.css" media="screen">
<link rel="stylesheet" href="css/tabs.css" type="text/css">
<link rel="stylesheet" href="css/autosuggest_inquisitor.css" type="text/css" media="screen" charset="utf-8" />


<!-- Dark Mode CSS -->
<link rel="stylesheet" href="css/dark-mode.css" media="screen">

<!-- Include the fonts. -->
<link href='https://fonts.googleapis.com/css?family=Roboto:400,300,300italic,400italic,700,700italic&subset=latin,vietnamese,latin-ext,cyrillic,cyrillic-ext,greek-ext,greek' rel='stylesheet' type='text/css'>
<!-- Include external JS libs. -->
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>




<?php /*<script src="https://tinymce.cachefly.net/4.1/tinymce.min.js"></script>
<script src='//cdn.tinymce.com/4/tinymce.min.js'></script>
<script>
tinymce.init({
    //selector: "#response, #description, #description1, #description2, #description3, #description4, #description5, #description6, #description7, #description8, #description9, #description10, #issue, #answer, #_internet, #_office, #_contacts, #_passwords, #_procedures, #_temp, #_servers, #_voip, #_backup",
    selector: "#description1, #description2, #description3, #description4, #description5, #description6, #description7, #description8, #description9, #description10",
	external_plugins: {"nanospell": "https://os.compumatik.com/scp/tinymce/plugins/nanospell/plugin.js"},
	nanospell_server: "php", // choose "php" "asp" "asp.net" or "java" 
	nanospell_dictionary: "en,fr",//nanospell_olfak 
	//nanospell_olfak spellchecker_language: 'English=en,French=fr_FR',//spellchecker_olfak 
	//nanospell_olfak spellchecker_rpc_url: 'https://os.compumatik.com/scp/tinymce/plugins/spellchecker/spellchecker.php',//spellchecker_olfak 
	//browser_spellcheck : true,
	//contextmenu: false,
    theme: "modern",
    plugins: [
        "advlist autolink lists link image charmap print preview hr anchor pagebreak",
        "searchreplace wordcount visualblocks visualchars code fullscreen",
        "insertdatetime media nonbreaking save table directionality",
        "emoticons template paste textcolor colorpicker textpattern nanospell"
    ],
	height : 250,
    //toolbar1: "insertfile undo redo | styleselect | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist indent | link image | forecolor backcolor | emoticons | nanospell",
    toolbar1: "insertfile undo redo | bold italic | alignleft aligncenter alignright alignjustify | bullist numlist indent | link image | forecolor backcolor | emoticons | nanospell",
	font_formats: 'Arial=arial,helvetica,sans-serif;Courier New=courier new,courier,monospace',
	font_formats: 'Arial=arial,helvetica,sans-serif;Courier New=courier new,courier,monospace',
    image_advtab: true,
    forced_root_block : 'p',
  	templates: [
    	{ title: 'Test template 1', content: 'Test 1' },
    	{ title: 'Test template 2', content: 'Test 2' }
  	],
  	content_css: [
    	//"https://fast.fonts.net/cssapi/e6dc9b99-64fe-4292-ad98-6974f93cd2a2.css",
    	//"//www.tinymce.com/css/codepen.min.css",
		"https://os.compumatik.com/scp/css/mytinymce.css", 
  	],
});
</script>
*/ ?>



<?php /*
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.25.0/codemirror.min.css">
<!-- Include Editor style. -->
<link href="https://os.compumatik.com/scp/froala/css/font-awesome.min.css" rel="stylesheet" type="text/css" />
<link href="https://os.compumatik.com/scp/froala/css/froala_editor.pkgd.min.css" rel="stylesheet" type="text/css" />
<link href="https://os.compumatik.com/scp/froala/css/froala_style.min.css" rel="stylesheet" type="text/css" />
<!-- Include external JS libs. -->
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.25.0/codemirror.min.js"></script>
 <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/codemirror/5.25.0/mode/xml/xml.min.js"></script>
<!-- Include Editor JS files. -->
<script type="text/javascript" src="https://os.compumatik.com/scp/froala/js/froala_editor.pkgd.min.js"></script>
<!-- CSS rules for styling the element inside the editor such as p, h1, h2, etc. -->
<link href="https://os.compumatik.com/scp/froala/css/froala_style.min.css" rel="stylesheet" type="text/css" />
<!-- Include the language file. -->
<script src='https://os.compumatik.com/scp/froala/js/languages/en_ca.js'></script>
<script src='https://os.compumatik.com/scp/froala/js/languages/fr.js'></script>
<!-- Initialize the editor. -->
<script> 
$(function() {
    $('#response, #description, #issue, #answer, #_temp_container, #_office_container, #_servers_container, #_internet_container, #_voip_container, #_contacts_container, #_passwords_container, #_procedures_container, #_backup_container').froalaEditor({
      height: 300,
	  language: 'en_ca,fr',
	  toolbarSticky: false,
	  imageUploadURL: 'https://os.compumatik.com/scp/froala/upload_image.php',
	  //fontFamily: { 
        //"Roboto,sans-serif": 'Roboto',
        //"Oswald,sans-serif": 'Oswald',
        //"Montserrat,sans-serif": 'Montserrat',
        //"'Open Sans Condensed',sans-serif": 'Open Sans Condensed'
      //},
      //fontFamilySelection: true
    })
});
</script>
*/?>




<?php /* 

*/ ?>





<script> 
$(document).ready(function() { 
    $(".morelink").click(function(){
		$(this).closest('.more').children('.lesscontent').css( "display", "block" );
		$(this).closest('.more').children('.morecontent').css( "display", "none" );
		return false;
    });
 
    $(".lesslink").click(function(){
		$(this).closest('.more').children('.morecontent').css( "display", "block" );
		$(this).closest('.more').children('.lesscontent').css( "display", "none" );
		return false;
    });
	
});
</script>




<script type="text/javascript" src="js/ajax.js"></script>
<script type="text/javascript" src="js/scp.js?date=20180927"></script>
<script type="text/javascript" src="js/tabber.js"></script>
<script type="text/javascript" src="js/calendar.js"></script>
<script type="text/javascript" src="js/bsn.AutoSuggest_2.1.3.js" charset="utf-8"></script>





<!-- Dark Mode JavaScript -->
<script type="text/javascript" src="js/dark-mode.js"></script>

<script type="text/javascript">
// Fonction simple pour toggle le dark mode
function toggleDarkMode() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-theme') || 'light';
    const newTheme = currentTheme === 'light' ? 'dark' : 'light';
    
    // Appliquer le thème
    html.setAttribute('data-theme', newTheme);
    localStorage.setItem('osticket-theme', newTheme);
    
    // Mettre à jour le bouton
    const toggleButton = document.querySelector('.dark-mode-toggle');
    if (toggleButton) {
        if (newTheme === 'dark') {
            toggleButton.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
                <span>Light Mode</span>
            `;
        } else {
            toggleButton.innerHTML = `
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <span>Dark Mode</span>
            `;
        }
    }
}

// Appliquer le thème sauvegardé au chargement
document.addEventListener('DOMContentLoaded', function() {
    const savedTheme = localStorage.getItem('osticket-theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);
    
    // Mettre à jour le bouton selon le thème actuel
    const toggleButton = document.querySelector('.dark-mode-toggle');
    if (toggleButton && savedTheme === 'dark') {
        toggleButton.innerHTML = `
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="5"></circle>
                <line x1="12" y1="1" x2="12" y2="3"></line>
                <line x1="12" y1="21" x2="12" y2="23"></line>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                <line x1="1" y1="12" x2="3" y2="12"></line>
                <line x1="21" y1="12" x2="23" y2="12"></line>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
            </svg>
            <span>Light Mode</span>
        `;
    }
});
</script>


<?php
if($cfg && $cfg->getLockTime()) { //autoLocking enabled.?>
<script type="text/javascript" src="js/autolock.js" charset="utf-8"></script>
<? }?>
<?php #olfak ?>
<script type="text/javascript">
function getXhr(){
	var xhr = null; 
	if(window.XMLHttpRequest) // Firefox et autres
		xhr = new XMLHttpRequest(); 
	else if(window.ActiveXObject){ // Internet Explorer 
		try {
			xhr = new ActiveXObject("Msxml2.XMLHTTP");
		} catch (e) {
			xhr = new ActiveXObject("Microsoft.XMLHTTP");
		}
	}
	else { // XMLHttpRequest non supporté par le navigateur 
		alert("Votre navigateur ne supporte pas les objets XMLHTTPRequest..."); 
		xhr = false; 
	} 
	return xhr;
}
function ajax_account(onbehalfof){
	var xhr = getXhr();
	xhr.onreadystatechange = function(){
		if(xhr.readyState == 4 && xhr.status == 200){
			leselect = xhr.responseText;
			result = leselect.split('||');
			if(document.getElementById('account')) document.getElementById('account').innerHTML = result[0];
			if(document.getElementById('behalf')) document.getElementById('behalf').innerHTML = result[1];
			if(document.getElementById('mycroft')) document.getElementById('mycroft').innerHTML = result[2];
			/*if(document.getElementById('big_counter') && result[2]>0) document.getElementById('big_counter').innerHTML = result[2];
			else if(document.getElementById('big_counter')) document.getElementById('big_counter').innerHTML = '';
			if(document.getElementById('items')){
				document.getElementById('items').value = '';
				document.getElementById('items').disabled=true;
				if(result[1].length>3){
					$.zoombox.html(result[1],{theme:'prettyphoto',width:600,height:50});
					setTimeout("mycroft();", "5000");
					
				}else{
					document.getElementById('items').disabled=false;
					document.getElementById('items').value = '';
					document.getElementById('items').focus();
				}
				//document.getElementById('items').focus();
				//document.frm1.items.focus();
			}*/
			//zoombox.open('index.php');
		}
	}
	if(document.getElementById('client_id')) var client = document.getElementById('client_id').options[document.getElementById('client_id').selectedIndex].value;
	xhr.open("POST","account.ajax.php",true);
	xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
	//alert("<?=$errors['onbehalfof']?>");
	xhr.send("client="+client+"&default="+onbehalfof+"&errors=<?=$errors['onbehalfof']?>");
}
function ajax_working(ticketid, staff_id, start){
	var xhr = getXhr();
	xhr.onreadystatechange = function(){
		if(xhr.readyState == 4 && xhr.status == 200){
			leselect = xhr.responseText;
			result = leselect.split('||');
			if(document.getElementById('working')) document.getElementById('working').innerHTML = result[0];
			if(document.getElementById('working')) document.getElementById('working').style.backgroundColor = result[1];
			if(document.getElementById('working')) document.getElementById('working').style.color = result[2];
			//alert(result[0]);
		}
	}
	if(document.getElementById('client_id')) var client = document.getElementById('client_id').options[document.getElementById('client_id').selectedIndex].value;
	xhr.open("POST","working.ajax.php",true);
	xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
	xhr.send("ticket_id="+ticketid+"&staff_id="+staff_id+"&start="+start);
}
function ajax_quickSearch(root){
	var xhr = getXhr();
	xhr.onreadystatechange = function(){
		if(xhr.readyState == 4 && xhr.status == 200){
			leselect = xhr.responseText;
			document.getElementById('quick-show').innerHTML = leselect;
		}
	}
	research = document.getElementById('quick').value;
	xhr.open("POST","client.ajax.php",true);
	xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
	xhr.send("search="+research+"&root="+root);
}
function updatefields(id){
	if(document.getElementById(id)){
		var email = document.getElementById(id).options[document.getElementById(id).selectedIndex].value;
		var name = document.getElementById(id).options[document.getElementById(id).selectedIndex].innerHTML;
		if(email){
			document.getElementById('email').value = email;
			document.getElementById('name').value = name;
		}else{
			document.getElementById('email').value = '';
			document.getElementById('name').value = '';
		}
	}
}
function ajax_invoice(active){
	var xhr = getXhr();
	xhr.onreadystatechange = function(){
		if(xhr.readyState == 4 && xhr.status == 200){
			result = xhr.responseText;
			//alert(result);
			if(document.getElementById('invoice')) document.getElementById('invoice').innerHTML = result;
			//if(document.getElementById('invoice_form')) document.getElementById('invoice_form').innerHTML = '';
		}
	}
	if(document.getElementById('client_id')) var client = document.getElementById('client_id').options[document.getElementById('client_id').selectedIndex].value;
	//alert(active);
	xhr.open("POST","invoice.ajax.php",true);
	xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
	xhr.send("client="+client+"&active="+active);
}
</script>
</head>
<body>
<?php
if($sysnotice){?>
<div id="system_notice"><?php echo $sysnotice; ?></div>
<?php 
}?>
<div id="container">
    <div id="header">
        <span class="demo-wrap"><a id="logo" href="index.php" title="osTicket"><img src="images/ostlogo.jpg" width="188" height="72" alt="osTicket"></a><?php if(defined('DEMO_LABEL')){ ?><style>.demo-wrap{position:relative;display:inline-block}.demo-badge{position:absolute;top:6px;right:-10px;background:#dc2626;color:#fff;font:700 13px/1 Arial,sans-serif;letter-spacing:2px;padding:5px 9px;border-radius:4px;transform:rotate(8deg);box-shadow:0 2px 6px rgba(0,0,0,.35);pointer-events:none;z-index:50}</style><span class="demo-badge"><?php echo DEMO_LABEL; ?></span><?php } ?></span>
        <p id="info">Welcome back, <strong><?=$thisuser->getUsername()?></strong> 
           <?php
            if($thisuser->isAdmin() && !defined('ADMINPAGE')) { ?>
            | <a href="admin.php">Admin Panel</a> 
            <?}else{?>
            | <a href="index.php">Staff Panel</a>
            <?}?>
            | <a href="profile.php?t=pref">My Preference</a> 
            <?php if($thisuser->canCreateTickets()) { ?>| <a href="dashboard.php" target="_blank">Dashboard</a> <?php } ?>
            | 
            
            <button type="button" class="dark-mode-toggle" onclick="toggleDarkMode()" aria-label="Toggle dark mode">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                            </svg>
                            <span>Dark Mode</span>
                        </button>
            
            
            | <a href="logout.php">Log Out</a></p>
    </div>
    <div id="nav">
        <ul id="main_nav" <?=!defined('ADMINPAGE')?'class="dist"':''?>>
            <?
            if(($tabs=$nav->getTabs()) && is_array($tabs)){
             foreach($tabs as $tab) { ?>
                <li><a <?=$tab['active']?'class="active"':''?> href="<?=$tab['href']?>" title="<?=$tab['title']?>"><?=$tab['desc']?></a></li>
            <?}
            }else{ //?? ?>
                <li><a href="profile.php" title="My Preference">My Account</a></li>
            <?}?>
        </ul>
        <ul id="sub_nav">
            <?php
            if(($subnav=$nav->getSubMenu()) && is_array($subnav)){
              foreach($subnav as $item) { ?>
                <li><a class="<?=$item['iconclass']?>" href="<?=$item['href']?>" title="<?=$item['title']?>"><?=$item['desc']?></a></li>
              <?}
            }?>
        </ul>
    </div>
    <div class="clear"></div>
    <div id="content" width="100%">

