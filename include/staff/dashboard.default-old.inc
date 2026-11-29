
	<table cellpadding="5" cellspacing="0" width="100%">
    	<tr>
        	<td width="70%" valign="top">

            	<?php
				$query = db_query('SELECT firstname, lastname, staff_id FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');
				$total = 0;
				$staff = array();
				$staff_details = array();
				$origin = strtolower(date('N'))-1;
				$date = date("Y-m-d H:m:s");
				$last_monday = date("Y-m-d",strtotime("-".$origin." day"));
				$last_sunday = date("Y-m-d",strtotime("-".($origin+1)." day"));
				$last_monday_2 = date("Y-m-d",strtotime("-".($origin+7)." day"));
				$last_seven = date("Y-m-d",strtotime("-7 day"));
				while(list($firstname, $lastname, $id)=db_fetch_row($query)){
					if(isStaffManager($id)) continue;
					$total ++;
					array_push($staff, $id);
					$staff_details[$id]['firstname'] = $firstname;
					$staff_details[$id]['lastname'] = $lastname;
					$last_week = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".$last_monday_2." 00:00:00' AND timein<='".$last_sunday." 23:59:59' ");
					while($ligne = mysqli_fetch_array($last_week)){
						$staff_details[$id]['last_timestamp'] = $staff_details[$id]['last_timestamp'] + duration_timestamp($ligne['timein'], $ligne['timeout']);
						$staff_details[$id]['last_duration'] = duration($ligne['timein'], $ligne['timeout'], $staff_details[$id]['last_duration']);
					}
					$this_week = db_query("SELECT timein, timeout FROM ".TIME_LOG_TABLE." WHERE staff_id = '".$id."' AND timein>='".$last_monday." 00:00:00'");
					while($ligne = mysqli_fetch_array($this_week)){
						$staff_details[$id]['this_timestamp'] = $staff_details[$id]['this_timestamp'] + duration_timestamp($ligne['timein'], $ligne['timeout']);
						$staff_details[$id]['this_duration'] = duration($ligne['timein'], $ligne['timeout'], $staff_details[$id]['this_duration']);
					}
				}
				$max = 0;
				foreach($staff as $id){
					if($max < $staff_details[$id]['last_timestamp']) $max = $staff_details[$id]['last_timestamp'];
					if($max < $staff_details[$id]['this_timestamp']) $max = $staff_details[$id]['this_timestamp'];
				}
				?>
                
                <table cellpadding="0" cellspacing="0" width="100%">
            		<?php
					$i = 0;
					foreach($staff as $id){
						echo '<tr><td style="width:100px; font-weight:bold; vertical-align:bottom; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;">'.ucwords($staff_details[$id]['firstname']).' '.ucwords(substr($staff_details[$id]['lastname'], 0, 1)).'.</td>';
						echo '<td valign="bottom" style="vertical-align:bottom; padding:5px 5px 5px 0px; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-right:1px solid #CCC;">
						
							<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
								<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#FFF; float:left; width:'.round($staff_details[$id]['last_timestamp']?100*$staff_details[$id]['last_timestamp']/$max:0).'%;">
								'.(round($staff_details[$id]['last_timestamp']?100*$staff_details[$id]['last_timestamp']/$max:0)<30?'</div><div style="height:10px; padding-bottom:2px; margin:0px; text-align:left; font-size:10px; color:#000; float:left; width:30%;">&nbsp;'.$staff_details[$id]['last_duration'].'</div>':$staff_details[$id]['last_duration'].'</div>').'
						
							<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
								<div style="height:10px; background-color:#f0942d; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.round($staff_details[$id]['this_timestamp']?100*$staff_details[$id]['this_timestamp']/$max:0).'%;">
								'.(round($staff_details[$id]['this_timestamp']?100*$staff_details[$id]['this_timestamp']/$max:0)<30?'</div><div style="height:10px; padding-bottom:2px; margin:0px; text-align:left; font-size:10px; color:#000; float:left; width:30%;">&nbsp;'.$staff_details[$id]['this_duration'].'</div>':$staff_details[$id]['this_duration'].'</div>').'
								
							&nbsp;</td>';
							
						echo '</tr>';
						$i++;
					}
					?>
                	<tr><td></td><td valign="bottom" style="vertical-align:bottom; padding:0px; border-top:0px solid #333;"></td></tr>
                	<tr><td colspan="2" valign="bottom">
                    	<br style="clear:both; float:none;" /><div style="height:8px; background-color:#0171b9; float:left; margin:4px 5px 0px 10px; width:20px;"></div> Last Week <span style="font-size:10px; color:#000;">(<?='From '.$last_monday_2.' To '.$last_sunday?>)</span>
                    	<br style="clear:both; float:none;" /><div style="height:8px; background-color:#f0942d; float:left; margin:4px 5px 0px 10px; width:20px;"></div> This Week <span style="font-size:10px; color:#000;">(<?='Since '.$last_monday?>)</span>
                    </td></tr>
                </table>
                
                <br /><br /><br />
            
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
					//echo $ratio. ' - '. $goal . ' - ' .$goal_percent . ' <br>';
					if($total>=($goal_percent*3600)) $width = 255;
					elseif($total) $width = 255*$total/($goal_percent*3600);
					if($width<5) $width = 5;
					echo '<tr>
						<td valign="bottom" style="font-weight:100; vertical-align:bottom; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-left:1px solid #CCC; padding:5px 5px;">'.$account_name.'<br />(<strong>Goal: '.$goal.' hours</strong>)</td>
						<td valign="bottom" style="width:350px; vertical-align:bottom; padding:5px 5px 5px 0px; '.(!$i?'border-top:1px solid #CCC;':'').' border-bottom:1px solid #CCC; border-right:1px solid #CCC;">
							<div style="width:'.$width.'px; height:25px; border:0px solid #000; padding:0; margin:0; background:url(\'./../scp/images/scale.jpg\') 0 0 no-repeat;"><!--'.$total.' - '.($goal*3600).' --></div>
							<div style="float:left; border:0px solid #000; padding:0; margin:0; text-align:right;">'.round($ratio,2).'% - '.round($total/3600,2).' hour(s)&nbsp;&nbsp;</div>
						</td>
					</tr>';
					$i++;
				}
				?>
                </table>
                
                <br /><br /><br />
            
                <table cellpadding="0" cellspacing="0" width="100%">
                	<tr>
                    	<td width="49%" valign="top">
                        
            			<table width="100%" border="0" cellpadding="5" cellspacing="0">
                            <tr><td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Most Open Tickets Per Client</td></tr>
							<?php
							$query = db_query('SELECT count(ticket_id) AS total, client_id FROM '.TICKET_TABLE.' WHERE status = "open" GROUP BY client_id ORDER BY total DESC');
							$i=0;
							while(list($total, $client_id)=db_fetch_row($query)){
								if($total<3) break;
								if(!$i) $max = $total;
								$i++;
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;">'.($client_id?getAccountName($client_id):'<span style="color:#C00; font-weight:bold;">UNKNOW</span>').'</td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">
									<div style="height:10px; margin-bottom:1px; text-align:right; font-size:10px; color:#000; clear:both; float:none;">
										<div style="height:10px; background-color:#0171b9; padding-bottom:2px; margin:0px; text-align:right; font-size:10px; color:#000; float:left; width:'.($total?100*$total/$max:0).'%;"></div>
									</div>
									<div style="height:10px; margin-bottom:5px; text-align:right; font-size:12px; font-weight:100; color:#000; clear:both; float:none;">'.$total.' ticket(s)</div>
								</td>
							</tr>';
							}
							?>
                        </table>
                        
                        </td>
                    	<td width="2%" valign="top">&nbsp;</td>
                    	<td width="49%" valign="top">
                        
                        <!--Tickets from unknown clients -->
                        <table width="100%" border="0" cellpadding="5" cellspacing="0">
                			<tr>
                    			<td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Ticket From Unknown Client <strong>(<?php $query = db_query('SELECT count(ticket_id) AS total FROM '.TICKET_TABLE.' WHERE client_id = "0"'); list($total)=db_fetch_row($query); echo $total; ?>)</strong></td>
                    		</tr>
							<?php
							if($total) $query = db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE client_id = "0"');
							$i=0;
							while(list($ticket_id, $ticketID, $subject)=db_fetch_row($query)){
								echo '<tr>
								<td valign="bottom" width="40%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:0px solid #CCC; border-left:1px solid #CCC;"><a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.'</a></td>
								<td valign="bottom" width="60%" style="vertical-align:bottom; border-top:0px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">'.$subject.'</td>
								</tr>';
							}
							?>
                    		</tr>
                    	</table>
                        
                        </td>
                    </tr>
                	
                    
                </table>
        
        	</td>
    		<td width="30%" valign="top">
            			<!--Clients=0 more than 30 days -->
            			<table width="100%" border="0" cellpadding="5" cellspacing="0">
                            <tr><td colspan="2" valign="bottom" style="font-weight:100; vertical-align:bottom; text-align:center; border-top:1px solid #CCC; border-bottom:1px solid #CCC; border-right:1px solid #CCC; border-left:1px solid #CCC;">Less Active Clients (Last 30 days)</td></tr>
							<?php
							$date = date("Y-m-d", strtotime("-30 day"));
							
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
							}
							?>
                        </table>
        	</td>
        </tr>
     </table>    
        
                
     <br /><br /><br />