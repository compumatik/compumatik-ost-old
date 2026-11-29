<?php
if(!defined('OSTCLIENTINC') || !is_object($thisclient) || !$thisclient->isValid()) die('Kwaheri');

//Get ready for some deep shit.
$qstr='&'; //Query string collector
$status=null;
if($_REQUEST['status']) { //Query string status has nothing to do with the real status used below.
    $qstr.='status='.urlencode($_REQUEST['status']);
    //Status we are actually going to use on the query...making sure it is clean!
    switch(strtolower($_REQUEST['status'])) {
     case 'open':
     case 'closed':
        $status=$_REQUEST['status'];
        break;
     default:
        $status=''; //ignore
    }
}

//Restrict based on email of the user...STRICT!
//olfak
//if(getStaffLevel($thisclient->getEmail()) && $home) $qwhere = ' WHERE (ticket.client_id IN ("'.str_replace(',', '","', getStaffLevel($thisclient->getEmail())).'") OR ticket.email='.db_input($thisclient->getEmail()).')';
if(getStaffLevel($thisclient->getEmail()) && $_GET['company']) $qwhere = ' WHERE (ticket.client_id IN ("'.str_replace(',', '","', getStaffLevel($thisclient->getEmail())).'") OR ticket.email='.db_input($thisclient->getEmail()).')';
else $qwhere = ' WHERE email='.db_input($thisclient->getEmail());

//olfak
if($_REQUEST['query']) {
	$queryterm = db_real_escape(trim($_REQUEST['query'])); // was raw: SQL injection from the client search box
	/*
                            " OR note.title LIKE '%$queryterm%'".

                            " OR client.account_name LIKE '%$queryterm%'".

                            " OR client.address LIKE '%$queryterm%'".

                            " OR MATCH(message.message)   AGAINST('$queryterm')".

                            " OR MATCH(response.response) AGAINST('$queryterm')".
	*/
	$qwhere.=" AND ( ticket.email LIKE '%$queryterm%'".

                            " OR ticket.name LIKE '%$queryterm%'".

                            " OR ticket.subject LIKE '%$queryterm%'".

                            " OR ticket.ticket_id LIKE '%$queryterm%'".

                            " OR ticket.ticketID LIKE '%$queryterm%'".

             " ) ";
}


//STATUS
if($status){
    $qwhere.=' AND status='.db_input($status);    
}
//Admit this crap sucks...but who cares??
$sortOptions=array('date'=>'ticket.created','ID'=>'ticketID','pri'=>'priority_id','dept'=>'dept_name');
$orderWays=array('DESC'=>'DESC','ASC'=>'ASC');

//Sorting options...
if($_REQUEST['sort']) {
    $order_by =$sortOptions[$_REQUEST['sort']];
}
if($_REQUEST['order']) {
    $order=$orderWays[$_REQUEST['order']];
}
if($_GET['limit']){
    $qstr.='&limit='.urlencode($_GET['limit']);
}

$order_by=$order_by?$order_by:'ticket.created';
//$order_by=$order_by?$order_by:'ticket.status';
//$order=$order?$order:'DESC';
$order=($order?$order:'DESC');
$pagelimit=(isset($_GET['limit']) && (int)$_GET['limit']>0)?min((int)$_GET['limit'],200):PAGE_LIMIT;
$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;

$qselect = 'SELECT ticket.ticket_id,ticket.ticketID,ticket.dept_id,isanswered,ispublic,subject,name,email '.
           ',dept_name,status,source,priority_id ,ticket.created ';
