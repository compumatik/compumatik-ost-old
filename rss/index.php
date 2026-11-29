<?php
header("Content-Type: application/xml; UTF-8"); 
include_once('./../include/class.rss.php'); 
$rss = new RSS(); 
echo $rss->GetFeed();
?>
