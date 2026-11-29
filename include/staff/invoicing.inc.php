<?php

if(!defined('OSTADMININC') || !$thisuser->isadmin()) die('Access Denied');



$info=null;



if($_REQUEST['a']=='edit'){ 

    $title='Edit Invoice';

}elseif($_REQUEST['a']=='browse'){ 

    $title='Invoice Reports';

}elseif($_REQUEST['a']=='list'){ 

    $title='Invoices List';

}elseif($_REQUEST['a']=='to_invoice'){ 

    $title='To Invoice';

}elseif($_REQUEST['a']=='monthly'){

	$title='';

}elseif($_REQUEST['a']=='atera'){ 

    $title='ATERA';

}elseif($_REQUEST['a']=='flaterate_check'){ 

    $title='Flat Rate Check';

}elseif($_REQUEST['a']=='verification'){ 

    $title='Invoice Verification';

}else {

	$title='New Invoice';

	$_REQUEST['a']='new';

}







?>

   



<script>

function MM_jumpMenu(targ,selObj,restore){ //v3.0

	eval(targ+".location='admin.php?t=invoicing&a=<?=$_REQUEST['a']?>&id="+selObj.options[selObj.selectedIndex].value+"'");

	if (restore) selObj.selectedIndex=0;

}

</script>

<script language="JavaScript" type="text/JavaScript" src="../js/smartprint.js"></script>

<script type="text/javascript" src="../js/datetimepicker_css.js"></script>



<style>

/* CSS pour masquer les boutons Edit lors de l'impression */

@media print {

    .edit-button {

        display: none !important;

    }

}

</style>



<script>

// JavaScript pour gérer l'édition des champs

function toggleEdit(field, clientId) {

    var display = document.getElementById(field + '-display');

    var input = document.getElementById(field + '-input');

    var editBtn = document.getElementById(field + '-edit');

    var confirmBtn = document.getElementById(field + '-confirm');

    

    display.style.display = 'none';

    input.style.display = 'inline';

    editBtn.style.display = 'none';

    confirmBtn.style.display = 'inline';

    input.focus();

}



function saveValue(field, clientId) {

    var display = document.getElementById(field + '-display');

    var input = document.getElementById(field + '-input');

    var editBtn = document.getElementById(field + '-edit');

    var confirmBtn = document.getElementById(field + '-confirm');

    var newValue = input.value;

    

    // Appel AJAX pour sauvegarder la valeur

    var xhr = new XMLHttpRequest();

    xhr.open('POST', 'admin.php?t=invoicing&a=update_field', true);

    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function() {

        if (xhr.readyState === 4 && xhr.status === 200) {

            if (xhr.responseText === 'success') {

                display.innerHTML = '<strong>' + newValue + '</strong>';

                display.style.display = 'inline';

                input.style.display = 'none';

                editBtn.style.display = 'inline';

                confirmBtn.style.display = 'none';

            } else {

                alert('Erreur lors de la sauvegarde: ' + xhr.responseText);

            }

        }

    };

    xhr.send('field=' + field + '&value=' + encodeURIComponent(newValue) + '&client_id=' + clientId);

}



// Fonction pour masquer les boutons Edit

function hideEditButtons() {

    var editButtons = document.querySelectorAll('.edit-button');

    editButtons.forEach(function(button) {

        button.style.display = 'none';

    });

}



// Fonction pour afficher les boutons Edit

function showEditButtons() {

    var editButtons = document.querySelectorAll('.edit-button');

    editButtons.forEach(function(button) {

        button.style.display = 'inline';

    });

}



// Écouter les événements d'impression

window.addEventListener('beforeprint', hideEditButtons);

window.addEventListener('afterprint', showEditButtons);



// Intercepter l'ouverture de l'aperçu d'impression

window.addEventListener('keydown', function(e) {

    // Ctrl+P ou Cmd+P

    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {

        e.preventDefault();

        hideEditButtons();

        setTimeout(function() {

            window.print();

        }, 100);

    }

});



// Solution plus simple : remplacer la fonction SmartPrint par une version personnalisée

window.originalSmartPrint = window.SmartPrint;



window.SmartPrint = function(elementId) {

    // Masquer les boutons Edit avant l'impression

    var element = document.getElementById(elementId);

    if (element) {

        var editButtons = element.querySelectorAll('.edit-button');

        var originalDisplay = [];

        

        // Sauvegarder l'état actuel et masquer les boutons

        editButtons.forEach(function(button, index) {

            originalDisplay[index] = button.style.display;

            button.style.display = 'none';

        });

        

        // Appeler la fonction SmartPrint originale

        window.originalSmartPrint(elementId);

        

        // Restaurer les boutons après un délai

        setTimeout(function() {

            editButtons.forEach(function(button, index) {

                if (originalDisplay[index] !== undefined) {

                    button.style.display = originalDisplay[index];

                } else {

                    button.style.display = 'inline';

                }

            });

        }, 2000);

    } else {

        // Si l'élément n'est pas trouvé, utiliser la fonction originale

        window.originalSmartPrint(elementId);

    }

};



// Intercepter l'ouverture de l'aperçu d'impression (Ctrl+P)

window.addEventListener('keydown', function(e) {

    if ((e.ctrlKey || e.metaKey) && e.key === 'p') {

        e.preventDefault();

        hideEditButtons();

        setTimeout(function() {

            window.print();

        }, 100);

    }

});



// Écouter les événements d'impression

window.addEventListener('beforeprint', hideEditButtons);

window.addEventListener('afterprint', showEditButtons);



// Vérifier périodiquement si on est en mode impression

setInterval(function() {

    if (window.matchMedia && window.matchMedia('print').matches) {

        hideEditButtons();

    }

}, 1000);



// Écouter les changements de media query pour l'impression

if (window.matchMedia) {

    var mediaQueryList = window.matchMedia('print');

    mediaQueryList.addListener(function(mql) {

        if (mql.matches) {

            hideEditButtons();

        } else {

            showEditButtons();

        }

    });

}

</script>



<div width="100%">

</div>



<br /><div class="msg"><?=$title?></div><br />

	<?php if($_REQUEST['a']=='monthly'){  ?>

		<!-- Pas de filtres pour la page monthly - on affiche tous les clients -->

	<?php }elseif($_REQUEST['a']=='new'){  ?>

    <form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="<?=$_REQUEST['a']?$_REQUEST['a']:'new'?>" /><table width="100%" cellpadding="5" cellspacing="0" border="0">

		<tr><td colspan="3">

        	<select name="client_id">

            	<option value="">Select A Client</option>

            	<?php if($_REQUEST['a']!='browse'){  ?><option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option><? } ?>

				<?php

                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' WHERE status<>"0" ORDER BY account_name ASC');

				while($ligne = mysqli_fetch_array($clients)){

				?>

                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>

                <?

                }

				?> 

            </select>

         </td></tr>

         <tr><td width="33%">

         From  <input id="from" name="from" value="<?=($_REQUEST['from'] ? $_REQUEST['from'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF><a href="#" onclick="event.cancelBubble=true;calendar(getObj('from')); return false;"><img src='images/cal.png'border=0 alt=""></a>

         </td><td width="33%">To (Included)&nbsp;&nbsp;&nbsp;<input id="to" name="to" value="<?=($_REQUEST['to'] ? $_REQUEST['to'] : '')?>"  onclick="event.cancelBubble=true;calendar(this);" style="height:18px;" autocomplete=OFF><a href="#" onclick="event.cancelBubble=true;calendar(getObj('to')); return false;"><img src='images/cal.png'border=0 alt=""></a>

			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>

    </table></form>

	<?php }elseif($_REQUEST['a']=='gfi'){}elseif($_REQUEST['a']=='list'){  ?>

		 <form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="list" /><table width="100%" cellpadding="2" cellspacing="0" border="0">

         <tr><td width="33%">

         	Month <select name="from"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.($_REQUEST['from']==str_pad( $i, 2, 0, STR_PAD_LEFT ) || (!$_REQUEST['from'] && str_pad( ($_REQUEST['a']=='to_invoice'?$i+1:$i), 2, 0, STR_PAD_LEFT )==date('m') ) ?'selected="selected"':'').'>' . date( 'F', mktime( 0, 0, 0, $i + 1, 0, 0) ) . '</option>'; ?></select>

            </td><td width="33%">

         Year  <select name="to"><?php for( $i = 2011; $i <= intval(date('Y')); $i++ ) echo '<option value="' . $i . '" '.($_REQUEST['to']==$i || (!$_REQUEST['to'] && $i==date('Y'))?'selected="selected"':'').'>' . $i . '</option>'; ?></select>

			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr><tr><td colspan="3" id="invoice"></td></tr></table></form>

	<?php }elseif($_REQUEST['a']!='edit' && $_REQUEST['a']!='flaterate_check' && $_REQUEST['a']!='atera' && $_REQUEST['a']!='verification' && $_REQUEST['a']!='monthly'){  ?>

    <form name="preclient" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="<?=$_REQUEST['a']?$_REQUEST['a']:'new'?>" /><table width="100%" cellpadding="5" cellspacing="0" border="0">

		<tr><td colspan="3">

        	<select name="client_id">

            	<option value="">Select A Client</option>

            	<?php if($_REQUEST['a']!='browse'){  ?><option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option><? } ?>

				<?php

                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' WHERE status<>"0" ORDER BY account_name ASC');

				while($ligne = mysqli_fetch_array($clients)){

				?>

                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>

                <?

                }

				?>

            </select>

         </td></tr>

         <tr><td width="33%">

         	Month <select name="from"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.($_REQUEST['from']==str_pad( $i, 2, 0, STR_PAD_LEFT ) || (!$_REQUEST['from'] && str_pad( ($_REQUEST['a']=='to_invoice'?$i+1:$i), 2, 0, STR_PAD_LEFT )==date('m') ) ?'selected="selected"':'').'>' . date( 'F', mktime( 0, 0, 0, $i + 1, 0, 0) ) . '</option>'; ?></select>

            </td><td width="33%">

         Year  <select name="to"><?php for( $i = 2011; $i <= intval(date('Y')); $i++ ) echo '<option value="' . $i . '" '.($_REQUEST['to']==$i || (!$_REQUEST['to'] && $i==date('Y'))?'selected="selected"':'').'>' . $i . '</option>'; ?></select>

			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>

    </table></form>

	<?php }elseif($_REQUEST['a']!='flaterate_check' && $_REQUEST['a']!='atera' && $_REQUEST['a']!='verification' && $_REQUEST['a']!='monthly'){  ?>

		 <table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td colspan="3">

        	<select id="client_id" name="client_id" onchange="ajax_invoice()">

            	<option value="">Select A Client</option>

            	<option value="all"<?=$_REQUEST['client_id']=='all'?'selected':''?>>All Clients</option>

				<?php

                $clients=db_query('SELECT client_id, account_name FROM '.CLIENT_TABLE.' WHERE status<>"0" ORDER BY account_name ASC');

				while($ligne = mysqli_fetch_array($clients)){

				?>

                     <option value="<?=$ligne['client_id']?>"<?=($ligne['client_id']==$_REQUEST['client_id'])?'selected':''?>><?=ucwords($ligne['account_name'])?></option>

                <?

                }

				?>

            </select>

        </td></tr><tr><td colspan="3" id="invoice"></td></tr></table>

		<script>ajax_invoice('<?=$_REQUEST['invoice']?>');</script>

	<? } ?>





<?php 

