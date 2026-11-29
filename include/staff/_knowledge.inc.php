<?php

//if(!defined('OSTSCPINC') or !is_object($thisuser) or !$thisuser->canManageKb()) die('Access Denied');



?>

<? $_GET['id'] = intval($_GET['id']);
   if($_REQUEST['a']=='add' || $_GET['id']){  ?>
	<br /><div class="msg"><?=$_REQUEST['a']!='add'?'Edit Note':'New Note'?></div><br />
    <?
	if($_POST && $errors){
    	$info=Format::input($_POST);
		$info=array();
		foreach($_POST as $cle=>$value) $info[$cle] = $value;
		//$info['id'] = $_POST['id'];
		$info['client_id'] = $_POST['client_id'];
		$info['accountlist'] = getAccountList($_POST['client_id']?$_POST['client_id']:NULL);
		$info['title'] = $_POST['title'];
		$info['description'] = $_POST['description'];
		$info['description2'] = $_POST['description2'];
		$info['description3'] = $_POST['description3'];
		$info['description4'] = $_POST['description4'];
		$info['description5'] = $_POST['description5'];
		$info['description6'] = $_POST['description6'];
		$info['description7'] = $_POST['description7'];
		$info['description8'] = $_POST['description8'];
	}elseif($_GET['id']){
		$note=db_query('SELECT * FROM '.NOTE_TABLE.' WHERE client_id='.db_input($_GET['id']));
		$ligne = mysqli_fetch_array($note);
		//$info['id'] = $_GET['id'];
		$info['client_id'] = $ligne['client_id'];
		$info['accountlist'] = getAccountList($_GET['id']?$_GET['id']:NULL);
		$info['title'] = $ligne['title'];
		$info['description'] = $ligne['description'];
		$info['description2'] = $ligne['description2'];
		$info['description3'] = $ligne['description3'];
		$info['description4'] = $ligne['description4'];
		$info['description5'] = $ligne['description5'];
		$info['description6'] = $ligne['description6'];
		$info['description7'] = $ligne['description7'];
		$info['description8'] = $ligne['description8'];
	}else $info['accountlist'] = getAccountList();
	$msg = $_GET['msg'] ? $_GET['msg'] : $msg;
	?>
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='knowledge.php?a=<?=$_REQUEST['a']?>&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>

	<div>

    	<?if($errors['err']) {?>

        	<p align="center" id="errormessage"><?=$errors['err']?></p>

    	<?}elseif($msg) {?>

        	<p align="center" id="infomessage"><?=$msg?></p>

    	<?}elseif($warn) {?>

        	<p id="warnmessage"><?=$warn?></p>

    	<?}?>

	</div>

	<form action="knowledge.php?a=<?=$_REQUEST['a']?>&id=<?=$info['client_id']?$info['client_id']:$_GET['id']?>" method="POST" name="knowledge"><input type=hidden name='a' value='add'>
    
    <table width="100%" border="0" cellspacing=1 cellpadding=2>

   		<tr><td>Account</td><td colspan="2"><select name="client_id" id="jumpMenu" onchange='MM_jumpMenu("parent",this,0)'><option>Select an Account</option><?=$info['accountlist']?></select>&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['client_id']?></font></td></tr>

		<? if($_GET['id']){  ?>
   
   		<tr><td width="100">Title</td><td colspan="2"><input type="text" id="title" name="title" size="25" value="<?=$info['title']?>">&nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['title']?></font></td></tr>   
   		<tr><td valign="top">Description</td><td valign="top" class="notetab">
        <style>
		.notetab ul{
			clear:both;
			float:none;
			display:block;
			padding:0;
			margin:0;
			height:25px;
		}	
		.notetab ul li{
			float:left;
			list-style: none;
			padding:0;
			margin:0;
			height:25px;
			overflow:hidden;
		}
		.notetab ul li a{
			display:block;
			padding:0px 15px;
			border-top:1px solid rgb(169, 169, 169);
			border-left:1px solid rgb(169, 169, 169);
			border-bottom:1px solid rgb(169, 169, 169);
			border-bottom:1px solid #FFF;
			height:25px;
			line-height:25px;
		}	
		.notetab ul li a.active{
			background:rgb(169, 169, 169);
			color:#FFF;
		}	
		.notetab ul li:last-child a{
			border-right:1px solid rgb(169, 169, 169);
		}	
		.notetab textarea, .notetab #mceu_18, .notetab #mceu_60, .notetab #mceu_102, .notetab #mceu_144, .notetab #mceu_186, .notetab #mceu_228, .notetab #mceu_270, .notetab #mceu_312{
			margin-top:0px;
			display:none;
		}
		.notetab iframe{
			height:600px;
		}
		</style>
        <script>
		function notetab(id){
			if(document.getElementById("internet")) document.getElementById("internet").className = "";
			if(document.getElementById("office")) document.getElementById("office").className = "";
			if(document.getElementById("contacts")) document.getElementById("contacts").className = "";
			if(document.getElementById("passwords")) document.getElementById("passwords").className = "";
			if(document.getElementById("procedures")) document.getElementById("procedures").className = "";
			if(document.getElementById("temp")) document.getElementById("temp").className = "";
			if(document.getElementById("servers")) document.getElementById("servers").className = "";
			if(document.getElementById("voip")) document.getElementById("voip").className = "";
			if(document.getElementById(id)) document.getElementById(id).className = "active";
			
			
			//if(document.getElementById("_internet")) document.getElementById("_internet").style.display = "none";
			//if(document.getElementById("_office")) document.getElementById("_office").style.display = "none";
			//if(document.getElementById("_contacts")) document.getElementById("_contacts").style.display = "none";
			//if(document.getElementById("_passwords")) document.getElementById("_passwords").style.display = "none";
			//if(document.getElementById("_"+id)) document.getElementById("_"+id).style.display = "block";
			
			if(document.getElementById("_internet")) document.getElementById("mceu_18").style.display = "none";
			if(document.getElementById("_office")) document.getElementById("mceu_60").style.display = "none";
			if(document.getElementById("_contacts")) document.getElementById("mceu_102").style.display = "none";
			if(document.getElementById("_passwords")) document.getElementById("mceu_144").style.display = "none";
			if(document.getElementById("_procedures")) document.getElementById("mceu_186").style.display = "none";
			if(document.getElementById("_temp")) document.getElementById("mceu_228").style.display = "none";
			if(document.getElementById("_servers")) document.getElementById("mceu_270").style.display = "none";
			if(document.getElementById("_voip")) document.getElementById("mceu_312").style.display = "none";
			if(id=="passwords") document.getElementById("mceu_144").style.display = "block";
			else if(id=="contacts") document.getElementById("mceu_102").style.display = "block";
			else if(id=="office") document.getElementById("mceu_60").style.display = "block";
			else if(id=="procedures") document.getElementById("mceu_186").style.display = "block";
			else if(id=="temp") document.getElementById("mceu_228").style.display = "block";
			else if(id=="servers") document.getElementById("mceu_270").style.display = "block";
			else if(id=="voip") document.getElementById("mceu_312").style.display = "block";
			else if(id=="internet") document.getElementById("mceu_18").style.display = "block";
			else document.getElementById("mceu_228").style.display = "block";
		}
		</script>
        <ul>
        	<li><a id="temp" href="javascript:void(0)" onclick="notetab(this.id)" class="active">Temp Notes</a></li>
            <li><a id="office" href="javascript:void(0)" onclick="notetab(this.id)">Network & Peripherals</a></li>
            <li><a id="servers" href="javascript:void(0)" onclick="notetab(this.id)">Servers</a></li>
            <li><a id="internet" href="javascript:void(0)" onclick="notetab(this.id)">Internet</a></li>
            <li><a id="voip" href="javascript:void(0)" onclick="notetab(this.id)">VoIP</a></li>
            <li><a id="contacts" href="javascript:void(0)" onclick="notetab(this.id)">Domains and hosting</a></li>
            <li><a id="passwords" href="javascript:void(0)" onclick="notetab(this.id)">Licenses</a></li>
            <li><a id="procedures" href="javascript:void(0)" onclick="notetab(this.id)">Procedures</a></li>
        </ul>
        <textarea id="_internet" name="description" cols="80" rows="40" wrap="soft"><?=$info['description']?></textarea>
        <textarea id="_office" name="description2" cols="80" rows="40" wrap="soft"><?=$info['description2']?></textarea>
        <textarea id="_contacts" name="description3" cols="80" rows="40" wrap="soft"><?=$info['description3']?></textarea>
        <textarea id="_passwords" name="description4" cols="80" rows="40" wrap="soft"><?=$info['description4']?></textarea>
        <textarea id="_procedures" name="description5" cols="80" rows="40" wrap="soft"><?=$info['description5']?></textarea>
        <textarea id="_temp" name="description6" cols="80" rows="40" wrap="soft" style="display:block;"><?=$info['description6']?></textarea>
        <textarea id="_servers" name="description7" cols="80" rows="40" wrap="soft"><?=$info['description7']?></textarea>
        <textarea id="_voip" name="description8" cols="80" rows="40" wrap="soft"><?=$info['description8']?></textarea>
        
        
        &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['description']?></font>
        
        </td>
        <td valign="top">
        	<input class="button" type="submit" name="submit_s" value="Save">

            <input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="knowledge.php"'>
        </td></tr>

    	<tr><td align="center" colspan="3">

           	<input class="button" type="submit" name="submit_s" value="Save">

            <input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="knowledge.php"'>   

    	</td></tr>
        
        <? }  ?>

   </table>
   </form>

 

