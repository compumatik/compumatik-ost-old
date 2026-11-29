<? if(!defined('OSTSCPINC') || !is_object($thisuser) || !$thisuser->isStaff() || !is_object($nav)) die('Access Denied'); ?>
<html>
<head>
<meta http-equiv="content-type" content="text/html; charset=UTF-8">
<?php
if(defined('AUTO_REFRESH') && is_numeric(AUTO_REFRESH_RATE) && AUTO_REFRESH_RATE>0){ //Refresh rate
echo '<meta http-equiv="refresh" content="'.AUTO_REFRESH_RATE.'" />';
}
?>
<title><?php echo defined('DEMO_LABEL')?DEMO_LABEL.' - ':''; ?>osTicket :: Staff Control Panel</title>
<link rel="icon" href="../images/C-favicon.jpg" type="image/x-icon">
<link rel="stylesheet" href="css/main.css" media="screen">
<link rel="stylesheet" href="css/style.css" media="screen">
<link rel="stylesheet" href="css/tabs.css" type="text/css">
<link rel="stylesheet" href="css/autosuggest_inquisitor.css" type="text/css" media="screen" charset="utf-8" />
<script type="text/javascript" src="js/ajax.js"></script>
<script type="text/javascript" src="js/scp.js?v=20261129b"></script>
<script type="text/javascript" src="js/tabber.js"></script>
<script type="text/javascript" src="js/calendar.js"></script>
<script type="text/javascript" src="js/bsn.AutoSuggest_2.1.3.js" charset="utf-8"></script>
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
</script>
</head>
<body>
<div id="container" style="background:#FFF;">
    <div id="content" width="100%">

