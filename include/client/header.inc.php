<?php
/* Client portal header — Modern look (2026-12-04). Styles: styles/client-modern.css */
$title=($cfg && is_object($cfg))?$cfg->getTitle():'Support Center';
header("Content-Type: text/html; charset=UTF-8");
$thisclient = $thisclient ?? null;
$__loggedIn = $thisclient && is_object($thisclient) && $thisclient->isValid();
$__isMgr = $__loggedIn && getStaffLevel($thisclient->getEmail());
$__page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo defined('DEMO_LABEL')?DEMO_LABEL.' - ':''; ?><?=Format::htmlchars($title)?></title>
    <link rel="icon" href="./images/C-favicon.jpg" type="image/x-icon">
    <script>try{if(localStorage.getItem('osticket-theme')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;display=swap">
    <link rel="stylesheet" href="./styles/client-modern.css?v=20261204a">
</head>
<body class="cp">
<a class="cp-skip" href="#cp-main">Skip to content</a>
<header class="cp-top">
    <div class="cp-top-row">
        <a class="cp-brand" href="index.php" title="Compumatik support center"><img src="images/compumatik-logo.png" srcset="images/compumatik-logo.png 1x, images/compumatik-logo@2x.png 2x, images/compumatik-logo@3x.png 3x" alt="Compumatik" width="150" height="56"></a>
        <?php if(defined('DEMO_LABEL')){ ?><span class="cp-demo"><?php echo DEMO_LABEL; ?></span><?php } ?>
        <span class="cp-tagline">Support center</span>
        <nav class="cp-nav" aria-label="Main">
            <?php if($__loggedIn) { ?>
                <a href="tickets.php"<?=($__page!='index.php' && empty($_GET['company']))?' class="on" aria-current="page"':''?>>My tickets</a>
                <?php if($__isMgr) { ?><a href="tickets.php?company=1"<?=!empty($_GET['company'])?' class="on" aria-current="page"':''?>>Company tickets</a><?php } ?>
            <?php } else { ?>
                <a href="index.php"<?=$__page=='index.php'?' class="on" aria-current="page"':''?>>Home</a>
                <a href="login.php"<?=$__page=='login.php'?' class="on" aria-current="page"':''?>>My tickets</a>
            <?php } ?>
        </nav>
        <div class="cp-user">
            <button type="button" class="cp-icon-btn" id="cp-theme" aria-label="Switch dark / light mode" title="Dark / light mode">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            </button>
            <?php if($__loggedIn) { ?>
                <span class="cp-who" title="Logged in as <?=Format::htmlchars($thisclient->getEmail())?>"><?=Format::htmlchars($thisclient->getEmail())?></span>
                <a class="cp-btn cp-btn-ghost" href="logout.php">Log out</a>
            <?php } ?>
        </div>
    </div>
</header>
<script>
document.getElementById('cp-theme').addEventListener('click', function(){
    var d = document.documentElement, dark = d.getAttribute('data-theme') !== 'dark';
    if (dark) d.setAttribute('data-theme', 'dark'); else d.removeAttribute('data-theme');
    try { localStorage.setItem('osticket-theme', dark ? 'dark' : 'light'); } catch(e) {}
});
</script>
<main id="cp-main" class="cp-main">
