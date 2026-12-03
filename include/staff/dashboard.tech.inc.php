 		
        
        
<?php if (defined('UI_MODERN') && UI_MODERN) {
    /* Modern look: today's time as a table (customer, ticket, time, hours, 8:00-17:59 grid). Same data as the Classic grid. */
    $today = date("Y-m-d");
    $total = '';
    $entries = array();
    $res = db_query('SELECT timelog.id, timelog.timein, timelog.timeout, timelog.timelogged, ticket.client_id, ticket.ticketID, ticket.ticket_id FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE timelog.ticket_id = ticket.ticket_id AND timelog.timein <> timelog.timeout AND timelog.staff_id = '.(int)$thisuser->getId().' AND timelog.timein >= "'.$today.' 00:00:00" AND timelog.timein <= "'.$today.' 23:59:59" ORDER BY timelog.timein ASC');
    while ($res && ($l = mysqli_fetch_assoc($res))) {
        if ($l['timein'] == $l['timeout'] || $l['timein'] == '0000-00-00 00:00:00' || $l['timeout'] == '0000-00-00 00:00:00') continue;
        $total = duration($l['timein'], $l['timeout'], $total);
        $start = strtotime($l['timein']); $mins = max(0, (int)$l['timelogged']) / 60;
        $from = ((int)date('G', $start) * 60 + (int)date('i', $start)) - 8 * 60;     // minutes after 8:00
        $left = max(0, min(100, $from / 600 * 100)); $width = max(0.8, min(100 - $left, $mins / 600 * 100));
        $entries[] = array('client' => getAccountName($l['client_id']), 'tid' => $l['ticket_id'], 'num' => $l['ticketID'],
                           'dur' => duration($l['timein'], $l['timeout']), 'span' => date('H:i', $start).'–'.date('H:i', strtotime($l['timeout'])),
                           'left' => round($left, 2), 'width' => round($width, 2));
    } ?>
        <?php if ($entries) { // nothing logged today: no table ?>
        <div class="ost-daylog" aria-label="My time today">
        <table class="ost-daylog-table">
            <thead><tr>
                <th class="dl-client">Customer</th><th class="dl-ticket">Ticket</th><th class="dl-span">Time</th><th class="dl-hours">Hours</th>
                <th class="dl-grid"><span class="dl-hours-head"><?php for ($i = 8; $i <= 17; $i++) echo '<span>'.$i.':00</span>'; ?></span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($entries as $e) { ?>
            <tr>
                <td class="dl-client"><?=Format::htmlchars($e['client'])?></td>
                <td class="dl-ticket"><a href="tickets.php?id=<?=(int)$e['tid']?>">#<?=Format::htmlchars($e['num'])?></a></td>
                <td class="dl-span"><?=Format::htmlchars($e['span'])?></td>
                <td class="dl-hours"><?=Format::htmlchars($e['dur'])?></td>
                <td class="dl-grid"><span class="dl-track"><a class="dl-bar" href="tickets.php?id=<?=(int)$e['tid']?>" style="left:<?=$e['left']?>%;width:<?=$e['width']?>%" title="<?=Format::htmlchars($e['span'].' · '.$e['client'].' · #'.$e['num'].' · '.$e['dur'])?>"></a></span></td>
            </tr>
            <?php } ?>
            </tbody>
            <tfoot><tr>
                <td class="dl-client"><?=count($entries)?> <?=count($entries) > 1 ? 'entries' : 'entry'?></td>
                <td class="dl-ticket" colspan="2"><?=Format::htmlchars($today)?></td>
                <td class="dl-hours"><strong><?=Format::htmlchars($total)?></strong></td>
                <td></td>
            </tr></tfoot>
        </table>
        </div>
        <?php } ?>
<?php } else { ?>
        <?php $today = date("Y-m-d", strtotime("-0 day")); ?>
        <table class="dashboard" width="100%" cellpadding="4" cellspacing="0">
        	<tr>
            	<th align="center">Customer</th>
        		<th align="center">Date/Ticket</th>
        		<th align="center">Hours</th>
                <?php for($i=8; $i<=17; $i++) echo '<th align="center" colspan="4">'.$i.':00-'.$i.':59</th>'; ?>
            </tr>
            <?php
			$total = '';
			$thisuserId = $thisuser->getId();
			//if($thisuserId==1) $thisuserId=23;
			$query = db_query('SELECT timelog.timein, timelog.timeout, timelog.timelogged, ticket.client_id, ticket.ticketID FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE timelog.ticket_id = ticket.ticket_id AND timelog.timein <> timelog.timeout AND timelog.staff_id = "'.$thisuserId.'" AND timelog.timein >= "'.$today.' 00:00:00" AND timelog.timein <= "'.$today.' 23:59:59" ORDER BY timelog.timein ASC ');
			while($ligne = mysqli_fetch_array($query)) {
				if($ligne['timein']==$ligne['timeout'] || $ligne['timein']=='0000-00-00 00:00:00' || $ligne['timeout']=='0000-00-00 00:00:00') continue;
				//echo $ligne['timein'].' '.$ligne['timeout'].'<br />';
				$step = 0;
				$steps = $ligne['timelogged']/(60*15);
				$timein = str_replace(array($today, ' '), '', $ligne['timein']);
				$pieces = explode(':', $timein);
				if($pieces[1]>=0 && $pieces[1]<15) { $hour = $pieces[0]; $minute = '00'; }
				elseif($pieces[1]>=15 && $pieces[1]<30) { $hour = $pieces[0]; $minute = '15'; }
				elseif($pieces[1]>=30 && $pieces[1]<45) { $hour = $pieces[0]; $minute = '30'; }
				elseif($pieces[1]>=45 && $pieces[1]<60) { $hour = $pieces[0]; $minute = '45'; }
				$total = duration($ligne['timein'], $ligne['timeout'], $total);
				//echo $total.'<br />';
				$duration = str_replace(array('h', 'min', ' '), array('.', '', ''), duration($ligne['timein'], $ligne['timeout']));
				//echo $duration.'<br />';
				echo '<tr>
            		<td align="left">'.getAccountName($ligne['client_id']).'</td>
        			<td align="center">'.$ligne['ticketID'].'</td>
        			<td align="center">'.str_replace(array('min', ' '), '', $duration).'</td>';
					for($i=8; $i<=17; $i++) { 
						for($j=0; $j<=45; $j=$j+15) {
							if($i==$hour && $j==$minute) $step = $steps;
							echo '<td align="center" class="soft" style="width:8px;'.($step?'background:#92d050;':'').'"></td>';
							if($step) $step--;
						}
					}
            	echo '</tr>';
			}
				echo '<tr>
            		<td style="border-left:0; border-bottom:0;"></td>
        			<td align="center">'.$today.'</td>
        			<td align="center">'.str_replace(array('h', 'min', ' '), array('.', '', ''), $total?$total:0).'</td>';
					//for($i=8; $i<=17; $i++) echo '<td align="center" colspan="4"></td>';
            	echo '</tr>';
			?>
        </table>
<?php } ?>
        
        
        
        
        <?php
		$config=Format::htmlchars($cfg->getConfig());
		$current_hour = date("G", strtotime("-0 day"));
		$today_hours = explode('h', $total); $today_hours = $today_hours[0];
		$res=db_query('SELECT daily_tracking FROM '.STAFF_TABLE.' WHERE staff_id="'.$thisuser->getId().'" ');
		list($daily_tracking)=db_fetch_row($res);
		if(!$daily_tracking && $today_hours<$config['daily_tracking_threshold'] && $current_hour>14) echo '<div class="ost-warning" style="background-color: #ff9800; padding: 20px; color:#000; margin: 15px 0;"><b>Warning!</b> '.$config['daily_tracking_text'].'</div>';
		?>
        
        
        
        
        
        <?php /*?><table width="100%" style="border:1px solid #CCC; margin:10px 0;">
        	<tr>
            	<td align="left" style="color:#069" width="33%">Tracked time - today</td>
        		<td align="left" style="color:#069" width="33%">Tracked time - average (Last 30 days - <?php $average = getStaffDuration($thisuser->getId(), date("Y-m-d", strtotime("-30 day")), date("Y-m-d"), 1, $thisuser->getVacation()); echo $average[1];?> open days)</td>
        		<td align="left" style="color:#069" width="33%">Overdue tickets on your name</td>
            </tr>
        	<tr>
            	<td align="left" style="color:#069">
                <?php
				$today = getStaffDuration($thisuser->getId(), date("Y-m-d"), date("Y-m-d"), 0, $thisuser->getVacation());
				$total = $today[0];
				if(intval(date("H"))>9) $daily_average = (strtotime(date("Y-m-d H:i:s"))-strtotime(date("Y-m-d 09:00:00")))/(8*3600);
				if($daily_average>1 || !$daily_average) $daily_average = 1;
				$goal = $thisuser->getTarget()*$daily_average;
				$ratio = $total/$goal;
				if($total>$goal) $width = 265;
				elseif($total) $width = 235*$ratio;
				if($width<5) $width = 5;
				?>
					<div style="width:<?=$width?>px; height:25px; border:0px solid #000; padding:0; margin:0; background:url('./../scp/images/scale3.jpg') 0 0 no-repeat;"></div>
					<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=round($ratio*100,2)?>% - <?=round($total,2)?> hour(s)&nbsp;&nbsp;</div>
                </td>
        		<td align="left" style="color:#069">
                <?php
				$average = getStaffDuration($thisuser->getId(), date("Y-m-d", strtotime("-30 day")), date("Y-m-d"), 1, $thisuser->getVacation());
				$total = $average[0]*$average[1];
				$goal = $thisuser->getTarget()*$average[1];
				$ratio = $total/$goal;
				if($total>$goal) $width = 265;
				elseif($total) $width = 235*$ratio;
				if($width<5) $width = 5;
				?>
					<div style="width:<?=$width?>px; height:25px; border:0px solid #000; padding:0; margin:0; background:url('./../scp/images/scale3.jpg') 0 0 no-repeat;"></div>
					<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=round($ratio*100,2)?>% - <?=round($total,2)?> hour(s)&nbsp;&nbsp;</div>
                </td>
        		<td align="left" style="color:#069">
                <?php
				$query2 = db_query('SELECT COUNT(ticket_id) as tot1 FROM '.TICKET_TABLE.' WHERE staff_id = "'.$thisuser->getId().'" AND isoverdue = "1" AND status = "open" ');
				list($tot1)=db_fetch_row($query2);
				$query2 = db_query('SELECT COUNT(ticket_id) as tot2 FROM '.TICKET_TABLE.' WHERE isoverdue = "1" AND status = "open" ');
				list($tot2)=db_fetch_row($query2);
				?>
					<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=$tot1?> - <?=$tot2?round(100*$tot1/$tot2,2):0?>%&nbsp;&nbsp;</div>
                </td>
            </tr>
        </table><?php */?>