if(($_REQUEST['a']=='new' || !$_REQUEST['a']) && $_REQUEST['client_id']){  ?>



     <?php 

		$from = $to = $old_ticket_id = $big_total_duration = "";

		$big_total_trip = 0;

		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_comment = $parts = array();

		$reason[0] = $assistance[0] = 'ok';

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];

			$reason[$ligne['reason_id']] = $ligne['reason_name'];

		}

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];

			$assistance[$ligne['reason_id']] = $ligne['reason_name'];

		}

		if($_REQUEST['a']=='new'){

			if($_REQUEST['from']){

				$pieces = explode('/', $_REQUEST['from']);

				$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];

				$from = " AND timelog.timein>='".$_from." 00:00:00'";

			}

			if($_REQUEST['to']){

				$pieces = explode('/', $_REQUEST['to']);

				$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];

				$to = " AND timelog.timein<='".$_to." 23:59:59'";

			}

		}else{

			if($_REQUEST['from'] && $_REQUEST['to']){

				$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";

				$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";

			}

		}

		$client = $_REQUEST['client_id'] != "all" ? " AND ticket.client_id='".$_REQUEST['client_id']."'" : "";

		/*$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.creation FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$client.$from.$to." 

		AND (timelog.timein<>timelog.timeout 

			OR (timelog.timein=timelog.timeout 

				AND (ticket.flatrate <> '' 

					OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')

					OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')

					OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')

					OR (timelog.invoice_number_trip = '' AND timelog.trip<>'0') 

				) 

			)

		)

		AND (timelog.invoice_number_log = '' 

			OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')

			OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')

			OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')

			OR (timelog.invoice_number_trip = '' AND timelog.trip<>'0') 

		) 

		ORDER BY ticket.ticket_id ASC, timelog.id ASC");*/

		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, ticket.subject, ticket.status, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, 

		timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part1_qty, timelog.part1_unitprice, timelog.invoice_number_part1, 

		timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part2_qty, timelog.part2_unitprice, timelog.invoice_number_part2, 

		timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part3_qty, timelog.part3_unitprice, timelog.invoice_number_part3, 

		timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part4_qty, timelog.part4_unitprice, timelog.invoice_number_part4, 

		timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part5_qty, timelog.part5_unitprice, timelog.invoice_number_part5, 

		timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.part6_qty, timelog.part6_unitprice, timelog.invoice_number_part6, 

		timelog.creation, timelog.invoice_number_trip, timelog.invoice_number_log, client.account_name 

		FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog, ".CLIENT_TABLE." client WHERE timelog.ticket_id = ticket.ticket_id ".$client.$from.$to."

		AND (

			   (timelog.invoice_number_log = '' AND timelog.timein<>timelog.timeout)

			OR (timelog.invoice_number_part1 = '' AND timelog.part1_name <> '')

			OR (timelog.invoice_number_part2 = '' AND timelog.part2_name <> '')

			OR (timelog.invoice_number_part3 = '' AND timelog.part3_name <> '')

			OR (timelog.invoice_number_part4 = '' AND timelog.part4_name <> '')

			OR (timelog.invoice_number_part5 = '' AND timelog.part5_name <> '')

			OR (timelog.invoice_number_part6 = '' AND timelog.part6_name <> '')

			OR (timelog.invoice_number_log = '' AND ticket.flatrate <> '')

		)

		GROUP BY timelog.id ORDER BY client.account_name ASC, timelog.timein ASC");

		$rows = mysqli_num_rows($res);

		if($rows){

	?> 

    

    <form id="invoice_form" name="invoice" action="admin.php?t=invoicing&a=<?=$_REQUEST['a']?>&client_id=<?=$_REQUEST['client_id']?>&from=<?=$_REQUEST['from']?>&to=<?=$_REQUEST['to']?>" method="post">

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">

		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>

		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"><?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']).' : ':''?>Invoice <?php if($_REQUEST['a']=='new') echo ($_REQUEST['from'] ? ''.$_REQUEST['from'] : '').($_REQUEST['to'] ? ' - '.$_REQUEST['to'] : ''); else echo ($_REQUEST['to'] ? ''.$_REQUEST['to'] : '').($_REQUEST['from'] ? ' - '.$_REQUEST['from'] : ''); ?></td></tr>     

        <tr><td colspan=2 class="msg">

         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">

            	<tr><th width="200px">Ticket Summary</th><th colspan="3">Description</th><th width="60px" style="text-align:right;">Total</th><th width="60px" style="text-align:center;">Put On The Invoice</th><th width="60px" style="text-align:center;">Never Invoice</th><th width="60px" style="text-align:center;">Invoice Later</th><th width="60px" style="text-align:center;">Edit</th></tr>

    	<? 

		while($ligne = mysqli_fetch_array($res)){

			$i++;

			$ticket = new Ticket($ligne["ticket_id"]);

			$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);

			$duration = duration($ligne['timein'], $ligne['timeout']);

			if($ligne['flatrate']){

				$flatrates[$ligne["ticketID"]] = duration($ligne['timein'], $ligne['timeout'], $flatrates[$ligne["ticketID"]]);

				$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];

				$flatrates_comment[$ligne["ticketID"]] = $ligne['flatcomment'];

				$big_total_flatrate_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_flatrate_duration);

			}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);

			else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> Incorrect Matrix<br />";

			

			if(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])) $color = 'bgcolor="#dbfb81"';

			else $color = '';

			

			if(

			 ($ligne['timein']!=$ligne['timeout'] || $ligne['flatrate'] 

				|| ($ligne['part1_name'] && !$ligne['invoice_number_part1']) 

				|| ($ligne['part2_name'] && !$ligne['invoice_number_part2']) 

				|| ($ligne['part3_name'] && !$ligne['invoice_number_part3'])

				|| ($ligne['part4_name'] && !$ligne['invoice_number_part4'])

				|| ($ligne['part5_name'] && !$ligne['invoice_number_part5'])

				|| ($ligne['part6_name'] && !$ligne['invoice_number_part6'])

				|| (($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && !$ligne['invoice_number_trip'])

			 ) 

			 && !$ligne['invoice_number_log']

			){

			?>

        	<tr <?=$color?>>

            	<td valign="top">

					<?=$_REQUEST['client_id']=='all'?'<div><nobr></nobr><strong>'.getAccountName($ligne['client_id']).'</strong></div><br />':''?>

                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>

                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?><br />

                    <div><u>Date</u>: <?=Format::db_datetime($ligne['timein'])?></div>

                	<div><nobr><u>Technician</u>: <?=display_techs($ligne['staff_id'], $ligne['outsource'])?></nobr></div>

                    <div><u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?></div>

                    <div><u>Log Reason</u>: <?=getReasonName($ligne['reason'])?></div>

					<div style="font-weight:bold; color:<?=$ligne['status']=='closed'?'red':'green';?> ;"><u>Status</u>: <?=ucfirst($ligne['status'])?></div>

                </td>

            	<td colspan="3" valign="top"><div class="invoice">

                    <?='<i><u>Subject:</u>&nbsp;'.str_replace("\n", "<br />",$ligne['subject']).'</i><br /><br />'?>

					<?//=preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?>

                    <?=str_replace("\n", "<br />",$ligne['description'])?>

                    <?//=Format::display($ligne['description'])?>

                <pre><code><xmp></xmp></code></pre></div></td>

            	<td style="text-align:right;"><nobr><?=$ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span><br />00h 00m':$duration?></nobr></td>

            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="<?=$ligne['client_id']?>" /></td>

            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="no_<?=$ligne['client_id']?>" /></td>

            	<td style="text-align:center;"><input name="<?='log_'.$ligne['id']?>" type="radio" value="later" checked="checked" /></td>

            	<td style="text-align:center;"><a href="tickets.php?id=<?=$ticket->getId()?>&a=edit" target="_blank">Ticket</a><br /><br /><a href="admin.php?t=dashboard&a=works&id=<?=$ligne['id']?>" target="_blank">Timelog</a></td>

        	</tr>

            <?

			}

			

			

			if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && !$ligne['invoice_number_trip']){

				$big_total_trip++;

				$trips[$ligne['trip']]++;

			}

			

			//olfak

			for($l=1; $l<=6; $l++){

				if($ligne['part'.$l.'_name'] && !$ligne['invoice_number_part'.$l.'']){

					

					$part_qty = $ligne['part'.$l.'_qty']>0?$ligne['part'.$l.'_qty']:1;

					$part_unitprice = round($ligne['part'.$l.'_unitprice']>0?$ligne['part'.$l.'_unitprice']:$ligne['part'.$l.'_price']/$part_qty, 2);

					$temp = $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' (<strong>'.$part_qty.' x '.$part_unitprice.' $ = '.$ligne['part'.$l.'_price'].' $</strong>) ':'');



					//array_push($parts, $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' ('.$ligne['part'.$l.'_price'].' $) ':'').($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:''));

					array_push($parts, $temp);

			?>

        	<tr>

            	<td valign="top">

					<?=$_REQUEST['client_id']=='all'?'<div><strong>'.getAccountName($ligne['client_id']).'</strong></div><br />':''?>

                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>

                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?><br />

                    <div><u>Date</u>: <?=Format::db_datetime($ligne['timein'])?></div>

                	<div><u>Technician</u>: <?=display_techs($ligne['staff_id'], $ligne['outsource'])?></div>

                    <div><u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?></div>

                    <div><u>Log Reason</u>: <?=getReasonName($ligne['reason'])?></div>

					<div style="font-weight:bold; color:<?=$ligne['status']=='closed'?'red':'green';?> ;"><u>Status</u>: <?=ucfirst($ligne['status'])?></div>

                </td>

            	<td colspan="3" valign="top" style="color:#C00;"><div style="white-space:normal; text-align:justify;">

                    <?='<i><u>Subject:</u>&nbsp;'.str_replace("\n", "<br />",$ligne['subject']).'</i><br /><br />'?>

                    <strong style="color:#C00;">Part(s)</strong><br />

					<? //echo $ligne['part'.$l.'_name'].($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:'')?>

					<? echo $temp; ?> 

                    <? $part_total = $ligne['part'.$l.'_price'] . ' $'; ?> 

                </div></td>

            	<td style="text-align:right;"><nobr><?=$part_total?></nobr></td>

            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="<?=$ligne['client_id']?>" /></td>

            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="no_<?=$ligne['client_id']?>" /></td>

            	<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>" type="radio" value="later" checked="checked" /></td>

            	<td style="text-align:center;"><a href="tickets.php?id=<?=$ticket->getId()?>&a=edit" target="_blank">Ticket</a><br /><br /><a href="admin.php?t=dashboard&a=works&id=<?=$ligne['id']?>" target="_blank">Timelog</a></td>

        	</tr>

            <?

				}

			}

    	}

	?>

    		</table>

        </td></tr>

    <tr><td colspan="7">

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

    	<tr><td colspan="2">&nbsp;</td></tr>

    	<tr><td colspan="2">

        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">

            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']).' : ':''?>Invoice  <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></th></tr>

            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?><?=($big_total_flatrate_duration?' <span style="color:#C00; font-weight:100;"> including '.$big_total_flatrate_duration.' Flat Rate</span>':'')?></strong></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div><nobr>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;<strong>&nbsp;&nbsp;&nbsp;'.$flatrates_price[$c].'&nbsp;$</strong></nobr></div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>

            </table>

        <? 

		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';

		 $j = 0;

		 foreach($reason as $c1=>$v1){

			 echo '<tr>';

			 $i = 0;

			 foreach($assistance as $c2=>$v2){

				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';

				 $i++;

				 $j++;

			 }

			 $k++;

			 echo '<tr>';

		 }

		 echo '</table>';

		?>

        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>

        </td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

        <tr><td colspan="2" align="right"><strong>Invoice Number</strong>:&nbsp;&nbsp;&nbsp;&nbsp;

        <?php $temp = explode('/', $_REQUEST['from']);?>

			

        <select name="invoice_year"><?php for( $i = 0; $i <= 10; $i++ ) echo '<option value="' . date("Y", strtotime("-".$i." year")) . '" '.($temp[2]==date("Y", strtotime("-".$i." year"))?'selected="selected"':'').'>' .date("Y", strtotime("-".$i." year")) . '</option>'; ?></select>

			

        <select name="invoice_month"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.(str_pad($temp[0], 2, 0, STR_PAD_LEFT )==str_pad( $i, 2, 0, STR_PAD_LEFT )?'selected="selected"':'').'>' . date('F', mktime( 0, 0, 0, $i + 1, 0, 0)) . '</option>'; ?></select>

			

        -<?=$_REQUEST['client_id']>0?$_REQUEST['client_id']:'[AccountID]'?>

        </td></tr>

        <tr><td colspan="2" align="right"><input name="do" type="hidden" value="bill" /><input name="client_id" type="hidden" value="<?=$_REQUEST['client_id']?>" /><input type="submit" name="submit" value="Invoice <?=$_REQUEST['client_id']>0?getAccountName($_REQUEST['client_id']):'all selected'?>" style="background:#CCC;" /></td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

    </table>

    </td></tr></table>

    

    </td></tr></table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table></form>



	<?php 

		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';

	?> 

    

