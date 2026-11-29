<?php
/*********************************************************************
    atera_ids.php  (was /fantversion2.php, which had NO login check)
    Lists Atera customers so an admin can find a client's ATERA ID.
**********************************************************************/
require('staff.inc.php');
if(!$thisuser || !$thisuser->isadmin()){
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

$display = array();
$i = 0;
$totalPages = 0;
do {
    $i++;
    $resp = json_decode(CallAtera('GET', 'https://app.atera.com/api/v3/customers?page='.$i.'&itemsInPage=50'));
    if(!$resp || !isset($resp->items)) break;
    foreach($resp->items as $c)
        $display[$c->CustomerName] = $c;
    $totalPages = $resp->totalPages ?? 0;
} while ($i < $totalPages);
ksort($display);
?><!doctype html><html><head><meta charset="utf-8"><title>Atera customer IDs</title>
<style>body{font:14px Arial,sans-serif;margin:20px}table{border-collapse:collapse}td,th{border:1px solid #ccc;padding:4px 10px;text-align:left}th{background:#eee}</style>
</head><body><h2>Atera customers (<?php echo count($display); ?>)</h2>
<?php if(!$display) echo '<p style="color:#c00">No data from Atera (check ATERA_API_KEY in include/ost-config.php).</p>'; ?>
<table><tr><th>ATERA ID</th><th>Customer</th></tr>
<?php foreach($display as $name=>$c){ ?>
<tr><td><?php echo (int)$c->CustomerID; ?></td><td><?php echo htmlspecialchars($name); ?></td></tr>
<?php } ?>
</table></body></html>
