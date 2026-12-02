<?php



//Note that ticket is initiated in tickets.php.



if(!defined('OSTSCPINC') || !@$thisuser->isStaff() || !is_object($ticket) ) die('Invalid path');



if(!$ticket->getId() or (!$thisuser->canAccessDept($ticket->getDeptId()) and $thisuser->getId()!=$ticket->getStaffId())) die('Access Denied');







$info=($_POST && $errors)?Format::input($_POST):array(); //Re-use the post info on error...savekeyboards.org



//Auto-lock the ticket if locking is enabled..if locked already simply renew it.



if($cfg->getLockTime() && !$ticket->acquireLock())



    $warn.='Unable to obtain a lock on the ticket';







//We are ready baby...lets roll. Akon rocks! 



$dept  = $ticket->getDept();  //Dept



$staff = $ticket->getStaff(); //Assiged staff.



$lock  = $ticket->getLock();  //Ticket lock obj



$id=$ticket->getId(); //Ticket ID.
$__modern=(defined('UI_MODERN') && UI_MODERN);
/* Modern: "Confidential?" and "Close Ticket?" on the same line as "Email Work Performed" (Time Log, 3rd Party). */
if(!function_exists('ost_inline_log_opts')) {
    function ost_inline_log_opts($ticket, $info) {
        $close = isset($info['ticket_status']) ? ' checked' : '';
        $val   = $ticket->isOpen() ? 'Close' : 'Reopen';
        echo '<span class="ost-inline-opts">'
                        .'<label class="ost-opt"><input type="checkbox" name="ticket_status" value="'.$val.'"'.$close.'> '.($val=='Close' ? 'Close ticket' : 'Reopen ticket').'</label>'
            .'</span>';
    }
}



if($staff)



    ; // "Ticket is assigned to ..." notice removed: Assigned Staff is already shown in the info box at the top.



if(!$errors['err'] && ($lock && $lock->getStaffId()!=$thisuser->getId()))



    $errors['err']='This ticket is currently locked by another staff member!';



if(!$errors['err'] && ($emailBanned=BanList::isbanned($ticket->getEmail())))



    $errors['err']='Email is in banlist! Must be removed before any reply/response';    



if($ticket->isOverdue())



    $warn.='&nbsp;&nbsp;<span class="Icon overdueTicket">Marked overdue!</span>';

?>
<?php if($__modern) include(STAFFINC_DIR.'modern/ticket_bar.inc.php'); ?>



