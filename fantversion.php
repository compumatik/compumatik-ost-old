<?php
	
    $version = '1.6.0' ;
	//phpinfo();
	
	
	
	require_once('scp/functions.inc.php');
	
	//print "<pre>"; print_r(getGfiCounts(89010)); print "</pre>";
	//print "<pre>"; print_r(getGfiCounts(179280)); print "</pre>";
	
	//print "<pre>"; print_r(getGfiSummary(89010)); print "</pre>";
	//print "<pre>"; print_r(getGfiSummary(179280)); print "</pre>";
	
	
	
	print "<pre>"; print_r(getGfiClients()); print "</pre>";
	exit;
	
	$url = 'https://www.systemmonitor.us/api/?apikey='.$key.'&service=list_clients';
	$contents = file_get_contents($url);
	$result = xml2array($contents,0);
	//print_r($result);
	foreach($result['result'] as $value){
		print "<pre>";print_r($value); print "</pre>";echo '<br /><br /><br />';
	}
	echo '<br /><br /><br />';
	//print_r($result['result']['error']['message']);
	
?>