<?php 



}

elseif($_REQUEST['a']=='browse' && $_REQUEST['client_id']){  



		$from = $to = $old_ticket_id = $big_total_duration = $big_billable_duration = "";

		$big_total_trip = 0;

		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_subject = $flatrates_comment = $flatrates_status = $parts = $part_ticket = $big_total_tickets = array();

		$reason[0] = $assistance[0] = 'ok';

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

		$display = '';

		while($ligne = mysqli_fetch_array($query)){

			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];

			$reason[$ligne['reason_id']] = $ligne['reason_name'];

		}

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];

			$assistance[$ligne['reason_id']] = $ligne['reason_name'];

		}

		

		if($_REQUEST['from'] && $_REQUEST['to']){

			//$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";

			//$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";

		}

		if($_REQUEST['invoice']) $invoice = " AND (

		timelog.invoice_number_log = '".$_REQUEST['invoice']."' 

		OR (timelog.invoice_number_part1 = '".$_REQUEST['invoice']."' AND timelog.part1_name <> '')

		OR (timelog.invoice_number_part2 = '".$_REQUEST['invoice']."' AND timelog.part2_name <> '')

		OR (timelog.invoice_number_part3 = '".$_REQUEST['invoice']."' AND timelog.part3_name <> '')

		OR (timelog.invoice_number_part4 = '".$_REQUEST['invoice']."' AND timelog.part4_name <> '')

		OR (timelog.invoice_number_part5 = '".$_REQUEST['invoice']."' AND timelog.part5_name <> '')

		OR (timelog.invoice_number_part6 = '".$_REQUEST['invoice']."' AND timelog.part6_name <> '')

		OR (timelog.invoice_number_trip = '".$_REQUEST['invoice']."' AND timelog.trip<>'0') 

		)";

		else $invoice = " AND (

		timelog.invoice_number_log <> '' 

		OR (timelog.invoice_number_part1 <> '' AND timelog.part1_name <> '')

		OR (timelog.invoice_number_part2 <> '' AND timelog.part2_name <> '')

		OR (timelog.invoice_number_part3 <> '' AND timelog.part3_name <> '')

		OR (timelog.invoice_number_part4 <> '' AND timelog.part4_name <> '')

		OR (timelog.invoice_number_part5 <> '' AND timelog.part5_name <> '')

		OR (timelog.invoice_number_part6 <> '' AND timelog.part6_name <> '')

		OR (timelog.invoice_number_trip <> '' AND timelog.trip<>'0') 

		)";

		$inv = $_REQUEST['to'].$_REQUEST['from'].'-'.$_REQUEST['client_id'];

		$invoice = " AND (

		timelog.invoice_number_log = '".$inv."' 

		OR (timelog.invoice_number_part1 = '".$inv."')

		OR (timelog.invoice_number_part2 = '".$inv."')

		OR (timelog.invoice_number_part3 = '".$inv."')

		OR (timelog.invoice_number_part4 = '".$inv."')

		OR (timelog.invoice_number_part5 = '".$inv."')

		OR (timelog.invoice_number_part6 = '".$inv."')

		)";

		$res = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.flatcomment, ticket.subject, ticket.created, ticket.client_id, 

		timelog.id, timelog.reason, timelog.assistance, 

		timelog.invoice_number_log, GROUP_CONCAT(timelog.timein SEPARATOR ',') AS timeins, GROUP_CONCAT(timelog.timeout SEPARATOR ',') AS timeouts, 

		

		GROUP_CONCAT(timelog.invoice_number_part1 SEPARATOR ',') AS invoice_number_part1s, 

		GROUP_CONCAT(CONCAT(timelog.part1_name,' - ',timelog.part1_description) SEPARATOR ',') AS part1_names, 

		GROUP_CONCAT(timelog.part1_price SEPARATOR ',') AS part1_prices,  

		GROUP_CONCAT(timelog.part1_qty SEPARATOR ',') AS part1_qtys,  

		GROUP_CONCAT(timelog.part1_unitprice SEPARATOR ',') AS part1_unitprices,  

		timelog.part1_qty, timelog.part1_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_part2 SEPARATOR ',') AS invoice_number_part2s, 

		GROUP_CONCAT(CONCAT(timelog.part2_name,' - ',timelog.part2_description) SEPARATOR ',') AS part2_names, 

		GROUP_CONCAT(timelog.part2_price SEPARATOR ',') AS part2_prices,  

		GROUP_CONCAT(timelog.part2_qty SEPARATOR ',') AS part2_qtys,  

		GROUP_CONCAT(timelog.part2_unitprice SEPARATOR ',') AS part2_unitprices,  

		timelog.part2_qty, timelog.part2_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_part3 SEPARATOR ',') AS invoice_number_part3s, 

		GROUP_CONCAT(CONCAT(timelog.part3_name,' - ',timelog.part3_description) SEPARATOR ',') AS part3_names, 

		GROUP_CONCAT(timelog.part3_price SEPARATOR ',') AS part3_prices, 

		GROUP_CONCAT(timelog.part3_qty SEPARATOR ',') AS part3_qtys,  

		GROUP_CONCAT(timelog.part3_unitprice SEPARATOR ',') AS part3_unitprices,  

		timelog.part3_qty, timelog.part3_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_part4 SEPARATOR ',') AS invoice_number_part4s, 

		GROUP_CONCAT(CONCAT(timelog.part4_name,' - ',timelog.part4_description) SEPARATOR ',') AS part4_names, 

		GROUP_CONCAT(timelog.part4_price SEPARATOR ',') AS part4_prices, 

		GROUP_CONCAT(timelog.part4_qty SEPARATOR ',') AS part4_qtys,  

		GROUP_CONCAT(timelog.part4_unitprice SEPARATOR ',') AS part4_unitprices,  

		timelog.part4_qty, timelog.part4_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_part5 SEPARATOR ',') AS invoice_number_part5s, 

		GROUP_CONCAT(CONCAT(timelog.part5_name,' - ',timelog.part5_description) SEPARATOR ',') AS part5_names, 

		GROUP_CONCAT(timelog.part5_price SEPARATOR ',') AS part5_prices, 

		GROUP_CONCAT(timelog.part5_qty SEPARATOR ',') AS part5_qtys,  

		GROUP_CONCAT(timelog.part5_unitprice SEPARATOR ',') AS part5_unitprices,  

		timelog.part5_qty, timelog.part5_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_part6 SEPARATOR ',') AS invoice_number_part6s, 

		GROUP_CONCAT(CONCAT(timelog.part6_name,' - ',timelog.part6_description) SEPARATOR ',') AS part6_names, 

		GROUP_CONCAT(timelog.part6_price SEPARATOR ',') AS part6_prices, 

		GROUP_CONCAT(timelog.part6_qty SEPARATOR ',') AS part6_qtys,  

		GROUP_CONCAT(timelog.part6_unitprice SEPARATOR ',') AS part6_unitprices,  

		timelog.part6_qty, timelog.part6_unitprice, 

		

		GROUP_CONCAT(timelog.invoice_number_trip SEPARATOR ',') AS invoice_number_trips, GROUP_CONCAT(timelog.trip SEPARATOR ',') AS trips,

		timelog.creation, timelog.staff_id, timelog.description 

		FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id AND ticket.client_id='".$_REQUEST['client_id']."' ".$from.$to.$invoice." 

		GROUP BY ticket.ticket_id, timelog.reason, timelog.assistance 

		ORDER BY ticket.ticket_id ASC, timelog.reason ASC, timelog.assistance ASC");

		$rows = mysqli_num_rows($res);

		if($rows){

	?> 

    

    <?php echo '<table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td align="right" colspan="2">&nbsp;'.($_REQUEST['client_id']?'<a href="#"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');"  onClick="SmartPrint(\'print\')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');" onClick="SmartPrint(\'print\')" />':'').'</td></tr></table>

    

    <table id="print" width="100%" cellpadding="2" cellspacing="0" border="0" style="">

		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>'; 

	?> 

    

    <?php $display .= '<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;">'.getAccountName($_REQUEST['client_id']).': Invoice Report '.($_REQUEST['from'] ? date( 'F', mktime( 0, 0, 0, $_REQUEST['from'] + 1, 0, 0) ) : '').($_REQUEST['to'] ? ' '.$_REQUEST['to'] : '').'</td></tr>     

         <tr><td colspan=2 class="msg">

         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">

            	<tr>

                	<th width="80px" style="text-align:left; display:none;">Invoice #</th>

                    <th width="80px">Ticket</th>

                    <th width="80px" style="text-align:center;">Date</th>

                    <th>Subject</th>

                    <th width="80px">Log Reason</th>

                    <th width="80px">Assistance Type</th>

                    <th width="60px" style="text-align:right;">Sub-total</th></tr>'; 

					

		while($ligne = mysqli_fetch_array($res)){

			

			$i++;

			$ticket = new Ticket($ligne["ticket_id"]); 

			$big_total_tickets[$ligne["ticket_id"]] = $ligne["ticket_id"];

			$flatrates_subject[$ligne["ticketID"]] = $ligne['subject'];

			

			if($ligne['invoice_number_log'] && $ligne['invoice_number_log']==$inv){

				$in = explode(',', $ligne['timeins']);

				$out = explode(',', $ligne['timeouts']);

				$duration = "";

				$duration_start = "";

				for($io = 0; $io < count($in); $io++){

					$big_total_duration = duration($in[$io], $out[$io], $big_total_duration);

					if($ligne['flatrate']){

						$flatrates[$ligne["ticketID"]] = duration($in[$io], $out[$io], $flatrates[$ligne["ticketID"]]);

						$big_total_flatrate_duration = duration($in[$io], $out[$io], $big_total_flatrate_duration);

						$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];

						$flatrates_comment[$ligne["ticketID"]] = $ligne['flatcomment'];

						$flatrates_subject[$ligne["ticketID"]] = $ligne['subject'];

						$flatrates_status[$ligne["ticketID"]] = $ticket->getStatus()=='open'?'O':'C';

					}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($in[$io], $out[$io], $matrix[$ligne['reason']][$ligne['assistance']]);

					else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";

					$duration = duration($in[$io], $out[$io], $duration);

					if(!$duration_start && $in[$io]) $duration_start = $in[$io];

					if(!$ligne['flatrate'] && !isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])) $big_billable_duration = duration($in[$io], $out[$io], $big_billable_duration);

				}

				

			    $display .= '<tr '.(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])&&!$ligne['flatrate']?' bgcolor="#dbfb81"':'bgcolor=""').'>

            		<td style="text-align:left; display:none;"><nobr><strong>'.strtoupper($ligne['invoice_number_log']).'</strong></nobr></td>

            		<td valign="top"><nobr><strong><a href="http://os.compumatik.com/view.php?id='.$ticket->getExtId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>

            		<td style="text-align:center;">'.substr($duration_start?$duration_start:$ligne['created'], 0, 10).'</td>

            		<td style="text-align:left;">'.strtoupper($ligne['subject']).'</td>

            		<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>

            		<td style="text-align:left;">'.getReasonName($ligne['assistance']).'</td>

            		<td style="text-align:right;"><nobr>'.($ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span> 00h 00m':$duration).'</nobr></nobr></td>

        		</tr>';

			}

			

			

			$trips_array = explode(',', $ligne['trips']);

			$invoice_number_trip_array = explode(',', $ligne['invoice_number_trips']);

			for($io = 0; $io < count($trips_array); $io++){

				//if(($ligne['assistance']==12 || $ligne['assistance']==16) && $trips_array[$io] && $invoice_number_trip_array[$io] && $trips_array[$io]!=15){

				if(($ligne['assistance']==12 || $ligne['assistance']==16) && $trips_array[$io]){

					$big_total_trip++;

					$trips[$trips_array[$io]]++;

				}

			}

			

			for($l=1; $l<=6; $l++){

				//if($ligne['invoice_number_part'.$l] != $inv) continue;

				$part_prices_array = explode(',', $ligne['part'.$l.'_prices']);

				$part_names_array = explode(',', $ligne['part'.$l.'_names']);

				$invoice_number_part_array = explode(',', $ligne['invoice_number_part'.$l.'s']);

				$part_qtys_array = explode(',', $ligne['part'.$l.'_qtys']);

				$part_unitprices_array = explode(',', $ligne['part'.$l.'_unitprices']);

				//echo $ligne['part'.$l.'_prices'].'<br />'.$ligne['part'.$l.'_names'].'<br />'.$ligne['invoice_number_part'.$l.'s'].'<br />'.$ligne['part'.$l.'_qtys'].'<br />'.$ligne['part'.$l.'_unitprices'].'<br /><br />';

				for($io = 0; $io < count($part_names_array); $io++){

					if(strlen($part_names_array[$io])>1 && $invoice_number_part_array[$io]){

						//$part_qty = $ligne['part'.$l.'_qty']>0?$ligne['part'.$l.'_qty']:1;

						//$part_unitprice = round($ligne['part'.$l.'_unitprice']>0?$ligne['part'.$l.'_unitprice']:$part_prices_array[$io]/$part_qty, 2);

						$part_qty = $part_qtys_array[$io]>0?$part_qtys_array[$io]:1;

						$part_unitprice = round($part_unitprices_array[$io]>0?$part_unitprices_array[$io]:$part_prices_array[$io]/$part_qty, 2);

						

						$temp = $part_names_array[$io].($part_prices_array[$io]&&$part_prices_array[$io]!='0.00'?' (<strong>'.$part_qty.' x '.$part_unitprice.' $ = '.$part_prices_array[$io].' $</strong>) ':'');

						array_push($parts, $temp.'||'.$ticket->getExtId());

						//array_push($parts, $temp.'||'.$ticket->getExtId().'||'.$part_qty.'||'.$part_unitprice.'||'.$part_prices_array[$io]);

						//array_push($parts, $temp);

						//echo $temp.'<br />';

						

						$part_ticket[$ticket->getExtId()] = array_merge(array($temp), $part_ticket[$ticket->getExtId()]?$part_ticket[$ticket->getExtId()]:array());

						

						$part_total = $part_prices_array[$io] . ' $';

						if(trim($part_names_array[$io])!='-') $display .= '<tr>

            				<td style="text-align:left; display:none;"><nobr><strong>'.strtoupper($invoice_number_part_array[$io]).'</strong></nobr></td>

            				<td valign="top"><nobr><strong><a href="http://os.compumatik.com/view.php?id='.$ticket->getExtId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>

            				<td style="text-align:center;">'.substr($ligne['created'], 0, 10).'</td>

            				<td style="text-align:left;"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong>: '.$temp.'</div></td>

            				<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>

            				<td style="text-align:left;">'.getReasonName($ligne['assistance']).'</td>

            				<td style="text-align:right;"><nobr>-</nobr></td>

        				</tr>';

					}

				}

			}

    	}

		$display .= '</table></td></tr>';

		?>

        

    	<tr><td colspan="2">

        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">

            	<tr><th colspan="6" style="border:1px solid #CCC; font-weight:bold;"><?=getAccountName($_REQUEST['client_id'])?> - Invoice Report  <?=($_REQUEST['from'] ? date( 'F', mktime( 0, 0, 0, $_REQUEST['from'] + 1, 0, 0) ) : '').($_REQUEST['to'] ? ' '.$_REQUEST['to'] : '')?></th></tr>

                <? $gfi_id = getGfiId($_REQUEST['client_id']); $atera_id = getAteraId($_REQUEST['client_id']);

				/*if($gfi_id){ $summary = getGfiCounts($gfi_id); ?>

                <tr>

                	<th colspan="2" valign="top" style="border:1px solid #CCC;">G</th>

                	<th colspan="2" valign="top" style="border:1px solid #CCC;">Server(s): <strong><?=$summary['server']?$summary['server']:0?></strong></th>

                    <th colspan="2" style="border:1px solid #CCC;">Workstation(s): <strong><?=$summary['workstation']?$summary['workstation']:0?></strong></th>

                </tr>

                <? }*/

				if($atera_id){ 

					//$summary2 = getAteraAgents($atera_id); 

					//echo '<pre>'; echo print_r($summary2); echo '</pre>';  

					$summary3 = getAteraAgentsFull($atera_id);

					//echo '<pre>'; echo print_r($summary3); echo '</pre>'; 

					//echo '<pre>'; echo print_r(getAteraDevices($client_id)); echo '</pre>'; 

					$devices = getAteraDevices($atera_id); 

					//echo $atera_id;

					//print_r($devices);

				?>

                <!-- Headers row -->

                <tr>

                	<th style="border:1px solid #CCC; width:18%;">Server(s)</th>

                    <th style="border:1px solid #CCC; width:18%;">Workstation(s)</th>

                	<th style="border:1px solid #CCC; width:16%;">No Name(s)</th>

                    <th style="border:1px solid #CCC; width:16%;">VoIP(s)</th>

                    <th style="border:1px solid #CCC; width:16%;">Guardz(s)</th>

                    <th style="border:1px solid #CCC; width:16%;">Storage</th>

                </tr>

                <!-- Values row -->

                <tr>

                	<td style="border:1px solid #CCC;"><strong><?=$summary3['OSType']['Server']||$summary3['OSType']['Domain Controller']?$summary3['OSType']['Server']+$summary3['OSType']['Domain Controller']:0?></strong></td>

                    <td style="border:1px solid #CCC;"><strong><?=$summary3['OSType']['Work Station']?$summary3['OSType']['Work Station']:0?></strong></td>

                	<td style="border:1px solid #CCC;"><strong><?=$summary3['OSType']['No Name(s)']?$summary3['OSType']['No Name(s)'].' ('.$summary3['AgentName']['No Name(s)'].')':0?></strong></td>

                    <td style="border:1px solid #CCC;">

                    	<span id="voip-display"><strong><?=getClientVoIP($_REQUEST['client_id'])?></strong></span>

                    	<input type="text" id="voip-input" value="<?=getClientVoIP($_REQUEST['client_id'])?>" style="display:none; width:80%;" />

                    	<button type="button" id="voip-edit" class="edit-button" onclick="toggleEdit('voip', <?=$_REQUEST['client_id']?>)" style="margin-left:5px; font-size:10px; display:none;">Edit</button>

                    	<button type="button" id="voip-confirm" onclick="saveValue('voip', <?=$_REQUEST['client_id']?>)" style="display:none; margin-left:5px; font-size:10px;">Confirm</button>

                    </td>

                    <td style="border:1px solid #CCC; width:16%;">

                    	<span id="guardz-display"><strong><?=getClientGuardz($_REQUEST['client_id'])?></strong></span>

                    	<input type="text" id="guardz-input" value="<?=getClientGuardz($_REQUEST['client_id'])?>" style="display:none; width:80%;" />

                    	<button type="button" id="guardz-edit" class="edit-button" onclick="toggleEdit('guardz', <?=$_REQUEST['client_id']?>)" style="margin-left:5px; font-size:10px; display:none;">Edit</button>

                    	<button type="button" id="guardz-confirm" onclick="saveValue('guardz', <?=$_REQUEST['client_id']?>)" style="display:none; margin-left:5px; font-size:10px;">Confirm</button>

                    </td>

                    <td style="border:1px solid #CCC; width:16%;">

                    	<span id="storage-display"><strong><?=getClientStorage($_REQUEST['client_id'])?></strong></span>

                    	<input type="text" id="storage-input" value="<?=getClientStorage($_REQUEST['client_id'])?>" style="display:none; width:80%;" />

                    	<button type="button" id="storage-edit" class="edit-button" onclick="toggleEdit('storage', <?=$_REQUEST['client_id']?>)" style="margin-left:5px; font-size:10px; display:none;">Edit</button>

                    	<button type="button" id="storage-confirm" onclick="saveValue('storage', <?=$_REQUEST['client_id']?>)" style="display:none; margin-left:5px; font-size:10px;">Confirm</button>

                    </td>

                </tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Devices</th><th style="border:1px solid #CCC; columns: 3 auto;" colspan="6"><?php foreach($devices as $c=>$v) echo '<div>'.$v.'<!-- ('.$c.')--></div>'; ?></th></tr>

                <?php } ?>

            	<tr><th style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?></strong></th>
                	<th style="border:1px solid #CCC; color:#C00;">Billable Hours: <strong style=" color:#C00;"><?=$big_billable_duration?></strong></th>
                	<th style="border:1px solid #CCC;">Total Closed Tickets: <strong><?=count($big_total_tickets)?></strong></th>
                    <th style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th>
                	<th style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th>
                	<th style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th>
                </tr>

            	<tr style="display:none;"><th colspan="6" style="border:1px solid #CCC; color:#C00;">Billable Hours: <strong style=" color:#C00;"><?=$big_billable_duration?></strong></th></tr>
        		<tr style="display:none;"><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;" colspan="5"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;" colspan="5"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; <strong>Ticket#'.$c.'</strong> <span style="color:#C00;">('.$flatrates_price[$c].'$)</span>: '.$flatrates_subject[$c].' <span style="color:#C00; font-weight:bold;">(Flat rate)</span> ('.$v.')&nbsp; <strong'.(strtolower($flatrates_status[$c])=='c'?' style="color:#C00;"':'').'>['.$flatrates_status[$c].']'.(strtolower($flatrates_status[$c])=='c'?'  - To Invoice':'').'</strong><br/>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<em>Comments: '.$flatrates_comment[$c].'</em></div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC; display:none;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;" colspan="6">

				<? //if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; 

				//print_r($part_ticket);

				//echo '<br /><br />';

				foreach($part_ticket as $c=>$v){

					// Vérifier si c'est un ticket Flat Rate

					$is_flat_rate = isset($flatrates[$c]) ? true : false;

					$flat_rate_text = $is_flat_rate ? ' <span style="color:#C00; font-weight:bold;">(Flat rate)</span>' : '';

					echo '<div>&nbsp;-&nbsp;&nbsp;<strong>Ticket #'.$c.$flat_rate_text.'</strong>:&nbsp;'.$flatrates_subject[$c].'  </div>';

					foreach($v as $temp) if(trim($temp)!='-') { //print_r($temp);

						// Chercher les prix dans le texte (format: (X x Y $ = Z $))

						/*if(preg_match('/\(([^)]+)\)/', $temp, $matches)) {

							$price_info = $matches[1];
							$part_name_without_price = preg_replace('/\s*\([^)]+\)/', '', $temp);
							echo '<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span>&#8226;</span>&nbsp;&nbsp;'.$part_name_without_price.' <strong>('.$price_info.')</strong></div>';

						} else {

							// Séparer le nom de la part et le commentaire (après le tiret)
							$parts_array = explode(' - ', $temp);
							if(count($parts_array) > 1) {
								$part_name = $parts_array[0];
								$part_comment = $parts_array[1];
								echo '<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span>&#8226;</span>&nbsp;&nbsp;'.$part_name.'<br />';
								echo '<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<em>'.$part_comment.'</em></div>';
							} else {
								echo '<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span>&#8226;</span>&nbsp;&nbsp;'.$temp.'</div>';
							}

						}*/

						echo '<div>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<span>&#8226;</span>&nbsp;&nbsp;'.$temp.'</div>';

					}

				echo '<br />';

				}

				?></th></tr>

            </table>

        <?	

		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';

		 $j = 0;

		 foreach($reason as $c1=>$v1){

			 $i = 0;

			 $jump = 0;

			 foreach($assistance as $c2=>$v2){

				 if($c2 && strlen($matrix[$c1][$c2])) $jump++; 

				//echo $c1.$c2.$matrix[$c1][$c2].'/';

			 }

			 //echo $jump.'OK';

			 if(!$jump) continue;

			 echo '<tr>';

			 foreach($assistance as $c2=>$v2){

				 if($_REQUEST['client_id'] && $c1 && $c2) $color = isInContract($_REQUEST['client_id'], $c1, $c2) ? 'background-color:#dbfb81;' : 'background-color:#ff6560;';

				 else $color = '';

				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC; '.$color.'"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';

				 $i++;

				 $j++;

			 }

			 $k++;

			 echo '</tr>';

		 }

		 echo '</table>';

		 

		 $config=Format::htmlchars($cfg->getConfig());

		 echo '<br /><br /><table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; font-weight:bold;"><tr><th style="border:1px solid #CCC; width:19%;" valign="top"><strong>Services Plans</strong></style></th><th colspan="5" style="border:1px solid #CCC;">'.($config['invoice_text']?'<strong>'.$config['invoice_text'].'</strong><br />':'');

		 foreach(getAccountContracts($_REQUEST['client_id']) as $value) echo '&nbsp;<span style="color:green">&#10004;</span>&nbsp;&nbsp;'. $value.'<br />';

		 //echo implode('<br />', getAccountContracts($_REQUEST['client_id']));

		 //print_r(getAccountContracts($_REQUEST['client_id']));

		 

		 echo '</th></tr></table>';

		?>

        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>

        </td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

    	<?=$display?>

    	<tr><td colspan="2">&nbsp;</td></tr>

    	<tr><td colspan="2"> 

        	<table width="80%" cellpadding="2" cellspacing="0" border="0" align="center" style="text-align:center;">

            	<tr><th colspan="4" align="center" style="background: #666; color:#000; border:1px solid #000; border-bottom:0;">LÉGENDE / LEGEND</th></tr>

                <tr><td width="25%" style="background:#dbfb81; border:1px solid #000; border-right:0;">Inclus dans un contrat</td><td width="25%" style="background:#ff6560; border:1px solid #000; border-right:0;">Non inclus dans un contrat</td><td width="25%" style="text-decoration:line-through; border:1px solid #000; border-right:0;">Projet à tarif fixe</td><td width="25%" style=" border:1px solid #000;">Heures facturables</td></tr>

                <tr><td width="25%" style="background:#dbfb81; border:1px solid #000; border-right:0;">Included in service contract</td><td width="25%" style="background:#ff6560; border:1px solid #000; border-right:0;">Not included in service contract</td><td width="25%" style="text-decoration:line-through; border:1px solid #000; border-right:0;">Flat rate project</td><td width="25%" style=" border:1px solid #000;">Billable hours</td></tr>

            </table>

        </td></tr>

    	<tr><td colspan="2">&nbsp;</td></tr>

    	<tr><td colspan="2"> 

        	<table width="80%" cellpadding="2" cellspacing="0" border="0" align="center" style="text-align:center;">

            	<tr><th colspan="4" align="center" style="background: #666; color:#000; border:1px solid #000; border-bottom:0;">COMMENT VÉRIFIER LES BILLETS / HOW TO REVIEW YOUR TICKETS</th></tr>

                <tr><td colspan="4" style=" border:1px solid #000;">Vous pouvez vérifier les billets dans ce rapport. Cliquez sur le numéro du billet, ou visitez <a href="http://os.compumatik.com" target="_blank">http://os.compumatik.com</a>, et entrez le numéro du billet avec une adresse courriel associée au billet (ou votre adresse courriel administrateur).</td></tr>

                <tr><td colspan="4" style=" border:1px solid #000;">You can review any of the tickets in this report. Click on the Ticket # or visit <a href="http://os.compumatik.com" target="_blank">http://os.compumatik.com</a>, and enter the ticket # along with an email address associated with that ticket (or your administrator email address).</td></tr>

            </table>

        </td></tr>

    	<tr><td colspan="2">&nbsp;</td></tr>

    </table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table>



	<?php 

		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';

	?> 

    

