<?php
if(!defined('OSTSCPINC') or !is_object($thisuser)) die('Access Denied');
if($_REQUEST['a']=='pending') {
	$title = 'Pending Reviews';
	$where=' WHERE radio = "0" ';	
}else{ 
	$title = 'Completed Reviews';
	$where=' WHERE radio <> "0" ';	
}

/*
if($_REQUEST['a']!='pending') {
require_once (PEAR_DIR.'jpgraph/jpgraph.php');
require_once (PEAR_DIR.'jpgraph/jpgraph_bar.php');

$data1y=array(47,80,40,116);
$data2y=array(61,30,82,105);
$data3y=array(115,50,70,93);


// Create the graph. These two calls are always required
$graph = new Graph(350,200,'auto');
$graph->SetScale("textlin");

$theme_class=new UniversalTheme;
$graph->SetTheme($theme_class);

$graph->yaxis->SetTickPositions(array(0,30,60,90,120,150), array(15,45,75,105,135));
$graph->SetBox(false);

$graph->ygrid->SetFill(false);
$graph->xaxis->SetTickLabels(array('A','B','C','D'));
$graph->yaxis->HideLine(false);
$graph->yaxis->HideTicks(false,false);

// Create the bar plots
$b1plot = new BarPlot($data1y);
$b2plot = new BarPlot($data2y);
$b3plot = new BarPlot($data3y);

// Create the grouped bar plot
$gbplot = new GroupBarPlot(array($b1plot,$b2plot,$b3plot));
// ...and add it to the graPH
$graph->Add($gbplot);


$b1plot->SetColor("white");
$b1plot->SetFillColor("#cc1111");

$b2plot->SetColor("white");
$b2plot->SetFillColor("#11cccc");

$b3plot->SetColor("white");
$b3plot->SetFillColor("#1111cc");

$graph->title->Set("Bar Plots");

// Display the graph
$graph->Stroke("graph.png"); 
echo "<img src='graph.png' />"; 	
}
*/



if($_REQUEST['a']!='pending') {
	$datax = $datay = array();
	$averages = db_query("SELECT staff_id, staff_name, AVG(radio) AS average FROM ".SURVEY_TABLE." GROUP BY staff_name ORDER BY staff_name ASC");
	while($row = db_fetch_array($averages)) {
		array_push($datay, $row['average']);
		array_push($datax, $row['staff_name']);
	} 

	require_once (PEAR_DIR.'jpgraph/jpgraph.php');
	require_once (PEAR_DIR.'jpgraph/jpgraph_bar.php');

	$graph = new Graph(500, 280);
	$graph->SetScale("textlin");

	$theme_class=new UniversalTheme;
	$graph->SetTheme($theme_class);

	//$graph->yaxis->SetTickPositions(array(0,30,60,90,120,150), array(15,45,75,105,135));
	$graph->SetBox(false);

	$graph->ygrid->SetFill(false);
	$graph->xaxis->SetTickLabels($datax);
	$graph->xaxis->SetLabelAngle(50);
	$graph->yaxis->HideLine(false);
	$graph->yaxis->HideTicks(false,false);

	// Create the bar plots
	$bplot = new BarPlot($datay);
	// Create the grouped bar plot
	$gbplot = new GroupBarPlot(array($bplot));
	// ...and add it to the graPH
	$graph->Add($gbplot);
	$graph->img->SetMargin(40,0,0,95);

	$bplot->SetColor("white");
	$bplot->SetFillColor("#cc1111");

	$graph->title->Set("Average Rating");

	// Display the graph
	$graph->Stroke("graph.png"); 
	echo "<img src='graph.png' />"; 	
}




if($_REQUEST['query'] && strlen($_REQUEST['query'])<3) $errors['err']='Search term must be more than 3 chars';
elseif($_REQUEST['query']){
        //fulltext search.
        $search=true;
        $qstr.='&a='.urlencode($_REQUEST['a']);
        $qstr.='&query='.urlencode($_REQUEST['query']);
		//$where=' AND ('.NOTE_TABLE.'.title LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.NOTE_TABLE.'.description LIKE "%'.db_real_escape($_REQUEST['query']).'%" OR '.CLIENT_TABLE.'.account_name LIKE "%'.db_real_escape($_REQUEST['query']).'%") ';
}
if($_REQUEST['client_id']) $where.=' client_id='.db_input($_REQUEST['client_id']).' ';
?>
<script>
function MM_jumpMenu(targ,selObj,restore){ //v3.0
	eval(targ+".location='survey.php?a=<?=$_REQUEST['a']?>&id="+selObj.options[selObj.selectedIndex].value+"'");
	if (restore) selObj.selectedIndex=0;
}
</script>
<div>
    <? if($errors['err']) { ?>
        <p align="center" id="errormessage"><?=$errors['err']?></p>
    <? }elseif($msg) { ?>
        <p align="center" id="infomessage"><?=$msg?></p>
    <? }elseif($warn) { ?>
        <p id="warnmessage"><?=$warn?></p>
    <? }?>
