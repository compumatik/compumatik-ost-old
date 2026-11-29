<?php
	
    $version = '1.6.0' ;
	//phpinfo();
	
	
	
	require_once('scp/functions.inc.php');
	
	$i = 0;
	do { 
		$i++;
		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/customers?page='.$i.'&itemsInPage=50');
		$agents = json_decode($agents);
		foreach($agents->items as $agent) { 
			$display[$agent->CustomerName] = $agent;
		}
		$totalPages = $agents->totalPages;
	} while ($i < $totalPages);
	
	ksort($display);
	
	
	
	print "<pre>"; print_r($display); print "</pre>";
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