<?php 

}

elseif($_REQUEST['a']=='edit' && $_REQUEST['invoice']){  ?>

<script>

function equalizer(path,choice){

	//alert(path+choice);

	if(choice != '1' && document.getElementById(path+'1')) document.getElementById(path+'1').checked = false;

	if(choice != '2' && document.getElementById(path+'2')) document.getElementById(path+'2').checked = false;

	if(choice != '3' && document.getElementById(path+'3')) document.getElementById(path+'3').selectedIndex = 0;

}

</script>

<form id="invoice_form" name="invoice" action="admin.php?t=invoicing&a=edit&invoice=<?=$_REQUEST['invoice']?>&client_id=<?=$_REQUEST['client_id']?>&submit=SHOW" method="post">

     <?php 

		$from = $to = $old_ticket_id = $big_total_duration = "";

		$big_total_trip = 0;

		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_comment = $parts = array();

		$reason[0] = $assistance[0] = 'ok';

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];

			$reason[$ligne['reason_id']] = $ligne['reason_name'];

		}

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];

			$assistance[$ligne['reason_id']] = $ligne['reason_name'];

		}

		

		if($_REQUEST['from']){

			$pieces = explode('/', $_REQUEST['from']);

			$_from = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];

			$from = " AND timelog.timein>='".$_from." 00:00:00'";

		}

		if($_REQUEST['to']){

			$pieces = explode('/', $_REQUEST['to']);

			$_to = $pieces[2].'-'.$pieces[0].'-'.$pieces[1];

			$to = " AND timelog.timein<='".$_to." 23:59:59'";

		}

		if($_REQUEST['invoice']=='noinvoices') $quer = "SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, ticket.subject, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation, invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3, invoice_number_part4, invoice_number_part5, invoice_number_part6 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to." AND (

		timelog.invoice_number_log LIKE 'noinvoice%' 

		OR (timelog.invoice_number_part1 LIKE 'noinvoice%' AND timelog.part1_name <> '')

		OR (timelog.invoice_number_part2 LIKE 'noinvoice%' AND timelog.part2_name <> '')

		OR (timelog.invoice_number_part3 LIKE 'noinvoice%' AND timelog.part3_name <> '')

		OR (timelog.invoice_number_part4 LIKE 'noinvoice%' AND timelog.part4_name <> '')

		OR (timelog.invoice_number_part5 LIKE 'noinvoice%' AND timelog.part5_name <> '')

		OR (timelog.invoice_number_part6 LIKE 'noinvoice%' AND timelog.part6_name <> '')

		OR (timelog.invoice_number_trip LIKE 'noinvoice%' AND timelog.trip<>'0') 

		) ORDER BY ticket.ticket_id ASC, timelog.id ASC";

		else $quer = "SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, ticket.subject, timelog.id, timelog.timein, timelog.timeout, timelog.staff_id, timelog.outsource, timelog.reason, timelog.assistance, timelog.description, timelog.trip, timelog.part1_name, timelog.part1_price, timelog.part1_description, timelog.part2_name, timelog.part2_price, timelog.part2_description, timelog.part3_name, timelog.part3_price, timelog.part3_description, timelog.part4_name, timelog.part4_price, timelog.part4_description, timelog.part5_name, timelog.part5_price, timelog.part5_description, timelog.part6_name, timelog.part6_price, timelog.part6_description, timelog.creation, invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3, invoice_number_part4, invoice_number_part5, invoice_number_part6 FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from.$to." AND (

		timelog.invoice_number_log = '".$_REQUEST['invoice']."' 

		OR (timelog.invoice_number_part1 = '".$_REQUEST['invoice']."' AND timelog.part1_name <> '')

		OR (timelog.invoice_number_part2 = '".$_REQUEST['invoice']."' AND timelog.part2_name <> '')

		OR (timelog.invoice_number_part3 = '".$_REQUEST['invoice']."' AND timelog.part3_name <> '')

		OR (timelog.invoice_number_part4 = '".$_REQUEST['invoice']."' AND timelog.part4_name <> '')

		OR (timelog.invoice_number_part5 = '".$_REQUEST['invoice']."' AND timelog.part5_name <> '')

		OR (timelog.invoice_number_part6 = '".$_REQUEST['invoice']."' AND timelog.part6_name <> '')

		OR (timelog.invoice_number_trip = '".$_REQUEST['invoice']."' AND timelog.trip<>'0') 

		) ORDER BY ticket.ticket_id ASC, timelog.id ASC";

		$res = db_query($quer);

		$rows = mysqli_num_rows($res);

	?> 

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print">

		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>

		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"><?=$_REQUEST['client_id']=='all'?'All Clients':getAccountName($_REQUEST['client_id'])?> : Invoices <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>     

        <tr><td colspan=2 class="msg">

         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2 tform3">

            	<tr><th width="220px">Ticket Summary</th><th colspan="3">Description</th><th width="60px" style="text-align:right;">Total</th>

                <th width="80px" style="text-align:center;">Remove And Never Invoice</th><th width="80px" style="text-align:center;">Remove And Invoice Later</th><th width="80px" style="text-align:center;">Move To Invoice</th></tr>

    	<? 

		$invoices = array();

		while($ligne = mysqli_fetch_array($res)){

			$i++;

			$ticket = new Ticket($ligne["ticket_id"]);

			if(!$invoices[$ligne['client_id']]){

				$query_invoices = db_query('SELECT invoice_number_log, invoice_number_trip, invoice_number_part1, invoice_number_part2, invoice_number_part3, invoice_number_part4, invoice_number_part5, invoice_number_part6 FROM ' . TIME_LOG_TABLE . ' WHERE (invoice_number_log <> "" OR invoice_number_trip <> "" OR invoice_number_part1 <> "" OR invoice_number_part2 <> "" OR invoice_number_part3 <> "" OR invoice_number_part4 <> "" OR invoice_number_part5 <> "" OR invoice_number_part6 <> "")  AND (invoice_number_log LIKE "%-'.$ligne['client_id'].'" OR invoice_number_trip LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part1 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part2 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part3 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part4 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part5 LIKE "%-'.$ligne['client_id'].'" OR invoice_number_part6 LIKE "%-'.$ligne['client_id'].'")');

				$temp_invoices = array();

				while($ligne_invoices = mysqli_fetch_array($query_invoices)) {

					if($ligne_invoices['invoice_number_log']) array_push($temp_invoices, $ligne_invoices['invoice_number_log']);

					elseif($ligne_invoices['invoice_number_trip']) array_push($temp_invoices, $ligne_invoices['invoice_number_trip']);

					elseif($ligne_invoices['invoice_number_part1']) array_push($temp_invoices, $ligne_invoices['invoice_number_part1']);

					elseif($ligne_invoices['invoice_number_part2']) array_push($temp_invoices, $ligne_invoices['invoice_number_part2']);

					elseif($ligne_invoices['invoice_number_part3']) array_push($temp_invoices, $ligne_invoices['invoice_number_part3']);

					elseif($ligne_invoices['invoice_number_part4']) array_push($temp_invoices, $ligne_invoices['invoice_number_part4']);

					elseif($ligne_invoices['invoice_number_part5']) array_push($temp_invoices, $ligne_invoices['invoice_number_part5']);

					elseif($ligne_invoices['invoice_number_part6']) array_push($temp_invoices, $ligne_invoices['invoice_number_part6']);

				}

				$invoices[$ligne['client_id']] = array_unique($temp_invoices);

				sort($invoices[$ligne['client_id']]);

			}

			

			if(($ligne['invoice_number_log']==$_REQUEST['invoice'] || substr($ligne['invoice_number_log'], 0, 9)=="noinvoice") && $ligne['reason'] && $ligne['assistance']){

				$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

				$duration = duration($ligne['timein'], $ligne['timeout']);

				if($ligne['flatrate']){

					$flatrates[$ligne["ticketID"]] = $total_duration;

					$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];

					$flatrates_comment[$ligne["ticketID"]] = $ligne['flatcomment'];

				}else{

					$big_total_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_duration);

					$matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);

				}

			?>

        	<tr id='log<?=$ligne['id']?>' <?=$ligne['id']==$_REQUEST['log'] ? 'bgcolor="#FF9933"' : ''?>>

            	<td valign="top">

                	<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>

                    <?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>

                	<div><nobr><strong><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></strong></nobr></div>

                    <u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />

                    <u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />

                    <u>Log #</u>: <?=$ligne['id']?><br />

                    <u>Date</u>: <?=substr($ligne['timein'], 0, 10)?><br />

                    <u>Subject</u>: <?=$ligne['subject']?><br />

                </td>

            	<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;">

					<?=preg_replace(array('/\./', '/\,/'), array('. ',', '), str_replace("\n", "<br />",$ligne['description']));?>

                </div></td>

                <td style="text-align:center;"><nobr><?=$ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span><br />00h 00m':$duration?></nobr></td>

                <td style="text-align:center;"><input id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_1" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" size="9" style="width:60px; text-align:right;" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" /></td>

                <td style="text-align:center;"><input id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" size="9" style="width:60px; text-align:right;" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" /></td>

            	<td style="text-align:center;"><input name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?=$ligne['invoice_number_log']?>"/>

                <select id="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('log_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_log']?>"><?=strtoupper($ligne['invoice_number_log'])?></option>

                <?php

				$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_log']));

				foreach($temp as $value) echo '<option value='.$value.'>'.strtoupper($value).'</option>';

				?>

                </select></td>

        	</tr>

			<?

			}elseif($ligne['invoice_number_log']==$_REQUEST['invoice'] || substr($ligne['invoice_number_log'], 0, 9)=="noinvoice") $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['invoice_number_log']." - ".$ligne['description']." --> LOG IGNORED --> Incorrect Matrix<br />";

			

			

			for($l=1; $l<=6; $l++){

				if($ligne['part'.$l.'_name'] && ($ligne['invoice_number_part'.$l.'']==$_REQUEST['invoice'] || substr($ligne['invoice_number_part'.$l.''], 0, 9)=="noinvoice")){

					array_push($parts, $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' ('.$ligne['part'.$l.'_price'].' $) ':'').($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:''));

			?>

        		<tr id='part<?=$ligne['id']?>' <?=$ligne['id']==$_REQUEST['part'] ? 'bgcolor="#FF9933"' : ''?>>

            		<td valign="top">

                		<nobr><strong><a href="tickets.php?id=<?=$ticket->getId()?>" target="_blank">Ticket # <?=$ticket->getExtId()?></a></strong></nobr>

                    	<?=$ligne['flatrate']?'<nobr><strong style="color:#C00; font-weight:bold;">Flat Rate</strong></nobr>':''?>

                		<div><nobr><strong><?=display_techs($ligne['staff_id'])?></strong></nobr></div>

                    	<u>Assitance Mode</u>: <?=getReasonName($ligne['assistance'])?><br />

                    	<u>Log Reason</u>: <?=getReasonName($ligne['reason'])?><br />

                    	<u>Log #</u>: <?=$ligne['id']?><br />

                    	<u>Subject</u>: <?=$ligne['subject']?><br />

                	</td>

            		<td colspan="3" valign="top"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong><br />

						<?=$ligne['part'.$l.'_name'].($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:'')?>

                    	<? $part_total = $ligne['part'.$l.'_price'] . ' $'; ?> 

                	</div></td>

            		<td style="text-align:center;">-</td>

                    

                	<td style="text-align:center;"><input id="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_<?=$l?>" name="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="noinvoice" onchange="equalizer('part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '1')" size="9" style="width:60px; text-align:right;" /></td>

                	<td style="text-align:center;"><input id="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_2" name="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>" type="checkbox" value="reset" size="9" onchange="equalizer('part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '2')" style="width:60px; text-align:right;" /></td>

            		<td style="text-align:center;"><input name="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_old" type="hidden" value="<?=$ligne['invoice_number_part'.$l.'']?>" />

                		<select id="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_3" name="part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_new" onchange="equalizer('part<?=$l?>_<?=$ligne['id']?>_<?=$ligne['client_id']?>_', '3')"><option value="<?=$ligne['invoice_number_part'.$l.'']?>"><?=strtoupper($ligne['invoice_number_part'.$l.''])?></option>

                			<?php

							$temp = array_diff($invoices[$ligne['client_id']], array($ligne['invoice_number_part'.$l.'']));

							foreach($temp as $value) echo '<option value='.$value.'>'.strtoupper($value).'</option>';

                            ?>

                		</select>

                    </td>

        		</tr>

            	<?

				}

			} 

			

			if(($ligne['assistance']==12 || $ligne['assistance']==16) && $ligne['trip'] && $ligne['trip']!=15 && ($ligne['invoice_number_trip']==$_REQUEST['invoice'] || substr($ligne['invoice_number_trip'], 0, 9)=="noinvoice")){

				$big_total_trip++;

				$trips[$ligne['trip']]++;

			}

			

			if($i==$rows) echo '</table></td></tr>';   

            ?> 

    <? }

	?>

    <tr><td colspan="6">

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

    	<tr><td colspan="2">&nbsp;</td></tr>

    	<tr><td colspan="2">

        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">

            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=getAccountName($_REQUEST['client_id'])?> : Invoice  <?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></th></tr>

            	<tr><th colspan="2" style="border:1px solid #CCC;">Total Hours: <strong><?=$big_total_duration?></strong></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">On Site Assistance <!--Total Trip(s) -->: <strong><?=$big_total_trip?></strong></th><th style="border:1px solid #CCC;"><? if($big_total_trip) foreach($trips as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp; '.getReasonName($c).' ('.$v.')&nbsp;</div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Flat Rate Ticket(s): <strong><?=count($flatrates)?></strong></th><th style="border:1px solid #CCC;"><? if(count($flatrates)) foreach($flatrates as $c=>$v) echo '<div><nobr>&nbsp;-&nbsp;&nbsp; Ticket#'.$c.' ('.$v.')&nbsp;<strong>&nbsp;&nbsp;&nbsp;'.$flatrates_price[$c].'&nbsp;$</strong></nobr></div>'; ?></th></tr>

        		<tr><th valign="top" style="border:1px solid #CCC;">Part(s): <strong><?=count($parts)?></strong></th><th style="border:1px solid #CCC;"><? if(count($parts)) foreach($parts as $c=>$v) echo '<div>&nbsp;-&nbsp;&nbsp;'.$v.'&nbsp;</div>'; ?></th></tr>

            </table>

        <? 

		 echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';

		 $j = 0;

		 foreach($reason as $c1=>$v1){

			 echo '<tr>';

			 $i = 0;

			 foreach($assistance as $c2=>$v2){

				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';

				 $i++;

				 $j++;

			 }

			 $k++;

			 echo '<tr>';

		 }

		 echo '</table>';

		?>

        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>

        </td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

        <tr><td colspan="2" align="right"><input type="hidden" name="client_id" value="<?=$_REQUEST['client_id']?>" /><input name="do" type="hidden" value="bill_edit" /><input name="invoice" type="hidden" value="<?=$_GET['invoice']?>" /><input type="submit" name="submit" value="UPDATE" style="background:#CCC;" /></td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

    </table>

    </td></tr></table>

    

    </td></tr></table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table></form>  

