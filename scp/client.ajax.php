<?php 
#olfak
require('staff.inc.php');
if($_POST['root']=='client_staff' && strlen($_POST['search'])>1){
	
	
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" AND (account_id LIKE "%'.db_real_escape(trim($_POST['search'])).'%" OR account_name LIKE "%'.db_real_escape(trim($_POST['search'])).'%") ORDER BY account_name ASC');
	while($ligne = mysqli_fetch_array($clients)){
		 echo '<div style="border-bottom:0px solid #CCC; padding:2px 5px;"><a href="tickets.php?a=clients&client_id='.$ligne["client_id"].'" style="font-weight:100; text-decoration:'.($ligne['status']=="0"?'line-through':'none').';">'.$ligne["account_name"].' ['.$ligne["account_id"].']</a><br /></div>';
    }
	
	
}elseif($_POST['root']=='client_admin' && strlen($_POST['search'])>1){
	
	
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" AND (account_id LIKE "%'.db_real_escape(trim($_POST['search'])).'%" OR account_name LIKE "%'.db_real_escape(trim($_POST['search'])).'%") ORDER BY account_name ASC');
	while($ligne = mysqli_fetch_array($clients)){
		 echo '<div style="border-bottom:0px solid #CCC; padding:2px 5px;"><a href="admin.php?t=clients&a=manager&id='.$ligne["client_id"].'" style="font-weight:100; text-decoration:'.($ligne['status']=="0"?'line-through':'none').';">'.$ligne["account_name"].' ['.$ligne["account_id"].']</a><br /></div>';
    }
	
	
}elseif(($_POST['root']=='external' || $_POST['root']=='internal' ) && strlen($_POST['search'])>1){
	
	$clients=db_query('SELECT ticket_id, ticketID, email FROM '.TICKET_TABLE.' WHERE ticketID LIKE "%'.db_real_escape(trim($_POST['search'])).'%" OR email LIKE "%'.db_real_escape(trim($_POST['search'])).'%" ORDER BY ticketID ASC ');
	while($ligne = mysqli_fetch_array($clients)){
		 echo '<div style="border-bottom:0px solid #CCC; padding:2px 5px;"><a href="admin.php?t=reports&a='.$_POST['root'].'&id='.$ligne["ticket_id"].'" style="font-weight:100; text-decoration:'.($ligne['status']=="0"?'line-through':'none').';">'.$ligne['ticketID'].' - '.$ligne['email'].'</a><br /></div>';
    }
	
	
}elseif($_POST['root']=='new_ticket' && strlen($_POST['search'])>1){
	
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" AND (account_id LIKE "%'.db_real_escape(trim($_POST['search'])).'%" OR account_name LIKE "%'.db_real_escape(trim($_POST['search'])).'%") ORDER BY account_name ASC');
	while($ligne = mysqli_fetch_array($clients)){
		 echo '<div style="border-bottom:0px solid #CCC; padding:2px 5px;"><a href="tickets.php?a=open&client='.$ligne["client_id"].'" style="font-weight:100; text-decoration:'.($ligne['status']=="0"?'line-through':'none').';">'.$ligne["account_name"].' ['.$ligne["account_id"].']</a><br /></div>';
    }
	
	
}elseif($_POST['root']=='quick_ticket' && strlen($_POST['search'])>1){
	
	$clients=db_query('SELECT * FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" AND (account_id LIKE "%'.db_real_escape(trim($_POST['search'])).'%" OR account_name LIKE "%'.db_real_escape(trim($_POST['search'])).'%") ORDER BY account_name ASC');
	while($ligne = mysqli_fetch_array($clients)){
		 echo '<div style="border-bottom:0px solid #CCC; padding:2px 5px;"><a href="tickets.php?a=quick&client='.$ligne["client_id"].'" style="font-weight:100; text-decoration:'.($ligne['status']=="0"?'line-through':'none').';">'.$ligne["account_name"].' ['.$ligne["account_id"].']</a><br /></div>';
    }
	
	
}else{
	
	
	echo '';
	
	
}				
?>