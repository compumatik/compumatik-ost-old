<?php exit;
/*********************************************************************
    kb.php 

    Knowledge Base handle

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $ 
**********************************************************************/

require('staff.inc.php');
//if(!$thisuser->canManageKb() && !$thisuser->isadmin()) die('Access denied');

$page='';
$answer=null; //clean start.

if($_POST):
    $errors=array();
    switch(strtolower($_POST['a'])):
    case 'update':
    case 'add':
		if($_POST['pictures']) foreach($_POST['pictures'] as $cle=>$value) if($cle && $value){
			$pieces = explode('|', $value); foreach($pieces as $filename) @unlink($filename);
			db_query('DELETE FROM '.NOTE_ATTACHMENT_TABLE.' WHERE attach_id='.db_input($cle));
		}
		if($_POST['pictures2']) foreach($_POST['pictures2'] as $cle=>$value) if($cle && $value){
			$pieces = explode('|', $value); foreach($pieces as $filename) @unlink($filename);
			db_query('DELETE FROM '.NOTE_FILE_TABLE.' WHERE attach_id='.db_input($cle));
		}
        if(!$_POST['client_id']) $errors['client_id']='Account required';
		if($_FILES['attachment'] && $_FILES['attachment']['size'] && !in_array(strtolower(substr($_FILES['attachment']['name'],-3)), array('jpg', 'png', 'gif')) ) $errors['description'].='Only JPG, PNG and GIF images are allowed.';
		if($_FILES['attachment'] && $_FILES['attachment']['size'] > 5000000 ) $errors['description'].=(strlen($errors['description'])?'<br />':'').'Sorry, your image size is too large.';
		if(!$errors && $_FILES['attachment'] && $_FILES['attachment']['size'] && !uploadNotesAttachment($_FILES['attachment'],$_POST['client_id'])) $errors['description'].=(strlen($errors['description'])?'<br />':'').'Error during image upload.';
		if(!$errors && $_FILES['attachment2'] && $_FILES['attachment2']['size'] && !uploadNotesFile($_FILES['attachment2'],$_POST['client_id'])) $errors['description'].=(strlen($errors['description'])?'<br />':'').'Error during file upload.';
        if(!$_POST['title']) $errors['title']='Title required';
        if(!$_POST['description'] && !$_POST['description2'] && !$_POST['description3'] && !$_POST['description4'] && !$_POST['description5'] && !$_POST['description6'] && !$_POST['description7'] && !$_POST['description8'] && !$_POST['description9'] && !$image_id && !$_POST['pictures']) $errors['description'].=(strlen($errors['description'])?'<br />':'').'Description or Photo required';
        if(!$errors && ($_POST['description'] || $_POST['description2'] || !$_POST['description3'] || !$_POST['description4'] || !$_POST['description5'] || !$_POST['description6'] || !$_POST['description7'] || !$_POST['description8'] || !$_POST['description9']) ){
			$res=db_query('INSERT INTO '.NOTE_TABLE.' (client_id, title, description, description2, description3, description4, description5, description6, description7, description8, description9, created, updated) VALUES ('.db_input($_POST['client_id']).', '.db_input(Format::striptags($_POST['title'])).', '.db_input($_POST['description']).', '.db_input($_POST['description2']).', '.db_input($_POST['description3']).', '.db_input($_POST['description4']).', '.db_input($_POST['description5']).', '.db_input($_POST['description6']).', '.db_input($_POST['description7']).', '.db_input($_POST['description8']).', '.db_input($_POST['description9']).', NOW(), NOW()) ON DUPLICATE KEY UPDATE updated=NOW(), title='.db_input(Format::striptags($_POST['title'])).', description='.db_input($_POST['description']).', description2='.db_input($_POST['description2']).', description3='.db_input($_POST['description3']).', description4='.db_input($_POST['description4']).', description5='.db_input($_POST['description5']).', description6='.db_input($_POST['description6']).', description7='.db_input($_POST['description7']).', description8='.db_input($_POST['description8']).', description9='.db_input($_POST['description9']).'' );
            /*if(!$_POST['id']){ //create
				$sql=' (client_id, title, description, created, updated) VALUES ('.db_input($_POST['client_id']).', '.db_input(Format::striptags($_POST['title'])).', '.db_input(Format::striptags($_POST['description'])).', NOW(), NOW())';
                $res=db_query('INSERT INTO '.NOTE_TABLE.' '.$sql.' ');
                if(!$res or !($noteID=db_insert_id()))
                    $errors['err']='Unable to create the note. Internal error';
                else header("location:knowledge.php?msg=Note Successfully Added");
            }else{ //update
				$sql=' SET updated=NOW(), client_id='.db_input($_POST['client_id']). ', title='.db_input(Format::striptags($_POST['title'])).', description='.db_input(Format::striptags($_POST['description']));
                $res=db_query('UPDATE '.NOTE_TABLE.' '.$sql.' WHERE id='.db_input($_POST['id']));
                if($res && db_affected_rows()) header("location:knowledge.php?msg=Note Successfully Updated");
                else $errors['err']='Internal update error occured. Try again';
            }*/
			if($res) header("location:knowledge.php?id=".$_POST['client_id']."&msg=Note Successfully Updated");
            else $errors['err']='Internal update error occured. Try again';
        }elseif(!$errors){
			header("location:knowledge.php?id=".$_POST['client_id']."&msg=Note Successfully Updated");
		}else{
			foreach($errors as $value) $errors['err'] .= $value.'<br />';
            $errors['err']=$errors['err']?$errors['err']:'Error(s) occured. Try again';
        }
        break;
    default:
        $errors['err']='Unknown action';
    endswitch;