<?php 



}

elseif($_REQUEST['a']=='to_invoice'){

	if($_REQUEST['from'] && $_REQUEST['to']){

		$from = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00'";

		$to = " AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59'";

	}

	$client = $_REQUEST['client_id'] != "all" ? " AND ticket.client_id='".$_REQUEST['client_id']."'" : "";

	$client2 = $_REQUEST['client_id'] != "all" ? " AND client_id='".$_REQUEST['client_id']."'" : "";

	$query = "SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.gfi_id, client.account_name 

	 FROM ".CLIENT_TABLE." ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id ".$from.$to.$client."

		AND (

			   (timelog.invoice_number_log <> '' AND timelog.timein<>timelog.timeout)

			OR (timelog.invoice_number_part1 <> '' AND timelog.part1_name <> '')

			OR (timelog.invoice_number_part2 <> '' AND timelog.part2_name <> '')

			OR (timelog.invoice_number_part3 <> '' AND timelog.part3_name <> '')

			OR (timelog.invoice_number_part4 <> '' AND timelog.part4_name <> '')

			OR (timelog.invoice_number_part5 <> '' AND timelog.part5_name <> '')

			OR (timelog.invoice_number_part6 <> '' AND timelog.part6_name <> '')

			OR (timelog.invoice_number_log <> '' AND ticket.flatrate <> '')

		) GROUP BY client.client_id ORDER BY client.account_name ASC";

	$query = "SELECT COUNT(timelog.id) AS total, client.client_id, client.account_id, client.gfi_id, client.account_name FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket, ".CLIENT_TABLE." client WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id=client.client_id AND client.gfi_id = '' ".$from.$to.$client."

		AND (

			   (timelog.invoice_number_log <> '' AND timelog.timein<>timelog.timeout)

			OR (timelog.invoice_number_part1 <> '' AND timelog.part1_name <> '')

			OR (timelog.invoice_number_part2 <> '' AND timelog.part2_name <> '')

			OR (timelog.invoice_number_part3 <> '' AND timelog.part3_name <> '')

			OR (timelog.invoice_number_part4 <> '' AND timelog.part4_name <> '')

			OR (timelog.invoice_number_part5 <> '' AND timelog.part5_name <> '')

			OR (timelog.invoice_number_part6 <> '' AND timelog.part6_name <> '')

			OR (timelog.invoice_number_log <> '' AND ticket.flatrate <> '')

		) GROUP BY client.client_id 

		UNION SELECT client_id AS total, client_id, account_id, gfi_id, account_name FROM ".CLIENT_TABLE." WHERE gfi_id <> '' AND status<>'2' AND status<>'3'	 ".$client2." 

		ORDER BY account_name ASC";

	$res = db_query($query);

	if(mysqli_num_rows($res)){

	?>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">

		<tr style="font-weight:bold; background:#ADADAD;"><td colspan="3" style="color:#333; padding:5px 5px;">Active Clients<?=$_REQUEST['from'] ? ' From '.$_from : '' ?><?=$_REQUEST['to'] ? ' To '.$_to : ''?></td></tr>

		<tr><th align="left">Account ID</th><th align="left">Account Name</th><th>Invoice Report</th></tr>

	<?php

		$from = $_REQUEST['to'].'-'.$_REQUEST['from'].'-01';

		$to = $_REQUEST['to'].'-'.$_REQUEST['from'].'-31';

		$from = $_REQUEST['from'].'/01/'.$_REQUEST['to'];

		$to = $_REQUEST['from'].'/31/'.$_REQUEST['to'];

		while($ligne = mysqli_fetch_array($res)){

			echo '<tbody bgcolor="'.($i%2?'#F4FAFF':'').'">

				<tr>

					<td><a href="admin.php?t=clients&a=manager&id='.$ligne["client_id"].'" target="_blank">'.$ligne["account_id"].'</a></td>

					<td><nobr><strong><a href="admin.php?t=invoicing&a=browse&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">'.$ligne["account_name"].' '.($ligne["gfi_id"]?'<span style="font-weight:100;">[GFI #'.$ligne["gfi_id"].']</span>':'').'</a></strong></nobr></td>

					<td align="center"><a href="admin.php?t=invoicing&a=browse&client_id='.$ligne["client_id"].'&from='.$_REQUEST['from'].'&to='.$_REQUEST['to'].'&submit=SHOW" target="_blank">Report</a></td>

				</tr>

			</tbody>';

		}

	?>

    </table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

<?php 

	}

}

elseif($_REQUEST['a']=='gfi'){

	?>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print"><tr><td>

<?php 

	//$gfis = getGfiCountsAll();

	$gfis = getGfiClients(); $gfis = $gfis['result']['items']['client']; $gficlients = array(); foreach($gfis as $cle=>$value) if($value['clientid']) array_push($gficlients, $value['clientid']);

	//echo '<pre>'; print_r($gfis); echo '</pre>'; 

	$query = db_query('SELECT gfi_id, account_name FROM '.CLIENT_TABLE.' WHERE gfi_id <> "" AND status<>"2" AND status<>"3" ORDER BY account_name ASC');

	while($ligne = mysqli_fetch_array($query)){

		if(!$ligne['gfi_id']) continue;

		if(!in_array($ligne['gfi_id'], $gficlients)) continue;

		$gficount = getGfiCounts($ligne['gfi_id']);

	?>

        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">

            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=$ligne['account_name'].$ligne['gfi_id']?></th></tr>

                <tr><th valign="top" style="border:1px solid #CCC;">Server(s): <strong><?=$gficount['server']?></strong></th><th style="border:1px solid #CCC;">Workstation(s): <strong><?=$gficount['workstation']?></strong></th></tr>

            </table><br />

     <?php   

	 } 

	?> 

    </td></tr></table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

<?php  

}

elseif($_REQUEST['a']=='atera'){

	$display = array();

	

	/*$counts = CallAtera('GET', 'https://app.atera.com/api/v3/agents?page=1&itemsInPage=1500');

	$counts = json_decode($counts);

	print_r($counts);

	$totalPages = $counts->totalPages;

	$itemsInPage = $counts->itemsInPage;

	for($i=1; $i<=$totalPages; $i++){  

		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/agents?page='.$i.'&itemsInPage='.$itemsInPage);

		$agents = json_decode($agents);

		foreach($agents->items as $agent) { 

			$display[$agent->CustomerName][$agent->OSType] = ($display[$agent->CustomerName][$agent->OSType]) + 1;

		}

	}*/

	

	$i = 0;

	do { 

		$i++;

		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/agents?page='.$i.'&itemsInPage=50');

		$agents = json_decode($agents);

		//print_r($agents);

		$_SESSION['agents'] = $agents;

		foreach($agents->items as $agent) { 

		    //if(!$agent->OSType) { echo '<pre>'; print_r($agent); echo '</pre>'; }

			//if($agent->CustomerName=='LLG CPA' && $agent->OSType!='Work Station') { echo '<pre>'; print_r($agent); echo '</pre>'; }

			//echo '<pre>'; print_r($agent); echo '</pre>'; 

			//if($agent->CustomerName=='LLG CPA' && $agent->OSType!='Work Station') { echo '<pre>'; print_r($agent); echo '</pre>'; }

			if($agent->OSType) $display[$agent->CustomerName][$agent->OSType] = $display[$agent->CustomerName][$agent->OSType]+1;

			else $display[$agent->CustomerName]['No Name(s)'] .= $agent->AgentName.', ';

		}

		$totalPages = $agents->totalPages;

	} while ($i < $totalPages);

	ksort($display);/**/

	

	/*$i = 0;

	do { 

		$i++;

		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/devices/genericdevices?page='.$i.'&itemsInPage=50');

		$agents = json_decode($agents);

		echo '<pre>'; print_r($agents); echo '</pre>';

		

		$totalPages = $agents->totalPages;

	} while ($i < $totalPages);

	ksort($display);*/

	

	//if($display) { $_SESSION['display'] = $display; $_SESSION['totalPages'] = $totalPages; $_SESSION['agents'] = $agents; }

	//if($_SESSION['display']) { $display = $_SESSION['display']; $totalPages = $_SESSION['totalPages']; $agents = $_SESSION['agents']; }

	?>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0" id="print"><tr><td>

<?php 

	//print_r($display);

	foreach($display as $CustomerName=>$items) {

		$servers = $worksations = $noname = $somme = $i = '';

		//print_r($items);

		foreach($items as $type=>$total) {  

			if($type=='Work Station') $worksations = $total?$total:0;

			elseif($type=='No Name(s)') { 

				$noname = $total; 

				//echo $noname; print_r($items); 

			} else { 

				$somme += $total?$total:0;

				$servers .= '<br/>&nbsp;&nbsp;&nbsp;-&nbsp;'.$type.'(s):'.($total?$total:0);

				if($type!='Server') $i++;

	 		}

	 	}

	?>

        	<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">

            	<tr><th colspan="2" style="border:1px solid #CCC; font-weight:bold;"><?=$CustomerName?></th></tr>

                <tr>

                	<th valign="top" style="border:1px solid #CCC;">Server(s): <strong><?=$somme?$somme:0?></strong><?=$i?$servers:''?></th>

                    <th valign="top" style="border:1px solid #CCC;">Workstation(s): <strong><?=$worksations?$worksations:0?></strong></th>

            	</tr>

				<?php if($noname){ ?> 

                <tr>

                	<th colspan="2" valign="top" style="border:1px solid #CCC;">No Name(s): <strong><?=substr($noname, 0, -2)?></th>

				<?php } ?> 

            </table><br />

     <?php   

	 }

	?> 

    </td></tr></table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

<?php  

}

elseif($_REQUEST['a']=='flaterate_check'){

	?>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

    <br />

    <table width="100%" cellpadding="8" cellspacing="0" border="0" id="print">

    	<tr><th colspan="4" align="left" style="color:#333; padding:5px 5px; font-weight:bold; background:#ADADAD;">List of flat rate tickets without any time entry.</th>

<?php 

		$query = db_query("SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.client_id, ticket.subject, 

		timelog.id, 

		client.account_name

		FROM ".TICKET_TABLE." ticket

		LEFT OUTER JOIN ".TIME_LOG_TABLE." timelog on timelog.ticket_id = ticket.ticket_id

		LEFT OUTER JOIN ".CLIENT_TABLE." client on client.client_id = ticket.client_id

		WHERE ticket.flatrate = '1' AND ticket.flatprice <> ''

		ORDER BY ticket.ticket_id DESC");

	while($ligne = mysqli_fetch_array($query)){

		if($ligne['id']) continue;

	?>

                <tr>

            		<td valign="top"><nobr><strong><a href="tickets.php?id=<?=$ligne['ticket_id']?>" target="_blank">Ticket # <?=$ligne['ticketID']?></a></strong></nobr></td>

            		<td style="text-align:center;"><nobr><strong><?=$ligne['account_name']?></strong></nobr></td>

            		<td style="text-align:left;"><div style="white-space:normal; text-align:justify;"><?=$ligne['subject']?></div></td>

            		<td style="text-align:center;"><nobr><strong><?=$ligne['flatprice']?></strong></nobr></td>

        		</tr>

     <?php   

	 } 

	?> 

    </table>

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp;<a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print the ticket</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /></td></tr>

    </table>

<?php  

}

elseif($_REQUEST['a']=='list'){  



		$from = $to = $old_ticket_id = $big_total_duration = $big_billable_duration = "";

		$big_total_trip = 0;

		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_comment = $parts = array();

		$reason[0] = $assistance[0] = 'ok';

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

		$display = '';

		while($ligne = mysqli_fetch_array($query)){

			$matrix[$ligne['reason_id']][0] = $ligne['reason_name'];

			$reason[$ligne['reason_id']] = $ligne['reason_name'];

		}

		$query = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

		while($ligne = mysqli_fetch_array($query)){

			$matrix[0][$ligne['reason_id']] = $ligne['reason_name'];

			$assistance[$ligne['reason_id']] = $ligne['reason_name'];

		}

		

		if(!$_REQUEST['from']) $_REQUEST['from'] = date("m");

		if(!$_REQUEST['to']) $_REQUEST['to'] = date("Y");

		$inv = $_REQUEST['to'].$_REQUEST['from'];

		$res = db_query("SELECT invoice_number_log, timelog.invoice_number_part1, timelog.invoice_number_part2, timelog.invoice_number_part3, timelog.invoice_number_part4, timelog.invoice_number_part5, timelog.invoice_number_part6, timelog.id, timelog.reason, timelog.assistance, timelog.timein, timelog.timeout, timelog.part1_name, timelog.part2_name, timelog.part3_name, timelog.part4_name, timelog.part5_name, timelog.part6_name, timelog.part1_description, timelog.part2_description, timelog.part3_description, timelog.part4_description, timelog.part5_description, timelog.part6_description, timelog.part1_price, timelog.part2_price, timelog.part3_price, timelog.part4_price, timelog.part5_price, timelog.part6_price, ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.subject, ticket.created, ticket.client_id

		FROM ".TIME_LOG_TABLE." timelog, ".TICKET_TABLE." ticket WHERE timelog.ticket_id = ticket.ticket_id AND (

			    timelog.invoice_number_log   LIKE '".$inv."-%' 

			OR (timelog.invoice_number_part1 LIKE '".$inv."-%' AND timelog.part1_name <> '')

			OR (timelog.invoice_number_part2 LIKE '".$inv."-%' AND timelog.part2_name <> '')

			OR (timelog.invoice_number_part3 LIKE '".$inv."-%' AND timelog.part3_name <> '')

			OR (timelog.invoice_number_part4 LIKE '".$inv."-%' AND timelog.part4_name <> '')

			OR (timelog.invoice_number_part5 LIKE '".$inv."-%' AND timelog.part5_name <> '')

			OR (timelog.invoice_number_part6 LIKE '".$inv."-%' AND timelog.part6_name <> '')

			OR (timelog.invoice_number_trip  LIKE '".$inv."-%' AND timelog.trip<>'0') 

		)

		GROUP BY timelog.id

		ORDER BY timelog.timeout DESC");

		$rows = mysqli_num_rows($res);

		if($rows){

	?> 

    

    <?php echo '<table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td align="right" colspan="2">&nbsp;'.($_REQUEST['client_id']?'<a href="#"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');"  onClick="SmartPrint(\'print\')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');" onClick="SmartPrint(\'print\')" />':'').'</td></tr></table>

    

    <table id="print" width="100%" cellpadding="2" cellspacing="0" border="0" style="">

		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>'; 

	?> 

    

    <?php $display .= '<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;"> Invoices List '.$_REQUEST['to'].'-'.$_REQUEST['from'].'</td></tr>     

         <tr><td colspan=2 class="msg">

         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">

            	<tr>

                	<th width="60px" style="text-align:left;">Invoice #</th>

                    <th width="80px" style="text-align:center;">Ticket</th>

                	<th width="50px" style="text-align:center;">Log #</th>

                    <th width="110px" style="text-align:center;">Time In</th>

                    <th width="50px">Duration</th>

                    <th>Subject</th>

                    <th width="60px" style="text-align:center;">Log Reason</th>

                    <th width="50px" style="text-align:center;">Assistance Type</th>

                </tr>'; 

					

		while($ligne = mysqli_fetch_array($res)){

			

			$i++;

			$ticket = new Ticket($ligne["ticket_id"]);

			

			if(preg_match("/".$inv."/i", $ligne['invoice_number_log'])){

				$duration = "";

				$duration = duration($ligne['timein'], $ligne['timeout'], $duration);

				if(!$ligne['flatrate'] && !isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])) $big_billable_duration = duration($ligne['timein'], $ligne['timeout'], $big_billable_duration);

				elseif($ligne['flatrate']){

					$big_total_flatrate_duration = duration($ligne['timein'], $ligne['timeout'], $big_total_flatrate_duration);

					$flatrates_price[$ligne["ticketID"]] = $ligne['flatprice'];

					$flatrates_comment[$ligne["ticketID"]] = $ligne['flatcomment'];

				}elseif($ligne['reason'] && $ligne['assistance']) $matrix[$ligne['reason']][$ligne['assistance']] = duration($ligne['timein'], $ligne['timeout'], $matrix[$ligne['reason']][$ligne['assistance']]);

				else $alert .= "Error: No Log Reason or Assistance Mode For Log: ".$ligne['description']." --> TICKET IGNORED --> Incorrect Matrix<br />";

				

			    $display .= '<tr '.(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])&&!$ligne['flatrate']?' bgcolor="#dbfb81"':'bgcolor=""').'>

            		<td style="text-align:left;"><nobr><strong><a href="admin.php?t=invoicing&a=edit&invoice='.$ligne['invoice_number_log'].'&client_id='.$ligne['client_id'].'&log='.$ligne['id'].'&submit=SHOW#log'.$ligne['id'].'" target="_blank">'.strtoupper($ligne['invoice_number_log']).'</a></strong></nobr></td>

            		<td valign="top"><nobr><strong><a href="tickets.php?id='.$ticket->getId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>

            		<td style="text-align:center;"><nobr><strong><a href="admin.php?t=dashboard&a=works&id='.$ligne['id'].'" target="_blank">'.$ligne['id'].'</a></strong></nobr></td>

            		<td style="text-align:center;">'.$ligne['timein'].'</td>

            		<td style="text-align:left;;"><nobr>'.($ligne['flatrate']?'<span style="text-decoration:line-through;">'.$duration.'</span> 00h 00m':$duration).'</nobr></td>

            		<td style="text-align:left;">'.strtoupper($ligne['subject']).'</td>

            		<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>

            		<td style="text-align:right">'.getReasonName($ligne['assistance']).'</td>

        		</tr>';

			}

			

			

			for($l=1; $l<=6; $l++){

				if(!preg_match("/".$inv."/i", $ligne['invoice_number_part'.$l])) continue;

				$part_prices_array = explode(',', $ligne['part'.$l.'_price']);

				$part_names_array = explode(',', $ligne['part'.$l.'_name']);

				$invoice_number_part_array = explode(',', $ligne['invoice_number_part'.$l]);

				array_push($parts, $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' ('.$ligne['part'.$l.'_price'].' $) ':'').($ligne['part'.$l.'_description']?': '.$ligne['part'.$l.'_description']:''));

				$display .= '<tr>

            		<td style="text-align:left;"><nobr><strong><a href="admin.php?t=invoicing&a=edit&invoice='.$ligne['invoice_number_part'.$l].'&client_id='.$ligne['client_id'].'&part='.$ligne['id'].'&submit=SHOW#part'.$ligne['id'].'" target="_blank">'.strtoupper($ligne['invoice_number_part'.$l]).'</a></strong></nobr></td>

            		<td valign="top"><nobr><strong><a href="tickets.php?id='.$ticket->getId().'" target="_blank">Ticket # '.$ticket->getExtId().'</a></strong></nobr></td>

            		<td style="text-align:center;"><nobr><strong><a href="admin.php?t=dashboard&a=works&id='.$ligne['id'].'" target="_blank">'.$ligne['id'].'</a></strong></nobr></td>

            		<td style="text-align:center;">'.$ligne['timein'].'</td>

            		<td style="text-align:left;;"><nobr>'.($ligne['flatrate']?'<span style="text-decoration:line-through;">'.$ligne['part'.$l.'_price'].' $</span>':$ligne['part'.$l.'_price'].' $').'</nobr></td>

            		<td style="text-align:left;"><div style="white-space:normal; text-align:justify;"><strong>Part(s)</strong>: '.$ligne['part'.$l.'_name'].'</div></td>

            		<td style="text-align:left;">'.getReasonName($ligne['reason']).'</td>

            		<td style="text-align:right">'.getReasonName($ligne['assistance']).'</td>

        		</tr>';

			}

    	}

		$display .= '</table></td></tr>';

		?>

        

    	<tr><td colspan="2">

        <?	

		 /*echo '<table border="0" class="tform" cellpadding="5" width="100%"  style="border:1px solid #CCC; padding:0; margin:0;">';

		 $j = 0;

		 foreach($reason as $c1=>$v1){

			 echo '<tr>';

			 $i = 0;

			 foreach($assistance as $c2=>$v2){

				 if($_REQUEST['client_id'] && $c1 && $c2) $color = isInContract($_REQUEST['client_id'], $c1, $c2) ? 'background-color:#dbfb81;' : 'background-color:#ff6560;';

				 else $color = '';

				 echo '<t'.((!$i&&$j)||(!$k&&$j)?'h':'d').' width="'.(100/count($assistance)).'%" '.($i?'align="right"':'').' style="font-size:12px; border:'.($j?'1':'0').'px solid #CCC; '.$color.'"><strong>'.$matrix[$c1][$c2].'</strong>&nbsp;</t'.((!$i&&$j)||(!$k&&$j)?'h':'d').'>';

				 $i++;

				 $j++;

			 }

			 $k++;

			 echo '</tr>';

		 }

		 echo '</table>';*/

		?>

        <?=$alert?'<p align="center" id="errormessage" style="text-align:left;">'.$alert.'</p>':''?>

        </td></tr>

        <tr><td colspan="2">&nbsp;</td></tr>

    	<?=$display?>

    	<tr><td colspan="2">&nbsp;</td></tr>

    	<tr><td colspan="2">

        	<table width="80%" cellpadding="2" cellspacing="0" border="0" align="center" style="text-align:center;">

            	<tr><th colspan="4" align="center" style="background: #666; color:#000; border:1px solid #000; border-bottom:0;">LEGEND</th></tr>

                <tr><td width="25%" style="background:#dbfb81; border:1px solid #000; border-right:0;">Included in service contract</td><td width="25%" style="background:#ff6560; border:1px solid #000; border-right:0;">Not included in service contract</td><td width="25%" style="text-decoration:line-through; border:1px solid #000; border-right:0;">Flat rate project</td><td width="25%" style=" border:1px solid #000;">Billable hours</td></tr>

            </table>

        </td></tr>

    	<tr><td colspan="2">&nbsp;</td></tr>

    </table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($_REQUEST['client_id']){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table>



	<?php 

		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';

	?> 

    

<?php 

}

