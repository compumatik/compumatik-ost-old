<?php

/*************************************************************************

    functions.inc.php

    

    File included on every staff page...handles logins (security) and file path issues.



    OLFAK

    Copyright (c)  2006-2010 osTicket

    http://www.osticket.com



    Released under the GNU General Public License WITHOUT ANY WARRANTY.

    See LICENSE.TXT for details.



    vim: expandtab sw=4 ts=4 sts=4:

    $Id: $

**********************************************************************/



#olfak



// Include ATERA cache system

require_once('atera_cache.php');

 





/** 

 * xml2array() will convert the given XML text to an array in the XML structure. 

 * Link: http://www.bin-co.com/php/scripts/xml2array/ 

 * Arguments : $contents - The XML text 

 *                $get_attributes - 1 or 0. If this is 1 the function will get the attributes as well as the tag values - this results in a different array structure in the return value.

 *                $priority - Can be 'tag' or 'attribute'. This will change the way the resulting array sturcture. For 'tag', the tags are given more importance.

 * Return: The parsed XML in an array form. Use print_r() to see the resulting array structure. 

 * Examples: $array =  xml2array(file_get_contents('feed.xml')); 

 *              $array =  xml2array(file_get_contents('feed.xml', 1, 'attribute')); 

 */ 

function xml2array($contents, $get_attributes=1, $priority = 'tag') { 

    if(!$contents) return array(); 

    if(!function_exists('xml_parser_create')) { 

        //print "'xml_parser_create()' function not found!"; 

        return array(); 

    } 

    //Get the XML parser of PHP - PHP must have this module for the parser to work 

    $parser = xml_parser_create(''); 

    xml_parser_set_option($parser, XML_OPTION_TARGET_ENCODING, "UTF-8"); # http://minutillo.com/steve/weblog/2004/6/17/php-xml-and-character-encodings-a-tale-of-sadness-rage-and-data-loss 

    xml_parser_set_option($parser, XML_OPTION_CASE_FOLDING, 0); 

    xml_parser_set_option($parser, XML_OPTION_SKIP_WHITE, 1); 

    xml_parse_into_struct($parser, trim($contents), $xml_values); 

    xml_parser_free($parser); 

    if(!$xml_values) return;//Hmm... 

    //Initializations 

    $xml_array = array(); 

    $parents = array(); 

    $opened_tags = array(); 

    $arr = array(); 

    $current = &$xml_array; //Refference 

    //Go through the tags. 

    $repeated_tag_index = array();//Multiple tags with same name will be turned into an array 

    foreach($xml_values as $data) { 

        unset($attributes,$value);//Remove existing values, or there will be trouble 

        //This command will extract these variables into the foreach scope 

        // tag(string), type(string), level(int), attributes(array). 

        extract($data);//We could use the array by itself, but this cooler. 

        $result = array(); 

        $attributes_data = array(); 

        if(isset($value)) { 

            if($priority == 'tag') $result = $value; 

            else $result['value'] = $value; //Put the value in a assoc array if we are in the 'Attribute' mode 

        } 

        //Set the attributes too. 

        if(isset($attributes) and $get_attributes) { 

            foreach($attributes as $attr => $val) { 

                if($priority == 'tag') $attributes_data[$attr] = $val; 

                else $result['attr'][$attr] = $val; //Set all the attributes in a array called 'attr' 

            } 

        } 

        //See tag status and do the needed. 

        if($type == "open") {//The starting of the tag '<tag>' 

            $parent[$level-1] = &$current; 

            if(!is_array($current) or (!in_array($tag, array_keys($current)))) { //Insert New tag 

                $current[$tag] = $result; 

                if($attributes_data) $current[$tag. '_attr'] = $attributes_data; 

                $repeated_tag_index[$tag.'_'.$level] = 1; 

                $current = &$current[$tag]; 

            } else { //There was another element with the same tag name 

                if(isset($current[$tag][0])) {//If there is a 0th element it is already an array 

                    $current[$tag][$repeated_tag_index[$tag.'_'.$level]] = $result; 

                    $repeated_tag_index[$tag.'_'.$level]++; 

                } else {//This section will make the value an array if multiple tags with the same name appear together 

                    $current[$tag] = array($current[$tag],$result);//This will combine the existing item and the new item together to make an array

                    $repeated_tag_index[$tag.'_'.$level] = 2; 

                    if(isset($current[$tag.'_attr'])) { //The attribute of the last(0th) tag must be moved as well 

                        $current[$tag]['0_attr'] = $current[$tag.'_attr']; 

                        unset($current[$tag.'_attr']); 

                    } 

                } 

                $last_item_index = $repeated_tag_index[$tag.'_'.$level]-1; 

                $current = &$current[$tag][$last_item_index]; 

            } 

        } elseif($type == "complete") { //Tags that ends in 1 line '<tag />' 

            //See if the key is already taken. 

            if(!isset($current[$tag])) { //New Key 

                $current[$tag] = $result; 

                $repeated_tag_index[$tag.'_'.$level] = 1; 

                if($priority == 'tag' and $attributes_data) $current[$tag. '_attr'] = $attributes_data; 

            } else { //If taken, put all things inside a list(array) 

                if(isset($current[$tag][0]) and is_array($current[$tag])) {//If it is already an array... 

                    // ...push the new element into that array. 

                    $current[$tag][$repeated_tag_index[$tag.'_'.$level]] = $result; 

                    if($priority == 'tag' and $get_attributes and $attributes_data) { 

                        $current[$tag][$repeated_tag_index[$tag.'_'.$level] . '_attr'] = $attributes_data; 

                    } 

                    $repeated_tag_index[$tag.'_'.$level]++; 

                } else { //If it is not an array... 

                    $current[$tag] = array($current[$tag],$result); //...Make it an array using using the existing value and the new value

                    $repeated_tag_index[$tag.'_'.$level] = 1; 

                    if($priority == 'tag' and $get_attributes) { 

                        if(isset($current[$tag.'_attr'])) { //The attribute of the last(0th) tag must be moved as well 

                            $current[$tag]['0_attr'] = $current[$tag.'_attr']; 

                            unset($current[$tag.'_attr']); 

                        } 

                        if($attributes_data) { 

                            $current[$tag][$repeated_tag_index[$tag.'_'.$level] . '_attr'] = $attributes_data; 

                        } 

                    } 

                    $repeated_tag_index[$tag.'_'.$level]++; //0 and 1 index is already taken 

                } 

            } 

        } elseif($type == 'close') { //End of tag '</tag>' 

            $current = &$parent[$level-1]; 

        } 

    } 

    return($xml_array); 

}









function scheduleNext($id){ 

		

		$schedule=db_query('SELECT minutes, hours, days, weekdays, months FROM '.TICKET_SCHEDULE_TABLE.' WHERE ticket_id = '.db_input($id).' ');

		$ligne = mysqli_fetch_array($schedule);

		

		//if($ligne['ticket_id']) { return; }

		$prepend = array('00','01','02','03','04','05','06','07','08','09'); 

		

		$year = intval(date("Y"));

		for($k = $year; $k <= intval(date("Y"))+1; $k++){

			$minutes = array();

			$hours = array();

			$days = array();

			$months = array();

			$weekdays = array();

			

			$temp = explode(',', $ligne['minutes']);

			if(in_array('-1', $temp)) $minutes = array_merge($prepend,range(10, 59)); 

			else foreach($temp as $value) array_push($minutes, ($value<10?'0':'').$value);

			//echo $ligne['minutes'].implode(',', $minutes);

			

			$temp = explode(',', $ligne['hours']);

			if(in_array('-1', $temp)) $hours = array_merge($prepend,range(10, 23)); 

			else foreach($temp as $value) array_push($hours, ($value<10?'0':'').$value);

			//echo $ligne['hours'].implode(',', $hours);

			

			$temp = explode(',', $ligne['days']);

			if(in_array('-1', $temp)) $days = array_merge($prepend,range(10, 31)); 

			else foreach($temp as $value) array_push($days, ($value<10?'0':'').$value);

		

			$temp = explode(',', $ligne['months']);

			if(in_array('-1', $temp) && $k==$year) for($i=intval(date("m")); $i<=12; $i++) array_push($months, ($i<10?'0':'').$i);

			elseif(in_array('-1', $temp)) for($i=1; $i<=12; $i++) array_push($months, ($i<10?'0':'').$i);

			else foreach($temp as $value) if($k!=$year) array_push($months, ($value<10?'0':'').$value); elseif($value>=intval(date("m"))) array_push($months, ($value<10?'0':'').$value);

			//echo $ligne['months'].' '.implode(',', $months);

			

			$weekdays = explode(',', $ligne['weekdays']);

			if(in_array('-1', $weekdays)) $weekdays = range(1, 7);

			//echo $ligne['weekdays'].' '.implode(',', $weekdays);

		

			sort($months);

			sort($days);

			sort($hours);

			sort($minutes);

			$year = $k;

			

			$time = array();

			if(!count($months) || !count($weekdays) || !count($hours) || !count($minutes) || !count($days) || !$year) continue;

			foreach($months as $month) foreach($days as $day) foreach($hours as $hour) foreach($minutes as $minute){

				//echo date("N", strtotime($year.'-'.$month.'-'.$day.' '.$hour.':'.$minute.':00')).'<br />';

				if(in_array(date("N", strtotime($year.'-'.$month.'-'.$day.' '.$hour.':'.$minute.':00')), $weekdays) && checkdate($month, $day, $year)) array_push($time, array('0'=>intval($year.$month.$day.$hour.$minute.'00'), 1=>$year.'-'.$month.'-'.$day.' '.$hour.':'.$minute.':00'));

			}

			//echo count($time).'<br />';

			

			$date = array('0'=>intval(date("YmdHis")), 1=>date("Y-m-d H:i:s"));

			if(count($time) && $time[count($time)-1] <= $date[0]) continue;

			foreach($time as $value){

				if($value[0] > $date[0]){

					//echo $value[1].'<br />';

					//return $value[1];

					db_query('UPDATE '.TICKET_SCHEDULE_TABLE.' SET next = '.db_input($value[1]).' WHERE ticket_id = '.db_input($id).' ');

					return;

				}

			}

		}

        return;

}

