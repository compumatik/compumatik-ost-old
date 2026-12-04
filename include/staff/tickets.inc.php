<?php

if(!defined('OSTSCPINC') || !@$thisuser->isStaff()) die('Access Denied');


//Get ready for some deep shit..(I admit..this could be done better...but the shit just works... so shutup for now).


$msg = $_GET['msg'] ? Format::htmlchars($_GET['msg']) : ''; // escaped: was echoed raw (XSS)
$_GET['msg'] = '';


$qstr='&'; //Query string collector

if($_REQUEST['status']) { //Query string status has nothing to do with the real status used below; gets overloaded.

    $qstr.='status='.urlencode($_REQUEST['status']);

}



//See if this is a search

$search=$_REQUEST['a']=='search'?true:false;

$searchTerm='';

//make sure the search query is 3 chars min...defaults to no query with warning message

if($search) {

  $searchTerm=$_REQUEST['query'];

  if( ($_REQUEST['query'] && strlen($_REQUEST['query'])<3) 

      || (!$_REQUEST['query'] && isset($_REQUEST['basic_search'])) ){ //Why do I care about this crap...

      $search=false; //Instead of an error page...default back to regular query..with no search.

      $errors['err']='Search term must be more than 3 chars';

      $searchTerm='';

  }

}

$showoverdue=$showanswered=$showfeedback=false;

$staffId=0; //Nothing for now...TODO: Allow admin and manager to limit tickets to single staff level.

//Get status we are actually going to use on the query...making sure it is clean!

$status=null;

//olfak
if($thisuser->isHimself()) $staffId=$thisuser->getId();

switch(strtolower($_REQUEST['status'])){ //Status is overloaded

    case 'open':

        $status='open';

        break;

    case 'closed':

        $status='closed';

        break;

    case 'snoozed': // Modern look: tickets hidden until later
        $status='open';
        $showsnoozed=true;
        $results_type='Snoozed Tickets';
        break;

    case 'overdue':

        $status='open';

        $showoverdue=true;

        $results_type='Overdue Tickets';

        break;

    case 'assigned':

        //$status='Open'; //

        $staffId=$thisuser->getId();

        break;

    case 'unassigned':

        $status='Open';

        $staffId=0;

        $showanswered=true;
		
		$showunassigned=true;

        break;

    case 'answered':

        $status='open';

        $showanswered=true;

        $results_type='Answered Tickets';

        break;

    default:

        if(!$search) $status='open';

        if($_REQUEST['a']=='feedback')  {
			$status='open';
        	$showfeedback=true;
        	$results_type='Feedback Received';
		}

}



// This sucks but we need to switch queues on the fly! depending on stats fetched on the parent.

if($stats) { 

    if(!$stats['open'] && (!$status || $status=='open')){

        if(!$cfg->showAnsweredTickets() && $stats['answered']) {

             $status='open';

             $showanswered=true;

             $results_type='Answered Tickets';

        }elseif(!$stats['answered']) { //no open or answered tickets (+-queue?) - show closed tickets.???

            $status='closed';

            $results_type='Closed Tickets';

        }

    }

}



$qwhere ='';

/* DEPTS

   STRICT DEPARTMENTS BASED (a.k.a Categories) PERM. starts the where 

   if dept returns nothing...show only tickets without dept which could mean..none?

   Note that dept selected on search has nothing to do with departments allowed.

   User can also see tickets assigned to them regardless of the ticket's dept.

*/

$depts=$thisuser->getDepts(); //if dept returns nothing...show only tickets without dept which could mean..none...and display an error. huh?

if(!$depts or !is_array($depts) or !count($depts)){

    //if dept returns nothing...show only orphaned tickets (without dept) which could mean..none...and display an error.

    $qwhere =' WHERE ticket.dept_id IN ( 0 ) ';

}else if($thisuser->isadmin()){

    //user allowed acess to all departments.

    $qwhere =' WHERE 1'; // Brain fart...can not thing of a better way other than selecting all depts + 0 ..wasted query in my book?

}else{

    //limited depts....user can access tickets assigned to them regardless of the dept.

    $qwhere =' WHERE (ticket.dept_id IN ('.implode(',',$depts).') OR ticket.staff_id='.$thisuser->getId().')';

}





//STATUS

if($status){

    $qwhere.=' AND ticket.status='.db_input(strtolower($status));    

}



//Sub-statuses Trust me!

if($staffId && ($staffId==$thisuser->getId())) { //Staff's assigned tickets.

    $results_type='Assigned Tickets';

    $qwhere.=' AND ticket.staff_id='.db_input($staffId);
	
	if(!$status) $qwhere.=' AND ticket.status='.db_input('open');   

}elseif(!$staffId && $showunassigned) { //Staff's unassigned tickets.

    $results_type='Unassigned Tickets';

    $qwhere.=' AND ticket.staff_id=0 ';    

}elseif($showfeedback) { //feedback received

    $results_type='Feedback Received';
	
	$qwhere.=' AND working_status=13 '; 

}elseif($showoverdue) { //overdue

    $qwhere.=' AND isoverdue=1 ';

}elseif($showanswered) { ////Answered

    $qwhere.=' AND isanswered=1 ';

}elseif(!$search && !$cfg->showAnsweredTickets() && !strcasecmp($status,'open')) {

    $qwhere.=' AND isanswered=0 ';

}

 