<table width="100%" cellpadding="2" cellspacing="0" border="0">



    <tr><td colspan="2" width="100%" valign="top" class="ost-toprow" style="padding-bottom:10px;">

    

    

    	

       <?php include('dashboard.tech.inc.php'); ?>

       

       

        

    </td></tr>



    <tr>

        <td class="msg" width=40%><?php if (defined('UI_MODERN') && UI_MODERN) { ?><span class="ost-subject"><?=Format::htmlchars($ticket->getSubject())?></span><?php } ?><input id="myCopy" value="[Ticket #<?=$ticket->getExtId()?>]" style="border:0; width:100px;" readonly />&nbsp;<a href="tickets.php?id=<?=$id?>" title="Reload" class="ost-reload"><span class="Icon refresh">&nbsp;</span></a>

        <script>

            function myCopy() {
                /* Copy "[Ticket #...]" and show a check mark on the button (no pop-up). */
                var copyText = document.getElementById("myCopy");
                var btn = document.getElementById("myCopyBtn");
                function done() {
                    if (!btn) return;
                    var old = btn.getAttribute('data-label') || btn.innerHTML;
                    btn.setAttribute('data-label', old);
                    btn.innerHTML = '&#10003; Copied';
                    btn.style.color = '#15803D';
                    setTimeout(function(){ btn.innerHTML = old; btn.style.color = ''; }, 1500);
                }
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(copyText.value).then(done, function(){ copyText.select(); document.execCommand("copy"); done(); });
                } else {
                    copyText.select(); document.execCommand("copy"); done();
                }
            }
        </script>

        <span id="myCopyBtn" class="Icon otherTicket ost-chipbtn" onclick="myCopy()" style="cursor:pointer;">&nbsp;Copy</span>

        </td>

        <td class="msg" width=60%>

        	<table width="100%"><tr>

            	<td><? if($thisuser->canEditTickets() || ($thisuser->isManager() && $dept->getId()==$thisuser->getDeptId())) { ?><a href="tickets.php?id=<?=$id?>&a=edit" title="Edit Ticket" class="Icon editTicket ost-chipbtn">Edit Ticket</a><? } ?></td>

            	<td align="right"><a href="print.php?id=<?=$id?>" target="_blank" title="Print Ticket" class="Icon otherTicket ost-chipbtn">Printable Version</a><?php if (defined('UI_MODERN') && UI_MODERN) { ?><a href="tickets.php?id=<?=$id?>" title="Reload" class="ost-reload ost-reload-right"><span class="Icon refresh">&nbsp;</span></a><?php } ?></td>

            </tr></table>

        </td>

    </tr>



    <tr>



     <td valign="top">	



		<table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>



			<tr>



				<th>Status:</th>



				<td>

                	<div style="background:<?=$ticket->getStatus()=='open'?'#090':'#C00'?>; font-size:14px; color:#FFF; font-weight:bold; float:left; padding:0 5px;"><?=strtoupper($ticket->getStatus())?></div>

                    <?php if($ticket->getStatus()=='open'):?>

                    	<?php $working = getWorking($id); ?>

                    	<a href="#" class="ost-onit" title="Tell the team you are working on this ticket" onclick="if(this.getAttribute('data-busy'))return false; var a=this; a.setAttribute('data-busy','1'); setTimeout(function(){a.removeAttribute('data-busy');},1500); ajax_working('<?=$id?>', '<?=$thisuser->getId()?>', '0'); return false;"><div id="working" style="background:#999; color:<?=$working?'#C00':'#FFF'?>; font-size:14px; font-weight:bold; float:left; padding:0 5px; margin-left:20px;"></div></a>

                    	<? /* ?><div id="working" style="background:#999; color:<?=$working?'#C00':'#FFF'?>; font-size:14px; font-weight:bold; float:left; padding:0 5px; margin-left:20px;"><?=$working?'DONE!':'ON IT'?></div><? */?>

                		<script type="text/javascript">ajax_working('<?=$id?>', '<?=$thisuser->getId()?>', '1');</script>

                    <?php endif?>

                    <?php if($ticket->getFlatRate()):?>

                    	<div style="color:#C00; border:1px solid #C00; font-size:13px; font-weight:bold; float:left; padding:0 5px; margin-left:20px;">FLATRATE</div>

                    <?php endif?>

               </td>



			</tr>



			<tr>



        		<th><?php //echo "Priority:"; ?>Working Status:</th>



        		<td><?php //echo $ticket->getPriority(); ?><div style="font-size:13px; font-weight:bold; float:left; padding:0 5px; margin-left:0px; color:#FFF; font-weight:bold; background:<?=getWorkColor($ticket->getWorkingStatus())?>"><?=getWorkStatus($ticket->getWorkingStatus())?></div></td>



   	 		</tr>



            <tr>



                <th>Department:</th>



                <td><?=Format::htmlchars($ticket->getDeptName())?></td>



            </tr>



			<tr>



                <th>Create Date:</th>



                <td><?=Format::db_datetime($ticket->getCreateDate())?></td>



            </tr>



            <tr>



                <th>Source:</th>



                <td><?=$ticket->getSource()?></td>



            </tr>



            <tr><th>Assigned Staff:</th><th><?=$staff?Format::htmlchars($staff->getName()):'- unassigned -'?></th></tr>



		</table>



     </td>



     <td valign="top">



        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>



            <tr>



                <th>Account:</th>



                <td>

                

                	<table border="0" cellpadding="0" cellspacing="0" width="100%"><tr><td align="left">

                    	<div style="float:left; width:150px; border:0px solid #000; font-weight:bold;"><a href="admin.php?t=clients&a=manager&id=<?=$ticket->getAccountId()?>" target="_blank"><?php  echo $ticket->getAccountName(); ?></a></div>

                    	<?php if(!$thisuser->isHimself()){ //olfak ?>

							<?php /* ?><span style="color:#09F; width:auto; border:1px solid #09F; font-size:12px; font-weight:bold; float:right; padding:0 5px; margin:0px; display:none;">

								<a href="#" onclick="window.open('knowledge.php?id=<?=$ticket->getAccountId()?>', 'NOTES', 'top=0,left=0,resizable=1,addressbar=0,toolbar=0,menubar=0,statusbar=0,location=0,status=0,scrollbars=1,directories=0,width=850,height=750');return(false)">NOTES</a>

							</span><?php */ ?>

							<span class="ost-chipbtn" style="color:#09F; width:auto; border:1px solid #09F; font-size:12px; font-weight:bold; float:right; padding:0 5px; margin:0px; margin-right:10px;">

								<a href="https://notes.compumatik.com" target="_blank">NEW NOTES</a>

							</span>

						<?php } ?>

                        </td><td align="right"><strong style="color:#C00;"><?=getMonthTotalTime($ticket->getAccountId());?></strong></td></tr></table>

                    

                   </td>



            </tr>



            <tr>



                <th>Tel / Distance:</th> 



                <td><?php echo getAccountTel($ticket->getAccountId())?getAccountTel($ticket->getAccountId()):'-'; ?> / <?php  echo getAccountDistance($ticket->getAccountId()); ?></td>



            </tr>



            <tr>



                <th>Name / Email:</th>



                <td><?=Format::htmlchars($ticket->getName())?><?php echo $ticket->getName()!=$ticket->getEmail() ? ' / '.$ticket->getEmail() : '';

                    if(($related=$ticket->getRelatedTicketsCount())) {

                        echo sprintf('&nbsp;&nbsp;<a href="tickets.php?a=search&query=%s" title="Related Tickets">(<b>%d</b>)</a>',

                                    urlencode($ticket->getEmail()),$related);

                    }

                    ?>

					 <?php if(!$thisuser->isHimself()){ //olfak ?>

                    <a href="mailto:<?=rawurlencode($ticket->getEmail())?>?subject=<?=rawurlencode(Format::htmlchars($ticket->getSubject()))?><?=rawurlencode(' [TICKET #'.$ticket->getExtId()).']&cc=support@compumatik.com'?><?=$ticket->getEmail()!=$ticket->getOnBehalfOf()?rawurlencode(';'.$ticket->getOnBehalfOf()):''?>&body=<?=rawurlencode("\n\n".$cfg->getReplySeparator()."\n\n")?>" class="ost-chipbtn ost-chipbtn-orange" style="background:#F60; color:#FFF; width:auto; border:1px solid #FF7C01; font-size:12px; font-weight:bold; float:right; padding:0 5px; margin:0px;">SEND EMAIL</a>

					<?php } ?>

				</td>



            </tr>



            <tr>



                <th>Phone:</th>



                <td><?=Format::phone($ticket->getPhoneNumber())?></td>



            </tr>



            <tr>



                <th>Authorized By:</th>



                <td><? $c = getContact(0, $ticket->getOnBehalfOf()); echo $c[0].' '.$c[1].($c[0] || $c[1] ? ', ': '').$c[2]?><?=$c[3]?', '.$c[3]:''?></td>



            </tr>



            <tr>

            	<th>Total Ticket Time:</th>

                <td align="right">

                	<nobr><strong><?php

					$l=db_query('SELECT id, timein, timeout FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$ticket->getId().'" ');

					$total_duration='';

					while($ligne = mysqli_fetch_array($l)){

						//echo $ligne['timein'].' / '.$ligne['timeout'].'<br />';

						$total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

					}

					echo $total_duration? $total_duration:'-';

                    ?></strong></nobr> 

                </td>

            </tr>



           <!-- <tr>



                <th>Tel:</th>



                <td><?=$c[3]?$c[3]:'-'?></td>



            </tr> -->



        </table>



     </td>



    </tr>

	<?php if (!(defined('UI_MODERN') && UI_MODERN)) { /* Modern shows the subject in the title line */ ?><tr><td colspan=2 class="msg">Subject: <?=Format::htmlchars($ticket->getSubject())?></td></tr><?php } ?>

    <?php if($ticket->getCc()){ ?><tr><td colspan=2 class="msg">Cc: <?=Format::htmlchars($ticket->getCc())?></td></tr><?php } ?>



    <?php if($__modern) { include(STAFFINC_DIR.'modern/client_card.inc.php'); } else { /* Classic client panel */ ?>
    <tr>



     <td valign="top">



        <?php 

        $grouptests=db_query('SELECT group_id FROM '.STAFF_TABLE.' WHERE staff_id="'.$thisuser->getId().'"');

        $grouptest=mysqli_fetch_array($grouptests);

        if($grouptest['group_id']<5) {

        ?>

        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0>

        	<tr><th>Open Tickets</th></tr>

        	<tr><td>

            	<?php

				//$query2 = db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE client_id = "'.$ticket->getAccountId().'" AND status = "open" AND ticket_id <> "'.$ticket->getId().'"  ');

				$query2 = db_query('SELECT t.ticket_id, t.ticketID, t.subject, s.firstname, s.lastname FROM '.TICKET_TABLE.' t, ost_staff s WHERE t.client_id = "'.$ticket->getAccountId().'" AND t.status = "open" AND t.staff_id=s.staff_id');

				

				$list = '';

				$totl = 0;

				while(list($ticket_id, $ticketID, $subject, $firstname, $lastname)=db_fetch_row($query2)){

					$totl++;

					$olfak_tech = strtoupper(substr($firstname, 0, 1).''.substr($lastname, 0, 1));

					if($ticket_id==$ticket->getId()) $list .= '#'.$ticketID.' - <strong>'.$olfak_tech.'</strong> - <span style="color:#000;">'.$subject.'</span><br />';

					else $list .= '<a href="tickets.php?id='.$ticket_id.'" target="_blank">#'.$ticketID.' - <strong>'.$olfak_tech.'</strong> - <span style="color:#000;">'.$subject.'</span></a><br />';

				}

				//echo $totl.' open ticket(s)<br />';

				echo $list;

				//$query2 = db_query('SELECT COUNT(ticket_id) as tot2 FROM '.TICKET_TABLE.' WHERE status = "open" ');

				//list($tot2)=db_fetch_row($query2);

			?>

            

            

            </td></tr>

            <?php /* ?><tr><th>Assigned Staff:</th><th><?=$staff?Format::htmlchars($staff->getName()):'- unassigned -'?></th></tr>

            <tr><th nowrap>Last Response:</th><td><?=Format::db_datetime($ticket->getLastResponseDate())?></td></tr>

            <tr><th nowrap>Last Message:</th><td><?=Format::db_datetime($ticket->getLastMessageDate())?></td></tr>

            <?php if($ticket->isOpen()){ ?>

            <tr><th>Due Date:</th><td><?=Format::db_datetime($ticket->getDueDate())?></td></tr>

            <?php }else { ?>

            <tr><th>Close Date:</th><td><?=Format::db_datetime($ticket->getCloseDate())?></td></tr><?php } ?>

            <tr><th>Help Topic:</th><td><? $ht=$ticket->getHelpTopic();  echo Format::htmlchars($ht?$ht:'N/A'); ?></td></tr>

            <tr><th>IP Address:</th><td><?=$ticket->getIP()?></td></tr><?php */ ?>

        </table>

        <?php 

        }

        ?>





     </td>



     <td valign="top">



        <table align="center" class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border="0">

            



            <tr>

            	<th>Services Plans</th>

            	<td>&nbsp;</td>





            </tr>



            <tr>

                <td rowspan="5" colspan="2" valign="top">

                <?php

                if(getAccountContract($ticket->getAccountId())){

					$assistance = array();

					$ass = db_query('SELECT reason_id, reason_name FROM '.LOG_REASON_TABLE.' WHERE type = "assistance" order by reason_name ASC');

					while($ligne3 = mysqli_fetch_array($ass)) $assistance[$ligne3['reason_id']] = ucwords($ligne3['reason_name']);

				

					$sps = db_query('SELECT contract_name, contract_assistance, contract_hours, contract_description FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ('.getAccountContract($ticket->getAccountId()).') ORDER BY contract_name ASC');

					while(list($contract_name, $contract_assistance, $contract_hours, $contract_description)=db_fetch_row($sps)){

						$pieces = explode(',', $contract_assistance);

						/*$assist = array();

						foreach($pieces as $value) if($value) array_push($assist, $assistance[$value]);

						echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;&nbsp;&nbsp;<u>'.$contract_name.'</u>: <span style="color:#C00; font-weight:bold;">'.($contract_hours&& $assist?$contract_hours.'H ASSISTANCE':($assist?'UNLIMITED ASSISTANCE':'BILLABLE ASSISTANCE')).'</span>'.($assist?' ('.implode(', ', $assist).')':'').'<br />';*/

						echo '&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;&nbsp;&nbsp;<u>'.$contract_name.'</u>: ';

						foreach($assistance as $reason_id=>$value) echo '<span style="color:'.(in_array($reason_id,$pieces)?'#090':'#C00').'; font-weight:100; padding:0 5px 0 5px;">'.$value.'</span>'.($i++!=(count($assistance)-1)?'|':'');

						echo '<br />';

						$i = 0;

					}

					

				}

				?></td>

            </tr>



        </table>



     </td>



    </tr>
    <?php } /* end Classic client panel */ ?>

    

    

 

 

<SCRIPT language="javascript">

function clignote() {

	if(!document.getElementById("blink")){ return; }

	if(document.getElementById("blink").style.visibility != 'inherit'){

		document.getElementById("blink").style.visibility = 'inherit';

	} else {

		document.getElementById("blink").style.visibility = 'hidden';

	}

}

var timer=setInterval("clignote()", 900);

</SCRIPT>     

<?php 

#olfak

if($ticket->getSpecialNote() || getClientAlert($ticket->getAccountId())) echo '<tr><td colspan="2" class="msg" style="background-color:red; padding:0;">

'.(getClientAlert($ticket->getAccountId())?'<div id="olfak_blink2" style="background-color:#154360; color:#f8f9f9; font-size:14px; padding:5px;">'.ucfirst(getClientAlert($ticket->getAccountId())).'</div>':'').'

'.($ticket->getSpecialNote()?'<div id="olfak_blink" style="background-color:red; color:#f7f9f9; font-size:14px; padding:5px; margin-top:0px;"><!--<u>Special Notes</u>: --><!--<MARQUEE BEHAVIOR="scroll"> -->'.ucfirst($ticket->getSpecialNote()).'<!--</MARQUEE> --></div>':'').'</td></tr>';





if($thisuser->canManageTickets() || $thisuser->isManager()){ ?> 



<!--<tr><td colspan="2" class="msg">Action</td></tr> -->

<tr><td colspan="2"><table class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0><tr><td>

        <form name=action action='tickets.php?id=<?=$id?>' method=post class="inline" style="padding-bottom:0; margin-bottom:0; min-height:50px;" >

            <input type='hidden' name='ticket_id' value="<?=$id?>"/>

             <input type='hidden' name='a' value="process"/>

            

            <table style="width:100%; border:none; cellspacing:0; cellpadding:0;">

                <tr>

                    <td style="vertical-align:top; padding-right:10px;">

                        <span for="do"><b>Action:</b></span><br>

                        <select id="do" name="do" style="width:150px;" onChange="if (this.options[this.selectedIndex].value=='merge') {document.getElementById('merge').style.display='inline'; document.getElementById('working_status').style.display='none'; document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else if (this.options[this.selectedIndex].value=='working') {document.getElementById('working_status').style.display='inline'; document.getElementById('merge').style.display='none'; document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else if (this.options[this.selectedIndex].value=='close') {document.getElementById('working_status').style.display='none'; document.getElementById('merge').style.display='none'; document.getElementById('problem').style.display='block'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true; } else {document.getElementById('merge').style.display='none'; document.getElementById('working_status').style.display='none';  document.getElementById('problem').style.display='none'; this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true;}"  >

                            <option value="">Select Action</option>

                            <option value="working" <?=$info['do']=='working'?'selected':''?> >Ticket Status</option>

                            <option value="change_priority" <?=$info['do']=='change_priority'?'selected':''?> >Change Priority</option>

                            <?php if(!$ticket->isoverdue()){ ?>

                            <option value="overdue" <?=$info['do']=='overdue'?'selected':''?> >Mark Overdue</option>

                            <?}?>

                            <?php if($ticket->isAssigned()){ ?>

                            <option value="release" <?=$info['do']=='release'?'selected':''?> >Release (unassign)</option>

                            <?}?>

                            <?php if($thisuser->canCloseTickets()){

                                //if you can close a ticket...reopening it is given.

                                if($ticket->isOpen()){?>

                                 <option value="close" <?=$info['do']=='close'?'selected':''?> >Close Ticket</option>

                                <?php }else{?>

                                 <option value="reopen" <?=$info['do']=='reopen'?'selected':''?> >Reopen Ticket</option>

                                <?php }

                            }?>

                            <?php

                             if($thisuser->canManageBanList()) {

                                if(!$emailBanned) {?>

                                    <option value="banemail" >Ban Email <?=$ticket->isOpen()?'&amp; Close':''?></option>

                                <?php }else{?>

                                    <option value="unbanemail">Un-Ban Email</option>

                                <?php }

                             }?>

                            <?php if($thisuser->canDeleteTickets()){ //oooh...fear the deleters! ?>

                            <option value="delete" >Delete Ticket</option>

                            <option value="merge" <?=$info['do']=='merge'?'selected':''?> >Merge with</option>

                            <?php }?>

                        </select>

                        <span id="working_status" style="display:none; margin:0 10px;">

                             <select name="working_status">

                              <?php $working_statuses=db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC'); while($working_status = mysqli_fetch_array($working_statuses)) if($working_status['id']) echo '<option value="status_'.$working_status['id'].'" >'.$working_status['description'].'</option>'; ?>

                            </select>

                        </span>

                        <span id="merge" style="display:none; margin:0 10px;">

                             <select name="merged">

                             <?php

                                $resp=db_query('SELECT ticket_id, ticketID, subject FROM '.TICKET_TABLE.' WHERE ticket_id<>"'.$ticket->getId().'" AND client_id = "'.$ticket->getAccountId().'" AND status<>"closed" ORDER BY ticketID ASC');

                                while($row=db_fetch_array($resp)){ ?>

                                    <option value="<?=$row['ticket_id']?>">Ticket #<?=$row['ticketID']?> - <?=strlen($row['subject'])>100?substr($row['subject'], 0, 100).'...':$row['subject']?></option>

                                <?php }?>

                            </select>

                                <br /><span style="color:#C00;">* The selected ticket will be irreversibly emptied and closed.</span>

                        </span>

                    </td>

                    

                    <td style="vertical-align:top; padding-right:10px;">

                        <span for="ticket_status"><b>Ticket Status:</b></span><br>

                        <select id="ticket_status" name="ticket_status" style="width:150px;" onchange="updateStatusColor(this); updateTicketStatus(this.value);">

                            <option value="">Select Status</option>

                            <?php

                            $current_status = $ticket->getWorkingStatus();

                            //olfakerror_log("Current status for ticket ".$ticket->getId().": ".$current_status);

                            $statuses = db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC');

                            if($statuses && mysqli_num_rows($statuses) > 0) {

                                while($status = mysqli_fetch_array($statuses)) {

                                    if($status['id']) {

                                        $selected = ($current_status == $status['id']) ? 'selected' : '';

                                        $color = $status['color'] ? $status['color'] : '#000000';

                                        echo '<option value="'.$status['id'].'" '.$selected.' style="background-color: '.$color.'; color: white;">'.$status['description'].'</option>';

                                    }

                                }

                            } else {

                                echo '<option value="">Debug: Status table empty or error</option>';

                            }

                            ?>

                        </select>

                    </td>

                    

                    <td style="vertical-align:top; padding-right:10px;">

                        <span for="ticket_priority"><b>Priority:</b></span><br>

                        <select id="ticket_priority" name="ticket_priority" style="width:150px;" <?=!$info['do']?'disabled':''?> >

                            <option value="0" selected="selected">-Unchanged-</option>

                            <?php

                            $priorityId=$ticket->getPriorityId();

                            $resp=db_query('SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE);

                            while($row=db_fetch_array($resp)){ ?>

                                <option value="<?=$row['priority_id']?>" <?=$priorityId==$row['priority_id']?'disabled':''?> ><?=$row['priority_desc']?></option>

                            <?php }?>

                        </select>

                    </td>

                    

                    <td style="vertical-align:bottom; padding-left:10px;">

                        <input class="button" type="submit" value="GO">

                    </td>

                </tr>

            </table>

        </form>

</td></tr></table></td></tr>



<? } ?>





<?php

$logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$ticket->getId().'" AND (part1_name<>"" OR part2_name<>"" OR part3_name<>"") ORDER BY ticket_id ASC');

if(mysqli_num_rows($logs)){

	echo '<tr><td colspan="2"><table class="ticketinfo" cellspacing="1" cellpadding="3" width="100%" border=0><tr><th width=110>Part(s):</th><td>';

	while($ligne = mysqli_fetch_array($logs)){

		//olfak

		for($l=1; $l<=6; $l++){

				if($ligne['part'.$l.'_name']){

					$part_qty = $ligne['part'.$l.'_qty']>0?$ligne['part'.$l.'_qty']:1;

					$part_unitprice = round($ligne['part'.$l.'_unitprice']>0?$ligne['part'.$l.'_unitprice']:$ligne['part'.$l.'_price']/$part_qty, 2);

					$temp = $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' (<strong>'.$part_qty.' x '.$part_unitprice.' $ = '.$ligne['part'.$l.'_price'].' $</strong>) ':'');

					echo $temp.'<br />';

				}

		}

		?>

<? //echo $ligne['part1_name']?$ligne['part1_name'].''.($ligne['part1_price']?' ('.$ligne['part1_price'].' $)<br />':''):''?>

<? //echo $ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name'].($ligne['part2_price']?' ('.$ligne['part2_price'].' $)<br />':''):''):''?>

<? //echo $ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name'].($ligne['part3_price']?' ('.$ligne['part3_price'].' $)<br />':''):''):''?></td>

    	<?php

	}

	echo '</td></tr></table></td></tr>';

}

?>







</table>

<?

$msg = $_GET['msg'] ? $_GET['msg'] : '';

$_GET['msg'] = '';

?>



<div>



    <?if($errors['err'] && $_POST['a']=='process') {?>



        <p align="center" id="errormessage"><?=$errors['err']?></p>



    <?}elseif($msg && $_POST['a']=='process' || $_POST['a']=='update' ) {?>



        <p align="center" id="infomessage"><?=$msg?></p>



    <?}elseif($warn) {?>



        <p id="warnmessage"><?=$warn?></p>



    <?}elseif($msg) {?>



        <p align="center" id="infomessage"><?=$msg?></p>



    <?}?>



</div>



<?