endif;


$inc='knowledge.inc.php';
$nav->setTabActive('kbase');
$nav->addSubMenu(array('desc'=>'Notes','href'=>'knowledge.php','iconclass'=>'premade'));
$nav->addSubMenu(array('desc'=>'New Note','href'=>'knowledge.php?a=add','iconclass'=>'newPremade'));
require_once(STAFFINC_DIR.'header.inc.php');
//require_once(STAFFINC_DIR.$inc);
 ?>





<style>
#nav, #info {
    display:none !important;
}
#header {
    width:100%;
}
#container{
    width:100%; margin:0; background: none;  border: 0px solid #ccc;
}
</style>

	<? //List premade answers. 
	$select='SELECT '.NOTE_TABLE.'.*,  '.CLIENT_TABLE.'.account_name';
	$from='FROM '.NOTE_TABLE.' LEFT JOIN '.CLIENT_TABLE.' on '.NOTE_TABLE.'.client_id = '.CLIENT_TABLE.'.client_id ';
	//$from='FROM '.NOTE_TABLE.', '.CLIENT_TABLE.' WHERE '.NOTE_TABLE.'.client_id = '.CLIENT_TABLE.'.client_id ';
	

	//I admit this crap sucks...but who cares??
	$sortOptions=array('createdate'=>NOTE_TABLE.'.created','updatedate'=>NOTE_TABLE.'.updated', 'account'=>CLIENT_TABLE.'.account_name');
	$orderWays=array('DESC'=>'DESC','ASC'=>'ASC');
	
	$order_column=$order_column?$order_column:CLIENT_TABLE.'.account_name';
	$order=$order?$order:'ASC';
	
	$order_by=$search?'':" ORDER BY $order_column $order ";

	$total=db_count('SELECT count(*) '.$from.' '.$where);
	//$pagelimit=$thisuser->getPageLimit();
	$pagelimit=250;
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

	<div class="msg"><?=$result_type?>&nbsp;<?=$showing?></div>

	<table width="100%" border="0" cellspacing=1 cellpadding=2><tr><td>

     <table border="0" cellspacing=0 cellpadding=2 class="dtable" align="center" width="100%">
        <tr>
	        <th width="25%">Client Name</th>
	        <th width="75%">Notes</th>
	        <? /*<th width="15%" nowrap>Last Updated</th>*/?>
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
				
                <td style="align-content: word-wrap: break-word;">
					<?
					$info = array();
					$note=db_query('SELECT * FROM '.NOTE_TABLE.' WHERE client_id='.db_input($row['client_id']));
					$ligne = mysqli_fetch_array($note);
					
					$info['Backup'] = $ligne['description9'];
					$info['Network'] = $ligne['description2'];
					$info['Servers'] = $ligne['description7'];
					$info['Internet'] = $ligne['description'];
					$info['VoIP'] = $ligne['description8'];
					$info['Domains and hosting'] = $ligne['description3'];
					$info['Licenses'] = $ligne['description4'];
					$info['Procedures'] = $ligne['description5'];
				
					$sql = "SELECT attach_id, file_key, file_name FROM ".NOTE_ATTACHMENT_TABLE." WHERE client_id = '".$row['client_id']."'";
					$i = 0;
					$info['Photos'] = '';
					if(($resp=db_query($sql)) && db_num_rows($resp)) while(list($attach_id, $file_key, $file_name)=db_fetch_row($resp)){
						$i++;
						$old = $new = $ext = '';
						$ext = substr($file_name,-4);
						$old = rtrim($cfg->getUploadDir(),'/').'/notes/'.$row['client_id'].'_'.$file_key.'_'.$file_name;
						$new = rtrim($cfg->getUploadDir(),'/').'/notes/'.$row['client_id'].'_'.$file_key.'_'.str_replace($ext, '_150'.$ext, $file_name);
						if(!file_exists($new)) resize_crop_image(150, 150, $old, $new);
						//$info['Photos'] .= '<div style="padding:10px 5px; width: 320px; float:left; display:block; text-align:center"><a href="http://os.compumatik.com/uploads/notes/'.$row['client_id'].'_'.$file_key.'_'.$file_name.'" target="_blank"><img src="http://os.compumatik.com/uploads/notes/'.$row['client_id'].'_'.$file_key.'_'.str_replace($ext, '_150'.$ext, $file_name).'" style="width: 300px;" /></a></div>';
						//if($i%5==0) $info['Photos'] .= '<div style="clear:both; float:none; height:1px;"></div>';
						$info['Photos'] .= '<div style="padding:10px 5px; width: 100%; float:left; display:block; text-align:center"><a href="http://os.compumatik.com/uploads/notes/'.$row['client_id'].'_'.$file_key.'_'.$file_name.'" target="_blank"><img src="http://os.compumatik.com/uploads/notes/'.$row['client_id'].'_'.$file_key.'_'.$file_name.'" style="max-width: 800px;" /></a></div><div style="clear:both; float:none; height:1px;"></div>';
					}
				
				
					$sql = "SELECT attach_id, file_key, file_name FROM ".NOTE_FILE_TABLE." WHERE client_id = '".$row['client_id']."'";
					$i = 0;
					$info['Files'] = '';
					if(($resp=db_query($sql)) && db_num_rows($resp)) while(list($attach_id, $file_key, $file_name)=db_fetch_row($resp)){
						$i++;
						$info['Files'] .= '<div style="padding:20px 5px; width: 300px; float:left; display:block; text-align:center"><a style="word-break: break-all; margin: 0px 30px;" href="http://os.compumatik.com/uploads/notes_files/'.$row['client_id'].'_'.$file_key.'_'.$file_name.'" target="_blank">'.$file_name.'</a></div>';
						if($i%5==0) $info['Files'] .= '<div style="clear:both; float:none; height:1px;"></div>';
					}
				
					$info['Temp Notes'] = $ligne['description6'];
				
				
					foreach($info as $c=>$v) if($v) echo '<fieldset style="border-color: #333;  border-style: solid;"><legend>'.$c.' / '.Format::htmlchars($row['account_name']).'</legend>'.$v.'</fieldset>';
					
					?>
				
				</td>
				
				
                 <? /*<td><?=Format::db_datetime($row['updated'])?></td>*/?>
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









<?php
require_once(STAFFINC_DIR.'footer.inc.php');

?>