<? //}elseif($_REQUEST['id']){  ?>



<? }else{  ?>

	<? //List premade answers. 
	$select='SELECT '.NOTE_TABLE.'.*,  '.CLIENT_TABLE.'.account_name';
	$from='FROM '.NOTE_TABLE.' LEFT JOIN '.CLIENT_TABLE.' on '.NOTE_TABLE.'.client_id = '.CLIENT_TABLE.'.client_id ';
	//$from='FROM '.NOTE_TABLE.', '.CLIENT_TABLE.' WHERE '.NOTE_TABLE.'.client_id = '.CLIENT_TABLE.'.client_id ';
	
	//make sure the search query is 3 chars min...defaults to no query with warning message
	if($_REQUEST['a']=='search') {
    	if(!$_REQUEST['query'] || strlen($_REQUEST['query'])<3) $errors['err']='Search term must be more than 3 chars';
		else{
        	//fulltext search.
        	$search=true;
        	$qstr.='&a='.urlencode($_REQUEST['a']);
        	$qstr.='&query='.urlencode($_REQUEST['query']);
        	//$where=' AND ('.NOTE_TABLE.'.title LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.NOTE_TABLE.'.description LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.CLIENT_TABLE.'.account_name LIKE "%'.db_real_escape($_REQUEST['query']).'%") ';	
			$where=' WHERE ('.NOTE_TABLE.'.title LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.NOTE_TABLE.'.description LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.CLIENT_TABLE.'.account_name LIKE "%'.db_real_escape($_REQUEST['query']).'%") ';	
			if($_REQUEST['client_id']) $where.=' AND '.NOTE_TABLE.'.client_id='.db_input($_REQUEST['client_id']);
    	}
		//if($_REQUEST['client_id']) $where.=' AND '.NOTE_TABLE.'.client_id='.db_input($_REQUEST['client_id']);
	}
	//I admit this crap sucks...but who cares??
	$sortOptions=array('createdate'=>NOTE_TABLE.'.created','updatedate'=>NOTE_TABLE.'.updated', 'account'=>CLIENT_TABLE.'.account_name');
	$orderWays=array('DESC'=>'DESC','ASC'=>'ASC');

	//Sorting options...
	if($_REQUEST['sort']) $order_column =$sortOptions[$_REQUEST['sort']];
	if($_REQUEST['order']) $order=$orderWays[$_REQUEST['order']];
	
	$order_column=$order_column?$order_column:CLIENT_TABLE.'.account_name';
	$order=$order?$order:'ASC';
	
	$order_by=$search?'':" ORDER BY $order_column $order ";

	$total=db_count('SELECT count(*) '.$from.' '.$where);
	$pagelimit=$thisuser->getPageLimit();
	$pagelimit=$pagelimit?$pagelimit:PAGE_LIMIT; //true default...if all fails.
	$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;
	$pageNav=new Pagenate($total,$page,$pagelimit);
	$pageNav->setURL('knowledge.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));

	$query="$select $from $where $order_by LIMIT ".$pageNav->getStart().",".$pageNav->getLimit();
	$replies = db_query($query);
	$showing=db_num_rows($replies)?$pageNav->showing():'';
	$results_type=($search)?'Search Results':'Notes';
	$negorder=$order=='DESC'?'ASC':'DESC'; //Negate the sorting..
	?>

	<div>

    	<?if($errors['err']) {?>

        	<p align="center" id="errormessage"><?=$errors['err']?></p>

    	<?}elseif($msg) {?>

        	<p align="center" id="infomessage"><?=$msg?></p>

    	<?}elseif($warn) {?>

        	<p id="warnmessage"><?=$warn?></p>

    	<?}?>

	</div>
    
	<div align="left">

    	<form action="knowledge.php" method="GET" ><input type='hidden' name='a' value='search'>
    		Search for:&nbsp;<input type="text" name="query" value="<?=Format::htmlchars($_REQUEST['query'])?>">
    		Account
    		<select name="client_id"><option value=0>All Accounts</option> <?=getAccountList();?></select>
    		&nbsp;<input type="submit" name="search" class="button" value="GO">
    	</form>

	</div>

	<div class="msg"><?=$result_type?>&nbsp;<?=$showing?></div>

	<table width="100%" border="0" cellspacing=1 cellpadding=2><tr><td>

     <table border="0" cellspacing=0 cellpadding=2 class="dtable" align="center" width="100%">
        <tr>
	        <th width="35%"><a href="knowledge.php?sort=account&order=<?=$negorder?><?=$qstr?>" title="Sort By Account Name <?=$negorder?>">Client Name</a></th>
	        <th><!--<a href="kb.php?sort=title&order=<?=$negorder?><?=$qstr?>" title="Sort By Title <?=$negorder?>"> -->Note Title<!--</a> --></th>
	        <th width="15%" nowrap><a href="knowledge.php?sort=updatedate&order=<?=$negorder?><?=$qstr?>" title="Sort By Update Date <?=$negorder?>">Last Updated</a></th>
        </tr>
        <?
        $class = 'row1';
        $total=0;
        $grps=($errors && is_array($_POST['grps']))?$_POST['grps']:null;
        if($replies && db_num_rows($replies)):
            while ($row = db_fetch_array($replies)) {
                $sel=false;
                if($canned && in_array($row['premade_id'],$canned)){
                    $class="$class highlight";
                    $sel=true;
                }elseif($replyID && $replyID==$row['premade_id']) {
                    $class="$class highlight";
                }
                ?>

            <tr class="<?=$class?>" id="<?=$row['id']?>">
                <td><?=Format::htmlchars($row['account_name'])?></td>
                <td><a href="knowledge.php?id=<?=$row['client_id']?>"><?=Format::htmlchars(Format::truncate($row['title'],60))?></a></td>
                <td><?=Format::db_datetime($row['updated'])?></td>
            </tr>

            <?
            $class = ($class =='row2') ?'row1':'row2';
            } //end of while.

        else: //nothin' found!! ?> 

            <tr class="<?=$class?>"><td colspan=6 align="center"><b>Query returned 0 results</b></td></tr>

        <?

        endif; ?>

    </table>

   </td></tr>

        <tr><td style="padding-left:20px">

            Page:<?=$pageNav->getPageLinks()?>

        </td></tr>

   </form>

 </table>


<? }  ?>