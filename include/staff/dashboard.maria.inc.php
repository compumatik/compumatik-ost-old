
	<table cellpadding="5" cellspacing="0" width="100%">
    	<tr>
    		<td width="45%" valign="top">
            
            			<!--Staff -->
                		<table cellpadding="0" cellspacing="0" width="100%">
            				<?php
							$query = db_query('SELECT firstname, lastname, staff_id, vacation, target FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');
							$i = 0;
							while(list($firstname, $lastname, $id, $vacation, $target)=db_fetch_row($query)){
								if(isStaffManager($id)) continue;
							?>
                            <tr>
                            	<td style="width:100px; font-weight:bold; vertical-align:center; <?=(!$i?'border-top:1px solid #CCC;':'')?> border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;"><?=ucwords($firstname).' '.ucwords(substr($lastname, 0, 1))?></td>
								<td valign="bottom" style="vertical-align:bottom; padding:5px 5px 5px 0px; <?=(!$i?'border-top:1px solid #CCC;':'')?> border-bottom:1px solid #CCC; border-right:1px solid #CCC; color:#069">
                        			<div>Tracked time - today</div>
                                    <?php
									$width = 5;
									$today = getStaffDuration($id, date("Y-m-d"), date("Y-m-d"), 0, $vacation);
									$total = $today[0];
									if(intval(date("H"))>9) $daily_average = (strtotime(date("Y-m-d H:i:s"))-strtotime(date("Y-m-d 09:00:00")))/(8*3600);
									if($daily_average>1 || !$daily_average) $daily_average = 1;
									$goal = $target*$daily_average;
									$ratio = $total/$goal;
									if($total>$goal) $width = 265;
									elseif($total) $width = 235*$ratio;
									if($width<5) $width = 5;
									?>
									<div style="width:<?=$width?>px; height:25px; border:0px solid #000; padding:0; margin:0; background:url('./../scp/images/scale3.jpg') 0 0 no-repeat;"></div>
									<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=round($ratio*100,2)?>% - <?=round($total,2)?> hour(s)&nbsp;&nbsp;</div>
                					 
                        			<div style="clear:both; float:none; border-top:1px solid #CCC; padding-top:10px;">Tracked time - average (Last 30 days - <?php $average = getStaffDuration($id, date("Y-m-d", strtotime("-30 day")), date("Y-m-d"), 1, $vacation); echo $average[1];?> open days)</div>
                                    <?php
									$width = 5;
									$total = $average[0]*$average[1];
									$goal = $target*$average[1];
									$ratio = $total/$goal;
									if($total>$goal) $width = 265;
									elseif($total) $width = 235*$ratio;
									if($width<5) $width = 5;
									?>
									<div style="width:<?=$width?>px; height:25px; border:0px solid #000; padding:0; margin:0; background:url('./../scp/images/scale3.jpg') 0 0 no-repeat;"></div>
									<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=round($ratio*100,2)?>% - <?=round($total,2)?> hour(s)&nbsp;&nbsp;</div>
                                     
                                     <div style="clear:both; float:none; border-top:1px solid #CCC; padding-top:10px;">Overdue tickets on tech. name</div>
                                    <?php
									$query2 = db_query('SELECT COUNT(ticket_id) as tot1 FROM '.TICKET_TABLE.' WHERE staff_id = "'.$id.'" AND isoverdue = "1" AND status = "open" ');
									list($tot1)=db_fetch_row($query2);
									$query2 = db_query('SELECT COUNT(ticket_id) as tot2 FROM '.TICKET_TABLE.' WHERE isoverdue = "1" AND status = "open" ');
									list($tot2)=db_fetch_row($query2);
									?>
									<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right; color:#C00;"><?=$tot1?> - <?=$tot2?round(100*$tot1/$tot2,2):0?>%&nbsp;&nbsp;</div>
                        			
                                </td>
                            </tr>
            				<?php
							$i++;
							}
							?>
                        </table>
                        
                        <br /><br /><br />
                        
        	</td>
        	<td width="55%" valign="top">
            
            	<!--Goals -->
            	<table cellpadding="0" cellspacing="0" width="100%" border="0">
                	<tr>
                    	<td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:0px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Goals</td>
                    </tr>
            	<?php
				$query = db_query('SELECT c.account_name, c.goal, SUM(w.timelogged) as total FROM '.CLIENT_TABLE.' c, '.TIME_LOG_TABLE.' w, '.TICKET_TABLE.' t WHERE c.goal > 0 AND w.ticket_id = t.ticket_id AND t.client_id = c.client_id AND w.timein >= "'.date("Y-m").'-01 00:00:00" GROUP BY c.client_id ORDER BY c.account_name ASC');
				$i = $width = 0;
				while(list($account_name, $goal, $total)=db_fetch_row($query)){
					/*if($total>=($goal*3600)) $width = 255;
					elseif($total) $width = 255*$total/($goal*3600);
					if($width<5) $width = 5;
					echo '<tr>
						<td valign="bottom" style="font-weight:100; vertical-align:bottom; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;">'.$account_name.'<br />(<strong>Goal: '.$goal.' hours</strong>)</td>
						<td valign="bottom" style="width:350px; vertical-align:bottom; padding:5px 5px 5px 0px; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-right:1px solid #CCC;">
							<div style="width:'.$width.'px; height:35px; border:0px solid #000; padding:0; margin:0; background:url(\'./../scp/images/scale.jpg\') 0 0 no-repeat;"><!--'.$total.' - '.($goal*3600).' --></div>
						</td>
					</tr>';*/
					$ratio = 100*$total/($goal*3600);
					$goal_percent = $goal*date("d")/date("t");
					$ratio_percent = 100*$total/($goal_percent*3600);
					//echo $ratio. ' - '. $goal . ' - ' .$goal_percent . ' <br>';
					if($total>($goal_percent*3600)) $width = 265;
					elseif($total) $width = 235*$total/($goal_percent*3600);
					if($width<5) $width = 5;
					echo '<tr>
						<td valign="bottom" style="font-weight:100; vertical-align:bottom; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;">'.$account_name.'<br />(<strong>Goal: '.$goal.' hours</strong>)</td>
						<td valign="bottom" style="width:250px; vertical-align:bottom; padding:5px 5px 5px 0px; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-right:1px solid #CCC;">
							<div style="width:'.$width.'px; float:left; height:25px; border:0px solid #000; padding:0; margin:0; background:url(\'./../scp/images/scale3.jpg\') 0 0 no-repeat;"><!--'.$total.' - '.($goal*3600).' --></div>
							<div style="clear:both; border:0px solid #000; padding:0; margin:0; text-align:left;">'.round($ratio_percent,2).'% - '.round($total/3600,2).' hour(s)&nbsp;&nbsp;</div>
						</td>
					</tr>';
					$i++;
				}
				?>
                </table>
                        
                        <br /><br /><br />
                        
                        <!--Tickets from unknown clients -->
                        <?php $query = db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE client_id = "0"'); $total = mysqli_num_rows($query);; ?>
                        <table width="100%" border="0" cellpadding="5" cellspacing="0">
                			<tr>
                    			<td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Ticket From Unknown Client <strong>(<?php echo $total; ?>)</strong></td>
                    		</tr>
							<?php
							$i=0;
							if($total) while(list($ticket_id, $ticketID, $subject)=db_fetch_row($query)){
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$subject.'</td>
								</tr>';
							}
							?>
                    	</table>
                        
                        <br /><br /><br />
                        
            			<!--Clients=0 more than 30 days -->
            			<table width="100%" border="0" cellpadding="5" cellspacing="0" style="display:none;">
                            <tr><td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Less active Clients (Last 90 days)</td></tr>
							<?php
							/*$date = date("Y-m-d", strtotime("-90 day"));
							
							//$query = db_query('SELECT SUM(timelog.timelogged) AS total, ticket.client_id FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE ticket.ticket_id = timelog.ticket_id AND timelog.timeout > "'.$date.' 00:00:00" GROUP BY ticket.client_id ORDER BY total ASC LIMIT 15');
							$query = db_query('SELECT account_name FROM '.CLIENT_TABLE.' WHERE client_id NOT IN (SELECT ticket.client_id FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE ticket.ticket_id = timelog.ticket_id AND timelog.timeout > "'.$date.' 00:00:00" GROUP BY ticket.client_id) ORDER BY account_name ASC');
							$list = array();
							$total = 0;
							while(list($account_name)=db_fetch_row($query)){
								echo '<tr>
									<td valign="bottom" width="70%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.$account_name.'</td>
									<td valign="bottom" width="30%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">
										<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
											<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:2px;"></div>
										</div>
										<div style="height:10px; margin-bottom:5px; text-align:right; font-size:12px; font-weight:100; color:#000; clear:both; float:none;">'.duration('', '', 0, $total).'</div>
									</td>
								</tr>';
							}*/
							?>
                        </table>
        
        	</td>
        </tr>
     </table>
        
                
     <br /><br /><br />