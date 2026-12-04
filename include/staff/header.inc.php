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


<!-- Dark Mode: apply the saved choice before the page draws (no white flash) -->
<script>try{if(localStorage.getItem('osticket-theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
<?php if(!(defined('UI_MODERN') && UI_MODERN)) { /* Classic dark mode; Modern has its own dark colours in modern.css */ ?>
<link rel="stylesheet" href="css/dark-mode.css" media="screen">
<?php } ?>
<?php if(defined('UI_MODERN') && UI_MODERN) { ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap">
<link rel="stylesheet" href="css/modern.css?v=20261204b" media="screen">
<link rel="stylesheet" href="css/cm-features.css?v=20261204f" media="screen">
<?php } ?>

<!-- Include the fonts. -->
<link href='https://fonts.googleapis.com/css?family=Roboto:400,300,300italic,400italic,700,700italic&subset=latin,vietnamese,latin-ext,cyrillic,cyrillic-ext,greek-ext,greek' rel='stylesheet' type='text/css'>
<!-- Include external JS libs. -->
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/1.11.0/jquery.min.js"></script>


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
<script type="text/javascript" src="js/scp.js?v=20261129b"></script>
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
	//alert("<?=$errors['onbehalfof'] ?? ''?>");
	xhr.send("client="+client+"&default="+onbehalfof+"&errors=<?=urlencode($errors['onbehalfof'] ?? '')?>");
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
<?php
$__self = basename($_SERVER['SCRIPT_NAME']).(!empty($_SERVER['QUERY_STRING']) ? '?'.$_SERVER['QUERY_STRING'] : '');
if(defined('UI_MODERN') && UI_MODERN) { ?>
<div id="container" class="ost-modern<?=(basename($_SERVER['SCRIPT_NAME'])=='tickets.php' && !empty($_REQUEST['id']))?' ost-page-ticket':''?>">
    <header id="ost-topbar">
        <div class="ost-topbar-row">
            <a class="ost-brand" href="index.php" title="Compumatik support desk"><img src="images/compumatik-logo.png" srcset="images/compumatik-logo.png 1x, images/compumatik-logo@2x.png 2x, images/compumatik-logo@3x.png 3x" alt="Compumatik" width="150" height="56"></a>
            <?php if(defined('DEMO_LABEL')){ ?><span class="ost-demo"><?php echo DEMO_LABEL; ?></span><?php } ?>
            <nav class="ost-mainnav" aria-label="Main">
            <?php
            if(($tabs=$nav->getTabs()) && is_array($tabs)){
                foreach($tabs as $__k=>$tab) { if($__k==='profile') continue; /* My Account lives in the user menu */ ?>
                <a <?=!empty($tab['active'])?'class="active"':''?> href="<?=$tab['href']?>" title="<?=$tab['title'] ?? ''?>"><?=$tab['desc']?></a>
            <?  }
            } else { ?>
                <a href="profile.php">My Account</a>
            <? } ?>
            </nav>
            <div class="ost-user">
                <?php if(!defined('ADMINPAGE')) {
                    require_once(INCLUDE_DIR.'class.cmfeatures.php');
                    foreach(CM::myRunningTimers($thisuser->getId()) as $__t) { ?>
                <a class="cm-top-timer" href="tickets.php?id=<?=(int)$__t['ticket_id']?>" title="Timer running on #<?=Format::htmlchars($__t['ticketID'].' '.$__t['subject'])?>">&#9201; #<?=Format::htmlchars($__t['ticketID'])?> &middot; <?=CM::span($__t['secs'])?></a>
                <?php }
                    // my snoozed tickets: soonest 3 as chips, the rest behind "+N"
                    $__snz = CM::mySnoozes($thisuser->getId());
                    foreach(array_slice($__snz, 0, 3) as $__s) {
                        $__u = CM::fromDb($__s['until']);
                        $__client = trim((string)$__s['account_name']) !== '' ? strtoupper($__s['account_name']).($__s['name'] ? ' ('.$__s['name'].')' : '') : (string)$__s['name'];
                        $__tip = $__client."\n#".$__s['ticketID'].' '.$__s['subject']."\nSnoozed until ".date('D j M, H:i', $__u); ?>
                <a class="cm-top-snooze<?=($__u - time()) < 60 ? ' cm-last-min' : ''?>" data-until="<?=(int)$__u*1000?>" href="tickets.php?id=<?=(int)$__s['ticket_id']?>" title="<?=Format::htmlchars($__tip)?>">&#9203; #<?=Format::htmlchars($__s['ticketID'])?> &middot; <span class="cm-cd"><?=CM::countdown($__u - time(), true)?></span></a>
                <?php }
                    if(count($__snz) > 3) { ?>
                <a class="cm-top-snooze" href="tickets.php?status=snoozed" title="All my snoozed tickets">+<?=count($__snz)-3?></a>
                <?php }
                    $__ment = CM::unseenMentions($thisuser->getId());
                    if($__ment) { ?>
                <details class="cm-bell">
                    <summary aria-label="<?=count($__ment)?> mentions">&#128276;<span class="cm-bell-n"><?=count($__ment)?></span></summary>
                    <div class="cm-bell-list">
                        <?php foreach($__ment as $__m) { ?>
                        <a href="tickets.php?id=<?=(int)$__m['ticket_id']?>#notes"><b><?=Format::htmlchars(CM::staffName($__m['from_staff']))?></b> mentioned you on #<?=Format::htmlchars($__m['ticketID'])?><small><?=Format::htmlchars(mb_substr($__m['excerpt'],0,120))?></small></a>
                        <?php } ?>
                    </div>
                </details>
                <?php } ?>
                <?php if($thisuser->canCreateTickets()) { ?><a class="ost-btn ost-btn-primary" href="tickets.php?a=open">+ New ticket</a><?php } ?>
                <a class="ost-switch" href="theme.php?set=classic&amp;back=<?=urlencode($__self)?>" title="Switch back to the Classic look">Classic look</a>
                <button type="button" class="ost-switch dark-mode-toggle" onclick="toggleDarkMode()" aria-label="Toggle dark mode">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
                    <span>Dark Mode</span>
                </button>
                <?php } /* not in the admin area */ ?>
                <?php require_once(INCLUDE_DIR.'class.cmfeatures.php'); $__clk = CM::punchState($thisuser->getId()); ?>
                <details class="ost-usermenu">
                    <summary aria-label="My account"><?=Format::htmlchars(strtoupper(substr($thisuser->getUsername(),0,2)))?></summary>
                    <div class="ost-usermenu-list">
                        <strong><?=Format::htmlchars($thisuser->getUsername())?></strong>
                        <?php if($thisuser->isAdmin() && !defined('ADMINPAGE')) { ?><a href="admin.php">Admin Panel</a><?php } else { ?><a href="index.php">Staff Panel</a><?php } ?>
                        <a href="profile.php">My Account</a>
                        <a href="profile.php?t=pref">My Preference</a>
                        <?php if($thisuser->canCreateTickets()) { ?><a href="dashboard.php" target="_blank">Dashboard</a><?php } ?>
                        <a href="logout.php">Log Out</a>
                    </div>
                </details>
            </div>
        </div>
        <?php $subnav=$nav->getSubMenu();
        /* chip = list the tech is in: same filter (status, a, ws, view...) ignoring page/sort/order */
        if (!function_exists('cm_chip_matches')) {
            function cm_chip_matches($href, $cur) {
                $f = function($u) { parse_str((string)parse_url($u, PHP_URL_QUERY), $q); unset($q['p'], $q['sort'], $q['order'], $q['msg'], $q['id']); ksort($q); return $q; };
                return basename(parse_url($href, PHP_URL_PATH)) == basename(parse_url($cur, PHP_URL_PATH)) && $f($href) == $f($cur);
            }
        } ?>
        <nav class="ost-subnav" aria-label="Section">
            <?php if(is_array($subnav)) foreach($subnav as $item) {
                // "Open (42)" -> label + count bubble
                $__d = $item['desc']; $__c = '';
                if (preg_match('/^(.*?)\s*\((\d+)\)\s*$/', strip_tags($__d), $__m)) { $__d = $__m[1]; $__c = $__m[2]; }
                $__on = (basename($item['href']) === $__self);
                if (defined('CM_LAST_LIST') && basename($_SERVER['SCRIPT_NAME']) == 'tickets.php') $__on = cm_chip_matches($item['href'], CM_LAST_LIST);
            ?>
            <a class="ost-chip<?=$__on?' on':''?><?=stripos($__d,'overdue')!==false?' warn':''?>" href="<?=$item['href']?>" title="<?=$item['title'] ?? ''?>"><?=$__d?><?php if($__c!==''){ ?> <span class="n"><?=$__c?></span><?php } ?></a>
            <?php } ?>
            <div class="cm-clock" id="cm-clock" data-in="<?=(int)$__clk['in']?>" data-today="<?=(int)$__clk['today']?>">
                <time class="cm-clock-now" id="cm-clock-now" aria-label="Current time"><?=date('H:i')?></time>
                <button type="button" class="cm-clock-btn<?=$__clk['in']?' in':''?><?=$__clk['stale']?' stale':''?>" id="cm-clock-btn"
                    title="<?=$__clk['in'] ? 'Clocked in since '.Format::htmlchars($__clk['since']).' - click to clock out' : 'Click to clock in'?>"><?=$__clk['in'] ? 'Out' : 'Clock in'?></button>
                <span class="cm-clock-day" id="cm-clock-day" title="Time clocked in today"><?=$__clk['today'] >= 60 ? CM::span($__clk['today']) : '0m'?></span>
            </div>
            <script>
            (function(){
                var box = document.getElementById('cm-clock'), now = document.getElementById('cm-clock-now'),
                    btn = document.getElementById('cm-clock-btn'), day = document.getElementById('cm-clock-day');
                var isIn = box.getAttribute('data-in') === '1', today = parseInt(box.getAttribute('data-today'), 10) || 0, t0 = Date.now();
                function hm(s){ var m = Math.floor(s / 60); return m < 60 ? m + 'm' : Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : ''); }
                function tick(){
                    var d = new Date();
                    now.textContent = d.toLocaleTimeString('en-CA', {hour:'2-digit', minute:'2-digit', hour12:false});
                    now.title = d.toLocaleDateString('en-CA', {weekday:'long', day:'numeric', month:'long', year:'numeric'});
                    day.textContent = hm(today + (isIn ? Math.floor((Date.now() - t0) / 1000) : 0));
                }
                function show(c){
                    isIn = !!c.in; today = c.today || 0; t0 = Date.now();
                    btn.textContent = isIn ? 'Out' : 'Clock in';
                    btn.className = 'cm-clock-btn' + (isIn ? ' in' : '') + (c.stale ? ' stale' : '');
                    btn.title = isIn ? 'Clocked in since ' + c.since + ' - click to clock out' : 'Click to clock in';
                    tick();
                }
                btn.addEventListener('click', function(){
                    if (isIn && !confirm('Clock out now?')) return;
                    btn.disabled = true;
                    var x = new XMLHttpRequest();
                    x.open('POST', 'modern.ajax.php', true);
                    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    x.onload = function(){ btn.disabled = false; var r = null; try { r = JSON.parse(x.responseText); } catch(e) {}
                        if (r && r.clock) show(r.clock); else alert((r && r.error) || 'Time clock: request failed'); };
                    x.onerror = function(){ btn.disabled = false; alert('Time clock: no connection'); };
                    x.send('a=punch');
                });
                tick(); setInterval(tick, 15000);
            })();
            </script>
        </nav>
    </header>
<?php } else { ?>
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
            
            
            | <a href="theme.php?set=modern&amp;back=<?=urlencode($__self)?>" title="Try the new Modern look">Modern look</a>
            | <a href="logout.php">Log Out</a></p>
    </div>
    <div id="nav">
        <ul id="main_nav" <?=!defined('ADMINPAGE')?'class="dist"':''?>>
            <?
            if(($tabs=$nav->getTabs()) && is_array($tabs)){
             foreach($tabs as $tab) { ?>
                <li><a <?=!empty($tab['active'])?'class="active"':''?> href="<?=$tab['href']?>" title="<?=$tab['title'] ?? ''?>"><?=$tab['desc']?></a></li>
            <?}
            }else{ //?? ?>
                <li><a href="profile.php" title="My Preference">My Account</a></li>
            <?}?>
        </ul>
        <ul id="sub_nav">
            <?php
            if(($subnav=$nav->getSubMenu()) && is_array($subnav)){
              foreach($subnav as $item) { ?>
                <li><a class="<?=$item['iconclass']?>" href="<?=$item['href']?>" title="<?=$item['title'] ?? ''?>"><?=$item['desc']?></a></li>
              <?}
            }?>
        </ul>
    </div>
<?php } ?>
    <div class="clear"></div>
    <div id="content" width="100%">