function schedule($var,&$errors){ 

        global $_FILES,$thisuser,$cfg;



        //check if the staff is allowed to create tickets.

        if(!$thisuser || !$thisuser->getId() || !$thisuser->isStaff() || !$thisuser->canCreateTickets()) $errors['err']='Permission denied';

        

        if(!$var['client_id']) $errors['client_id']='Client required';

		if(!$var['onbehalfof']) $errors['onbehalfof']='On behalf Of required';

        if($var['source'] && !in_array(strtolower($var['source']),array('email','phone','other')))  $errors['source']='Invalid source - '.Format::htmlchars($var['source']);

		if(!$var['deptId']) $errors['deptId']='Department required';

		if(!$var['subject']) $errors['subject']='Subject required';

		if(!$var['issue']) $errors['issue']='Summary of the ticket required';

		if(!$var['staffId']) $errors['staffId']='Assigned Staff required';

		

		if($errors) { return 0; }

		

        if(!$var['ticket_id']) $sql=   'INSERT INTO '.TICKET_SCHEDULE_TABLE.' SET created=NOW() '.

                ',dept_id='.db_input($var['deptId']).

                ',priority_id='.db_input($var['pri']).

                ',staff_id='.db_input($var['staffId']). 

                ',client_id='.db_input($var['client_id']). 

                ',flatrate='.db_input($var['flatrate']==1?1:0).

                ',flatprice='.db_input($var['flatrate']==1?$var['flatprice']:0).

                ',email='.db_input($var['onbehalfof']).

                ',onbehalfof='.db_input($var['onbehalfof']).      

                ',cc='.db_input($var['cc']). 

                ',name='.db_input(Format::striptags(getContactName(0, $var['onbehalfof']))).

                ',subject='.db_input(Format::striptags($var['subject'])).

                ',issue='.db_input(Format::striptags($var['issue'])).

                ',helptopic='.db_input('1').  

                ',ip_address='.db_input($_SERVER["SERVER_ADDR"]).  

                ',source='.db_input($var['source']).

                ',creator='.db_input($var['creator']).

                ',alertstaff='.db_input($var['alertstaff']).

                ',minutes='.db_input(implode(',',$var['minutes'])).

                ',hours='.db_input(implode(',',$var['hours'])).

                ',days='.db_input(implode(',',$var['days'])).

                ',months='.db_input(implode(',',$var['months'])).

                ',weekdays='.db_input(implode(',',$var['weekdays']));

		else $sql=   'UPDATE '.TICKET_SCHEDULE_TABLE.' SET updated=NOW() '.

                ',dept_id='.db_input($var['deptId']).

                ',priority_id='.db_input($var['pri']).

                ',staff_id='.db_input($var['staffId']). 

                ',client_id='.db_input($var['client_id']). 

                ',flatrate='.db_input($var['flatrate']==1?1:0).

                ',flatprice='.db_input($var['flatrate']==1?$var['flatprice']:0).

                ',email='.db_input($var['onbehalfof']).

                ',onbehalfof='.db_input($var['onbehalfof']).      

                ',cc='.db_input($var['cc']). 

                ',name='.db_input(Format::striptags(getContactName(0, $var['onbehalfof']))).

                ',subject='.db_input(Format::striptags($var['subject'])).

                ',issue='.db_input(Format::striptags($var['issue'])).

                ',helptopic='.db_input('1').  

                ',ip_address='.db_input($_SERVER["SERVER_ADDR"]).  

                ',source='.db_input($var['source']).

                ',creator='.db_input($var['creator']).

                ',alertstaff='.db_input($var['alertstaff']).

                ',minutes='.db_input(implode(',',$var['minutes'])).

                ',hours='.db_input(implode(',',$var['hours'])).

                ',days='.db_input(implode(',',$var['days'])).

                ',months='.db_input(implode(',',$var['months'])).

                ',weekdays='.db_input(implode(',',$var['weekdays'])).

				' WHERE ticket_id='.db_input($var['ticket_id']);

		//mail('oloufemi@compumatik.com', $sql, $sql);

        //if(db_query($sql) && ($id=db_insert_id())) return 1;

		if(db_query($sql) && ($id=db_insert_id() || $var['ticket_id'])){

			scheduleNext($var['ticket_id']?$var['ticket_id']:$id);

			

			//mysql_insert_id() issue: keeps returnin 1

			$res2=db_query('SELECT MAX(ticket_id) FROM '.TICKET_SCHEDULE_TABLE.'');

			list($max)=db_fetch_row($res2);

			if($max) scheduleNext($max);

			//mail('oloufemi@compumatik.com', $id, $max.'-'.$var['ticket_id']);

			

			return 1;

		}

        return 0;

}







function getWorking($ticketid=0){ 

	if(!$ticketid) return;

	$staff_id = db_query('SELECT staff_id FROM '.TIME_WORKING_TABLE.' WHERE ticket_id="'.$ticketid.'" ');

	while($ligne = mysqli_fetch_array($staff_id)) $staff = $ligne['staff_id'];

	return $staff;

}

function getMonthTotalTime($id=0){ 

	if(!$id) return;

	$total_duration='00h 00min';

	$logs=db_query('SELECT timelog.id, timelog.timein, timelog.timeout FROM '.TIME_LOG_TABLE.' timelog, '.TICKET_TABLE.' ticket WHERE timelog.ticket_id=ticket.ticket_id AND ticket.client_id="'.$id.'" AND timelog.timein>"'.date("Y-m").'-01 00:00:00" AND timelog.timeout<="'.date("Y-m-d").' 23:59:59" ');

	while($ligne = mysqli_fetch_array($logs)) $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

	return $total_duration;

}

function getTotalTime($id=0){ 

	if(!$id) return;

	$total_duration='00h 00min';

	$logs=db_query('SELECT id, timein, timeout FROM '.TIME_LOG_TABLE.' WHERE ticket_id="'.$id.'" ORDER BY ticket_id ASC');

	while($ligne = mysqli_fetch_array($logs)) $total_duration = duration($ligne['timein'], $ligne['timeout'], $total_duration);

	return $total_duration;

}

function getClientAlert($id=0){ 

	if(!$id) return;

	$res=db_query('SELECT referral FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" AND status<>"2" AND status<>"3" ');

	list($name)=db_fetch_row($res);

	return $name;

}