// Modern look: snoozed tickets stay out of the lists until their time; ?ws= filters on Work Status
$cm_modern = defined('UI_MODERN') && UI_MODERN;
if($cm_modern) {
    require_once(INCLUDE_DIR.'class.cmfeatures.php');
    if(!empty($showsnoozed))
        $qwhere.=CM::sqlOnlySnoozed();
    elseif(!$search && !strcasecmp((string)$status,'open'))
        $qwhere.=CM::sqlNotSnoozed();
    if(!empty($_REQUEST['ws']) && ctype_digit((string)$_REQUEST['ws'])) {
        $qwhere.=' AND ticket.working_status='.(int)$_REQUEST['ws'];
        $qstr.='&ws='.(int)$_REQUEST['ws'];
    }
}
//Show assigned?? Admin can not be limited. Dept managers see all tickets within the dept.

if(!$cfg->showAssignedTickets() && !$thisuser->isadmin()) {

    $qwhere.=' AND (ticket.staff_id=0 OR ticket.staff_id='.db_input($thisuser->getId()).' OR dept.manager_id='.db_input($thisuser->getId()).') ';

}





//Search?? Somebody...get me some coffee 

$deep_search=false;

if($search):

    $qstr.='&a='.urlencode($_REQUEST['a']);

    $qstr.='&t='.urlencode($_REQUEST['t']);

    if(isset($_REQUEST['advance_search'])){ //advance search box!

        $qstr.='&advance_search=Search';

    }



    //query

    if($searchTerm){

        $qstr.='&query='.urlencode($searchTerm);

        $queryterm=db_real_escape($searchTerm,false); //escape the term ONLY...no quotes.

        if(is_numeric($searchTerm)){

            $qwhere.=" AND ticket.ticketID LIKE '$queryterm%'";

        }elseif(strpos($searchTerm,'@') && Validator::is_email($searchTerm)){ //pulling all tricks!

            $qwhere.=" AND ticket.email='$queryterm'";

        }else{//Deep search!

            //This sucks..mass scan! search anything that moves! 

            

            $deep_search=true;

            if($_REQUEST['stype'] && $_REQUEST['stype']=='FT') { //Using full text on big fields.

                /*olfak
				$qwhere.=" AND ( ticket.email LIKE '%$queryterm%'".

                            " OR ticket.name LIKE '%$queryterm%'".

                            " OR ticket.subject LIKE '%$queryterm%'".

                            " OR note.title LIKE '%$queryterm%'".

                            " OR MATCH(message.message)   AGAINST('$queryterm')".

                            " OR MATCH(response.response) AGAINST('$queryterm')".

                            " OR MATCH(note.note) AGAINST('$queryterm')".

                            ' ) ';*/

                $qwhere.=" AND ( ticket.email LIKE '%$queryterm%'".

                            " OR ticket.name LIKE '%$queryterm%'".

                            " OR ticket.subject LIKE '%$queryterm%'".

                            " OR note.title LIKE '%$queryterm%'".

                            " OR client.account_name LIKE '%$queryterm%'".

                            //olfak" OR client.address LIKE '%$queryterm%'".

                            " OR MATCH(message.message)   AGAINST('$queryterm')".

                            " OR MATCH(response.response) AGAINST('$queryterm')".

                            ' ) ';

            }else{
				
				/*olfak
                $qwhere.=" AND ( ticket.email LIKE '%$queryterm%'".

                            " OR ticket.name LIKE '%$queryterm%'".

                            " OR ticket.subject LIKE '%$queryterm%'".

                            " OR message.message LIKE '%$queryterm%'".

                            " OR response.response LIKE '%$queryterm%'".

                            " OR note.note LIKE '%$queryterm%'".

                            " OR note.title LIKE '%$queryterm%'".

                            ' ) ';
							
							
							*/
				

                $qwhere.=" AND ( ticket.email LIKE '%$queryterm%'".

                            " OR ticket.name LIKE '%$queryterm%'".

                            " OR ticket.subject LIKE '%$queryterm%'".

                            " OR message.message LIKE '%$queryterm%'".

                            " OR response.response LIKE '%$queryterm%'".

                            " OR note.title LIKE '%$queryterm%'".

                            " OR client.account_name LIKE '%$queryterm%'".

                            //olfak" OR client.address LIKE '%$queryterm%'".

                            ' ) ';

            }

        }

    }

    //account
    if($_REQUEST['client_id'] && $_REQUEST['client_id']!='any') {
        $qwhere.=' AND ticket.client_id='.db_input($_REQUEST['client_id']);
        $qstr.='&client_id='.urlencode($_REQUEST['client_id']);
    }

    //staff
    if($_REQUEST['staff_id'] && $_REQUEST['staff_id']!='any') {
        $qwhere.=' AND ticket.staff_id='.db_input($_REQUEST['staff_id']);
        $qstr.='&staff_id='.urlencode($_REQUEST['staff_id']);
    }

    //department

    if($_REQUEST['dept'] && ($thisuser->isadmin() || in_array($_REQUEST['dept'],$thisuser->getDepts()))) {

    //This is dept based search..perm taken care above..put the sucker in.

        if(substr($_REQUEST['dept'], 0, 1)=='n') $qwhere.=' AND ticket.dept_id<>'.db_input(substr($_REQUEST['dept'], 1));
		else $qwhere.=' AND ticket.dept_id='.db_input($_REQUEST['dept']);

        $qstr.='&dept='.urlencode($_REQUEST['dept']);

    }

    //dates

    //olfak$startTime  =($_REQUEST['startDate'] && (strlen($_REQUEST['startDate'])>=8))?strtotime($_REQUEST['startDate']):0;
    $startTime  =($_REQUEST['startDate'] && (strlen($_REQUEST['startDate'])>=8))?strtotime($_REQUEST['startDate']):strtotime('-1 year');

    $endTime    =($_REQUEST['endDate'] && (strlen($_REQUEST['endDate'])>=8))?strtotime($_REQUEST['endDate']):0;

    if( ($startTime && $startTime>time()) or ($startTime>$endTime && $endTime>0)){

        $errors['err']='Entered date span is invalid. Selection ignored.';

        $startTime=$endTime=0;

    }else{

        //Have fun with dates.

        if($startTime){

            $qwhere.=' AND ticket.created>=FROM_UNIXTIME('.$startTime.')';

            $qstr.='&startDate='.urlencode($_REQUEST['startDate']);

                        

        }

        if($endTime){

            $qwhere.=' AND ticket.created<=FROM_UNIXTIME('.$endTime.')';

            $qstr.='&endDate='.urlencode($_REQUEST['endDate']);

        }

}