$qfrom=' FROM '.TICKET_TABLE.' ticket LEFT JOIN '.DEPT_TABLE.' dept ON ticket.dept_id=dept.dept_id ';
//Pagenation stuff....wish MYSQL could auto pagenate (something better than limit)
$total=db_count('SELECT count(*) '.$qfrom.' '.$qwhere);
$pageNav=new Pagenate($total,$page,$pagelimit);
$pageNav->setURL('view.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));

//olfak
if(getStaffLevel($thisclient->getEmail()) && $home) $pageNav->setURL('index.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']).'&company='.urlencode($_GET['company']));
elseif($_GET['company']) $pageNav->setURL('tickets.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']).'&company='.urlencode($_GET['company']));
else $pageNav->setURL('tickets.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));

//Ok..lets roll...create the actual query
$qselect.=' ,count(attach_id) as attachments ';
$qfrom.=' LEFT JOIN '.TICKET_ATTACHMENT_TABLE.' attach ON  ticket.ticket_id=attach.ticket_id ';
$qgroup=' GROUP BY ticket.ticket_id';
$query="$qselect $qfrom $qwhere $qgroup ORDER BY ticket.status ASC, $order_by $order LIMIT ".$pageNav->getStart().",".$pageNav->getLimit();
//echo $query;
$tickets_res = db_query($query);
$showing=db_num_rows($tickets_res)?$pageNav->showing():"";
$results_type=($status)?ucfirst($status).' Tickets':' '.($home && $_GET['company']?'All':'My').' Tickets';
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
<div style="margin: 10px 0 60px 0;">

    <form action="<?=getStaffLevel($thisclient->getEmail()) && $home ? 'index.php' : 'tickets.php';?>" method="get">
    <input type="hidden" name="a" value="search">
    <input type="hidden" name="company" value="<?=htmlspecialchars($_GET['company'] ?? '')?>">
    <table>
        <tr>
            <td>Query: </td>
            <td><input type="text" id="query" name="query" size=30 value="<?=Format::htmlchars($_REQUEST['query'])?>"></td>
            <td><input type="submit" name="basic_search" class="button" value="Search"></td>
        </tr>
    </table>
    </form><br />
    
 <table width="100%" border="0" cellspacing=0 cellpadding=0 align="center">
    <tr>
        <td width="60%" class="msg"><?=$showing?>&nbsp;&nbsp;<?=$results_type?></td>
        <td nowrap >
            <a href="view.php?status=open&company=<?=urlencode($_GET['company'] ?? '')?>"><img src="images/view_open_btn.gif" alt="View Open" border=0></a>            
            <a href="view.php?status=closed&company=<?=urlencode($_GET['company'] ?? '')?>"><img src="images/view_closed_btn.gif" alt="View Closed" border=0></a>            
            <a href=""><img src="images/refresh_btn.gif" alt="Refresh" border=0></a>
        </td>
    </tr>
 </table>
 <table width="100%" border="0" cellspacing=0 cellpadding=2>
    <tr><td>
     <table width="100%" border="0" cellspacing=0 cellpadding=2 class="tgrid" align="center">
        <tr>
	        <th width="70" nowrap><a href="<?=getStaffLevel($thisclient->getEmail()) && $home ? 'index.php' : 'tickets.php';?>?sort=ID&order=<?=$negorder?><?=$qstr?>&company=<?=urlencode($_GET['company'] ?? '')?>" title="Sort By Ticket ID <?=$negorder?>">Ticket #</a>
                <? /*olfak ?><a href="view.php?sort=ID&order=<?=$negorder?><?=$qstr?>" title="Sort By Ticket ID <?=$negorder?>">Ticket #</a><? */ ?>
            </th>
	        <th width="100"><a href="<?=getStaffLevel($thisclient->getEmail()) && $home ? 'index.php' : 'tickets.php';?>?sort=date&order=<?=$negorder?><?=$qstr?>&company=<?=urlencode($_GET['company'] ?? '')?>" title="Sort By Date <?=$negorder?>">Create Date</a>
                <? /*olfak ?><a href="view.php?sort=date&order=<?=$negorder?><?=$qstr?>" title="Sort By Date <?=$negorder?>">Create Date</a><? */ ?>
            </th>
	        <th width="100">Department</th>
            <th width="60">Status</th>
            <th width="240">Subject</th>
            <? /*olfak ?><th width="150"><a href="<?=getStaffLevel($thisclient->getEmail()) && $home ? 'index.php' : 'tickets.php';?>?sort=dept&order=<?=$negorder?><?=$qstr?>" title="Sort By Category <?=$negorder?>">Department</a>
                <a href="view.php?sort=dept&order=<?=$negorder?><?=$qstr?>" title="Sort By Category <?=$negorder?>" style="display:none;">Department</a></th><? */ ?>
            <th width="150">Email</th>
        </tr>
        <?
        $class = "row1";
        $total=0;

        if($tickets_res && ($num=db_num_rows($tickets_res))):
            $defaultDept=Dept::getDefaultDeptName();
            
            $sql_olfak='SELECT dept_id,dept_name,dept_color FROM '.DEPT_TABLE;
            $fetch_olfak = db_query($sql_olfak);
			$depts_olfak = array();
            while (list($deptId_olfak,$deptName_olfak,$deptColor_olfak) = db_fetch_row($fetch_olfak)){
                $depts_olfak[$deptId_olfak]['name'] = $deptName_olfak;
                $depts_olfak[$deptId_olfak]['color'] = $deptColor_olfak;
            }
            
            
            while ($row = db_fetch_array($tickets_res)) {
                $dept=$row['ispublic']?$row['dept_name']:$defaultDept; //Don't show hidden/non-public depts.
                $subject=Format::htmlchars(Format::truncate($row['subject'],40));
                $ticketID=$row['ticketID'];
                if($row['isanswered'] && !strcasecmp($row['status'],'open')) {
                    $subject="<b>$subject</b>";
                    $ticketID="<b>$ticketID</b>";
                }
                ?>
            <tr class="<?=$class?> " id="<?=$row['ticketID']?>">
                <td align="center" title="<?=$row['email']?>" nowrap>
                    <a class="Icon <?=strtolower($row['source'])?>Ticket" title="<?=$row['email']?>" href="view.php?id=<?=$row['ticketID']?>">
                        <?=$ticketID?></a></td>
                <td nowrap>&nbsp;<?=Format::db_date($row['created'])?></td>
                <td nowrap style="<?=$depts_olfak[$row['dept_id']]['color']?'background-color:'.$depts_olfak[$row['dept_id']]['color'].';':''?> border:1x solid #CCC;"><?=Format::truncate($row['dept_name'],30)?></td>
                <td <?=strtolower($row['status']=='open'?' style="background:#99CC00; color:#FFF;"':' style="background:#FF0000; color:#FFF;"')?>>&nbsp;<?=ucfirst($row['status'])?></td>
                <td>&nbsp;<a href="view.php?id=<?=$row['ticketID']?>"><?=$subject?></a>
                    &nbsp;<?=$row['attachments']?"<span class='Icon file'>&nbsp;</span>":''?></td>
                <? /*olfak ?><td nowrap>&nbsp;<?=Format::truncate($dept,30)?></td><? */ ?>
                <td>&nbsp;<?=Format::truncate($row['email'],40)?></td>
            </tr>
            <?
            $class = ($class =='row2') ?'row1':'row2';
            } //end of while.
        else: //not tickets found!! ?> 
            <? /*olfak ?><tr class="<?=$class?>"><td colspan=7><b>NO tickets found.</b></td></tr><? */ ?>
            <tr class="<?=$class?>"><td colspan=6><b>No tickets found.</b></td></tr>
        <?
        endif; ?>
     </table>
    </td></tr>
    <tr><td>
    <?
    if($num>0 && $pageNav->getNumPages()>1){ //if we actually had any tickets returned?>
     <tr><td style="text-align:left;padding-left:20px">page:<?=$pageNav->getPageLinks()?>&nbsp;</td></tr>
    <?}?>
 </table>
</div>
<?
