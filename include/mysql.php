<?php
mysqli_report(MYSQLI_REPORT_OFF); // PHP 8.1+ default is to throw; old code expects false
/*********************************************************************
    mysql.php

    Collection of MySQL helper interface functions. 
    Mostly wrappers with error checking.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
 
    require_once(INCLUDE_DIR.'class.sys.php');

    function db_connect($dbhost,$dbuser, $dbpass,$dbname = "") {
        global $dblink;
        
        if(!strlen($dbuser) || !strlen($dbpass) || !strlen($dbhost))
      	    return NULL;

        @$dblink =mysqli_connect($dbhost, $dbuser, $dbpass);
        if($dblink && $dbname)
            @mysqli_select_db($dblink, $dbname);
        //set desired encoding just in case mysql charset is not UTF-8 - Thanks to FreshMedia
        if($dblink) {
            @mysqli_query($dblink, 'SET NAMES "UTF8"');
            @mysqli_query($dblink, 'SET COLLATION_CONNECTION=utf8_general_ci');
            // Match the old MariaDB server's lenient behaviour (no ONLY_FULL_GROUP_BY / strict mode)
            @mysqli_query($dblink, "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");
        }
        return $dblink;	
    }

    function db_close(){
        global $dblink;
        return @mysqli_close($dblink);
    }

    function db_select_database($dbname) {
		//$conn = db_connect(DBHOST,DBUSER,DBPASS); //olfak
        //return @mysqli_select_db($conn, $dbname);
		global $dblink;
		if(!$dblink){ $dblink = db_connect(DBHOST,DBUSER,DBPASS); }
        return @mysqli_select_db($dblink, $dbname);
    }

    function db_version(){
		$olfak = mysqli_fetch_array(db_query('SELECT VERSION()'));
        //olfakpreg_match('/(\d{1,2}\.\d{1,2}\.\d{1,2})/', mysql_result(db_query('SELECT VERSION()'),0,0),$matches);
        preg_match('/(\d{1,2}\.\d{1,2}\.\d{1,2})/', $olfak[0],$matches);
        return $matches[1];
    }
       
	// execute sql query
	/* The old code ran str_ireplace("SELECT","SELECT DISTINCT") on EVERY query,
	   which also rewrote words inside saved text ("selected" -> "SELECT DISTINCTed").
	   Keep the de-duplication, but only on the statement's own leading SELECT. */
	function db_add_distinct($query) {
		return preg_replace('/^(\s*\(?\s*)SELECT\b(?!\s+DISTINCT\b)/i', '$1SELECT DISTINCT', $query, 1);
	}

	/* Count write queries so request caches (db_cached_row, total-time prefetch) refresh after a save. */
	function db_note_write($query){
		if(!preg_match('/^\\s*\\(?\\s*(SELECT|SHOW|EXPLAIN|DESCRIBE|SET\\s)/i', $query))
			$GLOBALS['__db_writes'] = ($GLOBALS['__db_writes'] ?? 0) + 1;
	}

	/* Per-request query stats (only logged when PERF_LOG is defined; see main.inc.php). */
	function db_perf_record($query, $secs){
		$p =& $GLOBALS['__db_perf'];
		if(!$p) $p = array('n'=>0,'t'=>0.0,'slow'=>array(),'dup'=>array());
		$p['n']++; $p['t'] += $secs;
		$k = md5($query); $p['dup'][$k] = ($p['dup'][$k] ?? 0) + 1;
		if(defined('PERF_TRACE')) { $sh = preg_replace(array('/"[^"]*"|\'[^\']*\'/','/\\b\\d+\\b/','/\\s+/'), array('?','N',' '), substr($query,0,200)); $p['shape'][$sh] = ($p['shape'][$sh] ?? 0) + 1; }
		if($secs > 0.05 && count($p['slow']) < 5)
			$p['slow'][] = round($secs*1000).'ms '.substr(preg_replace('/\\s+/',' ',$query),0,300);
	}

	/* Request-scoped cache for small lookups (client/staff/status rows).
	   Any write query (INSERT/UPDATE/DELETE...) invalidates it, so a page that
	   saves something and then displays it always sees fresh data. */
	function db_cached_row($table, $keycol, $id){
		static $cache = array();
		$id = (int)$id;
		if($id <= 0) return null;
		$gen = $GLOBALS['__db_writes'] ?? 0;
		$k = $table.'|'.$keycol.'|'.$id;
		if(!isset($cache[$k]) || $cache[$k][0] !== $gen) {
			$res = db_query('SELECT * FROM '.$table.' WHERE '.$keycol.'='.$id.' LIMIT 1');
			$row = $res ? db_fetch_array($res) : null;
			$cache[$k] = array($GLOBALS['__db_writes'] ?? 0, $row ?: null);
		}
		return $cache[$k][1];
	}

	function db_query($query, $database="",$conn=""){
        global $cfg; 
		global $dblink;
		
		if(!$query) return; 
		
		$query = db_add_distinct($query);
		db_note_write($query);
		
		if($conn){ /* connection is provided*/
            //olfak$response=($database)?mysql_db_query($database,$query,$conn):mysqli_query($conn, $query);
			@mysqli_select_db($conn, $database);
            $response=mysqli_query($conn, $query);
   	    }else{
            //olfak$response=($database)?mysql_db_query($database,$query):mysqli_query($dblink, $query);
			if(!$dblink){ $dblink = db_connect(DBHOST,DBUSER,DBPASS); db_select_database(DBNAME); }
			$t0=microtime(true);
			$response=mysqli_query($dblink, $query);
			db_perf_record($query, microtime(true)-$t0);
   	    } 
                
        if(!$response) { //error reporting
            error_log('DB ERROR: '.db_error().' | QUERY: '.substr(preg_replace('/\\s+/',' ',$query),0,1000));
            $alert='['.$query.']'."\n\n".db_error();
            Sys::log(LOG_ALERT,'DB Error #'.db_errno(),$alert,($cfg && $cfg->alertONSQLError())); 
			//echo $response.mysqli_error ($dblink); exit;
            //echo $msg; #uncomment during debuging or dev.
        }
        return $response;
	}

	function db_query2($query){
        global $cfg;
		
		if(!$query) return; 
		
		$query = db_add_distinct($query);
		db_note_write($query);
		
		$dblink2 = mysqli_connect(DBHOST,DBUSER,DBPASS);
        mysqli_select_db($dblink2, DBNAME);
        //set desired encoding just in case mysql charset is not UTF-8 - Thanks to FreshMedia
        if($dblink2) {
            @mysqli_query($dblink2, 'SET NAMES "UTF8"');
            @mysqli_query($dblink2, 'SET COLLATION_CONNECTION=utf8_general_ci');
            @mysqli_query($dblink2, "SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");
        }
		$response=mysqli_query($dblink2, $query);
                
        if(!$response) { //error reporting
            error_log('DB ERROR: '.db_error().' | QUERY: '.substr(preg_replace('/\\s+/',' ',$query),0,1000));
            $alert='['.$query.']'."\n\n".db_error();
            Sys::log(LOG_ALERT,'DB Error #'.db_errno(),$alert,($cfg && $cfg->alertONSQLError())); 
			error_log('DB ERROR (dblink2): '.mysqli_error($dblink2));
            //echo $msg; #uncomment during debuging or dev.
        }
        return $response;
	}

	function db_squery($query){ //smart db query...utilizing args and sprintf
	
		$args  = func_get_args();
  		$query = array_shift($args);
  		$query = str_replace("?", "%s", $query);
  		$args  = array_map('db_real_escape', $args);
  		array_unshift($args,$query);
  		$query = call_user_func_array('sprintf',$args);
		return db_query($query);
	}

	function db_count($query){		
		list($count)=db_fetch_row(db_query($query));
		return $count;
	}

	function db_fetch_array($result,$mode=false) {
   	    return ($result)?db_output(mysqli_fetch_array($result,($mode)?$mode:MYSQLI_ASSOC)):null;
  	}

    function db_fetch_row($result) {
        return ($result)?db_output(mysqli_fetch_row($result)):NULL;
    }

    function db_fetch_fields($result) {
        return mysqli_fetch_field($result);
    }   

    function db_assoc_array($result,$mode=false){
	    if($result && db_num_rows($result)){
      	    while ($row=db_fetch_array($result,$mode))
         	    $results[]=$row;
        }
        return $results;
    }

    function db_num_rows($result) {
   	    return ($result)?mysqli_num_rows($result):0;
    }

	function db_affected_rows() {
        global $dblink;
      	return mysqli_affected_rows($dblink);
    }

  	function db_data_seek($result, $row_number) {
   	    return mysqli_data_seek($result, $row_number);
  	}

  	function db_data_reset($result){
   	    return mysqli_data_seek($result,0);
  	}

  	function db_insert_id() {
        global $dblink;
   	    return mysqli_insert_id($dblink);
  	}

	function db_free_result($result) {
   	    return mysqli_free_result($result);
  	}
  
	function db_output($param) {

        /*if(!function_exists('get_magic_quotes_runtime') || !get_magic_quotes_runtime()) //Sucker is NOT on - thanks.
            return $param;*/

        if (is_array($param)) {
      	    foreach($param as $key => $value) {
        	    $param[$key] = db_output($value);
      	    }
      	    return $param;
    	}elseif(!is_numeric($param)) {
            $param=trim(stripslashes($param));
        }

        return $param;
  	}

    //Do not call this function directly...use db_input
    function db_real_escape($val,$quote=false){
        global $dblink;

        //Magic quotes crap is taken care of in main.inc.php
        $val=mysqli_real_escape_string($dblink, $val);

        return ($quote)?"'$val'":$val;
    }

    function db_input($param,$quote=true) {
		
		//olfak
		$param = froala_cleanup($param);

        //is_numeric doesn't work all the time...9e8 is considered numeric..which is correct...but not expected.
        if($param && preg_match("/^\d+(\.\d+)?$/",$param))
            return $param;

        if($param && is_array($param)){
            // was each($s) on an undefined var: arrays passed through UNESCAPED
            foreach($param as $key => $value) {
                $param[$key] = db_input($value,$quote);
            }
            return $param;
        }
        return db_real_escape($param,$quote);
    }

	function db_error(){
		global $dblink;
   	    return mysqli_error($dblink);   
	}
   
    function db_errno(){
		global $dblink;
        return mysqli_errno($dblink);
    }
?>