endif;



//I admit this crap sucks...but who cares??

$sortOptions=array('date'=>'ticket.created','ID'=>'ticketID','pri'=>'priority_urgency','dept'=>'dept_name','from'=>'client.account_name');

$orderWays=array('DESC'=>'DESC','ASC'=>'ASC');



//Sorting options...

if($_REQUEST['sort']) {

    $order_by = ' FIELD(ticket.status, "open", "closed"),'.$sortOptions[$_REQUEST['sort']];

}

if($_REQUEST['order']) {

    $order=''.$orderWays[$_REQUEST['order']];

}

if($_GET['limit']){

    $qstr.='&limit='.urlencode($_GET['limit']);

}

if(!$order_by && $showanswered) {

    $order_by='ticket.status ASC, ticket.lastresponse DESC, ticket.created'; //No priority sorting for answered tickets.

}elseif(!$order_by && !strcasecmp($status,'closed')){

    $order_by='ticket.closed DESC, ticket.created'; //No priority sorting for closed tickets.

}





//$order_by =$order_by?$order_by:'ticket.status ASC, priority_urgency, effective_date DESC, ticket.created';
$order_by =$order_by?$order_by:'ticket.created';

$order=$order?$order:'DESC';

$pagelimit=$_GET['limit']?$_GET['limit']:$thisuser->getPageLimit();

$pagelimit=$pagelimit?$pagelimit:PAGE_LIMIT; //true default...if all fails.

$page=($_GET['p'] && is_numeric($_GET['p']))?$_GET['p']:1;





$qselect = 'SELECT DISTINCT ticket.ticket_id,ticketID,ticket.dept_id,ticket.staff_id,ticket.client_id,ticket.email,ticket.subject,ticket.working_status,ticket.flatrate,name,dept_name,dept_color,ticket.status,ticket.source,ticket.isoverdue,ticket.isanswered,ticket.created,ticket.lastmessage,ticket.lastresponse,client.account_name,pri.* ';

$qfrom=' FROM '.TICKET_TABLE.' ticket '.

       ' LEFT JOIN '.DEPT_TABLE.' dept ON ticket.dept_id=dept.dept_id ';
	
//olfak
$qfrom.=' LEFT JOIN '.CLIENT_TABLE.' client ON ticket.client_id=client.client_id ';



if($search && $deep_search) {

    $qfrom.=' LEFT JOIN '.TICKET_MESSAGE_TABLE.' message ON (ticket.ticket_id=message.ticket_id )';

    $qfrom.=' LEFT JOIN '.TICKET_RESPONSE_TABLE.' response ON (ticket.ticket_id=response.ticket_id )';

    $qfrom.=' LEFT JOIN '.TICKET_NOTE_TABLE.' note ON (ticket.ticket_id=note.ticket_id )';

}



$qgroup=($search && $deep_search) ? ' GROUP BY ticket.ticket_id' : '';

//get ticket count based on the query so far..

// dept/client joins are on primary keys (1 row max), so a plain COUNT(*) is exact unless the
// deep-search joins (messages/responses/notes) are present and multiply rows.
if($search && $deep_search)
    $total=db_count("SELECT count(DISTINCT ticket.ticket_id) $qfrom $qwhere");
elseif(!preg_match('/\b(dept|client)\./', $qwhere))
    $total=db_count("SELECT count(*) FROM ".TICKET_TABLE." ticket $qwhere"); // joins not needed to count
else
    $total=db_count("SELECT count(*) $qfrom $qwhere");

//pagenate

$pageNav=new Pagenate($total,$page,$pagelimit);

$pageNav->setURL('tickets.php',$qstr.'&sort='.urlencode($_REQUEST['sort']).'&order='.urlencode($_REQUEST['order']));

//

//Ok..lets roll...create the actual query

//ADD attachment,priorities and lock crap

// Attachments count and active lock as per-row subqueries: avoids GROUP BY over the whole
// ticket table (was ~1.8s for the Closed / All lists, now a few ms).
$qselect.=' ,(SELECT COUNT(*) FROM '.TICKET_ATTACHMENT_TABLE.' attach WHERE attach.ticket_id=ticket.ticket_id) as attachments'.
          ' ,(SELECT MAX(tlock.lock_id) FROM '.TICKET_LOCK_TABLE.' tlock WHERE tlock.ticket_id=ticket.ticket_id AND tlock.expire>NOW()) as lock_id'.
          ' ,IF(ticket.reopened is NULL,ticket.created,ticket.reopened) as effective_date';

$qfrom.=' LEFT JOIN '.TICKET_PRIORITY_TABLE.' pri ON ticket.priority_id=pri.priority_id ';



if($search && $deep_search) {
    $query="$qselect $qfrom $qwhere $qgroup ORDER BY $order_by $order LIMIT ".$pageNav->getStart().",".$pageNav->getLimit();
} else {
    // Two steps: sort only the ticket ids (narrow + fast), then load the full rows of this page.
    $page_ids = array();
    $ids_res = db_query("SELECT ticket.ticket_id $qfrom $qwhere ORDER BY $order_by $order, ticket.ticket_id DESC LIMIT ".$pageNav->getStart().",".$pageNav->getLimit());
    while($ids_res && ($idrow = db_fetch_row($ids_res))) $page_ids[] = (int)$idrow[0];
    $page_ids = $page_ids ? implode(',', $page_ids) : '0';
    $query="$qselect $qfrom WHERE ticket.ticket_id IN ($page_ids) ORDER BY FIELD(ticket.ticket_id, $page_ids)";
}

