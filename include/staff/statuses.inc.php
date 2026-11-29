<?php
if(!defined('OSTSCPINC') || !@$thisuser->isStaff()) die('Access Denied');

$result = db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY id ASC');
?>
<div class="msg">Statuses</div>
<div style="margin:10px 0; padding-top:0px;">
 <table width="100%" border="0" cellspacing=1 cellpadding=2>
    <form action="admin.php?t=statuses" method="POST" name='statuses'>
    <input type="hidden" name="a" value="statuses_process" >
    <tr><td>
       <table width="100%" border="0" cellspacing=0 cellpadding=5 class="logs" align="center">
        <?
        $total=0;
        if($result && ($num=db_num_rows($result))):?>
        	<tr><th width="80"></th><th style="padding-left:80px;">Name</th><th width="100">Color (#F90)</th><th style="text-align:center;">Delete</th></tr>
        	<?
            while ($row = db_fetch_array($result)) {
				$total++;
                $icon=isset($icons[$row['log_type']])?$icons[$row['log_type']]:'debugLog';
                ?>
            <tr class="<?=$total%2?'row1':'row2'?>">
                <td style="text-align:center; background-color:<?=$row['color']?>; <?=$row['color']?'color:#FFF;':''?>"><?=$total?></td>
                <td style="padding-left:80px;"><input name="status_<?=$row['id']?>" type="text" value="<?=$row['description']?>" style="width:500px;" /></td>
                <td style="text-align:center;"><input name="color_<?=$row['id']?>" type="text" value="<?=$row['color']?>" style="width:60px;" /></td>
                <td style="text-align:center;"><? if($row['id']!=1 && $row['id']!=13): ?><input name="delete_<?=$row['id']?>" type="checkbox" value="1" /><? endif ?></td>
            </tr>
            <?
            } //end of while.
            $total++;
			?>
            <tr class="<?=$total%2?'row1':'row2'?>">
                <td style="text-align:center;">Add New</td>
                <td style="padding-left:80px;"><input name="status_new" type="text" value="<?=$row['description']?>" style="width:500px;" /></td>
                <td style="text-align:center;"><input name="color_<?=$row['id']?>" type="text" value="<?=$row['color']?>" style="width:60px;" /></td>
                <td style="text-align:center;"></td>
            </tr>
            <tr><th colspan="4" style="text-align:center;"><input type="submit" name="submit" value="SAVE" style="background:#FFF;" /></th></tr>
            <?
        else: //not tickets found!! ?> 
            <tr class="<?=$class?>"><td><b>Query returned 0 results.</b></td></tr>
        <?
        endif; ?>
       </table>
    </td></tr>
    </form>
 </table>
</div>
<?