function getClientGfiId($id=0){ 

	if(!$id) return;

	$res=db_query('SELECT gfi_id FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($gfi)=db_fetch_row($res);

	return $gfi;

}

function getClientVoIP($id=0){ 

	if(!$id) return;

	$res=db_query('SELECT voip FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($voip)=db_fetch_row($res);

	return $voip;

}

function getClientGuardz($id=0){ 

	if(!$id) return;

	$res=db_query('SELECT guardz FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($guardz)=db_fetch_row($res);

	return $guardz;

}

function getClientStorage($id=0){ 

	if(!$id) return '0';

	$res=db_query('SELECT storage FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($storage)=db_fetch_row($res);

	return $storage ? $storage : '0';

}

function getReasonName($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT reason_name FROM '.LOG_REASON_TABLE.' WHERE reason_id="'.$id.'" ');

	list($name)=db_fetch_row($res);

	return $name;

}

function getStaffList($staff_id=0){

	$display = "";

	$query = db_query('SELECT firstname, lastname, staff_id FROM '.STAFF_TABLE.' WHERE isactive = "1" ORDER BY firstname ASC, lastname ASC');

	while(list($firstname, $lastname, $id)=db_fetch_row($query)) $display .= '<option value="'.$id.'" '.($id==$staff_id?'selected':'').'>'.ucwords($firstname).' '.ucwords($lastname).'</option>';

	return $display;

}

function getContactList($client_id=0, $default=0, $all=false){

	$display = "";

	if(!$client_id && !$all) return $display;

	if($client_id) $query = db_query('SELECT contact_first, contact_last, contact_email, contact_id FROM '.CONTACT_TABLE.' WHERE client_id = "'.$client_id.'" AND contact_status<>"2" AND contact_status<>"3" ORDER BY contact_first ASC, contact_last ASC');

	else $query = db_query('SELECT contact_first, contact_last, contact_email, contact_id FROM '.CONTACT_TABLE.' WHERE contact_status<>"2" AND contact_status<>"3" ORDER BY contact_first ASC, contact_last ASC');

	while(list($firstname, $lastname, $email, $id)=db_fetch_row($query)) $display .= '<option value="'.$id.'" '.($id==$default?'selected':'').'>'.ucwords($firstname).' '.ucwords($lastname).' ['.strtolower($email).']</option>';

	return $display;

}

function getContactName($contact_id=0, $contact_email=""){

	if(!$contact_id && !$contact_email) return "";

	elseif($contact_id) $query = db_query('SELECT contact_first, contact_last, contact_email FROM '.CONTACT_TABLE.' WHERE contact_id = "'.$contact_id.'" ');

	else $query = db_query('SELECT contact_first, contact_last, contact_email FROM '.CONTACT_TABLE.' WHERE contact_email = "'.$contact_email.'" ');

	list($firstname, $lastname, $email)=db_fetch_row($query);

	return ucwords($firstname).' '.ucwords($lastname);

}

function getContactEmail($contact_id=0, $contact_email=""){

	if(!$contact_id && !$contact_email) return "";

	elseif($contact_id) $query = db_query('SELECT contact_first, contact_last, contact_email FROM '.CONTACT_TABLE.' WHERE contact_id = "'.$contact_id.'" ');

	else $query = db_query('SELECT contact_first, contact_last, contact_email FROM '.CONTACT_TABLE.' WHERE contact_email = "'.$contact_email.'" ');

	list($firstname, $lastname, $email)=db_fetch_row($query);

	return $email;

}

function getContactEmailList($client_id=0, $default=0, $all=false){

	$display = "";

	if(!$client_id && !$all) return $display;

	if($client_id) $query = db_query('SELECT contact_first, contact_last, contact_email, contact_id, contact_level FROM '.CONTACT_TABLE.' WHERE client_id = "'.$client_id.'" AND contact_status<>"2" AND contact_status<>"3" ORDER BY contact_first ASC, contact_last ASC');

	else $query = db_query('SELECT contact_first, contact_last, contact_email, contact_id, contact_level FROM '.CONTACT_TABLE.' WHERE contact_status<>"2" AND contact_status<>"3" ORDER BY contact_first ASC, contact_last ASC');

	//while(list($firstname, $lastname, $email, $id)=db_fetch_row($query)) $display .= '<option value="'.$email.'" '.($email==$default?'selected':'').'>'.ucwords($firstname).' '.ucwords($lastname).' ['.strtolower($email).']</option>';

	while(list($firstname, $lastname, $email, $id, $contact_level)=db_fetch_row($query)) $display .= '<option value="'.$email.'" '.($email==$default?'selected':'').' '.($contact_level==1?'style="background:#33cc33;"':'').'>'.ucwords($firstname).' '.ucwords($lastname).'</option>';

	return $display;

}

function getStaffEmail($staff_id){

	$query = db_query('SELECT email FROM '.STAFF_TABLE.' WHERE staff_id = "'.$staff_id.'"');

	list($email)=db_fetch_row($query);

	return $email;

}

function isStaffManager($staff_id){

	$query = db_query('SELECT staff_id FROM '.STAFF_TABLE.' WHERE staff_id = "'.$staff_id.'" AND group_id = "2"');

	list($staff_id)=db_fetch_row($query);

	return $staff_id;

}

function getStaffName($staff_id){

	$query = db_query('SELECT firstname, lastname FROM '.STAFF_TABLE.' WHERE staff_id = "'.$staff_id.'"');

	list($firstname, $lastname)=db_fetch_row($query);

	return ucwords($firstname).' '.ucwords(substr($lastname, 0, 1)).(substr($lastname, 0, 1)?'.':'');

}

function getStaffFullName($staff_id){

	$query = db_query('SELECT firstname, lastname FROM '.STAFF_TABLE.' WHERE staff_id = "'.$staff_id.'"');

	list($firstname, $lastname)=db_fetch_row($query);

	return ucwords($firstname).' '.ucwords($lastname);

}





function getWorkingDays($debut, $fin, $vacances = ''){

	$days = 0;

	$array = array();

	

	// 1er janvier (jour de l'An) - Si cette date tombe un samedi ou dimanche – le lundi prochain

	if(date("N", mktime(0, 0, 0, 1,  1,  date("Y")))>=6) array_push($array, date("Y-m-d", strtotime("+".(8-date("N", mktime(0, 0, 0, 1,  1,  date("Y"))))." day", mktime(0, 0, 0, 1,  1,  date("Y")))));

	else array_push($array, date("Y-m-d", mktime(0, 0, 0, 1,  1,  date("Y"))));

	

	// Le Vendredi saint ou le lundi de Pâques, au choix de l'employeur

	#array_push($array, date("Y-m-d", strtotime("-2 day", easter_date(date("Y")))));

	array_push($array, date("Y-m-d", strtotime("+1 day", easter_date(date("Y")))));

	

	// Le lundi qui précède le 25 mai (Journée nationale des patriotes)

	array_push($array, date("Y-m-d", strtotime("-".(date("N", mktime(0, 0, 0, 5,  25,  date("Y")))-1)." day", mktime(0, 0, 0, 5,  25,  date("Y")))));

	

	// Le 24 juin (fête nationale) - Si cette date tombe un samedi ou dimanche – le lundi prochain

	if(date("N", mktime(0, 0, 0, 6,  24,  date("Y")))>=6) array_push($array, date("Y-m-d", strtotime("+".(8-date("N", mktime(0, 0, 0, 6,  24,  date("Y"))))." day", mktime(0, 0, 0, 6,  24,  date("Y")))));

	else array_push($array, date("Y-m-d", mktime(0, 0, 0, 6,  24,  date("Y"))));

	

	// Le 1er lundi de septembre (fête du Travail)

	array_push($array, date("Y-m-d", strtotime("-".(date("N", mktime(0, 0, 0, 9,  7,  date("Y")))-1)." day", mktime(0, 0, 0, 9,  7,  date("Y")))));

	

	// Le 2e lundi d'octobre (Action de grâces)

	array_push($array, date("Y-m-d", strtotime("-".(date("N", mktime(0, 0, 0, 10,  14,  date("Y")))-1)." day", mktime(0, 0, 0, 10,  14,  date("Y")))));

	

	// Le 25 décembre (jour de Noël)  - Si cette date tombe un samedi ou dimanche – le lundi prochain

	if(date("N", mktime(0, 0, 0, 12,  25,  date("Y")))>=6) array_push($array, date("Y-m-d", strtotime("+".(8-date("N", mktime(0, 0, 0, 12,  25,  date("Y"))))." day", mktime(0, 0, 0, 12,  25,  date("Y")))));

	else array_push($array, date("Y-m-d", mktime(0, 0, 0, 12,  25,  date("Y"))));

	

	// Toujours enlève 2 semaines de vacances - 10 jours ouvrables 

	$pieces = explode(',', str_replace(';', ',', $vacances));

	foreach($pieces as $value) if (trim($value) && date("N", strtotime(trim($value))) && date("N", strtotime(trim($value)))<6) array_push($array, date('Y-m-d', strtotime(trim($value))));

	



	/*

	Fête nationale du Québec (Québec)	24 juin

	Fête du Canada (national)	1er juil.

	Le jour du Souvenir (national)   11 nov.

	*/

				

				

	if(intval(str_replace('-', '', $debut))-intval(str_replace('-', '', $fin))>0){

		$temp = $debut;

		$debut = $fin;

		$fin = $temp;

	}

	for($i=0; $i<7; $i++){

		if(date("N", strtotime("+".$i." day", strtotime($debut)))==1) $start = date("Y-m-d", strtotime("+".$i." day", strtotime($debut)));

		if(date("N", strtotime("-".$i." day", strtotime($fin)))==7) $end = date("Y-m-d", strtotime("-".$i." day", strtotime($fin)));

	}

	if($start && $end && intval(str_replace('-', '', $end))-intval(str_replace('-', '', $start))>0){

		$temp = (strtotime($end) - strtotime($start))/(60*60*24)+1;

		$days += round($temp*5/7);

		if(intval(str_replace('-', '', $start))-intval(str_replace('-', '', $debut))>0){

			$temp = (strtotime($start) - strtotime($debut))/(60*60*24);

			$days += $temp>2?($temp-2):0;

		}

		if(intval(str_replace('-', '', $fin))-intval(str_replace('-', '', $end))>0){

			$temp = (strtotime($fin) - strtotime($end))/(60*60*24);

			$days += $temp>5?5:$temp;

		}

	}else{

		for($i=0; $i<=((strtotime($fin) - strtotime($debut))/(60*60*24)+1); $i++){

			if(date("N", strtotime("+".$i." day", strtotime($debut)))<=5) $days++;

			if(date("Y-m-d", strtotime($debut))==$fin) break;

		}

	}

	foreach($array as $value) if(strtotime($fin)>=strtotime($value) && strtotime($debut)<=strtotime($value)) $days--;

	

	

	//echo $days.'<br />';

	return round($days);

}



function getStaffDuration($staff_id, $start, $end, $average = 0, $vacation = ''){

	$query = db_query('SELECT SUM(timelogged) as tot FROM '.TIME_LOG_TABLE.' WHERE staff_id = "'.$staff_id.'" '.($start?' AND timein>="'.$start.' 00:00:00"':'').' '.($end?' AND timein<="'.$end.' 23:59:59"':'').' ');

	list($tot)=db_fetch_row($query);

	

	// Ensure $tot is numeric and not null

	$tot = is_null($tot) ? 0 : floatval($tot);

	

	if($average) $days = getWorkingDays($start, $end, $vacation);

	else $days = 1;

	

	// Ensure $days is not zero to avoid division by zero

	$days = ($days <= 0) ? 1 : $days;

	

	$result = round($tot/(60*60*$days), 2);

	if(!is_numeric($result)) {

		error_log("DEBUG - Invalid result calculated: " . print_r($result, true));

		error_log("DEBUG - tot=" . print_r($tot, true) . ", days=" . print_r($days, true));

	}

	return array($result, $days);

}





function getAssignedClients($staff=NULL) { 

    $staff = !is_null($staff)?$staff:0; 

	

	if($staff) {

		$groups = array();

		$group=db_query('SELECT t.client_id FROM '.TICKET_TABLE.' t, '.STAFF_TABLE.' s WHERE t.staff_id="'.$staff.'" AND t.status="open" AND t.staff_id=s.staff_id AND (s.group_id="5" OR s.group_id="6") GROUP BY t.client_id');

		while($ligne = mysqli_fetch_array($group)) array_push($groups, $ligne['client_id']);

	}

	

	return $groups;

}

function getAccountList($id=NULL, $staff=NULL) { 

	$display = '';

    $client_id = !is_null($id)?$id:0;

    $staff = !is_null($staff)?$staff:0; 

	

	if($staff) {

	    $grouptests=db_query('SELECT group_id FROM '.STAFF_TABLE.' WHERE staff_id="'.$staff.'"');

	    $grouptest=mysqli_fetch_array($grouptests);

		#if($grouptest['group_id']<5) $staff=0;

		$groups = array();

		$groups = getAssignedClients($staff);

	}



	$res=db_query('SELECT client_id, account_id, account_name, status FROM '.CLIENT_TABLE.' WHERE status<>"0" AND status<>"2" AND status<>"3" ORDER BY account_name ASC ');

	while(list($client, $id, $name, $status)=db_fetch_row($res))  {

	    if($staff && count($groups) && in_array($client, $groups)) $display .= '<option value="'.$client.'" '.($client==$client_id?'selected':'').' '.($status=='0'?'style="color:#D3D3D3;"':'style="font-weight:100;"').'>'.ucwords($name).' ['.strtoupper($id).'] '.($status=='0'?' - INACTIVE':'').'</option>';

		elseif(!$staff || $grouptest['group_id']<5) $display .= '<option value="'.$client.'" '.($client==$client_id?'selected':'').' '.($status=='0'?'style="color:#D3D3D3;"':'style="font-weight:100;"').'>'.ucwords($name).' ['.strtoupper($id).'] '.($status=='0'?' - INACTIVE':'').'</option>';

	    //elseif(!$staff) $display .= '<option value="'.$client.'" '.($client==$client_id?'selected':'').' '.($status=='0'?'style="color:#D3D3D3;"':'style="font-weight:bold;"').'>'.ucwords($name).' ['.strtoupper($id).'] '.($status=='0'?' - INACTIVE':'').'</option>';

		//$display .= '<option value="'.$client.'" '.($client==$client_id?'selected':'').' '.($status=='0'?'style="color:#D3D3D3;"':'style="font-weight:bold;"').'>'.ucwords($name).' ['.strtoupper($id).'] '.($status=='0'?' - INACTIVE':'').'</option>';

	}

	return $display;

}

function getAccountId($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT account_id FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($name)=db_fetch_row($res);

	return strtoupper($name);

}

function getAccountName($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT account_name FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($name)=db_fetch_row($res);

	return strtoupper($name);

}

function getAccountTel($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT phone1, phone2 FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($phone1, $phone2)=db_fetch_row($res);

	return strtoupper($phone1).($phone1 && $phone2 ? ', '.strtoupper($phone2) : strtoupper($phone2));

}

function getAccountDistance($id=0) {

	if(!$id) return ' -'; 

	$res=db_query('SELECT trip FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($trip)=db_fetch_row($res);

	return $trip.' KM';

}

function getContact($id=0, $email='') {

	if(!$id && !$email) return; 

	if($id) $res=db_query('SELECT contact_first, contact_last, contact_email, contact_phone FROM '.CONTACT_TABLE.' WHERE contact_id="'.$id.'" ');

	elseif($email) $res=db_query('SELECT contact_first, contact_last, contact_email, contact_phone FROM '.CONTACT_TABLE.' WHERE contact_email="'.$email.'" ');

	list($contact_first, $contact_last, $contact_email, $contact_phone)=db_fetch_row($res);

	return array(ucwords($contact_first), ucwords($contact_last), strtolower($contact_email), strtolower($contact_phone));

	return ucwords($contact_first).' '.ucwords($contact_last).($contact_first || $contact_last ? ', ': '').$contact_email;

}

function getAccountContract($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT contract_id FROM '.CLIENT_TABLE.' WHERE client_id="'.$id.'" ');

	list($contract_id)=db_fetch_row($res);

	return strtoupper($contract_id);

}

function getAccountContracts($id=0) { 

	if(!$id) return;

	$contracts = getAccountContract($id);

	if(!strlen($contracts)) return false; 

	$query = 'SELECT contract_id, contract_name FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ("'.str_replace(',', '","',$contracts).'") ORDER BY contract_name ASC ';

	$res = db_query($query);

	$contract_names = array();

	while(list($contract_id, $contract_name)=db_fetch_row($res)) if($contract_name) array_push($contract_names, $contract_name);

	return $contract_names;

}

function isInContract($account=0, $reason=0, $assistance=0) {

	if(!$account || !$reason || !$assistance) return false; 

	$contracts = getAccountContract($account);

	if(!strlen($contracts)) return false; 

	$matrix = array();

	$query = 'SELECT contract_id, contract_assistance, contract_reason FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id IN ("'.str_replace(',', '","',$contracts).'") AND contract_assistance REGEXP "[[:<:]]'.$assistance.'[[:>:]]" AND contract_reason REGEXP "[[:<:]]'.$reason.'[[:>:]]"';

	$res = db_query($query);

	while(list($contract_id, $contract_assistance, $contract_reason)=db_fetch_row($res)) if($contract_id>0) return true;

	return false;

}





function display_contacts($id){

	$display = "";

	if(!$id) return $display;

	$query = db_query('SELECT * FROM '.CONTACT_TABLE.' WHERE client_id = "'.$id.'" AND contact_status<>"2" AND contact_status<>"3" ');

	while($ligne = mysqli_fetch_array($query)) $display .= "<nobr>".ucwords($ligne['contact_first'])." ".ucwords($ligne['contact_last'])." - ".strtolower($ligne['contact_email'])."</nobr><br />";

	return $display;

}

function display_contact($id){

	$display = "";

	if(!$id) return $display;

	$query = db_query('SELECT contact_email FROM '.CONTACT_TABLE.' WHERE contact_id = "'.$id.'" AND contact_status<>"2" AND contact_status<>"3" ');

	$ligne = mysqli_fetch_array($query);

	return ucwords($ligne['contact_email']);

}

function display_techs($id, $outsource=''){

	$display = "";

	if($outsource) return ucwords(str_replace('||', ' - ', $outsource));

	if(!$id) return $display;

	//$query = db_query('SELECT firstname, lastname, email FROM '.STAFF_TABLE.' WHERE staff_id IN ('.$id.') AND isactive = "1" ');

	$query = db_query('SELECT firstname, lastname, email FROM '.STAFF_TABLE.' WHERE staff_id IN ('.$id.') ');

	while($ligne = mysqli_fetch_array($query)) $display .= ucwords($ligne['firstname'])." ".ucwords($ligne['lastname']);

	return $display;

}

function display_contract($id){

	$display = "";

	if(!$id) return $display;

	$query = db_query('SELECT contract_name FROM '.SERVICE_PLANS_TABLE.' WHERE contract_id = "'.$id.'" ');

	while($ligne = mysqli_fetch_array($query)) $display .= ucwords($ligne['contract_name']);

	return $display;

}

function duration($date1, $date2, $old_duration=0, $old_duration2=0){

	$timing = '';

	if($date1 && $date1!='0000-00-00 00:00:00' && $date2 && $date2!='0000-00-00 00:00:00'){

		list($dat, $tim) = explode(' ', $date1);

		list($year1, $month1, $day1) = explode('-', $dat);

		list($hour1, $minute1, $second1) = explode(':', $tim);

	

		list($dat, $tim) = explode(' ', $date2);

		list($year2, $month2, $day2) = explode('-', $dat);

		list($hour2, $minute2, $second2) = explode(':', $tim);

		

		$timestamp1 = mktime ($hour1, $minute1, $second1, $month1,$day1,$year1);

		$timestamp2 = mktime ($hour2, $minute2, $second2, $month2,$day2,$year2);

		$timestamp = abs($timestamp2 - $timestamp1);

		$timin = floor($timestamp / 3600); //Calcul des heures écoulées/restantes

		$timestamp = $timestamp - ($timin * 3600);

		$diff_min = $timestamp / 60; //Calcul des minutes écoulées/restantes

		

		$timing = ($timin<10?'0':'') .$timin. 'h ' . ($diff_min<10?'0':'') .$diff_min . 'min'; // Affiche 0h50min 

		

		if($old_duration){

			list($h, $tmp) = explode('h', $old_duration);

			list($m, $tmp2) = explode('min', $tmp);

			

			if($m+$diff_min >= 60){

				$timin += floor(($m+$diff_min)/60)+$h;

				$diff_min += $m - floor(($m+$diff_min)/60)*60;

				$timing = ($timin<10?'0':'') .$timin . 'h ' . ($diff_min<10?'0':'') .$diff_min . 'min'; // Affiche 0h50min 

			}else{

				$diff_min += $m;

				$timin += $h;

				$timing = ($timin<10?'0':'') .$timin. 'h ' . ($diff_min<10?'0':'') .$diff_min . 'min'; // Affiche 0h50min 

			}

			

		}

	}elseif($old_duration2){

		$timin = floor($old_duration2 / 3600); //Calcul des heures écoulées/restantes

		$timestamp = $old_duration2 - ($timin * 3600);

		$diff_min = $timestamp / 60; //Calcul des minutes écoulées/restantes

		$timing = ($timin<10?'0':'') .$timin. 'h ' . ($diff_min<10?'0':'') .$diff_min . 'min'; // Affiche 0h50min 

	}elseif(!$old_duration2){		

		return $old_duration;

	}

	

	list($h, $tmp) = explode('h', $timing);

	list($m, $tmp2) = explode('min', $tmp);

	if(intval($h) || intval($m)) return $timing;	

	else return '00h 00min';

	

}

function duration_timestamp($date1, $date2){

	if($date1 && $date1!='0000-00-00 00:00:00' && $date2 && $date2!='0000-00-00 00:00:00'){

		list($dat, $tim) = explode(' ', $date1);

		list($year1, $month1, $day1) = explode('-', $dat);

		list($hour1, $minute1, $second1) = explode(':', $tim);

	

		list($dat, $tim) = explode(' ', $date2);

		list($year2, $month2, $day2) = explode('-', $dat);

		list($hour2, $minute2, $second2) = explode(':', $tim);

		

		$timestamp1 = mktime ($hour1, $minute1, $second1, $month1,$day1,$year1);

		$timestamp2 = mktime ($hour2, $minute2, $second2, $month2,$day2,$year2);

		return abs($timestamp2 - $timestamp1);

		

	}

	return 0;

}

function oldest($date1, $date2){

	if((!$date1 || $date1=='0000-00-00 00:00:00') && $date2 && $date2!='0000-00-00 00:00:00') return $date2;

	elseif((!$date2 || $date2=='0000-00-00 00:00:00') && $date1 && $date1!='0000-00-00 00:00:00') return $date1;

	elseif($date1 && $date1!='' && $date1!='0000-00-00 00:00:00' && $date2 && $date2!='' && $date2!='0000-00-00 00:00:00'){

		list($dat, $tim) = explode(' ', $date1);

		list($year1, $month1, $day1) = explode('-', $dat);

		list($hour1, $minute1, $second1) = explode(':', $tim);

	

		list($dat, $tim) = explode(' ', $date2);

		list($year2, $month2, $day2) = explode('-', $dat);

		list($hour2, $minute2, $second2) = explode(':', $tim);

		

		$timestamp1 = mktime ($hour1, $minute1, $second1, $month1,$day1,$year1);

		$timestamp2 = mktime ($hour2, $minute2, $second2, $month2,$day2,$year2);

		if($timestamp2 - $timestamp1) return $date1;

		else return $date2;

	}else echo 'error';

	return 0;

}









function getAteraApi(){
	return defined('ATERA_API_KEY') ? ATERA_API_KEY : ''; // set in include/ost-config.php
}

function CallAtera($method = 'POST', $url, $data = false){

    $curl = curl_init();



    switch ($method)

    {

        case "POST":

            curl_setopt($curl, CURLOPT_POST, 1);

            if ($data)

                curl_setopt($curl, CURLOPT_POSTFIELDS, $data);

            break;

        case "PUT":

            curl_setopt($curl, CURLOPT_PUT, 1);

            break;

        case "DELETE":

    		curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "DELETE");

            break;

        default:

            if ($data)

                $url = sprintf("%s?%s", $url, http_build_query($data));

    }

	

	curl_setopt($curl, CURLOPT_HTTPHEADER, array('X-API-KEY: '.getAteraApi(), 'Content-Type: application/json', 'Content-Length: ' . strlen($data)));

	

    // Optional Authentication:

    curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);

    curl_setopt($curl, CURLOPT_USERPWD, $key);



    curl_setopt($curl, CURLOPT_URL, $url);

    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);



    $result = curl_exec($curl);



    curl_close($curl);



    return $result;

}

function getAteraId($client_id){

	$display = "";

	if(!$client_id) return $display;

	$query = db_query('SELECT atera_id FROM '.CLIENT_TABLE.' WHERE client_id = "'.$client_id.'" ');

	$ligne = mysqli_fetch_array($query);

	return $ligne['atera_id'];

}

function getAteraAgents($client_id){

	$display = array();

	if(!$client_id) return $display;

	$i = 0;

	do { 

		$i++;

		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/agents/customer/'.$client_id.'?page='.$i.'&itemsInPage=50');

		$agents = json_decode($agents);

		foreach($agents->items as $agent) { 

			$display[$agent->OSType?$agent->OSType:'No Name(s)'] = $display[$agent->OSType?$agent->OSType:'No Name(s)'] + 1; 

			//echo $agent->OSType.'<br>';

		}

		$totalPages = $agents->totalPages;

	} while ($i < $totalPages);

	//print_r($display);

	return $display;

}

function getAteraAgentsFull($client_id){
	
	$display = array();
	if(!$client_id) return $display;
	$i = 0;
	do { 
		$i++;
		$agents = CallAtera('GET', 'https://app.atera.com/api/v3/agents/customer/'.$client_id.'?page='.$i.'&itemsInPage=50');
		$agents = json_decode($agents);
		foreach($agents->items as $agent) { 
			if($agent->CustomerName && $agent->CustomerName!=$display['CustomerName']) $display['CustomerName'] = $agent->CustomerName;
			$display['OSType'][$agent->OSType?$agent->OSType:'No Name(s)'] = $display['OSType'][$agent->OSType?$agent->OSType:'No Name(s)'] + 1; 
			$display['AgentName'][$agent->OSType?$agent->OSType:'No Name(s)'] .= ($display['AgentName'][$agent->OSType?$agent->OSType:'No Name(s)']?', ':'').$agent->AgentName;
			//echo $agent->OSType.'<br>';
		}
		$totalPages = $agents->totalPages;
	} while ($i < $totalPages);
	//print_r($display);
	return $display;

    /*olfakstatic $cache = null;
    if ($cache === null) {
        $cache = new AteraCache();
    }
    return $cache->getAteraAgents($client_id);*/

}

function getAteraDevices($client_id){

	$display = array();

	if(!$client_id) return $display;

	$i = 0;

	do { 

		$i++;

		//$devices = CallAtera('GET', 'https://app.atera.com/api/v3/devices/genericdevices?customerId='.$client_id.'&page='.$i.'&itemsInPage=50');

		//$devices = CallAtera('GET', 'https://app.atera.com/api/v3/devices/genericdevices?page='.$i.'&itemsInPage=50');

		$devices = CallAtera('GET', 'https://app.atera.com/api/v3/devices/snmpdevices?CustomerID='.$client_id.'&page='.$i.'&itemsInPage=50');

		$devices = json_decode($devices);

		//print_r($devices);

		foreach($devices->items as $device) { 

			$display[$device->DeviceGuid] = $device->Name; 

			//echo $agent->OSType.'<br>';

		}

		$totalPages = $devices->totalPages;

	} while ($i < $totalPages);

	//print_r($display);

	asort($display);

	return $display;

}







function getGfiApi(){
	return defined('GFI_API_KEY') ? GFI_API_KEY : ''; // set in include/ost-config.php
}

function getGfiClients(){

	$key = getGfiApi();

	$url = 'https://www.systemmonitor.us/api/?apikey='.$key.'&service=list_clients';

	$contents = file_get_contents($url);

	$result = xml2array($contents,0);

	return $result;

}	

function getGfiCounts($id){

	if(!$id) return;

	$clients = getGfiClients();

	foreach($clients['result']['items']['client'] as $value) 

		if($value['clientid']==$id) return array('server' => $value['server_count'], 'workstation' => $value['workstation_count']);

	return $result;

}	

function getGfiCountsAll(){

	$clients = getGfiClients();

	//echo '<pre>'; print_r($clients['result']['items']); echo '</pre>';

	if(count($clients['result']['items'])==1) $clients = $clients['result']['items'];

	else $clients = $clients['result']['items']['client'];

	//echo '<pre>'; print_r($clients); echo '</pre>';

	$result = array();

	foreach($clients as $value) 

		$result[$value['clientid']] = array('server' => $value['server_count'], 'workstation' => $value['workstation_count']);

		//$result[getAccountNameByGfi($value['clientid'])] = array('server' => $value['server_count'], 'workstation' => $value['workstation_count']);

		//$result[$value['clientid']] = array('server' => $value['server_count'], 'name' => getAccountNameByGfi($value['clientid']), 'workstation' => $value['workstation_count']);

	//echo '<pre>'; print_r($result); echo '</pre>';

	return $result;

}	

function getGfiSites($id){

	if(!$id) return;

	$key = getGfiApi();

	$url = 'https://www.systemmonitor.us/api/?apikey='.$key.'&service=list_sites&clientid='.$id;

	$contents = file_get_contents($url);

	$result = xml2array($contents,0);

	return $result;

}

function getGfiServers($id){

	if(!$id) return;

	$key = getGfiApi();

	$url = 'https://www.systemmonitor.us/api/?apikey='.$key.'&service=list_servers&siteid='.$id;

	$contents = file_get_contents($url);

	$result = xml2array($contents,0);

	return $result;

}

function getGfiWorkstations($id){

	if(!$id) return;

	$key = getGfiApi();

	$url = 'https://www.systemmonitor.us/api/?apikey='.$key.'&service=list_workstations&siteid='.$id;

	$contents = file_get_contents($url);

	$result = xml2array($contents,0);

	return $result;

}

function getGfiSummary($id){

	if(!$id) return;

	$summary = array();

	/*$sites = getGfiSites($id);

	if($sites['result']['items']['site']) 

		foreach($sites['result']['items']['site'] as $site){

			$name = $site['name'];

			$servers = getGfiServers($site['siteid']);

			$workstations = getGfiWorkstations($site['siteid']);

			if($servers['result']['items']['server']) 

				foreach($servers['result']['items']['server'] as $server){

					if($server['name']) array_push($summary, array('site'=>$name, 'type'=>'server', 'name'=>$server['name']));

				}

			if($workstations['result']['items']['workstation']) 

				foreach($workstations['result']['items']['workstation'] as $workstation){

					if($workstation['name']) array_push($summary, array('site'=>$name, 'type'=>'workstation', 'name'=>$workstation['name']));

				}

		}*/

	$list_sites = array();

	$sites = getGfiSites($id);

	if(is_array($sites['result']['items']['site']) || is_object($sites['result']['items']['site'])) foreach($sites['result']['items']['site'] as $site){ 

		if(is_array($site)) if($site['siteid']) $list_sites[$site['siteid']] = $site['name'];

		else if($sites['result']['items']['site']['siteid']) {$list_sites[$sites['result']['items']['site']['siteid']] = $sites['result']['items']['site']['name']; break;}

	}

	

	foreach($list_sites as $site=>$name){

		$list_workstations = array();

		$workstations = getGfiWorkstations($site);

		if(is_array($workstations['result']['items']['workstation']) || is_object($workstations['result']['items']['workstation'])) foreach($workstations['result']['items']['workstation'] as $workstation){

			if(is_array($workstation)) if($workstation['name']) array_push($summary, array('site'=>$name, 'type'=>'workstation', 'name'=>$workstation['name']));

			else if($workstations['result']['items']['workstation']['name']) {array_push($summary, array('site'=>$name, 'type'=>'workstation', 'name'=>$workstations['result']['items']['workstation']['name'])); break;}

		}

		

		$list_servers = array();

		$servers = getGfiServers($site);

		if(is_array($servers['result']['items']['server']) || is_object($servers['result']['items']['server'])) foreach($servers['result']['items']['server'] as $server){

			if(is_array($server)) if($server['name']) array_push($summary, array('site'=>$name, 'type'=>'server', 'name'=>$server['name']));

			else if($servers['result']['items']['server']['name']) {array_push($summary, array('site'=>$name, 'type'=>'server', 'name'=>$servers['result']['items']['server']['name'])); break;}

		}

	}

	

	return $summary	;

}

function getGfiId($client_id){

	$display = "";

	if(!$client_id) return $display;

	$query = db_query('SELECT gfi_id FROM '.CLIENT_TABLE.' WHERE client_id = "'.$client_id.'" ');

	$ligne = mysqli_fetch_array($query);

	return $ligne['gfi_id'];

}

function getAccountNameByGfi($id=0) { 

	if(!$id) return;

	$res=db_query('SELECT account_name FROM '.CLIENT_TABLE.' WHERE gfi_id="'.$id.'" ');

	list($name)=db_fetch_row($res);

	return strtoupper($name);

}

function getGfiMenu($client_id, $selected=''){

	//return;

	if(!$client_id) return;

	$id = getGfiId($client_id);

	if(!$id) return;

	$summary = getGfiSummary($id);

	$content = '';

	$temp = array();

	//foreach($summary as $value) $content .= '<option value="'.strtolower($value['site']).'||'.strtolower($value['type']).'||'.strtolower($value['name']).'" '.(strtolower($selected)==strtolower($value['site']).'||'.strtolower($value['type']).'||'.strtolower($value['name']) ?'selected':'').' />'.ucfirst($value['site']).' / '.ucfirst($value['type']).' / '.strtolower($value['name']).'</option>';

	foreach($summary as $value) array_push($temp, ucfirst($value['site']).' / '.ucfirst($value['type']).' / '.strtolower($value['name']));

	sort($temp);

	foreach($temp as $value) $content .= '<option value="'.strtolower(str_replace(' / ', '||', $value)).'" '.($selected==strtolower(str_replace(' / ', '||', $value))?'selected':'').' />'.$value.'</option>';

	if(strlen(trim($content))) return '<div style="margin-top:15px; height:15px; clear:both;"><b>Device (if applicable):</b> <select name="gfi_device"><option value="" />None</option>'.$content.'</select></div>';

	return $content;

}

function getStaffStatusMenu(){

	$content = '';

	$query = db_query('SELECT id, description FROM '.STATUS_TABLE.' ORDER BY description ASC ');

	while($ligne = mysqli_fetch_array($query)) $content .= '<option value="'.$ligne['id'].'" '.($_POST['staff_status']==$ligne['id'] ? 'selected' : '').' />'.ucfirst($ligne['description']).'</option>';

	if(strlen(trim($content))) return '<div style="float:left; width:auto;"><b>Ticket Status:</b> <select name="working_status"><option value="" /></option>'.$content.'</select></div>';

	return $content;

}

function getWorkStatus($id){

	if(!$id) return '-';

	$query = db_query('SELECT description FROM '.STATUS_TABLE.' WHERE id = "'.$id.'"');

	$ligne = mysqli_fetch_array($query);

	return $ligne['description'];

}

function getWorkColor($id){

	if(!$id) return 'none';

	$query = db_query('SELECT color FROM '.STATUS_TABLE.' WHERE id = "'.$id.'"');

	$ligne = mysqli_fetch_array($query);

	if($ligne['color']) return $ligne['color'];

	else return '#090';

}

//function SendToRss($type='', $native_id=0, $client_id=0, $client_name='', $ticket_id=0, $ticketID=0, $subject='', $content='', $creator='', $fullname='', $onbehalfof='', $staff_id=0, $staff_name='', $status='', $working_status=''){

function SendToRss($type='', $native_id=0, $process='add'){

	

	$ticket = 0;

	

	if($type=='ticket'){

		

		$sql = "SELECT t.ticket_id AS native_id, t.ticketID, t.status, t.working_status, t.client_id, t.staff_id, t.name, t.email AS creator_email, t.onbehalfof, t.subject, t.open_by

		FROM ".TICKET_TABLE." t

		WHERE t.ticket_id = '".$native_id."' ";

		if(($resp=db_query($sql)) && db_num_rows($resp) && list($native_id, $ticketID, $status, $working_status, $client_id, $staff_id, $name, $creator_email, $onbehalfof, $subject, $open_by)=db_fetch_row($resp)){

			$res=db_query("SELECT message AS content FROM ".TICKET_MESSAGE_TABLE." WHERE ticket_id = '".$native_id."' ORDER BY msg_id ASC LIMIT 1 ");

			list($content)=db_fetch_row($res);

			if($process=='update'){

				db_query('UPDATE '.RSS_TABLE.' SET updated=NOW(), ticket_id='.db_input($native_id).

             		',ticketID='.db_input($ticketID).

             		',creator_email='.db_input($open_by?getStaffEmail($open_by):$creator_email).

             		',creator_fullname='.db_input($open_by?getStaffFullName($open_by):$name).

             		',subject='.db_input($subject).

             		',content='.db_input(Format::striptags($content)).

             		',status='.db_input($status).

             		',working_status='.db_input(getWorkStatus($working_status)).

             		',client_id='.db_input($client_id).

             		',client_name='.db_input($client_id?getAccountName($client_id).'['.getAccountId($client_id).']':'').

             		',staff_id='.db_input($staff_id).

             		',staff_name='.db_input(getStaffFullName($staff_id)).' WHERE type='.db_input($type).' AND native_id='.db_input($native_id).'');

			 } else { 

			 	db_query('INSERT INTO '.RSS_TABLE.' SET updated=NOW()'.

             		',type='.db_input($type).

             		',native_id='.db_input($native_id).

             		',ticket_id='.db_input($native_id).

             		',ticketID='.db_input($ticketID).

             		',creator_email='.db_input($creator_email).

             		',creator_fullname='.db_input($name).

             		',onbehalfof='.db_input($onbehalfof).

             		',subject='.db_input($subject).

             		',content='.db_input(Format::striptags($content)).

             		',status='.db_input($status).

             		',working_status='.db_input(getWorkStatus($working_status)).

             		',client_id='.db_input($client_id).

             		',client_name='.db_input($client_id?getAccountName($client_id).'['.getAccountId($client_id).']':'').

             		',staff_id='.db_input($staff_id).

             		',staff_name='.db_input(getStaffFullName($staff_id)));

			}

		}

		$ticket = 0;

		

	}elseif($type=='message'){

		

		$sql = "SELECT m.msg_id AS native_id, m.ticket_id, m.message AS content,

		t.ticketID, t.status, t.working_status, t.client_id, t.staff_id, t.subject, t.name, m.email AS creator_email

		FROM ".TICKET_MESSAGE_TABLE." m, ".TICKET_TABLE." t

		WHERE m.msg_id = '".$native_id."' AND m.ticket_id = t.ticket_id";

		if(($resp=db_query($sql)) && db_num_rows($resp) && list($native_id, $ticket_id, $content, $ticketID, $status, $working_status, $client_id, $staff_id, $subject, $name, $creator_email)=db_fetch_row($resp)) 

			if($process=='update') db_query('UPDATE '.RSS_TABLE.' SET ticket_id='.db_input($ticket_id).

             	',ticketID='.db_input($ticketID).

             	',creator_email='.db_input($creator_email).

             	',creator_fullname='.db_input($creator_email).

             	//',creator_fullname='.db_input($name).

             	',subject='.db_input($subject).

            	',content='.db_input(Format::striptags($content)).

             	',status='.db_input($status).

             	',working_status='.db_input(getWorkStatus($working_status)).

             	',client_id='.db_input($client_id).

             	',client_name='.db_input($client_id?getAccountName($client_id).'['.getAccountId($client_id).']':'').

             	',staff_id='.db_input($staff_id).

             	',staff_name='.db_input(getStaffFullName($staff_id)).' WHERE type='.db_input($type).' AND native_id='.db_input($native_id).'');

						else db_query('INSERT INTO '.RSS_TABLE.' SET updated=NOW()'.

             	',type='.db_input($type).

             	',native_id='.db_input($native_id).

             	',ticket_id='.db_input($ticket_id).

             	',ticketID='.db_input($ticketID).

             	',creator_email='.db_input($creator_email).

             	',creator_fullname='.db_input($creator_email).

             	',onbehalfof='.db_input('').

             	//',creator_fullname='.db_input($name).

             	',subject='.db_input($subject).

            	',content='.db_input(Format::striptags($content)).

             	',status='.db_input($status).

             	',working_status='.db_input(getWorkStatus($working_status)).

             	',client_id='.db_input($client_id).

             	',client_name='.db_input($client_id?getAccountName($client_id).'['.getAccountId($client_id).']':'').

             	',staff_id='.db_input($staff_id).

             	',staff_name='.db_input(getStaffFullName($staff_id)));

		$ticket = 0;

		

	}elseif($type=='timelog' || $type=='response'){

		

		$sql = "SELECT r.response_id AS native_id, r.ticket_id, r.response AS content, r.staff_name AS creator_fullname, 

		s.email AS creator_email, 

		t.ticketID, t.status, t.working_status, t.client_id, t.staff_id, t.subject

		FROM ".TICKET_RESPONSE_TABLE." r, ".STAFF_TABLE." s, ".TICKET_TABLE." t

		WHERE r.response_id = '".$native_id."' AND r.staff_id = s.staff_id AND r.ticket_id = t.ticket_id";

		if(($resp=db_query($sql)) && db_num_rows($resp) && list($native_id, $ticket_id, $content, $creator_fullname, $creator_email, $ticketID, $status,  $working_status, $client_id, $staff_id, $subject)=db_fetch_row($resp))

			if($process=='update') db_query('UPDATE '.RSS_TABLE.' SET type='.db_input($type).

             	',native_id='.db_input($native_id).

             	',ticket_id='.db_input($ticket_id).

             	',ticketID='.db_input($ticketID).

             	',subject='.db_input($subject).

             	',content='.db_input(Format::striptags($content)).

             	',creator_fullname='.db_input($creator_fullname).

             	',creator_email='.db_input($creator_email).

             	',status='.db_input($status).

             	',working_status='.db_input(getWorkStatus($working_status)).

             	',client_id='.db_input($client_id).

             	',client_name='.db_input(getAccountName($client_id).' ['.getAccountId($client_id).']').

             	',staff_id='.db_input($staff_id).

             	',staff_name='.db_input(getStaffFullName($staff_id)).' WHERE type='.db_input($type).' AND native_id='.db_input($native_id).'');

			else db_query('INSERT INTO '.RSS_TABLE.' SET updated=NOW()'.

             	',type='.db_input($type).

             	',native_id='.db_input($native_id).

             	',ticket_id='.db_input($ticket_id).

             	',ticketID='.db_input($ticketID).

             	',subject='.db_input($subject).

             	',content='.db_input(Format::striptags($content)).

             	',creator_fullname='.db_input($creator_fullname).

             	',creator_email='.db_input($creator_email).

             	',onbehalfof='.db_input('').

             	',status='.db_input($status).

             	',working_status='.db_input(getWorkStatus($working_status)).

             	',client_id='.db_input($client_id).

             	',client_name='.db_input(getAccountName($client_id).' ['.getAccountId($client_id).']').

             	',staff_id='.db_input($staff_id).

             	',staff_name='.db_input(getStaffFullName($staff_id)));

		$ticket = $ticket_id;

		

	}elseif($type=='note'){

		

		$sql = "SELECT note_id as native_id, ticket_id, staff_id, title AS subject, note AS content, created AS updated FROM ".TICKET_NOTE_TABLE." WHERE note_id = '".$native_id."'";

		if(($resp=db_query($sql)) && db_num_rows($resp) && list($native_id, $ticket_id, $staff_id, $subject, $content, $updated)=db_fetch_row($resp)){

			$res=db_query("SELECT ticketID, staff_id, subject, client_id FROM ".TICKET_TABLE." WHERE ticket_id = '".$ticket_id."' ");

			list($ticketID, $staff_id2, $subject2, $client_id)=db_fetch_row($res);

			db_query('INSERT INTO '.RSS_TABLE.' SET updated=NOW()'.

             ',type='.db_input($type).

             ',native_id='.db_input($native_id).

             ',ticket_id='.db_input($ticket_id).

             ',ticketID='.db_input($ticketID).

             ',staff_id='.db_input($staff_id2).

             ',staff_name='.db_input(getStaffFullName($staff_id2)).

			 ',creator_email='.db_input(getStaffEmail($staff_id)).

			 ',creator_fullname='.db_input(getStaffFullName($staff_id)).

			 ',onbehalfof='.db_input('').

             ',subject='.db_input(Format::striptags($subject)).

             ',status='.db_input('').

             ',working_status='.db_input('').

             ',client_id='.db_input($client_id).

             ',client_name='.db_input($client_id?getAccountName($client_id).'['.getAccountId($client_id).']':'').

             ',extra='.db_input(Format::striptags($subject2)).

             ',content='.db_input(Format::striptags($content)));

		}

		$ticket = $ticket_id;

			 

	}elseif($type=='specialnote'){

		

			 

	}elseif($type=='delete'){

		

		//db_query('DELETE FROM '.RSS_TABLE.' WHERE ticket_id='.db_input($native_id));

		$ticket = 0;

			 

	}

	

	if($ticket) return SendToRss('ticket', $ticket_id, 'update');

	

	return;

}

function getConfidentiality($id){

	if(!$id) return false;

	$query = db_query('SELECT confidential FROM '.TIME_LOG_TABLE.' WHERE id = "'.$id.'"');

	$ligne = mysqli_fetch_array($query);

	return $ligne['confidential'];

}

function uploadNotesAttachment($file, $note_id){

	global $cfg;

    if(!$file['tmp_name'] || !$note_id) return 0;

    $dir=$cfg->getUploadDir();

    $rand=Misc::randCode(16);

    $file['name']=Format::file_name($file['name']);

    $datetime=date('YmdHis');

    //try creating the directory if it doesn't exists.

    if(!file_exists(rtrim($dir,'/').'/notes') && @mkdir(rtrim($dir,'/').'/notes',0777)) chmod(rtrim($dir,'/').'/notes',0777);

	if(file_exists(rtrim($dir,'/').'/notes') && is_writable(rtrim($dir,'/').'/notes') && !file_exists(sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes',$note_id,$datetime,$file['name']))){

    	$filename=sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes',$note_id,$datetime,$file['name']);

		$file_key = $datetime;

    }else{

    	$filename=sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes',$note_id,$rand,$file['name']);

		$file_key = $rand;

	}

    if(move_uploaded_file($file['tmp_name'],$filename)){

    	$sql ='INSERT INTO '.NOTE_ATTACHMENT_TABLE.' SET created=NOW() '.

                  ',client_id='.db_input($note_id).

                  ',file_size='.db_input($file['size']).

                  ',file_name='.db_input($file['name']).

                  ',file_key='.db_input($file_key);

    	if(db_query($sql) && ($id=db_insert_id())) return $id;

        //DB  insert failed!--remove the file..

        @unlink($filename);

	}

    return 0;

}

function uploadNotesFile($file, $note_id){

	global $cfg;

    if(!$file['tmp_name'] || !$note_id) return 0;

    $dir=$cfg->getUploadDir();

    $rand=Misc::randCode(16);

    $file['name']=Format::file_name($file['name']);

    $datetime=date('YmdHis');

    //try creating the directory if it doesn't exists.

    if(!file_exists(rtrim($dir,'/').'/notes_files') && @mkdir(rtrim($dir,'/').'/notes_files',0777)) chmod(rtrim($dir,'/').'/notes_files',0777);

	if(file_exists(rtrim($dir,'/').'/notes_files') && is_writable(rtrim($dir,'/').'/notes_files') && !file_exists(sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes_files',$note_id,$datetime,$file['name']))){

    	$filename=sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes_files',$note_id,$datetime,$file['name']);

		$file_key = $datetime;

    }else{

    	$filename=sprintf("%s/%s_%s_%s",rtrim($dir,'/').'/notes_files',$note_id,$rand,$file['name']);

		$file_key = $rand;

	}

    if(move_uploaded_file($file['tmp_name'],$filename)){

    	$sql ='INSERT INTO '.NOTE_FILE_TABLE.' SET created=NOW() '.

                  ',client_id='.db_input($note_id).

                  ',file_size='.db_input($file['size']).

                  ',file_name='.db_input($file['name']).

                  ',file_key='.db_input($file_key);

    	if(db_query($sql) && ($id=db_insert_id())) return $id;

        //DB  insert failed!--remove the file..

        @unlink($filename);

	}

    return 0;

}

function resize_crop_image($max_width, $max_height, $source_file, $dst_dir, $quality = 100){

    $imgsize = getimagesize($source_file);

    $width = $imgsize[0];

    $height = $imgsize[1];

    $mime = $imgsize['mime'];

 

    switch($mime){

        case 'image/gif':

            $image_create = "imagecreatefromgif";

            $image = "imagegif";

            break;

 

        case 'image/png':

            $image_create = "imagecreatefrompng";

            $image = "imagepng";

            $quality = 8;

            break;

 

        case 'image/jpeg':

            $image_create = "imagecreatefromjpeg";

            $image = "imagejpeg";

            $quality = 80;

            break;

 

        default:

            return false;

            break;

    }

     

    $dst_img = imagecreatetruecolor($max_width, $max_height);

    $src_img = $image_create($source_file);

     

    $width_new = $height * $max_width / $max_height;

    $height_new = $width * $max_height / $max_width;

    //if the new width is greater than the actual width of the image, then the height is too large and the rest cut off, or vice versa

    if($width_new > $width){

        //cut point by height

        $h_point = (($height - $height_new) / 2);

        //copy image

        imagecopyresampled($dst_img, $src_img, 0, 0, 0, $h_point, $max_width, $max_height, $width, $height_new);

    }else{

        //cut point by width

        $w_point = (($width - $width_new) / 2);

        imagecopyresampled($dst_img, $src_img, 0, 0, $w_point, 0, $max_width, $max_height, $width_new, $height);

    }

     

    $image($dst_img, $dst_dir, $quality);

 

    if($dst_img)imagedestroy($dst_img);

    if($src_img)imagedestroy($src_img);

}









function get_excerpt_parameters() { 

	return array(

			//'showChar'=>300, 

			'showChar'=>600, 

			'ellipsesText'=>'...', 

			'moreText'=>'Show more', 

			'lessText'=>'Show less'

		); 

}



function get_excerpt($message) { //return '<div class="more">'.$message.'</div>';

	$excerpt_parameters = get_excerpt_parameters();

	$message=preg_replace('/class=".*?"/', '', $message);

	$message=preg_replace('/id=".*?"/', '', $message);

	$message=preg_replace('/alt=".*?"/', '', $message);

	$message=preg_replace('/lang=".*?"/', '', $message);

	$message=preg_replace('/<!DOCTYPE html>/', '', $message);

	$message=preg_replace('/< !doctype html>/', '', $message);

	

	//$message = strip_tags($message, '<p><a><br><ul><li><ol><div><span><img>');

	

	$message2 = preg_replace('/style=".*?"/', '', $message);

	$message2 = strip_tags($message2, '<p><a><br><ul><li><ol><div><span><img>');

	

	if(stripos($message, 'table')!== false || strlen($message2)<=$excerpt_parameters['showChar']){

		return '<div class="more">'.$message.'</div>';

	} else {

		while(($message2[$excerpt_parameters['showChar']]!='>') && strlen($message2)>$excerpt_parameters['showChar']) $excerpt_parameters['showChar']++;

		$excerpt_parameters['showChar']++;

		$exceprt = force_balance_tags(substr($message2, 0, $excerpt_parameters['showChar']).'');

		$morecontent = '<span class="morecontent">'.$exceprt.'...<br /><a href="" class="morelink">'.$excerpt_parameters['moreText'].'</a></span>';

		$lesscontent = '<span class="lesscontent" style="display:none;">'.$message.'<a href="" class="lesslink">'.$excerpt_parameters['lessText'].'</a></span>';

		return '<div class="more">'.$morecontent.$lesscontent.'</div>';

	}

}



// ============================================================================

// ATERA CACHE FUNCTIONS

// ============================================================================



/**

 * Récupère les statistiques de cache

 */

function getAteraCacheStats(){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    return $cache->getStats();

}



/**

 * Vide le cache pour un client spécifique ou tout le cache

 */

function clearAteraCache($client_id = null){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    if ($client_id) {

        return $cache->clearCache($client_id);

    } else {

        return $cache->clearAllCache();

    }

}



/**

 * Met à jour le cache pour un client spécifique ou tous les clients

 */

function updateAteraCache($client_id = null){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    if ($client_id) {

        $data = $cache->getFromAteraAPI($client_id);

        if ($data) {

            return $cache->setToDB($client_id, $data);

        }

        return false;

    } else {

        return $cache->updateAllClients();

    }

}



/**

 * Nettoie les anciens cache

 */

function cleanupAteraCache(){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    return $cache->cleanupOldCache();

}



/**

 * Récupère les statistiques détaillées par client

 */

function getAteraClientStats(){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    return $cache->getClientStats();

}



/**

 * Récupère les informations d'un client avec cache

 */

function getAteraClientInfo($client_id){

    static $cache = null;

    

    if ($cache === null) {

        $cache = new AteraCache();

    }

    

    return $cache->getClientInfo($client_id);

}



?>