//olfakecho $query;

$tickets_res = db_query($query);

$showing=db_num_rows($tickets_res)?$pageNav->showing():"";

if(!$results_type) {

    $results_type=($search)?'Search Results':ucfirst($status).' Tickets';

}

$negorder=$order=='DESC'?'ASC':'DESC'; //Negate the sorting..



//Permission  setting we are going to reuse.

$canDelete=$canClose=false;

$canDelete=$thisuser->canDeleteTickets();

$canClose=$thisuser->canCloseTickets();

$basic_display=!isset($_REQUEST['advance_search'])?true:false;



//YOU BREAK IT YOU FIX IT.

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



<table width="100%" cellpadding="2" cellspacing="0" border="0">

    <tr><td colspan="2" width="100%" valign="top" style="padding-bottom:10px;">
    
    
    	
        <?php include('dashboard.tech.inc.php'); ?>
        
        
        
        
        <?php if(!$_REQUEST['status'] || $_REQUEST['status']=='assigned') { 
		$special = db_query('SELECT t.ticket_id, t.ticketID, t.specialnote, c.account_name FROM '.TICKET_TABLE.' t, '.CLIENT_TABLE.' c WHERE t.client_id = c.client_id AND t.status = "open" AND t.specialnote <> "" AND t.staff_id = "'.$thisuser->getId().'" ');
		$i = 0;
		while (list($ticket_id, $ticketID, $specialnote, $account_name) = db_fetch_row($special)){
			$i++;
			if($i==1) echo '<table width="100%" class="ost-notes" style="border:1px solid #CCC; margin-top:5px;">';
		?>
        <tr>
        	<td align="left" width="100" style="color:#069"><nobr>&nbsp;<a href="tickets.php?id=<?=$ticket_id?>" title="<?=$ticketID?>">Ticket: <?=$ticketID?></a></nobr></td>
        	<td align="left" width="150" style="color:#069"><strong><?=$account_name?></strong></td>
        	<td align="left" style="color:#F00;">Special Notes: <?=$specialnote?></td>
        </tr>
        <?php }
		if($i==1) echo '</table>';
		} ?>
        
    </td></tr>
 
</table>



<!-- SEARCH FORM START -->