elseif($_REQUEST['a']=='verification'){ 

	?>

    <form name="verification" action="admin.php" method="get"><input type="hidden" name="t" value="invoicing" /><input type="hidden" name="a" value="<?=$_REQUEST['a']?$_REQUEST['a']:'new'?>" /><table width="100%" cellpadding="5" cellspacing="0" border="0">

         <tr><td width="33%">

         	Month <select name="from"><?php for( $i = 1; $i <= 12; $i++ ) echo '<option value="' . str_pad( $i, 2, 0, STR_PAD_LEFT ) . '" '.($_REQUEST['from']==str_pad( $i, 2, 0, STR_PAD_LEFT ) || (!$_REQUEST['from'] && str_pad( ($_REQUEST['a']=='to_invoice'?$i+1:$i), 2, 0, STR_PAD_LEFT )==date('m') ) ?'selected="selected"':'').'>' . date( 'F', mktime( 0, 0, 0, $i + 1, 0, 0) ) . '</option>'; ?></select>

            </td><td width="33%">

         Year  <select name="to"><?php for( $i = 2011; $i <= intval(date('Y')); $i++ ) echo '<option value="' . $i . '" '.($_REQUEST['to']==$i || (!$_REQUEST['to'] && $i==date('Y'))?'selected="selected"':'').'>' . $i . '</option>'; ?></select>

			</td><td align="right">&nbsp; <input type="submit" name="submit" style=" background:none;" value="SHOW" /></td></tr>

    </table></form>

	<?php

	

	if($_REQUEST['from'] && $_REQUEST['to']){

	

		$from = $to = $old_ticket_id = $big_total_duration = $big_billable_duration = "";

		$big_total_trip = 0;

		$matrix = $reason = $assistance = $trips = $flatrates = $flatrates_price = $flatrates_subject = $flatrates_comment = $flatrates_status = $parts = $part_ticket = array();

		$reason[0] = $assistance[0] = 'ok';

		

		$from_to = " AND timelog.timein>='".$_REQUEST['to']."-".$_REQUEST['from']."-01 00:00:00' AND timelog.timein<='".$_REQUEST['to']."-".$_REQUEST['from']."-31 23:59:59' AND timelog.invoice_number_log<>'' AND timelog.invoice_number_log NOT LIKE '".$_REQUEST['to'].$_REQUEST['from']."-%' AND timelog.invoice_number_log NOT LIKE 'noinvoice%'";

		$query = "SELECT ticket.ticket_id, ticket.ticketID, ticket.flatrate, ticket.flatprice, ticket.flatcomment, ticket.subject, ticket.created, ticket.client_id, 

		timelog.id, timelog.reason, timelog.assistance, 

		timelog.invoice_number_log, timelog.timein, timelog.timeout,

		

		timelog.invoice_number_part1, timelog.part1_name, timelog.part1_description, timelog.part1_price, timelog.part1_qty, timelog.part1_unitprice, timelog.part1_qty, timelog.part1_unitprice, 

		

		timelog.invoice_number_part2, timelog.part2_name, timelog.part2_description, timelog.part2_price, timelog.part2_qty, timelog.part2_unitprice, timelog.part2_qty, timelog.part2_unitprice, 

		

		timelog.invoice_number_part3, timelog.part3_name, timelog.part3_description, timelog.part3_price, timelog.part3_qty, timelog.part3_unitprice, timelog.part3_qty, timelog.part3_unitprice, 

		

		timelog.invoice_number_part4, timelog.part4_name, timelog.part4_description, timelog.part4_price, timelog.part4_qty, timelog.part4_unitprice, timelog.part4_qty, timelog.part4_unitprice, 

		

		timelog.invoice_number_part5, timelog.part5_name, timelog.part5_description, timelog.part5_price, timelog.part5_qty, timelog.part5_unitprice, timelog.part5_qty, timelog.part5_unitprice, 

		

		timelog.invoice_number_part6, timelog.part6_name, timelog.part6_description, timelog.part6_price, timelog.part6_qty, timelog.part6_unitprice, timelog.part6_qty, timelog.part6_unitprice, 

		

		timelog.invoice_number_trip, timelog.trip, timelog.creation, timelog.staff_id, timelog.description 

		FROM ".TICKET_TABLE." ticket, ".TIME_LOG_TABLE." timelog WHERE timelog.ticket_id = ticket.ticket_id ".$from_to."

		ORDER BY ticket.ticket_id ASC";

		//echo $query;

		$res = db_query($query);

		$rows = mysqli_num_rows($res);

		if($rows){ 

	?> 

    

    <?php echo '<table width="100%" cellpadding="2" cellspacing="0" border="0"><tr><td align="right" colspan="2">&nbsp;'.($rows?'<a href="#"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');"  onClick="SmartPrint(\'print\')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc(\'print\');" onMouseOver="showDoc(\'print\');" onClick="SmartPrint(\'print\')" />':'').'</td></tr></table>

    

    <table id="print" width="100%" cellpadding="2" cellspacing="0" border="0" style="">

		<tr><td colspan="2" style="text-align:left; font-size:32px; font-weight:bold;" align="left" valign="top"><img src="../images/logo.jpg" alt="Logo" height="45" border="0" style="border:0;" /></td></tr>'; 

	?> 

    

    <?php $display .= '<tr style="font-weight:bold; background:#ADADAD;"><td colspan="2" style="color:#333; padding:5px 5px;">Invoice Verification '.$_REQUEST['from'].' - '.$_REQUEST['to'].'</td></tr>     

         <tr><td colspan=2 class="msg">

         	<table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2">

            	<tr>

                    <th width="80px">Client</th>

                    <th width="40px">Ticket #</th>

                	<th width="40px" style="text-align:left;">Log #</th>

                	<th width="50px" style="text-align:left;">Invoice</th>

                    <th width="100px" style="text-align:center;">Time In</th>

                	<th width="50px" style="text-align:left;">Duration</th>

                    <th>Description</th>

                    <th width="150px">Parts</th>

                    <th width="30px" style="text-align:right;"></th></tr>'; 

		$i=0;			

		while($ligne = mysqli_fetch_array($res)){

			$i++;

			$parts_count = 0;

			$parts = array(); 

			for($k=1; $k<=6; $k++) if($ligne['invoice_number_part'.$k] || $ligne['part'.$k.'_name']){ $parts_count++; array_push($parts, trim($ligne['part'.$k.'_name'])); }

			$display .= '<tr '.(isInContract($ligne['client_id'], $ligne['reason'], $ligne['assistance'])&&!$ligne['flatrate']?' bgcolor="#dbfb81"':'bgcolor=""').'>

            		<td style="text-align:left;">'.getAccountName($ligne['client_id']).'</td>

            		<td><nobr>'.$ligne['ticketID'].'</nobr></td>

            		<td><nobr>'.$ligne['id'].'</nobr></td>

            		<td style="text-align:left; color:#C00; font-weight:bold;"><nobr>'.strtoupper(substr($ligne['invoice_number_log'], 0, 4).'-'.substr($ligne['invoice_number_log'], 4, 2)).'</nobr></td>

            		<td style="text-align:center; color:#C00; font-weight:bold;"><nobr>'.$ligne['timein'].'</nobr></td>

            		<td><nobr>'.duration($ligne['timein'], $ligne['timeout']).'</nobr></td>

            		<td style="text-align:left;">'.$ligne['description'].'</td>

            		<td style="text-align:left;">'.$parts_count.($parts_count?' ('.implode(';', $parts).')':'').'</td>

            		<td style="text-align:center;"><nobr><strong><a href="https://os.compumatik.com/scp/admin.php?t=invoicing&a=edit&invoice='.$ligne['invoice_number_log'].'&client_id='.$ligne['client_id'].'&submit=SHOW" target="_blank">Edit '.$ligne['invoice_number_log'].'</a></strong></nobr></td>

        		</tr>';

			

			}

		$display .= '</table></td></tr>';

		?>

        <tr><td colspan="2">&nbsp;</td></tr>

    	<?=$display?>

    	<tr><td colspan="2">&nbsp;</td></tr>

    </table>

    

    <table width="100%" cellpadding="2" cellspacing="0" border="0">

		<tr><td align="right" colspan="2">&nbsp; <?php  if($rows){ ?><a href="#"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');"  onClick="SmartPrint('print')" style="color:#FFF;">Print</a><img src="../images/imprimante.png" alt="Print" width="32" height="32" border="0"  onMouseOut="hideDoc('print');" onMouseOver="showDoc('print');" onClick="SmartPrint('print')" /><?php } ?></td></tr>

    </table>



	<?php 

		} else echo '<div style="font-size:14px; font-weight:bold; color:#C00; text-align:center; padding:50px 0;">No records</div>';

    }

	?> 

    

<?php 

}

?>



