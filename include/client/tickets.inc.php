<?php
if(!defined('OSTCLIENTINC') || !is_object($thisclient) || !$thisclient->isValid()) die('Kwaheri');

// defaults for the old list code (PHP 8 notices on every page view otherwise)
foreach (array('status','query','sort','order','limit','p','company') as $__k) { $_GET[$__k] = $_GET[$__k] ?? ''; $_REQUEST[$__k] = $_REQUEST[$__k] ?? ''; }
$home = $home ?? 0; $order = $order_by = null; $errors = $errors ?? array();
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

/* ---- Modern list (2026-12-04) ---- */
$cpBase = (getStaffLevel($thisclient->getEmail()) && $home) ? 'index.php' : 'tickets.php';
$cpCompany = !empty($_GET['company']) ? '1' : '';
$cpUrl = function(array $over = array()) use ($cpBase, $cpCompany) {
    $q = array_filter(array('company'=>$cpCompany, 'status'=>$_REQUEST['status'] ?? '', 'query'=>$_REQUEST['query'] ?? '',
                            'sort'=>$_REQUEST['sort'] ?? '', 'order'=>$_REQUEST['order'] ?? ''), 'strlen');
    foreach ($over as $k => $v) { if ($v === null || $v === '') unset($q[$k]); else $q[$k] = $v; }
    return $cpBase.($q ? '?'.http_build_query($q) : '');
};
$cpStatus = strtolower($_REQUEST['status'] ?? '');
$cpSort = function($key, $label) use ($cpUrl, $negorder) {
    $on = ($_REQUEST['sort'] ?? '') === $key;
    $arrow = $on ? (($_REQUEST['order'] ?? 'DESC') === 'ASC' ? ' &uarr;' : ' &darr;') : '';
    return '<a href="'.Format::htmlchars($cpUrl(array('sort'=>$key, 'order'=>$negorder, 'p'=>null))).'" title="Sort">'.$label.$arrow.'</a>';
};
$depts_cp = array();
$__dr = db_query('SELECT dept_id, dept_name, dept_color FROM '.DEPT_TABLE);
while ($__dr && ($__d = db_fetch_array($__dr))) $depts_cp[$__d['dept_id']] = $__d;
?>
<div class="cp-page-head">
    <h1><?=$cpCompany ? 'Company tickets' : 'My tickets'?></h1>
    <form class="cp-search" action="<?=$cpBase?>" method="get" role="search">
        <input type="hidden" name="a" value="search">
        <?php if($cpCompany) { ?><input type="hidden" name="company" value="1"><?php } ?>
        <?php if($cpStatus) { ?><input type="hidden" name="status" value="<?=Format::htmlchars($cpStatus)?>"><?php } ?>
        <label class="cp-sr" for="cp-q">Search tickets</label>
        <input type="search" id="cp-q" name="query" value="<?=Format::htmlchars($_REQUEST['query'] ?? '')?>" placeholder="Search by number, subject, name&hellip;">
        <button type="submit" class="cp-btn">Search</button>
    </form>
</div>

<?php if(!empty($errors['err'])) { ?><p class="cp-alert cp-alert-err" role="alert"><?=$errors['err']?></p>
<?php } elseif(!empty($msg)) { ?><p class="cp-alert cp-alert-ok" role="status"><?=Format::htmlchars($msg)?></p><?php } ?>

<div class="cp-toolbar">
    <nav class="cp-chips" aria-label="Filter">
        <a class="cp-chip<?=$cpStatus==''?' on':''?>" href="<?=Format::htmlchars($cpUrl(array('status'=>null, 'p'=>null)))?>">All</a>
        <a class="cp-chip<?=$cpStatus=='open'?' on':''?>" href="<?=Format::htmlchars($cpUrl(array('status'=>'open', 'p'=>null)))?>">Open</a>
        <a class="cp-chip<?=$cpStatus=='closed'?' on':''?>" href="<?=Format::htmlchars($cpUrl(array('status'=>'closed', 'p'=>null)))?>">Closed</a>
        <?php if(!empty($_REQUEST['query'])) { ?><a class="cp-chip cp-chip-x" href="<?=Format::htmlchars($cpUrl(array('query'=>null, 'p'=>null)))?>" title="Clear the search">&ldquo;<?=Format::htmlchars($_REQUEST['query'])?>&rdquo; &times;</a><?php } ?>
    </nav>
    <span class="cp-muted cp-small"><?=$showing?></span>
</div>

<div class="cp-card cp-card-flush">
<table class="cp-table">
    <thead><tr>
        <th scope="col"><?=$cpSort('ID', 'Ticket')?></th>
        <th scope="col">Subject</th>
        <th scope="col">Status</th>
        <th scope="col">Department</th>
        <th scope="col"><?=$cpSort('date', 'Created')?></th>
        <?php if($cpCompany) { ?><th scope="col">From</th><?php } ?>
    </tr></thead>
    <tbody>
    <?php
    $num = 0;
    if($tickets_res && ($num=db_num_rows($tickets_res))) {
        while ($row = db_fetch_array($tickets_res)) {
            $open = !strcasecmp($row['status'], 'open');
            $new  = $row['isanswered'] && $open;
            $dc   = $depts_cp[$row['dept_id']]['dept_color'] ?? '';
            ?>
        <tr<?=$new?' class="cp-new"':''?>>
            <td data-label="Ticket"><a class="cp-tnum" href="view.php?id=<?=(int)$row['ticketID']?>">#<?=Format::htmlchars($row['ticketID'])?></a></td>
            <td data-label="Subject" class="cp-subj">
                <a href="view.php?id=<?=(int)$row['ticketID']?>"><?=Format::htmlchars(Format::truncate($row['subject'], 90))?></a>
                <?php if($new) { ?><span class="cp-badge cp-badge-new" title="We replied">New reply</span><?php } ?>
                <?php if($row['attachments']) { ?><span class="cp-clip" title="Has attachments" aria-label="Has attachments">&#128206;</span><?php } ?>
            </td>
            <td data-label="Status"><span class="cp-status cp-status-<?=$open?'open':'closed'?>"><?=$open?'Open':'Closed'?></span></td>
            <td data-label="Department"><span class="cp-dept"<?=$dc?' style="--d:'.Format::htmlchars($dc).'"':''?>><?=Format::htmlchars(Format::truncate($row['dept_name'], 30))?></span></td>
            <td data-label="Created" class="cp-nowrap"><?=Format::db_date($row['created'])?></td>
            <?php if($cpCompany) { ?><td data-label="From"><?=Format::htmlchars($row['name'] ?: $row['email'])?></td><?php } ?>
        </tr>
        <?php }
    } else { ?>
        <tr><td colspan="<?=$cpCompany?6:5?>" class="cp-empty">No tickets found.</td></tr>
    <?php } ?>
    </tbody>
</table>
</div>
<?php if($num>0 && $pageNav->getNumPages()>1) { ?>
<nav class="cp-pages" aria-label="Pages">Page: <?=$pageNav->getPageLinks()?></nav>
<?php } ?>