<?php if (defined('UI_MODERN') && UI_MODERN) { ?>
<div id='basic' class="ost-search" style="display:<?=$basic_display?'block':'none'?>">
    <form action="tickets.php" method="get" role="search">
        <input type="hidden" name="a" value="search">
        <label for="query" class="ost-sr">Search tickets</label>
        <input type="text" id="query" name="query" placeholder="Search tickets: number, subject, client, email&hellip;" value="<?=Format::htmlchars($_REQUEST['query'] ?? '')?>">
        <input type="submit" name="basic_search" class="button ost-primary" value="Search">
        <?php if(!$thisuser->isHimself()){ ?><a href="#" class="ost-link" onClick="showHide('basic','advance'); return false;">Advanced search</a><?php } ?>
    </form>
</div>
<?php } else { ?>
<div id='basic' style="display:<?=$basic_display?'block':'none'?>">

    <form action="tickets.php" method="get">

    <input type="hidden" name="a" value="search">

    <table>

        <tr>

            <td>Query: </td>

            <td><input type="text" id="query" name="query" size=30 value="<?=Format::htmlchars($_REQUEST['query'])?>"></td>

            <td><input type="submit" name="basic_search" class="button" value="Search">

             <?php if(!$thisuser->isHimself()){ //olfak ?>&nbsp;[<a href="#" onClick="showHide('basic','advance'); return false;">Advanced</a>]<?php } ?></td>

        </tr>

    </table>

    </form>

</div>
<?php } // Classic quick search ?>

<?php if(!$thisuser->isHimself()){  //olfak ?>
<div id='advance' style="display:<?=$basic_display?'none':'block'?>">

 <form action="tickets.php" method="get">

 <input type="hidden" name="a" value="search">

  <table>

    <tr>

        <td>Query: </td><td><input type="text" id="query" name="query" value="<?=Format::htmlchars($_REQUEST['query'])?>"></td>

        <td>Dept:</td>

        <td><select name="dept"><option value=0>All Departments</option>

            <?

                //Showing only departments the user has access to...

                $sql='SELECT dept_id,dept_name,dept_color FROM '.DEPT_TABLE;

                if(!$thisuser->isadmin())

                    $sql.=' WHERE dept_id IN ('.implode(',',$thisuser->getDepts()).')';

                

                $depts= db_query($sql);
				
				$temp = '';

                while (list($deptId,$deptName) = db_fetch_row($depts)){

                $selected = ($_GET['dept']==$deptId)?'selected':''; 

                $selected2 = ($_GET['dept']=='n'.$deptId)?'selected':''; ?>

                <option value="<?=$deptId?>"<?=$selected?>><?=$deptName?></option>
                <?php $temp .= '<option value="n'.$deptId.'" '.$selected2.'>NOT IN '.$deptName.'</option>'; ?>

            <?

            } echo $temp;?>

            </select>

        </td>

        <td>Status is:</td><td>

    

        <select name="status">

            <option value='any' selected >Any status</option>

            <option value="open" <?=!strcasecmp($_REQUEST['status'],'Open')?'selected':''?>>Open</option>

            <option value="overdue" <?=!strcasecmp($_REQUEST['status'],'overdue')?'selected':''?>>Overdue</option>

            <option value="closed" <?=!strcasecmp($_REQUEST['status'],'Closed')?'selected':''?>>Closed</option>

        </select>

        </td>

     </tr>

    </table>
    
    <div>
    	 Assigned Staff: <select name="staff_id"><option value='any' selected >Any</option><?=getStaffList($_REQUEST['staff_id'])?></select>
         &nbsp;&nbsp;&nbsp;<!-- -->
         Account/Client:<select name="client_id"><option value='any' selected >Any</option><?=getAccountList($_REQUEST['client_id'])?></select>
    </div>

    <div>

        Date Span:

        &nbsp;From&nbsp;<input id="sd" name="startDate" value="<?=Format::htmlchars($_REQUEST['startDate'])?>" 

                onclick="event.cancelBubble=true;calendar(this);" autocomplete=OFF>

            <a href="#" onclick="event.cancelBubble=true;calendar(getObj('sd')); return false;"><img src='images/cal.png'border=0 alt=""></a>

            &nbsp;&nbsp; to &nbsp;&nbsp;

            <input id="ed" name="endDate" value="<?=Format::htmlchars($_REQUEST['endDate'])?>" 

                onclick="event.cancelBubble=true;calendar(this);" autocomplete=OFF >

                <a href="#" onclick="event.cancelBubble=true;calendar(getObj('ed')); return false;"><img src='images/cal.png'border=0 alt=""></a>

            &nbsp;&nbsp;

    </div>

    <table>

    <tr>

       <td>Type:</td>

       <td>       

        <select name="stype">

            <option value="LIKE" <?=(!$_REQUEST['stype'] || $_REQUEST['stype'] == 'LIKE') ?'selected':''?>>Scan (%)</option>

            <option value="FT"<?= $_REQUEST['stype'] == 'FT'?'selected':''?>>Fulltext</option>

        </select>

 



       </td>

       <td>Sort by:</td><td>

        <? 

         $sort=$_GET['sort']?$_GET['sort']:'date';

        ?>

        <select name="sort">

    	    <option value="ID" <?= $sort== 'ID' ?'selected':''?>>Ticket #</option>

            <option value="pri" <?= $sort == 'pri' ?'selected':''?>>Priority</option>

            <option value="date" <?= $sort == 'date' ?'selected':''?>>Date</option>

            <option value="dept" <?= $sort == 'dept' ?'selected':''?>>Dept.</option>

        </select>

        <select name="order">

            <option value="DESC"<?= $_REQUEST['order'] == 'DESC' ?'selected':''?>>Descending</option>

            <option value="ASC"<?= $_REQUEST['order'] == 'ASC'?'selected':''?>>Ascending</option>

        </select>

       </td>

        <td>Results Per Page:</td><td>

        <select name="limit">

        <?

         $sel=$_REQUEST['limit']?$_REQUEST['limit']:15;

         for ($x = 5; $x <= 25; $x += 5) {?>

            <option  value="<?=$x?>" <?=($sel==$x )?'selected':''?>><?=$x?></option>

        <?}?>

        </select>

     </td>

     <td>

     <input type="submit" name="advance_search" class="button" value="Search">

       &nbsp;[ <a href="#" onClick="showHide('advance','basic'); return false;" >Basic</a> ]

    </td>

  </tr>

 </table>

 </form>

</div>
<?php } ?>

<script type="text/javascript">



    var options = {

        script:"ajax.php?api=tickets&f=search&limit=10&",

        varname:"input",

        shownoresults:false,

        maxresults:10,

        callback: function (obj) { document.getElementById('query').value = obj.id; document.forms[0].submit();}

    };

    var autosug = new bsn.AutoSuggest('query', options);

</script>

<!-- SEARCH FORM END -->
<?php if($cm_modern) {
    $cm_views = CM::views($thisuser->getId());
    $cm_curq = CM::cleanViewQuery($_SERVER['QUERY_STRING'] ?? '');
?>
<div class="cm-views" aria-label="Saved views">
    <span class="cm-views-label">My views</span>
    <?php foreach($cm_views as $v) { $on = ($v['query'] === $cm_curq); ?>
        <span class="cm-view<?=$on?' on':''?>"><a href="tickets.php<?=$v['query']!==''?'?'.CM::h($v['query']):''?>"><?=CM::h($v['name'])?></a><button type="button" title="Delete this view" aria-label="Delete view <?=CM::h($v['name'])?>" onclick="cmViewDelete(<?=(int)$v['view_id']?>)">&times;</button></span>
    <?php } ?>
    <button type="button" class="cm-view-add" onclick="cmViewSave()" title="Save the list you see now (filters, search, sorting) as a button here">+ Save this list as a view</button>
    <label class="cm-ws-filter">Work status
        <select onchange="cmWsFilter(this.value)">
            <option value="">All</option>
            <?php $cm_wsr = db_query('SELECT id, description FROM '.STATUS_TABLE.' ORDER BY description ASC');
            while($cm_wsr && ($w = db_fetch_array($cm_wsr))) if($w['id']) echo '<option value="'.(int)$w['id'].'"'.((string)($_REQUEST['ws'] ?? '')===(string)$w['id']?' selected':'').'>'.CM::h($w['description']).'</option>'; ?>
        </select>
    </label>
</div>
<script>
function cmAjax(data, ok){ $.ajax({url:'modern.ajax.php', type:'POST', data:data, dataType:'json',
    success:function(r){ if(r && r.error) alert(r.error); else ok(r); },
    error:function(x){ var m='Request failed'; try{ m=JSON.parse(x.responseText).error||m; }catch(e){} alert(m); }}); }
function cmViewSave(){
    var n = prompt('Name for this view (for example: "Waiting on parts" or "My emergencies"):');
    if(!n) return;
    cmAjax({a:'view_save', name:n, query:location.search.replace(/^\?/,'')}, function(){ location.reload(); });
}
function cmViewDelete(id){ if(confirm('Delete this view?')) cmAjax({a:'view_delete', view_id:id}, function(){ location.reload(); }); }
function cmWsFilter(v){
    var u = new URL(location.href); u.searchParams.delete('p');
    if(v) u.searchParams.set('ws', v); else u.searchParams.delete('ws');
    location.href = u.toString();
}
</script>
<?php } ?>

<div style="margin-bottom:20px">

 <table width="100%" border="0" cellspacing=0 cellpadding=0 align="center">

    <tr>

        <td width="80%" class="msg" >&nbsp;<b><?=$showing?>&nbsp;&nbsp;&nbsp;<?=$results_type?></b></td>

        <td nowrap style="text-align:right;padding-right:20px;">

            <?php if (defined('UI_MODERN') && UI_MODERN) { ?>
            <a href="" class="ost-refresh" title="Refresh the list"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12a9 9 0 1 1-2.64-6.36"></path><polyline points="21 3 21 9 15 9"></polyline></svg>Refresh</a>
            <?php } else { ?>
            <a href=""><img src="images/refresh.gif" alt="Refresh" border=0></a>
            <?php } ?>

        </td>

    </tr>

 </table>

 <table width="100%" border="0" cellspacing=1 cellpadding=2>

    <form action="tickets.php" method="POST" name='tickets' onSubmit="return checkbox_checker(this,1,0);">

    <input type="hidden" name="a" value="mass_process" >

    <input type="hidden" name="status" value="<?=$statusss?>" >

    <tr><td>

       <table width="100%" border="0" cellspacing=0 cellpadding=2 class="dtable" align="center">

        <tr>

            <?if($canDelete || $canClose) {?>

	        <th width="8px">&nbsp;</th>

            <?}?>

	        <th width="70" class="c-fit">

                <a href="tickets.php?a=<?=$_REQUEST['a']?>&sort=ID&order=<?=$negorder?><?=$qstr?>" title="Sort By Ticket ID <?=$negorder?>">Ticket</a></th>

	        <th width="70" class="c-fit">

                <a href="tickets.php?a=<?=$_REQUEST['a']?>&sort=date&order=<?=$negorder?><?=$qstr?>" title="Sort By Date <?=$negorder?>">Date</a></th>

	        <th width="400" class="c-subj">Subject</th>

	        <th width="80" class="c-fit">

                <a href="tickets.php?a=<?=$_REQUEST['a']?>&sort=dept&order=<?=$negorder?><?=$qstr?>" title="Sort By Category <?=$negorder?>">Department</a></th>

	        <th width="70" class="c-fit">

                <a href="tickets.php?a=<?=$_REQUEST['a']?>&sort=pri&order=<?=$negorder?><?=$qstr?>" title="Sort By Priority <?=$negorder?>">Priority</a></th>

            <th width="180" class="c-from"><a href="tickets.php?a=<?=$_REQUEST['a']?>&sort=from&order=<?=$negorder?><?=$qstr?>" title="Sort By Priority <?=$negorder?>">From</a></th>
            
            <th width="70" class="c-fit"><nobr>Total Time</nobr></th>

            <?php // Status column only when the list can mix open and closed tickets (e.g. search)
            $showStatusCol = !preg_match('/ticket\.status\s*=/i', $qwhere);
            if ($showStatusCol) { ?><th width="60" class="c-fit">Status</th><?php } ?>
            
            <th width="130" class="c-fit">Ass. Staff</th>
            
            <th width="130" align="center" class="c-fit"><nobr>Work Status</nobr></th>

        </tr>

        <?

        $class = "row1";

        $total=0;

        if($tickets_res && ($num=db_num_rows($tickets_res))):

            $ticket_rows = array();
            while ($__trow = db_fetch_array($tickets_res)) $ticket_rows[] = $__trow;
            prefetchTotalTimes(array_column($ticket_rows, 'ticket_id'));
            if($cm_modern) {
                $cm_pres = CM::presenceForTickets(array_column($ticket_rows, 'ticket_id'));
                $cm_snz  = CM::snoozeMap(array_column($ticket_rows, 'ticket_id'));
                $cm_tmr  = CM::timerMap(array_column($ticket_rows, 'ticket_id'));
            }
            foreach ($ticket_rows as $row) {

                $tag=$row['staff_id']?'assigned':'openticket';

                $flag=null;

                if($row['lock_id'])

                    $flag='locked';

                elseif($row['staff_id'])

                    $flag='assigned';

                elseif($row['isoverdue'])

                    $flag='overdue';



                $tid=$row['ticketID'];

                $subject = Format::truncate($row['subject'], (defined('UI_MODERN') && UI_MODERN) ? 140 : 40); // Modern: the column is wide

                if(!strcasecmp($row['status'],'open') && !$row['isanswered'] && !$row['lock_id']) {

                    $tid=sprintf('<b>%s</b>',$tid);

                    //$subject=sprintf('<b>%s</b>',Format::truncate($row['subject'],40)); // Making the subject bold is too much for the eye

                }

                ?>

            <tr class="<?=$class?> " id="<?=$row['ticket_id']?>">

                <?if($canDelete || $canClose) {?>

                <td align="center" class="nohover">

                    <input type="checkbox" name="tids[]" value="<?=$row['ticket_id']?>" onClick="highLight(this.value,this.checked);">

                </td>

                <?}?>

                <td align="center" title="<?=$row['email']?>" nowrap>

                  <nobr>&nbsp;<a class="Icon <?=strtolower($row['source'])?>Ticket" title="<?=$row['source']?> Ticket: <?=$row['email']?>" 

                    href="tickets.php?id=<?=$row['ticket_id']?>"><?=$tid?></a>&nbsp;</nobr></td>

                <td align="center" nowrap><?=Format::db_date($row['created'])?></td>

                <td class="c-subj" title="<?=Format::htmlchars($row['subject'])?>"><a <? if($flag) { ?> class="Icon <?=$flag?>Ticket" title="<?=ucfirst($flag)?> Ticket" <? }?> 

                    href="tickets.php?id=<?=$row['ticket_id']?>"><?=$subject?></a>

                    &nbsp;<?=$row['attachments']?"<span class='Icon file'>&nbsp;</span>":''?>
                    <?php if($cm_modern) {
                        echo '<span class="cm-rowchips">';
                        if(!empty($cm_pres[(int)$row['ticket_id']])) echo '<span class="cm-pres-dot" title="Open now: '.CM::h(implode(', ', $cm_pres[(int)$row['ticket_id']])).'">&#128065; '.CM::h(implode(', ', $cm_pres[(int)$row['ticket_id']])).'</span>';
                        foreach(($cm_tmr[(int)$row['ticket_id']] ?? array()) as $__tm) {   // running work timers (live count)
                            $__mine = $__tm[0] == $thisuser->getId();
                            $__ini  = strtoupper(implode('', array_map(function($w){ return mb_substr($w, 0, 1); }, array_slice(preg_split('/\s+/', trim($__tm[1])), 0, 2))));
                            echo '<span class="cm-pill cm-pill-timer cm-pill-sm'.($__mine ? '' : ' cm-pill-timer-other').'" data-start="'.((time() - $__tm[2]) * 1000).'" title="Timer running: '.CM::h($__tm[1] ?: 'a tech').'">&#9201; '
                                .($__mine ? '' : CM::h($__ini).' ').'<span class="cm-up">'.CM::countdown($__tm[2]).'</span></span>';
                        }
                        if(!empty($cm_snz[(int)$row['ticket_id']])) echo '<span class="cm-pill cm-pill-snoozed cm-pill-sm" title="Snoozed">&#9203; '.CM::h(CM::showDb($cm_snz[(int)$row['ticket_id']])).'</span>';
                        echo CM::slaChip($row);
                        echo '</span>';
                    } ?></td>

                <?php if (defined('UI_MODERN') && UI_MODERN) { ?>
                <td nowrap><span class="ost-label" style="background-color:<?=Format::htmlchars($row['dept_color'] ?: '#EEF2F6')?>"><?=Format::truncate($row['dept_name'],30)?></span></td>
                <?php } else { ?>
                <td nowrap style="<?=$row['dept_color']?'background-color:'.$row['dept_color'].';':''?> border:1x solid #CCC;"><?=Format::truncate($row['dept_name'],30)?></td>
                <?php } ?>

                <?php if (defined('UI_MODERN') && UI_MODERN) { ?>
                <td class="nohover"><span class="ost-label" style="background-color:<?=Format::htmlchars($row['priority_color'])?>"><?=$row['priority_desc']?></span></td>
                <?php } else { ?>
                <td class="nohover" align="center" style="background-color:<?=$row['priority_color']?>;"><?=$row['priority_desc']?></td>
                <?php } ?>

                <td nowrap><?=getAccountName($row['client_id'])?'<a href="tickets.php?a=search&query=&dept=n11&status=any&staff_id=any&client_id='.$row['client_id'].'&startDate=&endDate=&stype=LIKE&sort=date&order=DESC&limit=15&advance_search=Search" target="_blank">'.$row['account_name'].'</a>':Format::truncate($row['name'],22,strpos($row['name'],'@'))?>&nbsp;</td>
            
            	<? $timer = getTotalTime($row['ticket_id']);?>
                <td style="position:relative; height:30px; background-color:<?=$timer=='00h 00min'?'#FEE7E7':''?>;">
					<?=$timer?>
                    <?=$row['flatrate']?'<span style="position:absolute; bottom:0; right:0; font-size:9px; font-style:italic; font-weight:bold; color:red; padding: 5px 3px 0 0;">Flatrate</span>':''?>
                </td>
            
            	<?php if ($showStatusCol) { ?><td align="center"><?=strcasecmp($row['status'],'open')?'C':'O'?></td><?php } ?>
            
            	<td><?=getStaffName($row['staff_id'])?>&nbsp;</td>
            
            	<?php if (defined('UI_MODERN') && UI_MODERN) { ?>
            	<td><?php if ($row['working_status']) { ?><span class="ost-label ost-label-strong" style="background:<?=Format::htmlchars(getWorkColor($row['working_status']))?>"><?=getWorkStatus($row['working_status'])?></span><?php } else { ?>-<?php } ?></td>
            	<?php } else { ?>
            	<td align="center" style="color:#FFF; font-weight:bold; background:<?=getWorkColor($row['working_status'])?>"><?=getWorkStatus($row['working_status'])?></td>
            	<?php } ?>

            </tr>

            <?

            $class = ($class =='row2') ?'row1':'row2';

            } //end of while.

        else: //not tickets found!! ?> 

            <tr class="<?=$class?>"><td colspan=<?=$showStatusCol?11:10?>><b>Query returned 0 results.</b></td></tr>

        <?

        endif; ?>

       </table>

    </td></tr>

    <?

    if($num>0){ //if we actually had any tickets returned.

    ?>

        <tr><td style="padding-left:20px">

            <?if($canDelete || $canClose) { ?>

            Select:

                <a href="#" onclick="return select_all(document.forms['tickets'],true)">All</a>&nbsp;

                <a href="#" onclick="return reset_all(document.forms['tickets'])">None</a>&nbsp;

                <a href="#" onclick="return toogle_all(document.forms['tickets'],true)">Toggle</a>&nbsp;

            <?}?>

            page:<?=$pageNav->getPageLinks()?>

        </td></tr>

        <? if($canClose or $canDelete) { ?>

        <tr><td align="center"> <br>

            <?

            $status=$_REQUEST['status']?$_REQUEST['status']:$status;



            //If the user can close the ticket...mass reopen is allowed.

            //If they can delete tickets...they are allowed to close--reopen..etc.

            switch (strtolower($status)) {

                case 'closed': ?>

                    <input class="button" type="submit" name="reopen" value="Reopen"

                        onClick=' return confirm("Are you sure you want to reopen selected tickets?");'>

                    <?

                    break;

                case 'open':

                case 'answered':

                case 'assigned':

                    ?>

                    <input class="button" type="submit" name="overdue" value="Overdue"

                        onClick=' return confirm("Are you sure you want to mark selected tickets overdue/stale?");'>

                    <input class="button" type="submit" name="close" value="Close"

                        onClick=' return confirm("Are you sure you want to close selected tickets?");'>

                    <?

                    break;

                default: //search??

                    ?>

                    <input class="button" type="submit" name="close" value="Close"

                        onClick=' return confirm("Are you sure you want to close selected tickets?");'>

                    <input class="button" type="submit" name="reopen" value="Reopen"

                        onClick=' return confirm("Are you sure you want to reopen selected tickets?");'>

            <?

            }

            if($canDelete) {?>

                <input class="button" type="submit" name="delete" value="Delete" 

                    onClick=' return confirm("Are you sure you want to DELETE selected tickets?");'>

            <?}?>

        </td></tr>

        <? }

    } ?>

    <?php if($cm_modern && ($canDelete || $canClose) && !empty($num) && $thisuser->canManageTickets()) { ?>
    <tr><td>
    <div class="cm-bulkbar" id="cm-bulkbar" hidden role="region" aria-label="Bulk actions">
        <span class="cm-bulk-count"><b id="cm-bulk-n">0</b> selected</span>
        <button type="button" class="cm-btn" onclick="cmBulk('assign', -1)">Assign to me</button>
        <select aria-label="Assign to" onchange="if(this.value){cmBulk('assign', this.value); this.value='';}"><option value="">Assign to&hellip;</option><?=getStaffList(0)?></select>
        <select aria-label="Set work status" onchange="if(this.value){cmBulk('status', this.value); this.value='';}"><option value="">Work status&hellip;</option>
            <?php $cm_wsr = db_query('SELECT id, description FROM '.STATUS_TABLE.' ORDER BY description ASC');
            while($cm_wsr && ($w = db_fetch_array($cm_wsr))) if($w['id']) echo '<option value="'.(int)$w['id'].'">'.CM::h($w['description']).'</option>'; ?>
        </select>
        <select aria-label="Set priority" onchange="if(this.value){cmBulk('priority', this.value); this.value='';}"><option value="">Priority&hellip;</option><option value="1">Low</option><option value="2">Normal</option><option value="3">High</option><option value="4">Emergency</option></select>
        <select aria-label="Snooze" onchange="if(this.value){cmBulk('snooze', this.value); this.value='';}"><option value="">Snooze&hellip;</option><option value="15m">15 minutes</option><option value="1h">1 hour</option><option value="4h">4 hours</option><option value="tomorrow">Tomorrow 8:00</option><option value="monday">Next Monday 8:00</option><option value="week">In one week</option></select>
        <span class="cm-bulk-sep"></span>
        <?php if($canClose) { ?><button type="button" class="cm-btn" onclick="cmBulkSubmit('close','Close the selected tickets?')">Close</button><?php } ?>
        <button type="button" class="cm-btn cm-btn-ghost" onclick="reset_all(document.forms['tickets']); cmBulkUpdate();">Clear</button>
    </div>
    <script>
    (function(){
        var f = document.forms['tickets'];
        function ids(){ return Array.prototype.map.call(f.querySelectorAll('input[name="tids[]"]:checked'), function(c){ return c.value; }); }
        window.cmBulkUpdate = function(){
            var n = ids().length;
            document.getElementById('cm-bulk-n').textContent = n;
            document.getElementById('cm-bulkbar').hidden = n === 0;
        };
        f.addEventListener('change', cmBulkUpdate);
        f.addEventListener('click', function(e){ if(e.target && e.target.tagName === 'A') setTimeout(cmBulkUpdate, 0); });
        window.cmBulk = function(op, value){
            var list = ids(); if(!list.length) return;
            $.ajax({url:'modern.ajax.php', type:'POST', dataType:'json', data:{a:'bulk', op:op, value:value, tids:list},
                success:function(r){ if(r.error){ alert(r.error); return; } location.href = 'tickets.php?' + location.search.replace(/^\?/,'').replace(/(^|&)msg=[^&]*/,'') + '&msg=' + encodeURIComponent(r.done + ' of ' + r.total + ' tickets updated'); },
                error:function(x){ var m='Request failed'; try{ m=JSON.parse(x.responseText).error||m; }catch(e){} alert(m); }});
        };
        window.cmBulkSubmit = function(name, question){
            var b = f.querySelector('input[type=submit][name="'+name+'"]');
            if(!b){ alert('Not available on this list'); return; }
            if(!confirm(question)) return;
            var h = document.createElement('input'); h.type='hidden'; h.name=name; h.value='1'; f.appendChild(h);
            f.submit();
        };
        cmBulkUpdate();
    })();
    </script>
    </td></tr>
    <?php } ?>

    </form>

 </table>

</div>




<?

