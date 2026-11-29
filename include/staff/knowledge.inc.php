<?php
//if(!defined('OSTSCPINC') or !is_object($thisuser) or !$thisuser->canManageKb()) die('Access Denied');

   $_GET['id'] = intval($_GET['id']); 
   if($_REQUEST['a']=='add' || $_GET['id']){  ?>
	<br /><div class="msg"><?=$_REQUEST['a']!='add'?'Edit Note':'New Note'?></div><br />
    <?
	if($_POST && $errors){
    	$info=Format::input($_POST);
		$info=array();
		foreach($_POST as $cle=>$value) $info[$cle] = $value;
		//$info['id'] = $_POST['id'];
		$info['client_id'] = $_POST['client_id'];
		$info['accountlist'] = getAccountList($_POST['client_id']?$_POST['client_id']:NULL, $thisuser->getId());
		$info['title'] = $_POST['title'];
		$info['description'] = $_POST['description'];
		$info['description2'] = $_POST['description2'];
		$info['description3'] = $_POST['description3'];
		$info['description4'] = $_POST['description4'];
		$info['description5'] = $_POST['description5'];
		$info['description6'] = $_POST['description6'];
		$info['description7'] = $_POST['description7'];
		$info['description8'] = $_POST['description8'];
		$info['description9'] = $_POST['description9'];
	}elseif($_GET['id']){
	
		$groups = getAssignedClients($thisuser->getId()); 
		if(count($groups) && in_array($_GET['id'], $groups)) {
			$note=db_query('SELECT * FROM '.NOTE_TABLE.' WHERE client_id='.db_input($_GET['id']));
			$ligne = mysqli_fetch_array($note);
		}else {
			$note=db_query('SELECT * FROM '.NOTE_TABLE.' WHERE client_id='.db_input($_GET['id']));
			$ligne = mysqli_fetch_array($note);
		}
		
		//$info['id'] = $_GET['id'];
		$info['client_id'] = $ligne['client_id'];
		$info['accountlist'] = getAccountList($_GET['id']?$_GET['id']:NULL, $thisuser->getId());
		$info['title'] = $ligne['title'];
		$info['description'] = $ligne['description'];
		$info['description2'] = $ligne['description2'];
		$info['description3'] = $ligne['description3'];
		$info['description4'] = $ligne['description4'];
		$info['description5'] = $ligne['description5'];
		$info['description6'] = $ligne['description6'];
		$info['description7'] = $ligne['description7'];
		$info['description8'] = $ligne['description8'];
		$info['description9'] = $ligne['description9'];
	}else $info['accountlist'] = getAccountList(NULL, $thisuser->getId());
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

	<form action="knowledge.php?a=<?=$_REQUEST['a']?>&id=<?=$info['client_id']?$info['client_id']:$_GET['id']?>" method="POST" name="knowledge" enctype="multipart/form-data"><input type=hidden name='a' value='add'>
    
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
		.notetab textarea{ margin-top:0px; display:none; }
		.notetab iframe{ height:600px; }
		</style>
        <script>
		function notetab(id){
			if(document.getElementById("temp")) document.getElementById("temp").className = "";
			if(document.getElementById("office")) document.getElementById("office").className = "";
			if(document.getElementById("servers")) document.getElementById("servers").className = "";
			if(document.getElementById("internet")) document.getElementById("internet").className = "";
			if(document.getElementById("voip")) document.getElementById("voip").className = "";
			if(document.getElementById("contacts")) document.getElementById("contacts").className = "";
			if(document.getElementById("passwords")) document.getElementById("passwords").className = "";
			if(document.getElementById("procedures")) document.getElementById("procedures").className = "";
			if(document.getElementById("backup")) document.getElementById("backup").className = "";
			if(document.getElementById("photos")) document.getElementById("photos").className = "";
			if(document.getElementById("files")) document.getElementById("files").className = "";
			if(document.getElementById(id)) document.getElementById(id).className = "active";
			
			if(document.getElementById("_temp")) document.getElementById("_temp").style.display = "none";
			if(document.getElementById("_office")) document.getElementById("_office").style.display = "none";
			if(document.getElementById("_servers")) document.getElementById("_servers").style.display = "none";
			if(document.getElementById("_internet")) document.getElementById("_internet").style.display = "none";
			if(document.getElementById("_voip")) document.getElementById("_voip").style.display = "none";
			if(document.getElementById("_contacts")) document.getElementById("_contacts").style.display = "none";
			if(document.getElementById("_passwords")) document.getElementById("_passwords").style.display = "none";
			if(document.getElementById("procedures")) document.getElementById("_procedures").style.display = "none";
			if(document.getElementById("_backup")) document.getElementById("_backup").style.display = "none";
			if(document.getElementById("_photos")) document.getElementById("_photos").style.display = "none";
			if(document.getElementById("_files")) document.getElementById("_files").style.display = "none";
			
			if(id=="temp" && document.getElementById("_temp")) document.getElementById("_temp").style.display = "block";
			if(id=="office" && document.getElementById("_office")) document.getElementById("_office").style.display = "block";
			if(id=="servers" && document.getElementById("_servers")) document.getElementById("_servers").style.display = "block";
			if(id=="internet" && document.getElementById("_internet")) document.getElementById("_internet").style.display = "block";
			if(id=="voip" && document.getElementById("_voip")) document.getElementById("_voip").style.display = "block";
			if(id=="contacts" && document.getElementById("_contacts")) document.getElementById("_contacts").style.display = "block";
			if(id=="passwords" && document.getElementById("_passwords")) document.getElementById("_passwords").style.display = "block";
			if(id=="procedures" && document.getElementById("_procedures")) document.getElementById("_procedures").style.display = "block";
			if(id=="backup" && document.getElementById("_backup")) document.getElementById("_backup").style.display = "block";
			if(id=="photos" && document.getElementById("_photos")) document.getElementById("_photos").style.display = "block";
			if(id=="files" && document.getElementById("_files")) document.getElementById("_files").style.display = "block";
			
			//if(document.getElementById("_internet")) document.getElementById("_internet").style.display = "none";
			//if(document.getElementById("_office")) document.getElementById("_office").style.display = "none";
			//if(document.getElementById("_contacts")) document.getElementById("_contacts").style.display = "none";
			//if(document.getElementById("_passwords")) document.getElementById("_passwords").style.display = "none";
			//if(document.getElementById("_"+id)) document.getElementById("_"+id).style.display = "block";
			
			/*if(document.getElementById("_internet")) document.getElementById("mceu_18").style.display = "none";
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
			else document.getElementById("mceu_228").style.display = "block";*/
			
			var selector = document.querySelectorAll("div.mce-tinymce.mce-container.mce-panel");
			//alert(selector.length);
			for(var i = 0; i <= selector.length; i++) {
    			//alert(selector[i]);
				if(!selector[i]) continue;
				if(id=="temp" && i==0) selector[i].style.display = "block";
				else if(id=="office" && i==1) selector[i].style.display = "block";
				else if(id=="servers" && i==2) selector[i].style.display = "block";
				else if(id=="internet" && i==3) selector[i].style.display = "block";
				else if(id=="voip" && i==4) selector[i].style.display = "block";
				else if(id=="contacts" && i==5) selector[i].style.display = "block";
				else if(id=="passwords" && i==6) selector[i].style.display = "block";
				else if(id=="procedures" && i==7) selector[i].style.display = "block";
				else if(id=="backup" && i==8) selector[i].style.display = "block";
				else selector[i].style.display = "none";
			}
		}
		document.onload = notetab("temp");
		</script>
        <ul>
            <li><a id="backup" href="javascript:void(0)" onclick="notetab(this.id)">Backup</a></li>
            <li><a id="office" href="javascript:void(0)" onclick="notetab(this.id)">Network</a></li>
            <li><a id="servers" href="javascript:void(0)" onclick="notetab(this.id)">Servers</a></li>
            <li><a id="internet" href="javascript:void(0)" onclick="notetab(this.id)">Internet</a></li>
            <li><a id="voip" href="javascript:void(0)" onclick="notetab(this.id)">VoIP</a></li>
            <li><a id="contacts" href="javascript:void(0)" onclick="notetab(this.id)">Domains and hosting</a></li>
            <li><a id="passwords" href="javascript:void(0)" onclick="notetab(this.id)">Licenses</a></li>
            <li><a id="procedures" href="javascript:void(0)" onclick="notetab(this.id)">Procedures</a></li>
            <li><a id="photos" href="javascript:void(0)" onclick="notetab(this.id)">Photos</a></li>
            <li><a id="files" href="javascript:void(0)" onclick="notetab(this.id)">Files</a></li>
        	<li><a id="temp" href="javascript:void(0)" onclick="notetab(this.id)" class="active">Temp Notes</a></li>
        </ul>
        
        
        <div id="_temp" style="display:block;"><textarea id="_temp_container" name="description6" cols="80" rows="40" wrap="soft"><?=$info['description6']?></textarea></div>
        <div id="_office" style="display:none;"><textarea id="_office_container" name="description2" cols="80" rows="40" wrap="soft"><?=$info['description2']?></textarea></div>
        <div id="_servers" style="display:none;"><textarea id="_servers_container" name="description7" cols="80" rows="40" wrap="soft"><?=$info['description7']?></textarea></div>
        <div id="_internet" style="display:none;"><textarea id="_internet_container" name="description" cols="80" rows="40" wrap="soft"><?=$info['description']?></textarea></div>
        <div id="_voip" style="display:none;"><textarea id="_voip_container" name="description8" cols="80" rows="40" wrap="soft"><?=$info['description8']?></textarea></div>
        <div id="_contacts" style="display:none;"><textarea id="_contacts_container" name="description3" cols="80" rows="40" wrap="soft"><?=$info['description3']?></textarea></div>
        <div id="_passwords" style="display:none;"><textarea id="_passwords_container" name="description4" cols="80" rows="40" wrap="soft"><?=$info['description4']?></textarea></div>
        <div id="_procedures" style="display:none;"><textarea id="_procedures_container" name="description5" cols="80" rows="40" wrap="soft"><?=$info['description5']?></textarea></div>
        <div id="_backup" style="display:none;"><textarea id="_backup_container" name="description9" cols="80" rows="40" wrap="soft"><?=$info['description9']?></textarea></div>
        <div id="_photos" style="display:none; border: 1px solid rgb(169, 169, 169); padding: 10px;">
        	<?php
			$sql = "SELECT attach_id, file_key, file_name FROM ".NOTE_ATTACHMENT_TABLE." WHERE client_id = '".$_GET['id']."'";
			$i = 0;
			if(($resp=db_query($sql)) && db_num_rows($resp)) while(list($attach_id, $file_key, $file_name)=db_fetch_row($resp)){
				$i++;
				$old = $new = $ext = '';
				$ext = substr($file_name,-4);
				$old = rtrim($cfg->getUploadDir(),'/').'/notes/'.$_GET['id'].'_'.$file_key.'_'.$file_name;
				$new = rtrim($cfg->getUploadDir(),'/').'/notes/'.$_GET['id'].'_'.$file_key.'_'.str_replace($ext, '_150'.$ext, $file_name);
				if(!file_exists($new)) resize_crop_image(150, 150, $old, $new);
				echo '<div style="padding:10px 5px; width: calc(20% - 20px); max-width: calc(20% - 20px); float:left; display:block; text-align:center"><a href="http://os.compumatik.com/uploads/notes/'.$_GET['id'].'_'.$file_key.'_'.$file_name.'" target="_blank"><img src="http://os.compumatik.com/uploads/notes/'.$_GET['id'].'_'.$file_key.'_'.str_replace($ext, '_150'.$ext, $file_name).'" style="width: 100%;" /></a>
				<br /><span>Delete <input type="checkbox" name="pictures['.$attach_id.']" value="'.$old.'|'.$new.'" /></span></div>';
				if($i%5==0) echo '<div style="clear:both; float:none; height:1px;"></div>';
			}
			?>
            <div style="clear:both; float:none; height:1px;"></div>
        	<div style="margin: 10px 0;">
            	<label for="attachment">Attach New Image:</label>
                <input type="file" name="attachment" size="30px" value=""> 
        	</div>
        </div>
        <div id="_files" style="display:none; border: 1px solid rgb(169, 169, 169); padding: 10px;">
        	<?php
			$sql = "SELECT attach_id, file_key, file_name FROM ".NOTE_FILE_TABLE." WHERE client_id = '".$_GET['id']."'";
			$i = 0;
			if(($resp=db_query($sql)) && db_num_rows($resp)) while(list($attach_id, $file_key, $file_name)=db_fetch_row($resp)){
				$i++;
				echo '<div style="padding:20px 5px; width: calc(33% - 20px); max-width: calc(33% - 20px); float:left; display:block; text-align:center"><a style="word-break: break-all; margin: 0px 30px;" href="http://os.compumatik.com/uploads/notes_files/'.$_GET['id'].'_'.$file_key.'_'.$file_name.'" target="_blank">'.$file_name.'</a>
				<br /><span>Delete <input type="checkbox" name="pictures2['.$attach_id.']" value="'.$old.'|'.$new.'" /></span></div>';
				if($i%5==0) echo '<div style="clear:both; float:none; height:1px;"></div>';
			}
			?>
            <div style="clear:both; float:none; height:1px;"></div>
        	<div style="margin: 10px 0;">
            	<label for="attachment">Attach New File:</label>
                <input type="file" name="attachment2" size="30px" value=""> 
        	</div>
        </div>
        
        
        &nbsp;<font class="error"><b>*</b>&nbsp;<?=$errors['description']?></font>
        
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
    		<select name="client_id"><option value=0>All Accounts</option> <?=getAccountList(NULL, $thisuser->getId());?></select>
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