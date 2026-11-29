<?php
#olfak
require('staff.inc.php');

if($_POST['client']){
		if($_POST['client']!='all') $client = ' AND (invoice_number_log LIKE "%-'.db_real_escape($_POST['client']).'" OR invoice_number_trip LIKE "%-'.db_real_escape($_POST['client']).'" OR invoice_number_part1 LIKE "%-'.db_real_escape($_POST['client']).'" OR invoice_number_part2 LIKE "%-'.db_real_escape($_POST['client']).'" OR invoice_number_part3 LIKE "%-'.db_real_escape($_POST['client']).'")';
		else $client = '';
        $query = db_query('SELECT invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3 FROM ' . TIME_LOG_TABLE . ' WHERE (invoice_number_log <> "" OR invoice_number_trip <> "" OR invoice_number_part1 <> "" OR invoice_number_part2 <> "" OR invoice_number_part3 <> "") '.$client);
		$invoices = array();
		while($ligne = mysqli_fetch_array($query)) {
			if($ligne['invoice_number_log']) array_push($invoices, $ligne['invoice_number_log']);
			elseif($ligne['invoice_number_trip']) array_push($invoices, $ligne['invoice_number_trip']);
			elseif($ligne['invoice_number_part1']) array_push($invoices, $ligne['invoice_number_part1']);
			elseif($ligne['invoice_number_part2']) array_push($invoices, $ligne['invoice_number_part2']);
			elseif($ligne['invoice_number_part3']) array_push($invoices, $ligne['invoice_number_part3']);
		}
		//array_push($invoices, 'no-invoice');
		$invoices = array_unique($invoices);
		sort($invoices);
		if($invoices){
		?>
         	<form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="edit" /><select name="invoice"><option value="">Select An Invoice</option>
            	<? if($_POST['client']=='all'){?><option value="noinvoices"<?=($_POST['active']=='noinvoices'?'selected':'')?>>All No Invoices</option><? } ?>
			<? foreach($invoices as $value){?>
                     <option value="<?=$value?>"<?=($value==$_POST['active']?'selected':'')?>><?=strtoupper($value)?></option>
       		<? } ?>
       		</select>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<input type="hidden" name="client_id" value="<?=$_POST['client']?>" /><input type="submit" name="submit" style=" background:none;" value="SHOW" /></form>
<?php
		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';
}
?>