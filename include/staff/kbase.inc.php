<?php
//if(!defined('OSTSCPINC') or !is_object($thisuser) or !$thisuser->canManageKb()) die('Access Denied');
$_GET['id'] = intval($_GET['id']); 
$msg = $_GET['msg'] ? $_GET['msg'] : $msg;
?>
<div>
    <? if($errors['err']){ ?>
        <p align="center" id="errormessage"><?=$errors['err']?></p>
    <? }elseif($msg){ ?>
        <p align="center" id="infomessage"><?=$msg?></p>
    <? }elseif($warn){ ?>
        <p id="warnmessage"><?=$warn?></p>
    <? } ?>
</div>
<?php
if($_REQUEST['a']=='edit' && $_REQUEST['id']){  

	$query_note = db_query('SELECT id, name, description, categories_id, updated FROM '.KBASE_TABLE.' WHERE id="'.db_real_escape($_REQUEST['id']).'" ');
	if(db_num_rows($query_note)){
		$note = db_fetch_array($query_note);
?>

	<br />
    <form action="kbase.php?a=<?=$_REQUEST['a']?>&id=<?=$_REQUEST['id']?>" method="POST" name="knowledge">
    	<input type=hidden name='a' value='edit'><input type=hidden name='id' value='<?=$_REQUEST['id']?>'>
    	<table width="100%" border="0" cellspacing=5 cellpadding=5>
        
        	<tr><td colspan="3"><div class="msg">Edit: <?=$note['name']?></div></td></tr>  
        
   			<tr><td width="100">Name <font class="error"><b>*</b></font></td><td colspan="2"><input type="text" id="name" name="name" size="25" value="<?=$_POST['name']?$_POST['name']:$note['name']?>">&nbsp;&nbsp;&nbsp;<font class="error"><?=$errors['name']?></font></td></tr>   
            
            <?php /* ?><tr><td>Wiki Categories <font class="error"><b>*</b></font></td>
            	<td>
            		<?=getKbaseCategories($_POST['categories_id']?$_POST['categories_id']:$note['categories_id'])?>
            	</td>
                <td valign="top">&nbsp;<font class="error"><?=$errors['categories_id']?></font></td>
           	</tr><?php */ ?>
            
   			<tr>
            	<td valign="top">Description <font class="error"><b>*</b></font></td><td valign="top">
        			<textarea id="description" name="description" cols="80" rows="40" wrap="soft" style="display:block;"><?=$_POST['description']?$_POST['description']:$note['description']?></textarea>
        		</td>
                <td valign="top" width="150">&nbsp;<font class="error"><?=$errors['description']?></font></td>
           	</tr>
            
   			<tr>
        		<td valign="bottom" align="right" colspan="2">
        			<input class="button" type="submit" name="submit_s" value="Update">
            		<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="kbase.php?a=edit&id=<?=$_REQUEST['id']?>"'>
        			<input class="button" type="submit" name="delete" onClick="return confirm('Deletion is irreversible. Do you still want to delete this entry?');" value="Delete">
        		</td>
                <td valign="bottom">&nbsp;</td>
           	</tr>
            
      	</table>
    </form>
<? }

}elseif($_REQUEST['a']=='add'){  ?>

	<br />
    <form action="kbase.php?a=<?=$_REQUEST['a']?>" method="POST" name="knowledge">
    	<input type=hidden name='a' value='add'>
    	<table width="100%" border="0" cellspacing=5 cellpadding=5>
        
        	<tr><td colspan="3"><div class="msg">Add New</div></td></tr>  
        
   			<tr><td width="100">Name <font class="error"><b>*</b></font></td><td colspan="2"><input type="text" id="name" name="name" size="25" value="<?=$_POST['name']?>">&nbsp;&nbsp;&nbsp;<font class="error"><?=$errors['name']?></font></td></tr>   
            
            <?php /* ?><tr><td>Wiki Categories <font class="error"><b>*</b></font></td>
            	<td>
            		<?=getKbaseCategories($_POST['categories_id'])?>
            	</td>
                <td valign="top">&nbsp;<font class="error"><?=$errors['categories_id']?></font></td>
           	</tr><?php */ ?>
            
   			<tr>
            	<td valign="top">Description <font class="error"><b>*</b></font></td><td valign="top">
        			<textarea id="description" name="description" cols="80" rows="40" wrap="soft" style="display:block;"><?=$_POST['description']?></textarea>
        		</td>
                <td valign="top" width="150">&nbsp;<font class="error"><?=$errors['description']?></font></td>
           	</tr>
            
   			<tr>
        		<td valign="bottom" align="right" colspan="2">
        			<input class="button" type="submit" name="submit_s" value="Save">
            		<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="kbase.php"'>
        		</td>
                <td valign="bottom">&nbsp;</td>
           	</tr>
            
      	</table>
    </form>

<? }elseif($_REQUEST['a']=='categories'){ /* ?>

	<br /><div class="msg">&nbsp;&nbsp;&nbsp;Wiki Categories</div><br />
    <form action="kbase.php?a=<?=$_REQUEST['a']?>" method="POST" name="knowledge">
    	<input type=hidden name='a' value='categories'>
    	<table width="100%" border="0" cellspacing=5 cellpadding=5>
            
        	<tr>
	        	<th width="35%" align="left" style="background: #ADADAD; color: #FFF; border:1px solid #CCC;">Name</th>
	        	<th align="left" style="background: #ADADAD; color: #FFF; border:1px solid #CCC;">Status</th>
        	</tr> 
        
   			<?php
            $res = db_query('SELECT id, title, actif FROM '.KBASE_CATEGORIES_TABLE.' ORDER BY title ASC ');
			while(list($id, $title, $actif) = db_fetch_row($res)) echo '
			<tr>
	        	<td style="border:1px solid #CCC;"><input type="text" name="categories['.$id.']" size="25" value="'.$title.'"></td>
	        	<td style="border:1px solid #CCC;">
					<input type="radio" name="actif['.$id.']" '.($actif?' checked = "checked" ':'').' value="1">&nbsp;Actif
					<span style="width:25%; display:inline-block;"></span>
					<input type="radio" name="actif['.$id.']" '.($actif?'':' checked = "checked" ').' value="0">&nbsp;Inactif
				</td>
        	</tr>';
			?>
            
            <tr>
	        	<td style="border:1px solid #CCC;"><input type="text" name="new" size="25" placeholder="Add new" value=""></td>
	        	<td style="border:1px solid #CCC;"></td>
        	</tr>
            
   			<tr>
        		<td valign="bottom" align="center" colspan="2" style="border:1px solid #CCC;">
        			<input class="button" type="submit" name="submit_s" value="Update">
            		<input class="button" type="button" name="cancel" value="Cancel" onClick='window.location.href="kbase.php?a=categories"'>
        		</td>
           	</tr>
            
      	</table>
    </form>

<? */ }else{
	
	$where = "";
	//make sure the search query is 3 chars min...defaults to no query with warning message
	if($_REQUEST['a']=='search') {
    	if(!$_REQUEST['query'] || strlen($_REQUEST['query'])<3) $errors['err']='Search term must be more than 3 chars';
		else{
        	//fulltext search.
        	$search=true;
        	$qstr.='&a='.urlencode($_REQUEST['a']);
        	$qstr.='&query='.urlencode($_REQUEST['query']);
			$where = ' WHERE (name LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR description LIKE "%'.db_real_escape($_REQUEST['query']).'%" ';
			
			$query_categories = db_query('SELECT id FROM '.KBASE_CATEGORIES_TABLE.' WHERE title LIKE "%'.db_real_escape($_REQUEST['query']).'%"');
			if($query_categories && db_num_rows($query_categories)) while ($row_categories = db_fetch_array($query_categories)) $where .= ' OR categories_id RLIKE "(^|[^0-9])'.(int)$row_categories['id'].'([^0-9]|$)" ';
			$where .= ') ';
				 
    	}
	}
	
	//I admit this crap sucks...but who cares??
	$sortOptions = array('name'=>'name','updated'=>'updated');
	$orderWays = array('DESC'=>'DESC','ASC'=>'ASC');
	//Sorting options...
	if($_REQUEST['sort']) $order_column = $sortOptions[$_REQUEST['sort']];
	if($_REQUEST['order']) $order = $orderWays[$_REQUEST['order']];
	$order_column = $order_column?$order_column:'name';
	$order = $order?$order:'ASC';
	$order_by = " ORDER BY $order_column $order ";
	//$select='SELECT id, name, description, categories_id, updated FROM '.KBASE_TABLE.' $where $order_by';
	$select='SELECT id, name, description, categories_id, updated ';
	$from=' FROM '.KBASE_TABLE.' ';

	$total=db_count('SELECT count(*) '.$from.' '.$where);
	$pagelimit=$thisuser->getPageLimit();
	$pagelimit=$pagelimit?$pagelimit:PAGE_LIMIT; //true default...if all fails.
	$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;
	$pageNav=new Pagenate($total,$page,$pagelimit);
	$pageNav->setURL('kbase.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));

	$query="$select $from $where $order_by LIMIT ".$pageNav->getStart().",".$pageNav->getLimit();
	$replies = db_query($query);
	$showing=db_num_rows($replies)?$pageNav->showing():'';
	$results_type=($search)?'Search Results':'Notes';
	$negorder=$order=='DESC'?'ASC':'DESC'; //Negate the sorting..
	
	/*$categories = $search = $replace = array();
	$res = db_query('SELECT id, title FROM '.KBASE_CATEGORIES_TABLE.' ORDER BY title ASC ');
	while(list($id, $title) = db_fetch_row($res)) { array_push($search, $id); array_push($replace, $title); }
	array_push($search, ','); array_push($replace, ', ');*/
	?>
    
	<table width="100%" border="0" cellspacing=5 cellpadding=5><tr><td>
    	<form action="kbase.php" method="GET" ><input type='hidden' name='a' value='search'>
    		Search for:&nbsp;<input type="text" name="query" value="<?=Format::htmlchars($_REQUEST['query'])?>">
    		&nbsp;<input type="submit" name="search" class="button" value="GO">
    	</form>
	</td></tr></table>

	<div class="msg">&nbsp;<?=$result_type?>&nbsp;<?=$showing?></div><br />

    <table border="0" cellspacing=0 cellpadding=5 class="dtable" align="center" width="100%">
        <tr>
	        <th width="35%"><a href="kbase.php?sort=name&order=<?=$negorder?><?=$qstr?>" title="Sort By Account Name <?=$negorder?>">Name</a></th>
	        <?php /* ?><th>Wiki Categories</th><?php */ ?>
	        <th width="15%" nowrap><a href="kbase.php?sort=updated&order=<?=$negorder?><?=$qstr?>" title="Sort By Update Date <?=$negorder?>">Last Updated</a></th>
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
                <td><a href="kbase.php?a=edit&id=<?=$row['id']?>" title="<?=Format::htmlchars($row['name'])?>"><?=Format::htmlchars($row['name'])?></a></td>
                <?php /* ?><td><?=str_replace($search, $replace, $row['categories_id'])?></td><?php */ ?>
                <td><?=Format::db_datetime($row['updated'])?></td>
            </tr>

            <?
            $class = ($class =='row2') ?'row1':'row2';
            } //end of while.

        else: //nothin' found!! ?> 

            <tr class="<?=$class?>"><td colspan=6 align="center"><b>Query returned 0 results</b></td></tr>

        <? endif; ?>
    </table>
   	
   	<table width="100%" border="0" cellspacing=5 cellpadding=5><tr><td>Page:<?=$pageNav->getPageLinks()?></td></tr></td></tr></table>

<? }  ?>