</div>
<?php
$rating = array();
//SURVEY_OPTIONS_TABLE
$options = db_query("SELECT * FROM ".SURVEY_OPTIONS_TABLE." WHERE name = 'radio' ORDER BY id ASC");
while($row = db_fetch_array($options)) $rating[$row['id']] = $row['content'];
$select='SELECT * ';
$from='FROM '.SURVEY_TABLE.' ';
$sortOptions=array('id'=>'id','radio'=>'radio', 'client_company'=>'client_company', 'staff_name'=>'staff_name', 'sent'=>'sent', 'reviewed'=>'reviewed', 'ticketID'=>'ticketID');
$orderWays=array('DESC'=>'DESC','ASC'=>'ASC');
//Sorting options...
if($_REQUEST['sort']) $order_column = $sortOptions[$_REQUEST['sort']];
if($_REQUEST['order']) $order = $orderWays[$_REQUEST['order']];
$order_column=$order_column?$order_column:'id';
$order=$order?$order:'DESC';
$order_by=' ORDER BY '.$order_column.' '.$order.' ';

$total=db_count('SELECT count(*) '.$from.' '.$where);
$pagelimit=$thisuser->getPageLimit();
$pagelimit=$pagelimit?$pagelimit:PAGE_LIMIT; //true default...if all fails.
$pagelimit=10000000;
$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;
$pageNav=new Pagenate($total,$page,$pagelimit);
$pageNav->setURL('survey.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));
$query="$select $from $where $order_by LIMIT ".$pageNav->getStart().",".$pageNav->getLimit();
$replies = db_query($query);
$showing=db_num_rows($replies)?$pageNav->showing():'';
$results_type=($search)?'Search Results':'Notes';
$negorder=$order=='DESC'?'ASC':'DESC'; //Negate the sorting..
?>
    
<div align="left" style="display:none;">
    	<form action="knowledge.php" method="GET" ><input type='hidden' name='a' value='search'>
    		Search for:&nbsp;<input type="text" name="query" value="<?=Format::htmlchars($_REQUEST['query'])?>">
    		Account
    		<select name="client_id"><option value=0>All Accounts</option> <?=getAccountList();?></select>
    		&nbsp;<input type="submit" name="search" class="button" value="GO">
    	</form>
</div>
<div class="msg" style="padding:10px 5px;"><?=$title?>&nbsp;<?=$showing?></div>
<table width="100%" border="0" cellspacing=1 cellpadding=2>
	<tr><td>
     	<table border="0" cellspacing=0 cellpadding=2 class="dtable" align="center" width="100%">
        	<tr style="display:none;">
	        	<th><a href="survey.php?a=<?=$_REQUEST['a']?>&sort=ticketID&order=<?=$negorder?><?=$qstr?>" title="Sort By TicketID <?=$negorder?>">TicketID</a></th>
	        	<th><a href="survey.php?a=<?=$_REQUEST['a']?>&sort=client_company&order=<?=$negorder?><?=$qstr?>" title="Sort By Client Name <?=$negorder?>">Client Name</a></th>
	        	<? if($_REQUEST['a']!='pending') { ?><th>Rating</th><th>Comments</th><? }?>
	        	<th><a href="survey.php?sort=sent&order=<?=$negorder?><?=$qstr?>" title="Sort By Sent Date <?=$negorder?>">Sent On</a></th>
	        	<th><a href="survey.php?sort=reviewed&order=<?=$negorder?><?=$qstr?>" title="Sort By Reviewed Date <?=$negorder?>">Reviewed On</a></th>
        	</tr>
        	<tr>
	        	<th>TicketID</th><th>Client Name</th><? if($_REQUEST['a']!='pending') { ?><th>Rating</th><th>Comments</th><? }?><th>Sent On</th><th>Reviewed On</th>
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
           			<tr class="<?=$class?>" id="<?=$row['ticketID']?>">
               			<td><?=Format::htmlchars($row['ticketID'])?></td>
               			<td><?=Format::htmlchars($row['client_company'])?></td>
               			<? if($_REQUEST['a']!='pending') { ?><td><?=Format::htmlchars($rating[$row['radio']])?></td><td><?=Format::htmlchars($row['textarea']?$row['textarea']:'-')?></td><? }?>
               			<td><?=$row['sent']?></td>
               			<td><?=$row['reviewed']?></td>
           			</tr>
            <?
            		$class = ($class =='row2') ?'row1':'row2';
            } //end of while.

        	else: //nothin' found!! ?> 

            <tr class="<?=$class?>"><td colspan=6 align="center"><b>Query returned 0 results</b></td></tr>

        	<?
        	endif;
			?>

    	</table>
   	</td></tr>
	<tr style="display:none;"><td style="padding-left:20px"> Page:<?=$pageNav->getPageLinks()?></td></tr>
</table>