/*olfak



//Ticket adminstrative options...admin,managers and staff with manage perm allowed.



if($thisuser->canManageTickets() || $thisuser->isManager()){ ?> 



<table cellpadding="0" cellspacing="2" border="0" width="100%" class="ticketoptions">



    <tr><td>



        <form name=action action='tickets.php?id=<?=$id?>' method=post class="inline" >



            <input type='hidden' name='ticket_id' value="<?=$id?>"/>



             <input type='hidden' name='a' value="process"/>



            <span for="do"> &nbsp;<b>Action:</b></span>



            <select id="do" name="do" 



              onChange="this.form.ticket_priority.disabled=strcmp(this.options[this.selectedIndex].value,'change_priority','reopen','overdue')?false:true;">



                <option value="">Select Action</option>



                <option value="change_priority" <?=$info['do']=='change_priority'?'selected':''?> >Change Priority</option>



                <?if(!$ticket->isoverdue()){ ?>



                <option value="overdue" <?=$info['do']=='overdue'?'selected':''?> >Mark Overdue</option>



                <?}?>



                <?if($ticket->isAssigned()){ ?>



                <option value="release" <?=$info['do']=='release'?'selected':''?> >Release (unassign)</option>



                <?}?>



                



                <?if($thisuser->canCloseTickets()){



                    //if you can close a ticket...reopening it is given.



                    if($ticket->isOpen()){?>



                     <option value="close" <?=$info['do']=='close'?'selected':''?> >Close Ticket</option>



                    <?}else{?>



                        <option value="reopen" <?=$info['do']=='reopen'?'selected':''?> >Reopen Ticket</option>



                    <?}



                }?>



                <?php



                 if($thisuser->canManageBanList()) {



                    if(!$emailBanned) {?>    



                        <option value="banemail" >Ban Email <?=$ticket->isOpen()?'&amp; Close':''?></option>



                    <?}else{?>



                        <option value="unbanemail">Un-Ban Email</option>



                    <?}



                 }?>



                



                <?if($thisuser->canDeleteTickets()){ //oooh...fear the deleters! ?>



                <option value="delete" >Delete Ticket</option>



                <?}?>



            </select>



            <span for="ticket_priority">Priority:</span>



            <select id="ticket_priority" name="ticket_priority" <?=!$info['do']?'disabled':''?> >



                <option value="0" selected="selected">-Unchanged-</option>



                <?



                $priorityId=$ticket->getPriorityId();



                $resp=db_query('SELECT priority_id,priority_desc FROM '.TICKET_PRIORITY_TABLE);



                while($row=db_fetch_array($resp)){ ?>



                    <option value="<?=$row['priority_id']?>" <?=$priorityId==$row['priority_id']?'disabled':''?> ><?=$row['priority_desc']?></option>



                <?}?>



            </select>



                &nbsp;&nbsp;



            <input class="button" type="submit" value="GO">



        </form>



    </tr></td>



</table>



<?}?>



<br>



<? */



//Internal Notes





/*

$sql ='SELECT note_id,title,note,source,created FROM '.TICKET_NOTE_TABLE.' WHERE ticket_id='.db_input($id).' ORDER BY created DESC';



if(($resp=db_query($sql)) && ($notes=db_num_rows($resp))){



    $display=($notes>5)?'none':'block'; //Collapse internal notes if more than 5.

	$display='block'; #olfal



?>



<div align="left">



    <a class="Icon note" href="#" onClick="toggleLayer('ticketnotes'); return false;">Internal Notes (<?=$notes?>)</a><br><br>



    <div id='ticketnotes' style="display:<?=$display?>;text-align:center;"> 



        <?



        while($row=db_fetch_array($resp)) {?>



        <table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>



            <tr><th><?=Format::db_daydatetime($row['created'])?>&nbsp;-&nbsp; posted by <?=$row['source']?></th></tr>



            <? if($row['title']) {?>



            <tr class="header"><td><?=Format::display($row['title'])?></td></tr>



            <?} ?>



            <tr><td><?=Format::display($row['note'])?></td></tr>



        </table>



     <?} ?>



   </div>



</div>



<? }*/ ?>



<div align="left">



    <a class="Icon thread" href="#" onClick="toggleLayer('ticketthread'); return false;">Ticket Thread</a>



    <div id="ticketthread" class="viewticket">



	<?



	$search = array (

              "'<script[^>]*?>.*?</script>'si",  //remove js

              "'<style[^>]*?>.*?</style>'si", //remove css 

              "'<head[^>]*?>.*?</head>'si", //remove head

              "'<link[^>]*?>.*?</link>'si", //remove link

              "'<object[^>]*?>.*?</object>'si"

         ); 

	$replace = array ( 

              "",

              "",

              "",

              "",

              ""

         );

	

	$sql_notes ='SELECT note_id,title,note,source,created, msg_id, response_id FROM '.TICKET_NOTE_TABLE.' WHERE ticket_id='.db_input($id).' ORDER BY note_id ASC';

	$array_notes = $array_notes2 = array();

	if(($resp_notes=db_query($sql_notes)) && ($notes=db_num_rows($resp_notes))){

    	while($row_notes=db_fetch_array($resp_notes)){

			$array_notes[$row_notes['msg_id']][$row_notes['response_id']][$row_notes['note_id']] = array('title' => $row_notes['title'], 'note' => $row_notes['note'],'source' => $row_notes['source'], 'created' => $row_notes['created']);

			$array_notes2[str_replace(array(':','-',' '), '', $row_notes['created'])] = array('title' => $row_notes['title'], 'note' => $row_notes['note'],'source' => $row_notes['source'], 'created' => $row_notes['created']);

		}

	}

	//echo '<pre>'.print_r($array_notes2).'</pre>';



	    //get messages



        $sql='SELECT msg.msg_id,msg.created,msg.message,msg.email,count(attach_id) as attachments FROM '.TICKET_MESSAGE_TABLE.' msg '.



            ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  msg.ticket_id=attach.ticket_id AND msg.msg_id=attach.ref_id AND ref_type='M' ".



            ' WHERE  msg.ticket_id='.db_input($id).



            ' GROUP BY msg.msg_id ORDER BY msg.created'; 



	    $msgres =db_query($sql);

		

		$i = 0;



	    while ($msg_row = db_fetch_array($msgres)) {

			

            $msgid = $msg_row['msg_id'];

			

			//olfak old internal notes 2

			foreach($array_notes2 as $c=>$value){

				if($c <= str_replace(array(':','-',' '), '', $msg_row['created'])){

					?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($value['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$value['source']?></th></tr>

            				<? if($value['title']) {?><tr class="header"><td><?=Format::display($value['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($value['note'])?></td></tr>

        				</table>

     				<?

					unset($array_notes2[$c]);

				}

			}



		    ?>



		    <table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>



		        <tr><th><?=Format::db_daydatetime($msg_row['created'])?> <?=$msg_row['email']?' - '.$msg_row['email']:''?></th></tr>



                <? if($msg_row['attachments']>0){ ?>



                <tr class="header"><td><?=$ticket->getAttachmentStr($msg_row['msg_id'],'M')?></td></tr> 



                <? } ?>

                

                <?php

				//olfak

				$images = array();

				$sql_images ='SELECT attach_id, file_name FROM '.TICKET_ATTACHMENT_TABLE. ' WHERE deleted=0 AND ticket_id='.db_input($id).' AND ref_id='.db_input($msg_row['msg_id']).' AND ref_type='.db_input('M');

        		$res_images=db_query($sql_images);

        		if($res_images && db_num_rows($res_images)){

            		while(list($attach_id, $file_name)=db_fetch_row($res_images)){

						$extension = strtolower(substr($file_name,-3));

						if(strtolower($extension)=='gif' || strtolower($extension)=='png' || strtolower($extension)=='jpg'){

							$hash=MD5($id*$msg_row['msg_id'].session_id());

							$images[$file_name] = 'attachment2.php?id='.$attach_id.'&ref='.$hash.'';

						}

            		}

        		}

				//print_r($images);

				//foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val.'?', $msg_row['message']);

				foreach($images as $cle=>$val) $msg_row['message'] = str_replace('cid:'.$cle, $val, $msg_row['message']);

				?>

                

                <tr><td><?php echo get_excerpt(preg_replace($search, $replace, $msg_row['message'])); ?></td></tr>



		    </table>



            <?

			

			//olfak old internal notes

			/*if(!$i && count($array_notes[0][0])) {

				$temp = $array_notes[0][0];

				foreach($temp as $row_notes){?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($row_notes['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$row_notes['source']?></th></tr>

            				<? if($row_notes['title']) {?><tr class="header"><td><?=Format::display($row_notes['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($row_notes['note'])?></td></tr>

        				</table>

     			<? }

				unset($array_notes[0][0]);

				$i++;

			}

				

				

				

			//olfak new on closing ticket (no response ID)

			if(count($array_notes[$msgid][0])) {

				$temp = $array_notes[$msgid][0];

				foreach($temp as $row_notes){?>

        			<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            			<tr><th><?=Format::db_daydatetime($row_notes['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$row_notes['source']?></th></tr>

            			<? if($row_notes['title']) {?><tr class="header"><td><?=Format::display($row_notes['title'])?></td></tr><? } ?>

            			<tr><td><?=Format::display($row_notes['note'])?></td></tr>

        			</table>

     			<? }

				unset($array_notes[$msgid][0]);

			}*/



            //get answers for messages



            $sql='SELECT resp.*,log.timelogged,log.timein,log.timeout,log.creation,count(attach_id) as attachments, log.part1_name, log.part2_name, log.part3_name, log.part1_price, log.part2_price, log.part3_price, log.trip, log.reason, log.assistance, log.outsource FROM '.TICKET_RESPONSE_TABLE.' resp '.



                ' LEFT JOIN '.TICKET_ATTACHMENT_TABLE." attach ON  resp.ticket_id=attach.ticket_id AND resp.response_id=attach.ref_id AND ref_type='R' ".



                ' LEFT JOIN '.TIME_LOG_TABLE." log ON  resp.log_id=log.id ".



                ' WHERE msg_id='.db_input($msg_row['msg_id']).' AND resp.ticket_id='.db_input($id).



                ' GROUP BY resp.response_id ORDER BY resp.created';



		    $resp = db_query($sql);



		    while ($resp_row = db_fetch_array($resp)) {

                $respID=$resp_row['response_id'];

			

				//olfak new internal notes internal notes 2

				foreach($array_notes2 as $c=>$value){

					if($c <= str_replace(array(':','-',' '), '', $resp_row['creation'])){

					?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($value['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$value['source']?></th></tr>

            				<? if($value['title']) {?><tr class="header"><td><?=Format::display($value['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($value['note'])?></td></tr>

        				</table>

     				<?

					unset($array_notes2[$c]);

					}

				}

				

                ?>

    		    <table align="center" class="response" cellspacing="0" cellpadding="1" width="100%" border=0>

<?



								 list($dat, $tim) = explode(' ', $resp_row['creation']);

?>

                                    

                                    

    		        <tr><th <?=$resp_row['sent']?'':'style="background-color:#D9FFC2;"'?>>

                    

					<?//=$resp_row['sent']?Format::db_daydatetime($resp_row['created']):Format::db_daydatetime($resp_row['timein'])?>

                    <?=Format::db_daydatetime($resp_row['timein'])?>

                    &nbsp;-&nbsp;<?//=$resp_row['staff_name']?>

					<?=display_techs($resp_row['staff_id'], $resp_row['outsource'])?>

                    &nbsp;

					<?=$resp_row['creation']?'<span style="font-size:10px; font-weight:100;">&nbsp;(Work Started On: '.$resp_row['timein'].')<span>':''?><?=$resp_row['part1_name']||$resp_row['part2_name']||$resp_row['part3_name']?'&nbsp;&nbsp;<strong style="font-size:13px; '.($resp_row['timein']==$resp_row['timeout']?'color:#C00;':'color:#090;').'">P</strong>':''?><?=$resp_row['trip']&&$resp_row['trip']!=15?'&nbsp;&nbsp;<strong style="font-size:13px; '.($resp_row['timein']==$resp_row['timeout']?'color:#C00;':'color:#090;').'">T</strong>':''?></th><th style="width:350px; text-align:right; <?=$resp_row['sent']?'':' background-color:#D9FFC2;'?>"><div style="float:left;"><? $temp=db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="reason" and reason_id="'.$resp_row['reason'].'"'); $temp = mysqli_fetch_array($temp); $temp2=db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE type="assistance" and reason_id="'.$resp_row['assistance'].'"'); $temp2 = mysqli_fetch_array($temp2); echo $temp2['reason_name'].'&nbsp;-&nbsp;'.$temp['reason_name']; ?></div><div style="float:right;"><?=duration($resp_row['timein'], $resp_row['timeout'])?></div>

                           

                           </th></tr>



                    <? if($resp_row['attachments']>0){ ?>



                    <tr class="header">



                        <td colspan="2"><?=$ticket->getAttachmentStr($respID,'R')?></td></tr>



                    <? }?>



			        <? /*olfak ?><tr><td colspan="2"><div style="text-overflow: ellipsis; word-wrap:break-word; width:950px;"><pre><?=Format::display($resp_row['response'])?></pre></div></td></tr><? */ ?>



			        <tr><td colspan="2"><div class="more"><?=preg_replace($search, $replace, $resp_row['response'])?></div></td></tr>



		        </table>

				<? 

				

				//olfak new internal notes

				/*if(count($array_notes[$msgid][$respID])) {

					$temp = $array_notes[$msgid][$respID];

					foreach($temp as $row_notes){?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($row_notes['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$row_notes['source']?></th></tr>

            				<? if($row_notes['title']) {?><tr class="header"><td><?=Format::display($row_notes['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($row_notes['note'])?></td></tr>

        				</table>

     				<? }

					unset($array_notes[$msgid][$respID]);

				}*/





	        }

			

	    }

		

			

		//olfak the rest of internal notes (merged ticket for example)

		/*if(count($array_notes)) {

			foreach($array_notes as $temp2)

				foreach($temp2 as $temp)

					foreach($temp as $row_notes){?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($row_notes['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$row_notes['source']?></th></tr>

            				<? if($row_notes['title']) {?><tr class="header"><td><?=Format::display($row_notes['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($row_notes['note'])?></td></tr>

        				</table>

     			<? }

			}*/

			

		

			

			foreach($array_notes2 as $c=>$value){

				if($c){

					?>

        				<table align="center" class="note" cellspacing="0" cellpadding="1" width="100%" border=0>

            				<tr><th><?=Format::db_daydatetime($value['created'])?>&nbsp;-&nbsp;Internal note posted by <?=$value['source']?></th></tr>

            				<? if($value['title']) {?><tr class="header"><td><?=Format::display($value['title'])?></td></tr><? } ?>

            				<tr><td><?=Format::display($value['note'])?></td></tr>

        				</table>

     				<?

					unset($array_notes2[$c]);

				}

			}

	    ?>



    </div>



</div>



<table align="center" cellspacing="0" cellpadding="3" width="90%" border=0>



  <?if($_POST['a']!='process') {?>



  <tr> <td align="center">



     <?if($errors['err']) {?>



        <p align="center" id="errormessage"><?=$errors['err']?></p>



    <?}elseif($msg) {?>



        <p align="center" id="infomessage"><?=$msg?></p>



    <?}?> 



  </td></tr>



  <?}?>



  <tr> <td align="center">



        <div class="tabber">



    <?php // olfak Begin of MOD List Attachment Files in View Ticket, by Masino Sinaga, September 12, 2011 ?>

	<?php /*if ($ticket->checkAttachments()) { ?>

    <div id="attachments" class="tabbertab">

      <h2>Attachments</h2>		

        <table align="center" class="message" cellspacing="0" cellpadding="1" width="100%" border=0>

         <tr class="header"><td><?=$ticket->getAttachments($id)?></td></tr> 

		</table>

    </div>

	<?php }*/ ?>

	<?php // End of MOD List Attachment Files in View Ticket, by Masino Sinaga, September 12, 2011 ?>

    <?php //echo $_SERVER['DOCUMENT_ROOT'];?>

    

            <div id="reply" class="tabbertab" align="left" style="position:relative;">



                <h2>Post Reply</h2>



                <p>



                    <form action="tickets.php?id=<?=$id?>#reply" name="reply" id="replyform" method="post" enctype="multipart/form-data">



                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        

                        <input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>">



                        <input type="hidden" name="msg_id" value="<?=$msgid?>">



                        <input type="hidden" name="a" value="reply">



                        <div><font class="error">&nbsp;<?=$errors['response']?>&nbsp;<?=$errors['assistance']?>&nbsp;<?=$errors['reason']?>&nbsp;<?=$errors['duedate']?></font></div>



                        <div>



                           <?



                            $sql='SELECT premade_id,title FROM '.KB_PREMADE_TABLE.' WHERE isenabled=1 AND (dept_id=0 OR dept_id='.db_input($ticket->getDeptId()).') ORDER BY title ASC';



                            $canned=db_query($sql);



                            if($canned && db_num_rows($canned)) {



                             ?>



                               Canned Response:&nbsp;



                               <select id="canned" name="canned"



                                onChange="getCannedResponse(this.options[this.selectedIndex].value,this.form,'response');this.selectedIndex='0';" >



                                <option value="0" selected="selected">Select a premade reply</option>



                                <?while(list($cannedId,$title)=db_fetch_row($canned)) { ?>



                                 <option value="<?=$cannedId?>" ><?=Format::htmlchars($title)?></option>



                                <?}?>



                               </select>&nbsp;&nbsp;&nbsp;<label><input type='checkbox' value='1' name=append checked="true" />Append</label>



                            <?}?>



                            <br /><br /><textarea name="response" id="response" cols="90" rows="9" wrap="soft" style="width:90%"><?=$info['response']?></textarea><br />



                        </div>



                        <?php if($cfg->canUploadFiles()){ //TODO: may be allow anyways and simply email out attachment?? ?>



                        <div style="margin-top: 3px;">



                            <label for="attachment" >Attach File:</label>



                            <input type="file" name="attachment" id="attachment" size=30px value="<?=$info['attachment']?>" /> 



                                <font class="error">&nbsp;<?=$errors['attachment']?></font>



                        </div>



                        <?php }?>



                        <?php if($ticket->getCc() || ($ticket->getOnBehalfOf()!=$ticket->getEmail())){ ?>



                        <div style="margin-top: 5px;">

                        

                        	<b></b>Copy Conform&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

                            

                            <?php if($ticket->getCc()){ ?><label><input type="checkbox" name="cc1" value="<?=$ticket->getCc()?>" checked > <?=$ticket->getCc()?></label><?php }?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

                            

                            <?php if($ticket->getOnBehalfOf()!=$ticket->getEmail()){ ?><label><input type="checkbox" name="cc2" value="<?=$ticket->getOnBehalfOf()?>" checked > <?=$ticket->getOnBehalfOf()?></label><?php }?>

                            



                        </div>



                        <?php }?>



                        <?



                         $appendStaffSig=$thisuser->appendMySignature();



                         $appendDeptSig=$dept->canAppendSignature();



                         $info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.



                         if($appendStaffSig || $appendDeptSig) { ?>



                          <div style="margin-top: 10px;">



                                <label for="signature" nowrap>Append Signature:</label>&nbsp;&nbsp;&nbsp;



                                <label><input type="radio" name="signature" value="none" > None</label>



                                <?if($appendStaffSig) {?>



                               <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':' checked'?> > My signature</label>



                                <?}?>



                                <?if($appendDeptSig) {?>



                                <label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature</label>



                                <?}?>



                           </div>



                         <?}?>

                         

                         

                      



                        <div class="ost-required-row" style="margin-top:15px; height:15px; color:#C00; clear:both;">

<script type="text/javascript">

function maria() {

	if(!document.getElementById("blink")){ return; }

	if(document.getElementById("blink").style.visibility != 'inherit'){

		document.getElementById("blink").style.visibility = 'inherit';

	} else {

		document.getElementById("blink").style.visibility = 'hidden';

	}

	

	/*if(document.getElementById("blink2").style.visibility != 'hidden'){

		document.getElementById("blink2").style.visibility = 'hidden';

	} else {

		document.getElementById("blink2").style.visibility = 'visible';

	}*/

}

</script>

                            <div style="float:left; width:150px;"><b>Assistance Mode:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="assistance" name="assistance" onChange="if (this.options[this.selectedIndex].value=='12' || this.options[this.selectedIndex].value=='16') {document.getElementById('trip2').style.display='inline'; document.getElementById('maria').style.display='inline';} else if (this.options[this.selectedIndex].value=='11') {document.getElementById('trip2').style.display='none'; document.getElementById('maria').style.display='inline';} else {document.getElementById('trip2').style.display='none'; document.getElementById('maria').style.display='none';}" style=""><option value=""></option><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<option value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance']?'selected':'').'>'.$ligne2['reason_name'].'</option>';

						   ?></select></div>

                           

                           <div style="float:left; width:115px;"><span id="trip2" style=" <?=($_POST['assistance']==12||$_POST['assistance']==16?'display=inline;':'display:none;')?> "><select name="trip"><?

                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');

							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'selected':'').' />'.$ligne4['reason_name'].'</option>';

						   ?></select></div>

                           

						   <div style="float:left; width:200px; padding-left:20px;"><b>Log Reason:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="reason" name="reason"><option value=""></option><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<option value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason']?'selected':'').'>'.$ligne3['reason_name'].'</option>';

						   ?></select><? //=getReasonName(5)?></div>



                        	<div style="float:right; width:320px;">

                        		<?=getStaffStatusMenu()?>

                        	</div>



                        </div>

                        




                        <div style="margin-top:15px; clear:both;">

                            <table width="100%"><tr>

                                <td width="110px"><b>Time Worked:</b></td>

                                <td>

                            <input id="timeout2" name="timeout2" type="hidden" value="<?=date("Y-m-d H:i:s")?>" />

                            

							<label class="ost-pill"><input name="timelog" type="radio" value="10800" <?=( ($_POST['timelog']==10800) ? 'checked="checked"' : '')?> />3h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="9000" <?=( ($_POST['timelog']==9000) ? 'checked="checked"' : '')?> />2h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="7200" <?=( ($_POST['timelog']==7200) ? 'checked="checked"' : '')?> />2h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="6300" <?=( ($_POST['timelog']==6300) ? 'checked="checked"' : '')?> />1h45</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="5400" <?=( ($_POST['timelog']==5400) ? 'checked="checked"' : '')?> />1h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="4500" <?=( ($_POST['timelog']==4500) ? 'checked="checked"' : '')?> />1h15</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="3600" <?=( ($_POST['timelog']==3600) ? 'checked="checked"' : '')?> />1h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="2700" <?=( ($_POST['timelog']==2700) ? 'checked="checked"' : '')?> />45min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="1800" <?=( ($_POST['timelog']==1800) ? 'checked="checked"' : '')?> />30min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="900" <?=( ($_POST['timelog']==900) ? 'checked="checked"' : '')?> />15min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="0" <?=( ($_POST['timelog']==0 || !$_POST['timelog']) ? 'checked="checked"' : '')?> />0min</label><span class="ost-gap">&nbsp;</span>

                                </td>

                            </tr></table>

                        </div>



                        <? /* ?><div style="margin-top: 10px;">

                            <table width="100%"><tr>

                                <td width="110px"><b>Due Date:</b></td>

                                <td>

                            <input id="duedate" name="duedate" type="text" value="<?=( ($_POST['duedate'] || $ticket->getDueDate()==NULL) ? $_POST['duedate'] : date('Y-m-d',strtotime($ticket->getDueDate())))?>" autocomplete="OFF" style="width:75px;" /><a href='javascript:NewCssCal("duedate","yyyymmdd","arrow",false,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>

                             &nbsp;&nbsp;

            				<?php

            					$min=$hr=null;

								$time = $_POST['time'] ? $_POST['time'] : date('H:i',strtotime($ticket->getDueDate()));

            					if($time) list($hr,$min)=explode(':',$time);

            					echo Misc::timeDropdown($hr,$min,'time');

            				?>

							<input type="hidden" name="old_duedate" value="<?=date('Y-m-d',strtotime($ticket->getDueDate()))?>" />

							<input type="hidden" name="old_time" value="<?=date('H:i',strtotime($ticket->getDueDate()))?>" />

                                </td>

                            </tr></table>

                        </div><? */ ?>



                        <div style="margin-top: 10px;">

                            <table width="100%"><tr>

                                <td width="33%" valign="middle"><b>Close Ticket ?</b>&nbsp;&nbsp;&nbsp;

                                <? $checked=isset($info['ticket_status'])?'checked':''; //Staff must explicitly check the box to change status..

                            		if($ticket->isOpen()){?>

                            			<label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Close" <?=$checked?> > Close on Reply</label>

                            		<?}else{ ?>

                            			<label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Reopen" <?=$checked?> > Reopen on Reply</label>

                            		<?}?>

                                </td>

                                <td width="33%" valign="middle">

                                	<div id="maria" style="margin-top: 0px; <?=($_POST['assistance']==12||$_POST['assistance']==16?'display=inline;':($_POST['assistance']==11?'display=inline;':'display:none;'))?>"> <? $checked=isset($info['ticket_parts_status'])?'checked':'';?><label><input type="checkbox" name="ticket_parts_status" id="l_ticket_parts_status" value="1" <?=$checked?> > No parts used or delivered onsite</label></div>

                        	</td>

                            </tr></table>

                        </div>

                        

                        <div  style="margin-left: 0px; margin-top: 15px; margin-bottom: 10px; border: 0px;">

                        	<input class="button" type='submit' value='Post Reply' style="background-color:#22b14c;" />



                            <input class="button" type='reset' value='Reset' style="background-color:#ed1c24;" />



                            <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />



                         </div>



                    </form>                



                </p>

                

            <table style="position:absolute; bottom:0; right:0; display:none;"><tr>

                <th width="22" align="left">Reminder:</th>

                <td><form name=action action='tickets.php?id=<?=$id?>' method=post class="inline" style="padding-bottom:0; margin-bottom:0;" ><input type='hidden' name='ticket_id' value="<?=$id?>"/><input type='hidden' name='a' value="reminder"/>

                    

                    <input id="reminder" name="reminder" type="text" value="<?=($ticket->getReminder()&&$ticket->getReminder()!='0000-00-00 00:00:00'?date('Y-m-d',strtotime($ticket->getReminder())):'')?>" autocomplete="OFF" style="width:70px;" /><a href='javascript:NewCssCal("reminder","yyyymmdd","arrow",true,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>

                    

				&nbsp;&nbsp;<input class="button" type="submit" value="SAVE" style="background-color:#22b14c;"></form></form></td>



            </tr><tr><td colspan="2" style="color:#000; font-size:9px; font-weight:bold; text-align:right;"><i>** Will send a reminder email to the assign tech</i></td></tr></table>



            </div>

            

<script>

function radio() { 

	for(i=0;i<6;i++){

  		if(document.logg.assistance[i].checked){

			var tst = document.logg.assistance[i].value;

			break;

  		} 

	}

	if(tst==12 || tst==16) document.getElementById('trip1').style.display='block';

	else document.getElementById('trip1').style.display='none';

	//Maria Parts

	if(tst==11 || tst==12 || tst==16) document.getElementById('maria2').style.display='block';

	else document.getElementById('maria2').style.display='none';

} 

function timing() { 

	for(i=0;i<2;i++){

  		if(document.logg.timechoice[i].checked){

			var tst2 = document.logg.timechoice[i].value;

			break;

  		} 

	}

	if(tst2==1){

		document.getElementById('time1').style.display='block';

		document.getElementById('time2').style.display='none';

	}else{

		document.getElementById('time2').style.display='block';

		document.getElementById('time1').style.display='none';

	}

}

function radiob() { 

	for(i=0;i<6;i++){

  		if(document.loggb.assistance[i].checked){

			var tst = document.loggb.assistance[i].value;

			break;

  		} 

	}

	if(tst==12 || tst==16) document.getElementById('trip1b').style.display='block';

	else document.getElementById('trip1b').style.display='none';

	//Maria Parts

	if(tst==11 || tst==12 || tst==16) document.getElementById('maria2b').style.display='block';

	else document.getElementById('maria2b').style.display='none';

} 

function timingb() { 

	for(i=0;i<2;i++){

  		if(document.loggb.timechoice[i].checked){

			var tst2 = document.loggb.timechoice[i].value;

			break;

  		} 

	}

	if(tst2==1){

		document.getElementById('time1b').style.display='block';

		document.getElementById('time2b').style.display='none';

	}else{

		document.getElementById('time2b').style.display='block';

		document.getElementById('time1b').style.display='none';

	}

} 

</script>            

            

			

            <div id="log" class="tabbertab" align="left">



                <h2>Time Log</h2>



                <p>



                    <form action="tickets.php?id=<?=$id?>#log" name="logg" id="logg" method="post">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="msg_id" value="<?=$msgid?>">

                        <input type="hidden" name="a" value="log">

                        <div><font class="error">&nbsp;<?=$errors['response']?></font></div>



                        <div><table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><tr class="header ost-toggle" onclick="var b=document.getElementById('te-log'); var o=(b.style.display=='none'); b.style.display=o?'':'none'; this.className=o?'header ost-toggle open':'header ost-toggle';" title="Show / hide the time entries"><td colspan=7><span class="ost-caret">&#9656;</span> Time Entries <span id="te-log-count" class="ost-count-pill"></span></td></tr><tbody id="te-log" style="display:none"><tr><th width="60px">Date</th><th width="110px">Technician</th><th colspan="3" width="550px">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="60px" style="text-align:right;">Duration</th></tr>

                           <?

                             //$logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$id.'" ORDER BY id ASC');

                             $logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$id.'" ORDER BY timein ASC');

							 $i=0;

							 $total_duration='';

							 while($ligne = mysqli_fetch_array($logs)){

								 $i++;

								 $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

								 $duration = duration($ligne['timein'], $ligne['timeout']);

								 $pieces = explode('h', $duration);

								 $h = $pieces[0];

								 $pieces = explode('min', trim($pieces[1]));

								 $min = $pieces[0];

								 list($dat, $tim) = explode(' ', $ligne['timein']);

						   ?>

                     			<tr>

                                	<td><nobr><?=$dat?></nobr></td>

                                	<td><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></td>

                                    <td colspan="3">

										<div class="more" style="width:550px;">

											<?php //echo highlight_string($ligne['description'], true)?>

											<?php echo $ligne['description']?>

										</div>

										<?php echo $ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']||$ligne['part4_name']||$ligne['part5_name']||$ligne['part6_name']?'<br /><strong>Part(s)</strong>: ':''?>

					<? //echo $ligne['part1_name']?$ligne['part1_name'].''.($ligne['part1_price']?' ('.$ligne['part1_price'].' $)':''):''?>

                    <? //echo $ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name'].($ligne['part2_price']?' ('.$ligne['part2_price'].' $)':''):''):''?>

                    <? //echo $ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name'].($ligne['part3_price']?' ('.$ligne['part3_price'].' $)':''):''):''?>

										<?php

							   

		//olfak

		for($l=1; $l<=6; $l++){

				if($ligne['part'.$l.'_name']){

					$part_qty = $ligne['part'.$l.'_qty']>0?$ligne['part'.$l.'_qty']:1;

					$part_unitprice = round($ligne['part'.$l.'_unitprice']>0?$ligne['part'.$l.'_unitprice']:$ligne['part'.$l.'_price']/$part_qty, 2);

					$temp = $ligne['part'.$l.'_name'].($ligne['part'.$l.'_price']&&$ligne['part'.$l.'_price']!='0.00'?' (<strong>'.$part_qty.' x '.$part_unitprice.' $ = '.$ligne['part'.$l.'_price'].' $</strong>) ':'');

					echo $temp.'<br />';

				}

		}

							   

							   			?>

									</td>

                                    <td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>

                                    <td style="text-align:right;"><nobr><?=$duration?></nobr></td>

                                </tr>

                		   <?

                			}

                           if(!$i) echo '<tr><td colspan="7">&nbsp;</td></tr>';

						   else  echo '<tr><td colspan="5" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr>';

						   $time = date("Y-m-d H:i:s");

                           ?>

                           </tbody><tbody><tr><td colspan=7 style="border:0;">&nbsp;</td></tr><script>(function(){var b=document.getElementById('te-log'),c=document.getElementById('te-log-count'); if(b&&c){var n=b.rows.length-1; c.textContent=n>0?n:'0';}})();</script>

                           <script type="text/javascript" src="../js/datetimepicker_css.js"></script>

                           <tr class="header"><td colspan=7>New Time Entry</td></tr>

                           <tr><th>Technician&nbsp;</th><td colspan="6"><input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>">&nbsp;<?=display_techs($thisuser->getId())?></td></tr>

                           <tr><th>Time Log</th><td colspan="6">

                           	<label class="ost-endnow"><input id="timechoice" name="timechoice" type="radio" value="2" <?=( ($_POST['timechoice']!=1) ? 'checked="checked"' : '')?>  onclick="timing()" />Endtime : <strong>NOW</strong></label>&nbsp;&nbsp;

                            <div id="time2" style="display:<?=( ($_POST['timechoice']!=1) ? 'block' : 'none')?>;"><input id="timeout2" name="timeout2" type="hidden" value="<?=$time?>" /><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><b class="ost-tw">Time Worked:</b> <label class="ost-pill"><input name="timelog" type="radio" value="10800" <?=( ($_POST['timelog']==10800) ? 'checked="checked"' : '')?> />3h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="9000" <?=( ($_POST['timelog']==9000) ? 'checked="checked"' : '')?> />2h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="7200" <?=( ($_POST['timelog']==7200) ? 'checked="checked"' : '')?> />2h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="6300" <?=( ($_POST['timelog']==6300) ? 'checked="checked"' : '')?> />1h45</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="5400" <?=( ($_POST['timelog']==5400) ? 'checked="checked"' : '')?> />1h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="4500" <?=( ($_POST['timelog']==4500) ? 'checked="checked"' : '')?> />1h15</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="3600" <?=( ($_POST['timelog']==3600) ? 'checked="checked"' : '')?> />1h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="2700" <?=( ($_POST['timelog']==2700) ? 'checked="checked"' : '')?> />45min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="1800" <?=( ($_POST['timelog']==1800) ? 'checked="checked"' : '')?> />30min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="900" <?=( ($_POST['timelog']==900 || !isset($_POST['timelog'])) ? 'checked="checked"' : '')?> />15min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="0" <?=( (isset($_POST['timelog']) && $_POST['timelog']!=='' && $_POST['timelog']==0) ? 'checked="checked"' : '')?> />0min</label><span class="ost-gap">&nbsp;</span></div>

                            <div class="ost-spacer" style="float:none; clear:both;">&nbsp;</div>

                            <div style="text-align:center; font-size:12px; font-weight:bold; margin:5px 0px; padding:2px 0px; border-top:0px solid #333; border-bottom:0px solid #333; color:#F00; display:none;">OR</div>

                           	<label class="ost-endmanual"><input id="timechoice" name="timechoice" type="radio" value="1" <?=( ($_POST['timechoice']==1) ? 'checked="checked"' : '')?> onclick="timing()" />Enter Endtime</label>&nbsp;&nbsp;

                            <div id="time1" style="display:<?=( ($_POST['timechoice']==1) ? 'block' : 'none')?>;"><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><input id="timeout1" name="timeout1" type="text" value="<?=( ($_POST['timeout1'] && $_POST['timeout1']!='0000-00-00 00:00:00') ?$_POST['timeout1'] : date("Y-m-d H:i:s"))?>" style="width:120px; height:16px; font-size:12px;" /><a href='javascript:NewCssCal("timeout1","yyyymmdd","arrow",true,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Time Worked <select name="hour" style="font-size:12px;"><? for($i=0; $i<=24; $i++) echo '<option value="'.$i.'" '.($_POST['hour']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'h</option>'; ?></select> <select name="min" style="font-size:12px;" ><? for($i=0; $i<=45; $i+=15) echo '<option value="'.$i.'" '.($_POST['min']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'min</option>'; ?></select></div>

                           </td></tr>

                           <tr><th>Part(s) Used&nbsp;</th><td colspan="6"><table width="100%" border="0">

                           		<!-- -->

							   	<tr>

								   <th width="1%" style="font-weight: bold;">#</th>

								   <th width="20%" style="text-align:left; font-weight: bold;">Name</th>

									<th width="15%" style="text-align:center; font-weight: bold;">Quantity</th>

								   <th width="15%" style="text-align:center; font-weight: bold;">Unit Price</th>

								   <th width="15%" style="text-align:center; font-weight: bold;">Total Price</th><th style="text-align:center; font-weight: bold;">Comments <span style="color:red;">(Clients can see these comments)</span></th>

							   	</tr>

	<script>

		function olfakPriceUpdate(id){

			if(id!=1 && id!=2 && id!=3 && id!=4 && id!=5 && id!=6) return;

			var qty = document.getElementById('part'+id+'_qty').value;

			var unitprice = document.getElementById('part'+id+'_unitprice').value;

			var subtotal = qty*unitprice;

			document.getElementById('part'+id+'_price').value = subtotal.toFixed(2);

		}

	</script>

							   	<?php for($i=1; $i<=6; $i++){?>

						   		<tr>

									<td style="border:0;"><?=$i?>.</td>

									<td align="left" style="border:0;">

										<input name="part<?=$i?>_name" type="text" value="<?=$_POST['part'.$i.'_name']?$_POST['part'.$i.'_name']:'Name'?>" style="width:200px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" />

									</td>

                                	<td align="center" style="border:0;">&nbsp;

										<input id="part<?=$i?>_qty" name="part<?=$i?>_qty" type="text" value="<?=$_POST['part'.$i.'_qty']?$_POST['part'.$i.'_qty']:'1'?>"  onclick="olfakPriceUpdate(<?=$i?>);" onchange="olfakPriceUpdate(<?=$i?>);" onkeyup="olfakPriceUpdate(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />

									</td>

									<td align="center" style="border:0;">$&nbsp;

										<input id="part<?=$i?>_unitprice" name="part<?=$i?>_unitprice" type="text" value="<?=$_POST['part'.$i.'_unitprice']?$_POST['part'.$i.'_unitprice']:'0.00'?>" onclick="olfakPriceUpdate(<?=$i?>);" onchange="olfakPriceUpdate(<?=$i?>);" onkeyup="olfakPriceUpdate(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />

									</td>

									<td align="center" style="border:0;">$&nbsp;

										<input id="part<?=$i?>_price" name="part<?=$i?>_price" type="text" value="<?=$_POST['part'.$i.'_price']?$_POST['part'.$i.'_price']:'0.00'?>" style="width:50px; height:16px; font-size:12px;" readonly />

									</td>

									<td align="left" style="border:0;">

										<textarea name="part<?=$i?>_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part'.$i.'_description']?$_POST['part'.$i.'_description']:'Comments'?></textarea>

                                	</td>

							   	</tr>

							   	<?php }?>

							   

							   	<? /* ?>

						   		<tr>

									<td style="border:0;">1.</td>

									<td align="left" style="border:0;"><input name="part1_name" type="text" value="<?=$_POST['part1_name']?$_POST['part1_name']:'Name'?>" style="width:200px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" /></td>

								

                                	<td align="center" style="border:0;">&nbsp;<input name="part1_qty" type="text" value="<?=$_POST['part1_qty']?$_POST['part1_qty']:'1'?>" /></td>

									

									<td align="center" style="border:0;">$&nbsp;<input id="part1_unitprice" name="part1_unitprice" type="text" value="<?=$_POST['part1_unitprice']?$_POST['part1_unitprice']:'0.00'?>" onclick="olfakPriceUpdate(1);" onBlur="olfakPriceUpdate(1);" style="width:50px; height:16px; font-size:12px;" /></td>

									

									<td align="right" style="border:0;">$&nbsp;<input name="part1_price" type="text" value="<?=$_POST['part1_price']?$_POST['part1_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>

									

									<td align="right" width="52%" style="border:0;"><textarea name="part1_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part1_description']?$_POST['part1_description']:'Comments'?></textarea>

                                

                                </td></tr>

						   		<tr><td style="border:0;">2.</td>

								<td align="left" style="border:0;"><input name="part2_name" type="text" value="<?=$_POST['part2_name']?$_POST['part2_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>

								

                                <td align="right" style="border:0;">$&nbsp;<input name="part2_qty" type="text" value="<?=$_POST['part2_qty']?$_POST['part2_qty']:'Quantity'?>" onclick="if(this.value == 'Quantity'){this.value=''};" onBlur="if(this.value == ''){this.value='Quantity';}" style="width:50px; height:16px; font-size:12px; display:none;" /></td>

									

                                <td align="right" style="border:0;">$&nbsp;<input name="part2_unitprice" type="text" value="<?=$_POST['part2_unitprice']?$_POST['part2_unitprice']:'Unit Price'?>" onclick="if(this.value == 'Unit Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Unit Price';}" style="width:50px; height:16px; font-size:12px; display:none;" /></td>

									

                                <td align="right" style="border:0;">$&nbsp;<input name="part2_price" type="text" value="<?=$_POST['part2_price']?$_POST['part2_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;"><textarea name="part2_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part2_description']?$_POST['part2_description']:'Comments'?></textarea></td></tr>

						   		<tr><td style="border:0;">3.</td>

								<td align="left" style="border:0;"><input name="part3_name" type="text" value="<?=$_POST['part3_name']?$_POST['part3_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>

								

                                <td align="right" style="border:0;">$&nbsp;<input name="part3_qty" type="text" value="<?=$_POST['part3_qty']?$_POST['part3_qty']:'Quantity'?>" onclick="if(this.value == 'Quantity'){this.value=''};" onBlur="if(this.value == ''){this.value='Quantity';}" style="width:50px; height:16px; font-size:12px; display:none;" /></td>

									

                                <td align="right" style="border:0;">$&nbsp;<input name="part3_unitprice" type="text" value="<?=$_POST['part3_unitprice']?$_POST['part3_unitprice']:'Unit Price'?>" onclick="if(this.value == 'Unit Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Unit Price';}" style="width:50px; height:16px; font-size:12px; display:none;" /></td>

									

                                <td align="right" style="border:0;">$&nbsp;<input name="part3_price" type="text" value="<?=$_POST['part3_price']?$_POST['part3_price']:'Price'?>" onclick="if(this.value == 'Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Price';}" style="width:50px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;"><textarea name="part3_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part3_description']?$_POST['part3_description']:'Comments'?></textarea></td></tr><? */ ?>

                           </table></td></tr>

						   <tr><th><nobr>&nbsp;</nobr></th><td colspan="6">
							<div class="ost-required-row">

							<div style="float:left; width:220px;"><b>Assistance Mode:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="assistance" name="assistance" onChange="if (this.options[this.selectedIndex].value=='12' || this.options[this.selectedIndex].value=='16') {document.getElementById('trip3').style.display='inline'; document.getElementById('maria3').style.display='inline';} else if (this.options[this.selectedIndex].value=='11') {document.getElementById('trip3').style.display='none'; document.getElementById('maria3').style.display='inline';} else {document.getElementById('trip3').style.display='none'; document.getElementById('maria3').style.display='none';}" style=""><option value=""></option><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<option value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance']?'selected':'').'>'.$ligne2['reason_name'].'</option>';

						   	?></select></div>

                           	<div style="float:left; width:115px; padding-left:25px;"><span id="trip3" style=" <?=($_POST['assistance']==12||$_POST['assistance']==16?'display=inline;':'display:none;')?> "><select name="trip"><?

                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');

							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'selected':'').' />'.$ligne4['reason_name'].'</option>';

						   	?></select></div>

                           	<div id="maria3" style="float:left; padding-left:50px; line-height:20px; margin-top: 0px; <?=($_POST['assistance']==12||$_POST['assistance']==16?'display=inline;':($_POST['assistance']==11?'display=inline;':'display:none;'))?>"> <? $checked=isset($info['ticket_parts_status'])?'checked':'';?>	<input type="checkbox" name="ticket_parts_status" id="l_ticket_parts_status" value="1" <?=$checked?> > No parts used or delivered onsite</div>

							   

						   	<div style="clear:both; float:none; height:10px"></div> 

                           

						   	<div style="float:left; width:240px; margin-left:0px;"><b>Log Reason:</b>&nbsp;&nbsp;&nbsp;&nbsp;<select id="reason" name="reason"><option value=""></option><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<option value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason']?'selected':'').'>'.$ligne3['reason_name'].'</option>';

						   	?></select><? //=getReasonName(5)?></div>

							   

							<div style="float:left; width:345px; margin-left:25px;">

                        		<?=getStaffStatusMenu()?>

                        	</div>   

							   

						   	</div>
						   	<div style="clear:both; float:none; height:10px"></div> 

								


							   

                           </td></tr>

							

							

						

							   

						<?php /* ?>

                           <tr><th><nobr>Assistance Mode&nbsp;</nobr></th><td colspan="6"><div style="float:left; width:550px;"><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

							 //while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<input name="assistance" type="radio" value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance'] || (!$_POST && $ligne2['reason_id']==8) ?'checked':'').'  onClick="radio()" />'.$ligne2['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<input name="assistance" type="radio" value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance']?'checked':'').'  onClick="radio()" />'.$ligne2['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?></div>

                           <div id="trip1" style="float:left; width:100px; display:<?=($_POST['assistance']=='12' || $_POST['assistance']=='16'?' block':'none;')?>; padding:5px; margin-left:10px;"><select name="trip" style="font-size:12px; height:18px;">

							<?

                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');

							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'checked':'').' />'.$ligne4['reason_name'].'</option>';

						   ?>

                           </select></div>

                           <div style="clear:both; float:none; height:1px"></div>

                           <label id="maria2" style="display:<?=($_POST['assistance']=='11' || $_POST['assistance']=='12' || $_POST['assistance']=='16'?'block;':'none;')?>;"><input type="checkbox" name="ticket_parts_status" id="l_ticket_parts_status" value="1" <?=$checked?> > No parts used or delivered onsite</label>

                           </td></tr>

						   

                           <tr><th>Log Reason&nbsp;</th><td colspan="6"><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

							 //while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<input name="reason" type="radio" value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason'] || (!$_POST && $ligne3['reason_id']==5) ?'checked':'').' />'.$ligne3['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<input name="reason" type="radio" value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason']?'checked':'').' />'.$ligne3['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?>


                           </td></tr>

							

                           <tr><th>Ticket Status&nbsp;</th><td colspan="6"><?

                             $working_statuses=db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC');

							 while($working_status = mysqli_fetch_array($working_statuses)) if($working_status['id']) echo '<input name="working_status" type="radio" value="'.$working_status['id'].'" '.($working_status['id']==$_POST['working_status']?'checked':'').' />'.$working_status['description'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?> 

                           </td></tr>

						   

						<?php */ ?>

							   

						

                           <tr><th>Work Performed&nbsp;</th><td colspan="6" align="justify">

							   	<?

							   	$sql='SELECT premade_id,title FROM '.KB_PREMADE_TABLE.' WHERE isenabled=1 AND (dept_id=0 OR dept_id='.db_input($ticket->getDeptId()).') ORDER BY title ASC';

                            	$canned=db_query($sql);

                            	if($canned && db_num_rows($canned)) {

                             	?>

                               	Canned Response:&nbsp;

                               	<select id="canned" name="canned" onChange="getCannedResponse(this.options[this.selectedIndex].value,this.form,'description');this.selectedIndex='0';" >

                                	<option value="0" selected="selected">Select a premade reply</option>

                                	<?while(list($cannedId,$title)=db_fetch_row($canned)) { ?>

                                 	<option value="<?=$cannedId?>" ><?=Format::htmlchars($title)?></option>

                                	<?}?>

                               	</select>&nbsp;&nbsp;&nbsp;<label><input type='checkbox' value='1' name=append checked="true" />Append</label>

                            	<?}?><br /><br />

							   <textarea id="description" name="description" rows="6" cols="70"><?=$_POST['description']?></textarea>

						   </td></tr>

                           <tr><th>Email Work Performed to the client?&nbsp;</th><td colspan="6"><select name="e" style="float:left; width:100px;" tabindex="30" onChange="if (this.options[this.selectedIndex].value=='yes') { document.getElementById('email').style.display='inline';document.getElementById('email').focus();} else document.getElementById('email').style.display='none';">

							   <option value="yes" <?=($_POST['e']!='0'?' selected="selected"':'')?>>YES</option>

							   <option value="0" <?=($_POST['e']=='0'?' selected="selected"':'')?>>NO</option>

						   </select><?php if($__modern) ost_inline_log_opts($ticket,$info); ?>

                           <div id="email" style="display:<?=($_POST['e']=='yes'?' block':'none;')?>;">

							<?

                        		$appendStaffSig=$thisuser->appendMySignature();

                         		$appendDeptSig=$dept->canAppendSignature();

                         		$info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.

                         		if($appendStaffSig || $appendDeptSig) { ?>

                          			<div style="float:left; margin-left:50px;">

                                		<label for="signature" nowrap>Append Signature:</label><label><input type="radio" name="signature" value="none" checked > None</label>

                               			<? if($appendStaffSig) {?> <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':''?> > My signature</label><? }?>

                                		<? if($appendDeptSig) {?><label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature</label><? }?>



                           			</div>

                         		<? }?>

                                <? if($ticket->getCc() || ($ticket->getOnBehalfOf()!=$ticket->getEmail())) { ?>

                        			<div style="float:left; margin-left:50px; padding-top:5px;">Copy Conform:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

                            			<?php if($ticket->getCc()){ ?><label><input type="checkbox" name="cc1" value="<?=$ticket->getCc()?>" checked > <?=$ticket->getCc()?></label><?php }?><br />

                            			<?php if($ticket->getOnBehalfOf()!=$ticket->getEmail()){ ?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<label><input type="checkbox" name="cc2" value="<?=$ticket->getOnBehalfOf()?>" checked > <?=$ticket->getOnBehalfOf()?></label><?php }?>

                                    </div>

                         		<? }?>

                            

                        	</div>

                           </td></tr>

                        

                           <? /* ?><tr><th>Due Date&nbsp;</th><td colspan="7">

                            <input id="duedate2" name="duedate" type="text" value="<?=( ($_POST['duedate'] || $ticket->getDueDate()==NULL) ? $_POST['duedate'] : date('Y-m-d',strtotime($ticket->getDueDate())))?>" autocomplete="OFF" style="width:75px;" /><a href='javascript:NewCssCal("duedate2","yyyymmdd","arrow",false,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>

                             &nbsp;&nbsp;

            				<?php

            					$min=$hr=null;

								$time = $_POST['time'] ? $_POST['time'] : date('H:i',strtotime($ticket->getDueDate()));

            					if($time) list($hr,$min)=explode(':',$time);

            					echo Misc::timeDropdown($hr,$min,'time');

            				?>

							<input type="hidden" name="old_duedate" value="<?=date('Y-m-d',strtotime($ticket->getDueDate()))?>" />

							<input type="hidden" name="old_time" value="<?=date('H:i',strtotime($ticket->getDueDate()))?>" />

                           </td></tr><? */ ?>

                        

                                    

                           

                           <?php /* ?><tr><th>Problem summary&nbsp;</th><td colspan="7"><textarea name="ticket_summary" style="width:70%; height:50px;"><?=$ticket->getSummary()?></textarea></td></tr>

                           <tr><th>Solution&nbsp;</th><td colspan="7"><textarea name="ticket_solution" style="width:70%; height:50px;"><?=$ticket->getSolution()?></textarea></td></tr><?php */ ?>

                            

                            

                           <?php if(!$__modern){ ?><tr><th>Close Ticket?&nbsp;</th><td colspan="7">

                           			<? $checked=isset($info['ticket_parts_status'])?'checked':'';?>

                            		<div><? $checked=isset($info['ticket_status'])?'checked':''; //Staff must explicitly check the box to change status..

                            		if($ticket->isOpen()){?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Close" <?=$checked?> > Close on Reply</label><? }else{ ?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Reopen" <?=$checked?> > Reopen on Reply</label><? }?></div>

                           </td></tr><?php } ?>

                           

                           <tr><td colspan="76"><p><div style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">

                                <input class="button" type='submit' value='Save' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div></p></td></tr>

                         </table></div>



                    </form>                



                </p>



            </div>

			

            

            

            <div id="3rdparty" class="tabbertab" align="left">

                <h2>3rd Party</h2>

                <p>

                    <form action="tickets.php?id=<?=$id?>#3rdparty" name="loggb" id="loggb" method="post">

                        <input type="hidden" name="ticket_id" value="<?=$id?>">

                        <input type="hidden" name="msg_id" value="<?=$msgid?>">

                        <input type="hidden" name="a" value="3rdparty">

                        <div><font class="error">&nbsp;<?=$errors['response']?></font></div>

                        <div><table width="100%" border="0" cellspacing=0 cellpadding=5 class="tform2"><tr class="header ost-toggle" onclick="var b=document.getElementById('te-3p'); var o=(b.style.display=='none'); b.style.display=o?'':'none'; this.className=o?'header ost-toggle open':'header ost-toggle';" title="Show / hide the time entries"><td colspan=7><span class="ost-caret">&#9656;</span> Time Entries <span id="te-3p-count" class="ost-count-pill"></span></td></tr><tbody id="te-3p" style="display:none"><tr><th width="80px">Date</th><th width="110px">Technician</th><th colspan="3" width="500px">Work Performed</th><th width="110px" style="text-align:center;">Start Time</th><th width="80px" style="text-align:right;">Duration</th></tr>

                           <?

                             $logs=db_query('SELECT * FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$id.'" ORDER BY timein ASC');

							 $i=0;

							 $total_duration='';

							 while($ligne = mysqli_fetch_array($logs)){

								 $i++;

								 $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

								 $duration = duration($ligne['timein'], $ligne['timeout']);

								 $pieces = explode('h', $duration);

								 $h = $pieces[0];

								 $pieces = explode('min', trim($pieces[1]));

								 $min = $pieces[0];

								 list($dat, $tim) = explode(' ', $ligne['timein']);

						   ?>

                     			<tr>

                                	<td><nobr><?=$dat?></nobr></td>

                                	<td><?=display_techs($ligne['staff_id'], $ligne['outsource'])?></td>

                                    <td colspan="3"><div class="more" style="width:550px;"><?php echo $ligne['description']?></div>

					<?=$ligne['part1_name']||$ligne['part2_name']||$ligne['part3_name']?'<br /><strong>Part(s)</strong>: ':''?>

					<?=$ligne['part1_name']?$ligne['part1_name'].''.($ligne['part1_price']?' ('.$ligne['part1_price'].' $)':''):''?>

                    <?=$ligne['part2_name']?($ligne['part1_name']?', '.$ligne['part2_name'].($ligne['part2_price']?' ('.$ligne['part2_price'].' $)':''):''):''?>

                    <?=$ligne['part3_name']?($ligne['part1_name']||$ligne['part2_name']?', '.$ligne['part3_name'].($ligne['part3_price']?' ('.$ligne['part3_price'].' $)':''):''):''?></td>

                                    <td style="text-align:right;"><nobr><?=$ligne['timein']?></nobr></td>

                                    <td style="text-align:right;"><nobr><?=$duration?></nobr></td>

                                </tr>

                		   <?

                			}

                           if(!$i) echo '<tr><td colspan="7">&nbsp;</td></tr>';

						   else  echo '<tr><td colspan="5" style="border-left:0; border-bottom:0;">&nbsp;</td><td style="text-align:right;"><strong>TOTAL</strong></td><td style="text-align:right;"><nobr><strong>'.$total_duration.'</strong></nobr></td></tr>';

						   $time = date("Y-m-d H:i:s");

                           ?>

                           </tbody><tbody><tr><td colspan=7 style="border:0;">&nbsp;</td></tr><script>(function(){var b=document.getElementById('te-3p'),c=document.getElementById('te-3p-count'); if(b&&c){c.textContent=Math.max(0,b.rows.length-1);}})();</script>

                           <script type="text/javascript" src="../js/datetimepicker_css.js"></script>

                           <tr class="header"><td colspan=7>New Time Entry</td></tr>

<?php if(!$__modern){ ?>
                           <tr><th style="display: block; width: 85px;">Outsourced Tech or Company Name</th><td colspan="6"><input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>"><input type="text" name="outsource_name" value="">&nbsp;</td></tr>

                           <tr><th>Invoice Number</th><td colspan="6"><input type="text" name="outsource_invoice" value="">&nbsp;</td></tr>
<?php } else { ?>
                           <tr><th>&nbsp;</th><td colspan="6"><input type="hidden" name="staff_id" value="<?=$thisuser->getId()?>"><div class="ost-fields-row">
                               <label><b>Outsourced Tech or Company Name</b><input type="text" name="outsource_name" value=""></label>
                               <label><b>Invoice Number</b><input type="text" name="outsource_invoice" value=""></label>
                           </div></td></tr>
<?php } ?>

                           <tr><th>Time Log&nbsp;</th><td colspan="6">

                           	<label class="ost-endnow"><input id="timechoice" name="timechoice" type="radio" value="2" <?=( ($_POST['timechoice']!=1) ? 'checked="checked"' : '')?>  onclick="timingb()" />Endtime : <strong>NOW</strong></label>&nbsp;&nbsp;

                            <div id="time2b" style="display:<?=( ($_POST['timechoice']!=1) ? 'block' : 'none')?>;"><input id="timeout2" name="timeout2" type="hidden" value="<?=$time?>" /><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><b class="ost-tw">Time Worked:</b> <label class="ost-pill"><input name="timelog" type="radio" value="10800" <?=( ($_POST['timelog']==10800) ? 'checked="checked"' : '')?> />3h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="9000" <?=( ($_POST['timelog']==9000) ? 'checked="checked"' : '')?> />2h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="7200" <?=( ($_POST['timelog']==7200) ? 'checked="checked"' : '')?> />2h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="6300" <?=( ($_POST['timelog']==6300) ? 'checked="checked"' : '')?> />1h45</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="5400" <?=( ($_POST['timelog']==5400) ? 'checked="checked"' : '')?> />1h30</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="4500" <?=( ($_POST['timelog']==4500) ? 'checked="checked"' : '')?> />1h15</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="3600" <?=( ($_POST['timelog']==3600) ? 'checked="checked"' : '')?> />1h</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="2700" <?=( ($_POST['timelog']==2700) ? 'checked="checked"' : '')?> />45min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="1800" <?=( ($_POST['timelog']==1800) ? 'checked="checked"' : '')?> />30min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="900" <?=( ($_POST['timelog']==900 || !isset($_POST['timelog'])) ? 'checked="checked"' : '')?> />15min</label><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><label class="ost-pill"><input name="timelog" type="radio" value="0" <?=( (isset($_POST['timelog']) && $_POST['timelog']!=='' && $_POST['timelog']==0) ? 'checked="checked"' : '')?> />0min</label><span class="ost-gap">&nbsp;</span></div>

                            <div class="ost-spacer" style="float:none; clear:both;">&nbsp;</div>

                            <div style="text-align:center; font-size:12px; font-weight:bold; margin:5px 0px; padding:2px 0px; border-top:0px solid #333; border-bottom:0px solid #333; color:#F00; display:none;">OR</div>

                           	<label class="ost-endmanual"><input id="timechoice" name="timechoice" type="radio" value="1" <?=( ($_POST['timechoice']==1) ? 'checked="checked"' : '')?> onclick="timingb()" />Enter Endtime</label>&nbsp;&nbsp;

                            <div id="time1b" style="display:<?=( ($_POST['timechoice']==1) ? 'block' : 'none')?>;"><span class="ost-gap">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><input id="timeout1" name="timeout1" type="text" value="<?=( ($_POST['timeout1'] && $_POST['timeout1']!='0000-00-00 00:00:00') ?$_POST['timeout1'] : date("Y-m-d H:i:s"))?>" style="width:120px; height:16px; font-size:12px;" /><a href='javascript:NewCssCal("timeout1","yyyymmdd","arrow",true,24,true)'><img src="../images/cal.gif" width="16" height="16" alt="Pick a date" align="absmiddle" style="margin:-3px 0px 0px 3px;"></a>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Time Worked <select name="hour" style="font-size:12px;"><? for($i=0; $i<=24; $i++) echo '<option value="'.$i.'" '.($_POST['hour']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'h</option>'; ?></select> <select name="min" style="font-size:12px;" ><? for($i=0; $i<=45; $i+=15) echo '<option value="'.$i.'" '.($_POST['min']==$i?'selected="selected"':'').'>'.($i<10?'0':'').$i.'min</option>'; ?></select></div>

                           </td></tr>

                           <?php /*?><tr><th>Part(s) Used&nbsp;</th><td colspan="6"><table width="auto" border="0">

						   		<tr><td style="border:0;">1.</td><td align="right" width="160" style="border:0;"><input name="part1_name" type="text" value="<?=$_POST['part1_name']?$_POST['part1_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" /></td>

                                <td align="right" width="100" style="border:0;">$&nbsp;<input name="part1_price" type="text" value="<?=$_POST['part1_price']?$_POST['part1_price']:'Sell Price'?>" onclick="if(this.value == 'Sell Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Sell Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" width="100" style="border:0;">$&nbsp;<input name="part1_cost" type="text" value="<?=$_POST['part1_cost']?$_POST['part1_cost']:'Cost Price'?>" onclick="if(this.value == 'Cost Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Cost Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" width="250" style="border:0;"><textarea name="part1_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part1_description']?$_POST['part1_description']:'Comments'?></textarea>

                                </td></tr>

						   		<tr><td style="border:0;">2.</td><td align="right" style="border:0;"><input name="part2_name" type="text" value="<?=$_POST['part2_name']?$_POST['part2_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>

                                <td align="right" style="border:0;">$&nbsp;<input name="part2_price" type="text" value="<?=$_POST['part2_price']?$_POST['part2_price']:'Sell Price'?>" onclick="if(this.value == 'Sell Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Sell Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;">$&nbsp;<input name="part2_cost" type="text" value="<?=$_POST['part2_cost']?$_POST['part2_cost']:'Cost Price'?>" onclick="if(this.value == 'Cost Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Cost Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;"><textarea name="part2_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part2_description']?$_POST['part2_description']:'Comments'?></textarea></td></tr>

						   		<tr><td style="border:0;">3.</td><td align="right" style="border:0;"><input name="part3_name" type="text" value="<?=$_POST['part3_name']?$_POST['part3_name']:'Name'?>" style="width:140px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}"  /></td>

                                <td align="right" style="border:0;">$&nbsp;<input name="part3_price" type="text" value="<?=$_POST['part3_price']?$_POST['part3_price']:'Sell Price'?>" onclick="if(this.value == 'Sell Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Sell Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;">$&nbsp;<input name="part3_cost" type="text" value="<?=$_POST['part3_cost']?$_POST['part3_cost']:'Cost Price'?>" onclick="if(this.value == 'Cost Price'){this.value=''};" onBlur="if(this.value == ''){this.value='Cost Price';}" style="width:75px; height:16px; font-size:12px;" /></td>

                                <td align="right" style="border:0;"><textarea name="part3_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part3_description']?$_POST['part3_description']:'Comments'?></textarea></td></tr><?php */?>

							   

							   

							   

                           <tr><th>Part(s) Used&nbsp;</th><td colspan="6"><table width="100%" border="0">

                           		<!-- -->

							   	<tr>

								   <th width="1%" style="font-weight: bold;">#</th>

								   <th width="20%" style="text-align:left; font-weight: bold;">Name</th>

									<th width="15%" style="text-align:center; font-weight: bold;">Quantity</th>

								   <th width="15%" style="text-align:center; font-weight: bold;">Unit Price</th>

								   <th width="15%" style="text-align:center; font-weight: bold;">Total Price</th><th style="text-align:center; font-weight: bold;">Comments <span style="color:red;">(Clients can see these comments)</span></th>

							   	</tr>

	<script>

		function olfakPriceUpdate_(id){

			if(id!=1 && id!=2 && id!=3 && id!=4 && id!=5 && id!=6) return;

			var qty = document.getElementById('part_'+id+'_qty').value;

			var unitprice = document.getElementById('part_'+id+'_unitprice').value;

			var subtotal = qty*unitprice;

			document.getElementById('part_'+id+'_price').value = subtotal.toFixed(2);

		}

	</script>

							   	<?php for($i=1; $i<=6; $i++){?>

						   		<tr>

									<td style="border:0;"><?=$i?>.</td>

									<td align="left" style="border:0;">

										<input name="part<?=$i?>_name" type="text" value="<?=$_POST['part'.$i.'_name']?$_POST['part'.$i.'_name']:'Name'?>" style="width:200px; height:16px; font-size:12px;" onclick="if(this.value == 'Name'){this.value=''};" onBlur="if(this.value == ''){this.value='Name';}" />

									</td>

                                	<td align="center" style="border:0;">&nbsp;

										<input id="part_<?=$i?>_qty" name="part<?=$i?>_qty" type="text" value="<?=$_POST['part'.$i.'_qty']?$_POST['part'.$i.'_qty']:'1'?>"  onclick="olfakPriceUpdate_(<?=$i?>);" onchange="olfakPriceUpdate_(<?=$i?>);" onkeyup="olfakPriceUpdate_(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />

									</td>

									<td align="center" style="border:0;">$&nbsp;

										<input id="part_<?=$i?>_unitprice" name="part<?=$i?>_unitprice" type="text" value="<?=$_POST['part'.$i.'_unitprice']?$_POST['part'.$i.'_unitprice']:'0.00'?>" onclick="olfakPriceUpdate_(<?=$i?>);" onchange="olfakPriceUpdate_(<?=$i?>);" onkeyup="olfakPriceUpdate_(<?=$i?>);" style="width:50px; height:16px; font-size:12px;" />

									</td>

									<td align="center" style="border:0;">$&nbsp;

										<input id="part_<?=$i?>_price" name="part<?=$i?>_price" type="text" value="<?=$_POST['part'.$i.'_price']?$_POST['part'.$i.'_price']:'0.00'?>" style="width:50px; height:16px; font-size:12px;" readonly />

									</td>

									<td align="left" style="border:0;">

										<textarea name="part<?=$i?>_description" rows="1" cols="30" onclick="if(this.value == 'Comments'){this.value=''};" onBlur="if(this.value == ''){this.value='Comments';}"><?=$_POST['part'.$i.'_description']?$_POST['part'.$i.'_description']:'Comments'?></textarea>

                                	</td>

							   	</tr>

							   	<?php }?>

							   

							   

                           </table></td></tr>

<?php if(!$__modern){ ?>
                           <tr><th width="100px">Assistance Mode&nbsp;</th><td colspan="6"><div style="float:left; width:550px;"><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');

							 while($ligne2 = mysqli_fetch_array($reasons)) if($ligne2['reason_name']) echo '<input name="assistance" type="radio" value="'.$ligne2['reason_id'].'" '.($ligne2['reason_id']==$_POST['assistance']?'checked':'').'  onClick="radiob()" />'.$ligne2['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?></div>

                           <div id="trip1b" style="float:left; width:100px; display:<?=($_POST['assistance']=='12' || $_POST['assistance']=='16'?' block':'none;')?>; padding:5px; margin-left:10px;"><select name="trip" style="font-size:12px; height:18px;">

							<?

                             $trips=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');

							 while($ligne4 = mysqli_fetch_array($trips)) if($ligne4['reason_name']) echo '<option value="'.$ligne4['reason_id'].'" '.($ligne4['reason_id']==$_POST['trip'] || (!$_POST && $ligne4['reason_id']==13) ?'checked':'').' />'.$ligne4['reason_name'].'</option>';

						   ?>

                           </select></div>

                           <div style="clear:both; float:none; height:1px"></div>

                           <label id="maria2b" style="display:<?=($_POST['assistance']=='11' || $_POST['assistance']=='12' || $_POST['assistance']=='16'?'block;':'none;')?>"><input type="checkbox" name="ticket_parts_status" id="l_ticket_parts_status" value="1" <?=$checked?> > No parts used or delivered onsite</label>

                           </td></tr>

                           <tr><th>Log Reason&nbsp;</th><td colspan="6"><?

                             $reasons=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');

							 while($ligne3 = mysqli_fetch_array($reasons)) if($ligne3['reason_name']) echo '<input name="reason" type="radio" value="'.$ligne3['reason_id'].'" '.($ligne3['reason_id']==$_POST['reason']?'checked':'').' />'.$ligne3['reason_name'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?>


                           </td></tr>

                           <tr><th>Ticket Status&nbsp;</th><td colspan="6"><?

                             $working_statuses=db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC');

							 while($working_status = mysqli_fetch_array($working_statuses)) if($working_status['id']) echo '<input name="working_status" type="radio" value="'.$working_status['id'].'" '.($working_status['id']==$_POST['working_status']?'checked':'').' />'.$working_status['description'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;';

						   ?> 

                           </td></tr>
<?php } else { ?>
                           <tr><th>&nbsp;</th><td colspan="6"><div class="ost-required-row">
                             <div><b>Assistance Mode:</b><select name="assistance" onchange="radiobSel(this.value)"><option value=""></option><?php
                               $res=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="assistance" ORDER BY reason_id ASC');
                               while($r = mysqli_fetch_array($res)) if($r['reason_name']) echo '<option value="'.$r['reason_id'].'"'.($r['reason_id']==($_POST['assistance'] ?? '')?' selected':'').'>'.Format::htmlchars($r['reason_name']).'</option>';
                             ?></select></div>
                             <div id="trip1b" style="display:<?=(($_POST['assistance'] ?? '')=='12' || ($_POST['assistance'] ?? '')=='16')?'block':'none'?>;"><b>Trip:</b><select name="trip"><?php
                               $res=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="trip" ORDER BY reason_id ASC');
                               while($r = mysqli_fetch_array($res)) if($r['reason_name']) echo '<option value="'.$r['reason_id'].'"'.(($r['reason_id']==($_POST['trip'] ?? '') || (!$_POST && $r['reason_id']==13))?' selected':'').'>'.Format::htmlchars($r['reason_name']).'</option>';
                             ?></select></div>
                             <div><b>Log Reason:</b><select name="reason"><option value=""></option><?php
                               $res=db_query('SELECT * FROM '.LOG_REASON_TABLE.' WHERE type="reason" ORDER BY priority ASC');
                               while($r = mysqli_fetch_array($res)) if($r['reason_name']) echo '<option value="'.$r['reason_id'].'"'.($r['reason_id']==($_POST['reason'] ?? '')?' selected':'').'>'.Format::htmlchars($r['reason_name']).'</option>';
                             ?></select></div>
                             <div><b>Ticket Status:</b><select name="working_status"><option value=""></option><?php
                               $res=db_query('SELECT * FROM '.STATUS_TABLE.' ORDER BY description ASC');
                               while($r = mysqli_fetch_array($res)) if($r['id']) echo '<option value="'.$r['id'].'"'.($r['id']==($_POST['working_status'] ?? '')?' selected':'').'>'.Format::htmlchars($r['description']).'</option>';
                             ?></select></div>
                           </div>
                           <label id="maria2b" style="display:<?=in_array(($_POST['assistance'] ?? ''), array('11','12','16'))?'block':'none'?>; margin-top:6px;"><input type="checkbox" name="ticket_parts_status" id="l_ticket_parts_status" value="1" <?=$checked?> > No parts used or delivered onsite</label>
                           <script>function radiobSel(v){ document.getElementById('trip1b').style.display=(v=='12'||v=='16')?'block':'none'; document.getElementById('maria2b').style.display=(v=='11'||v=='12'||v=='16')?'block':'none'; }</script>
                           </td></tr>
<?php } ?>

                           <tr><th>Work Performed&nbsp;</th><td colspan="6" align="right"><textarea id="description" name="description" rows="6" cols="70"><?=$_POST['description']?></textarea></td></tr>

                           <tr><th>Email Work Performed to the client?&nbsp;</th><td colspan="6"><select name="e" style="float:left; width:100px;" tabindex="30" onChange="if (this.options[this.selectedIndex].value=='yes') { document.getElementById('email').style.display='inline';document.getElementById('email').focus();} else document.getElementById('email').style.display='none';"><option value="0" <?=($_POST['e']!='yes'?' selected="selected"':'')?>>NO</option><option value="yes" <?=($_POST['e']=='yes'?' selected="selected"':'')?>>YES</option></select><?php if($__modern) ost_inline_log_opts($ticket,$info); ?>

                           <div id="email" style="display:<?=($_POST['e']=='yes'?' block':'none;')?>;">

							<?

                        		$appendStaffSig=$thisuser->appendMySignature();

                         		$appendDeptSig=$dept->canAppendSignature();

                         		$info['signature']=!$info['signature']?'none':$info['signature']; //change 'none' to 'mine' to default to staff signature.

                         		if($appendStaffSig || $appendDeptSig) { ?>

                          			<div style="float:left; margin-left:50px;">

                                		<label for="signature" nowrap>Append Signature:</label><label><input type="radio" name="signature" value="none" checked > None</label>

                               			<? if($appendStaffSig) {?> <label> <input type="radio" name="signature" value="mine" <?=$info['signature']=='mine'?'checked':''?> > My signature</label><? }?>

                                		<? if($appendDeptSig) {?><label><input type="radio" name="signature" value="dept" <?=$info['signature']=='dept'?'checked':''?> > Dept Signature</label><? }?>



                           			</div>

                         		<? }?>

                                <? if($ticket->getCc() || ($ticket->getOnBehalfOf()!=$ticket->getEmail())) { ?>

                        			<div style="float:left; margin-left:50px; padding-top:5px;">Copy Conform:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;

                            			<?php if($ticket->getCc()){ ?><label><input type="checkbox" name="cc1" value="<?=$ticket->getCc()?>" checked > <?=$ticket->getCc()?></label><?php }?><br />

                            			<?php if($ticket->getOnBehalfOf()!=$ticket->getEmail()){ ?>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<label><input type="checkbox" name="cc2" value="<?=$ticket->getOnBehalfOf()?>" checked > <?=$ticket->getOnBehalfOf()?></label><?php }?>

                                    </div>

                         		<? }?>

                            

                        	</div>

                           </td></tr>

                           

                           <?php if(!$__modern){ ?><tr><th>Close Ticket?&nbsp;</th><td colspan="7">

                           			<? $checked=isset($info['ticket_parts_status'])?'checked':'';?>

                            		<div><? $checked=isset($info['ticket_status'])?'checked':''; //Staff must explicitly check the box to change status..

                            		if($ticket->isOpen()){?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Close" <?=$checked?> > Close on Reply</label><? }else{ ?><label><input type="checkbox" name="ticket_status" id="l_ticket_status" value="Reopen" <?=$checked?> > Reopen on Reply</label><? }?></div>

                           </td></tr><?php } ?>

                           <tr><td colspan="76"><p><div style="margin-left: 50px; margin-top: 30px; margin-bottom: 10px;border: 0px;">

                                <input class="button" type='submit' value='Save' />

                                <input class="button" type='reset' value='Reset' />

                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />

                            </div></p></td></tr>

                         </table></div>



                    </form>

                </p>

            </div>

            

            

            

            <div id="specialnote" class="tabbertab"  align="left">



                <h2>Post Special Note</h2>



                <p>



                    <form action="tickets.php?id=<?=$id?>#specialnote" name="specialnote" class="inline" method="post" enctype="multipart/form-data">



                        <input type="hidden" name="ticket_id" value="<?=$id?>">



                        <input type="hidden" name="a" value="postspecialnote">



                        <div style="margin-top: 3px;">



                            <label for="note" valign="top">Enter/Update special note content.</label><br/>



                            <textarea name="specialnote" id="specialnote" cols="80" rows="7" wrap="soft" style="width:90%"><?=$ticket->getSpecialNote()?></textarea>



                        </div>



                        <p>



                            <div  align="left" style="margin-left: 50px;margin-top: 10px; margin-bottom: 10px;border: 0px;">



                                <input class="button" type='submit' value='Submit' />



                                <input class="button" type='reset' value='Reset' />



                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />



                            </div>



                        </p>



                    </form>



                </p>



            </div>



            

            

            

            

            



            <div id="notes" class="tabbertab"  align="left">



                <h2>Post Internal Note</h2>



                <p>



                    <form action="tickets.php?id=<?=$id?>#notes" name="notes" class="inline" method="post" enctype="multipart/form-data">



                        <input type="hidden" name="ticket_id" value="<?=$id?>">



                        <input type="hidden" name="a" value="postnote">



                        <div>



                            <label for="title">Note Title:</label>



                            <input type="text" name="title" id="title" value="<?=$info['title']?>" size=30px />



                            </select><font class="error">*&nbsp;<?=$errors['title']?></font>



                        </div>



                        <div style="margin-top: 3px;">



                            <label for="note" valign="top">Enter note content.



                                <font class="error">*&nbsp;<?=$errors['note']?></font></label><br/>



                            <textarea name="note" id="note" cols="80" rows="7" wrap="soft" style="width:90%"><?=$info['note']?></textarea>



                        </div>





                        <?



                         //When the ticket is assigned Allow assignee, admin or ANY dept manager to close it



                        if(!$ticket->isAssigned() || $thisuser->isadmin()  || $thisuser->isManager() || $thisuser->getId()==$ticket->getStaffId()) {



                         ?>



                        <div style="margin-top: 3px;">



                            <b>Ticket Status:</b>



                            <?



                            $checked=($info && isset($info['ticket_status']))?'checked':''; //not selected by default.



                            if($ticket->isOpen()){?>



                            <label><input type="checkbox" name="ticket_status" id="ticket_status" value="Close" <?=$checked?> > Close Ticket</label>



                            <?}else{ ?>



                            <label><input type="checkbox" name="ticket_status" id="ticket_status" value="Reopen" <?=$checked?> > Reopen Ticket</label>



                            <?}?>



                        </div>



                        <?}?>



                        <p>



                            <div  align="left" style="margin-left: 50px;margin-top: 10px; margin-bottom: 10px;border: 0px;">



                                <input class="button" type='submit' value='Submit' />



                                <input class="button" type='reset' value='Reset' />



                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />



                            </div>



                        </p>



                    </form>



                </p>



            </div>



            <?



            if($thisuser->canTransferTickets()) { 



                ?>



            <div id="transfer" class="tabbertab"  align="left">



                <h2>Dept. Transfer</h2>



                <p>







                    <form action="tickets.php?id=<?=$id?>#transfer" name="notes" method="post" enctype="multipart/form-data">



                        <input type="hidden" name="ticket_id" value="<?=$id?>">



                        <input type="hidden" name="a" value="transfer">



                        <div>



                            <span for="dept_id">Department:</span>



                            <select id="dept_id" name="dept_id">



                                <option value="" selected="selected">-Select Target Dept.-</option>



                                <?



                                $depts= db_query('SELECT dept_id,dept_name FROM '.DEPT_TABLE.' WHERE dept_id!='.db_input($ticket->getDeptId()));



                                while (list($deptId,$deptName) = db_fetch_row($depts)){



                                    $selected = ($info['dept_id']==$deptId)?'selected':''; ?>



                                    <option value="<?=$deptId?>"<?=$selected?>><?=$deptName?> Department </option>



                                <?



                                }?>



                            </select><font class='error'>&nbsp;*<?=$errors['dept_id']?></font>



                        </div>



                        <div>



                            <span >Comments/Reasons for the transfer. &nbsp;(<i>Internal note</i>)



                                <font class='error'>&nbsp;<!--* --><?=$errors['message']?></font></span>



                            <textarea name="message" id="message" cols="80" rows="7" wrap="soft" style="width:90%;"><?=$info['message']?></textarea>



                        </div>



                        <p>



                            <div  style="margin-left: 50px; margin-top: 5px; margin-bottom: 10px;border: 0px;" align="left">



                                <input class="button" type='submit' value='Transfer' />



                                <input class="button" type='reset' value='Reset' />



                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />



                            </div>



                        </p>



                    </form>



                </p>



            </div>



            <?}?>



            <?



             //When the ticket is assigned Allow assignee, admin or ANY dept manager to reassign the ticket.



            if(!$ticket->isAssigned() || $thisuser->isadmin()  || $thisuser->isManager() || $thisuser->getId()==$ticket->getStaffId()) {



                 ?>



            <div id="assign" class="tabbertab"  align="left">



                



                <h2><?=$staff?'Re Assign Ticket':'Assign to Staff'?></h2>



                <p>



                    <form action="tickets.php?id=<?=$id?>#assign" name="notes" method="post" enctype="multipart/form-data">



                        <input type="hidden" name="ticket_id" value="<?=$id?>">



                        <input type="hidden" name="a" value="assign">



                        <div>



                            <span for="staffId">Staff Member:</span>



                            <select id="staffId" name="staffId">



                                <option value="0" selected="selected">-Select Staff Member.-</option>



                                <?



                                //TODO: make sure the user's group is also active....DO a join.



                                $sql=' SELECT staff_id,CONCAT_WS(", ",lastname,firstname) as name FROM '.STAFF_TABLE.' WHERE isactive=1 AND onvacation=0 ';



                                if($ticket->isAssigned()) $sql.=' AND staff_id!='.db_input($ticket->getStaffId());



                                $depts= db_query($sql.' ORDER BY lastname,firstname ');



                                while (list($staffId,$staffName) = db_fetch_row($depts)){



                                    



                                    $selected = ($info['staffId']==$staffId)?'selected':''; ?>



                                    <option value="<?=$staffId?>"<?=$selected?>><?=$staffName?></option>



                                <?



                                }?>



                            </select><font class='error'>&nbsp;*<?=$errors['staffId']?></font>



                        </div>



                        <div>



                            <span >Comments/message for assignee. &nbsp;(<i>Saved as internal note</i>)



                                <font class='error'>&nbsp;<!--* --><?=$errors['assign_message']?></font></span>



                            <textarea name="assign_message" id="assign_message" cols="80" rows="7" 



                                wrap="soft" style="width:90%;"><?=$info['assign_message']?></textarea>



                        </div>



                        <p>



                            <div  style="margin-left: 50px; margin-top: 5px; margin-bottom: 10px;border: 0px;" align="left">



                                <input class="button" type='submit' value='Assign' />



                                <input class="button" type='reset' value='Reset' />



                                <input class="button" type='button' value='Cancel' onClick="history.go(-1)" />



                            </div>



                        </p>



                    </form>



                </p>



            </div>



            <?}?>

            <?php if($__modern) include(STAFFINC_DIR.'modern/ai_tab.inc.php'); ?>

        </div>



    </td>



 </tr>



</table>



<script>

function updateStatusColor(selectElement) {

    var selectedOption = selectElement.options[selectElement.selectedIndex];

    if (selectedOption && selectedOption.style.backgroundColor) {

        selectElement.style.backgroundColor = selectedOption.style.backgroundColor;

        selectElement.style.color = selectedOption.style.color;

    } else {

        selectElement.style.backgroundColor = '';

        selectElement.style.color = '';

    }

}



function updateTicketStatus(statusValue) {

    console.log('updateTicketStatus called with value:', statusValue);

    if (statusValue && statusValue !== '') {

        // Créer un formulaire temporaire pour envoyer la mise à jour

        var form = document.createElement('form');

        form.method = 'POST';

        form.action = 'tickets.php?id=<?=$id?>';

        

        var actionInput = document.createElement('input');

        actionInput.type = 'hidden';

        actionInput.name = 'a';

        actionInput.value = 'process';

        form.appendChild(actionInput);

        

        var doInput = document.createElement('input');

        doInput.type = 'hidden';

        doInput.name = 'do';

        doInput.value = 'update_status';

        form.appendChild(doInput);

        

        var statusInput = document.createElement('input');

        statusInput.type = 'hidden';

        statusInput.name = 'ticket_status';

        statusInput.value = statusValue;

        form.appendChild(statusInput);

        

        var ticketIdInput = document.createElement('input');

        ticketIdInput.type = 'hidden';

        ticketIdInput.name = 'ticket_id';

        ticketIdInput.value = '<?=$id?>';

        form.appendChild(ticketIdInput);

        

        console.log('Submitting form with data:', {

            a: 'process',

            do: 'update_status',

            ticket_status: statusValue,

            ticket_id: '<?=$id?>'

        });

        

        document.body.appendChild(form);

        form.submit();

    } else {

        console.log('No status value provided');

    }

}



document.addEventListener('DOMContentLoaded', function() {

    var statusSelect = document.getElementById('ticket_status');

    if (statusSelect) {

        updateStatusColor(statusSelect);

    }

});

</script>