<?php
if ($_SERVER['REMOTE_ADDR'] == "45.129.136.33" || $_SERVER['REMOTE_ADDR'] == "141.98.9.25") die(); //olfak
/*********************************************************************
    main.inc.php

    Master include file which must be included at the start of every file.
    The brain of the whole sytem. Don't monkey with it.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/    
    
     define('MFA_BYPASS_ENABLED', false);
    
    #Disable direct access.
    if(!strcasecmp(basename($_SERVER['SCRIPT_NAME']),basename(__FILE__))) die('kwaheri rafiki!');
	
	//olfak
	date_default_timezone_set('America/New_York'); 
	ini_set('magic_quotes_runtime', 1);

    #Disable Globals if enabled....before loading config info
    if(ini_get('register_globals')) {
       ini_set('register_globals',0);
       foreach($_REQUEST as $key=>$val)
           if(isset($$key))
               unset($$key);
    }

    #Disable url fopen && url include
    ini_set('allow_url_fopen', 0);
    ini_set('allow_url_include', 0);

    #Disable session ids on url.
    ini_set('session.use_trans_sid', 0);
    #No cache
    ini_set('session.cache_limiter', 'nocache');
    #Cookies
    //ini_set('session.cookie_path','/osticket/');

    #Error reporting...Good idea to ENABLE error reporting to a file. i.e display_errors should be set to false
    //error_reporting(E_ALL ^ E_NOTICE); //Respect whatever is set in php.ini (sysadmin knows better??)
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT & ~E_NOTICE); //olfak
    #Don't display errors
    ini_set('display_errors',0);
    ini_set('display_startup_errors',0);

    #Session cookie hardening
    ini_set('session.use_strict_mode', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ini_set('session.cookie_secure', 1);

    //Start the session
    session_start();

    #CSRF protection for every POST (forms get the token added automatically)
    if(basename(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')) !== 'api') {
        require_once(dirname(__FILE__).'/include/class.csrf.php');
        Csrf::enforce();
        Csrf::start();
    }

    #Set Dir constants
    if(!defined('ROOT_PATH')) define('ROOT_PATH','./'); //root path. Damn directories
    define('ROOT_DIR',str_replace('\\\\', '/', realpath(dirname(__FILE__))).'/'); #Get real path for root dir ---linux and windows
    define('INCLUDE_DIR',ROOT_DIR.'include/'); //Change this if include is moved outside the web path.
    define('PEAR_DIR',INCLUDE_DIR.'pear/');
    define('SETUP_DIR',INCLUDE_DIR.'setup/');
  
    /*############## Do NOT monkey with anything else beyond this point UNLESS you really know what you are doing ##############*/

    #Current version..
    define('THIS_VERSION','1.6 ST'); //Changes from version to version.

    #load config info
    $configfile='';
    if(file_exists(ROOT_DIR.'ostconfig.php')) //Old installs prior to v 1.6 RC5
        $configfile=ROOT_DIR.'ostconfig.php';
    elseif(file_exists(INCLUDE_DIR.'settings.php')) //OLD config file.. v 1.6 RC5
        $configfile=INCLUDE_DIR.'settings.php';
    elseif(file_exists(INCLUDE_DIR.'ost-config.php')) //NEW config file v 1.6 stable ++
        $configfile=INCLUDE_DIR.'ost-config.php';
    elseif(file_exists(ROOT_DIR.'include/'))
        header('Location: '.ROOT_PATH.'setup/');

    if(!$configfile || !file_exists($configfile)) die('<b>Error loading settings. Contact admin.</b>');

    require($configfile);
    define('CONFIG_FILE',$configfile); //used in admin.php to check perm.
   
   //Path separator
    if(!defined('PATH_SEPARATOR')){
        if(strpos($_ENV['OS'],'Win')!==false || !strcasecmp(substr(PHP_OS, 0, 3),'WIN'))
            define('PATH_SEPARATOR', ';' ); //Windows
        else 
            define('PATH_SEPARATOR',':'); //Linux
    }

    //Set include paths. Overwrite the default paths.
    ini_set('include_path', './'.PATH_SEPARATOR.INCLUDE_DIR.PATH_SEPARATOR.PEAR_DIR);
   

    #include required files
    require(INCLUDE_DIR.'class.usersession.php');
    require(INCLUDE_DIR.'class.pagenate.php'); //Pagenate helper!
    require(INCLUDE_DIR.'class.sys.php'); //system loader & config & logger.
    require(INCLUDE_DIR.'class.misc.php');
    require(INCLUDE_DIR.'class.http.php');
    require(INCLUDE_DIR.'class.format.php'); //format helpers
    require(INCLUDE_DIR.'class.validator.php'); //Class to help with basic form input validation...please help improve it.
    include(INCLUDE_DIR.'mysql.php');
    if(defined('PERF_LOG') && PHP_SAPI!=='cli') {
        $GLOBALS['__perf_t0'] = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
        register_shutdown_function(function(){
            $p = $GLOBALS['__db_perf'] ?? array('n'=>0,'t'=>0,'slow'=>array(),'dup'=>array());
            $repeats = 0; foreach($p['dup'] as $c) if($c>1) $repeats += $c-1;
            $line = sprintf("%s %s %s total=%dms db=%dms queries=%d repeated=%d mem=%dKB%s\n",
                date('Y-m-d H:i:s'), $_SERVER['REQUEST_METHOD'] ?? '-',
                preg_replace('/[^\x20-\x7e]/','?',substr($_SERVER['REQUEST_URI'] ?? '-',0,200)),
                (microtime(true)-$GLOBALS['__perf_t0'])*1000, $p['t']*1000, $p['n'], $repeats,
                memory_get_peak_usage()/1024, $p['slow'] ? ' slow: '.implode(' || ',$p['slow']) : '');
            @file_put_contents(PERF_LOG, $line, FILE_APPEND|LOCK_EX);
        });
    }
 
    #CURRENT EXECUTING SCRIPT.
    define('THISPAGE',Misc::currentURL());

    #pagenation default
    define('PAGE_LIMIT',20);

    # This is to support old installations. with no secret salt.
    if(!defined('SECRET_SALT')) define('SECRET_SALT',md5(TABLE_PREFIX.ADMIN_EMAIL));

    #Session related
    define('SESSION_SECRET', MD5(SECRET_SALT)); //Not that useful anymore...
    define('SESSION_TTL', 86400); // Default 24 hours
   
    define('DEFAULT_PRIORITY_ID',1);
    define('EXT_TICKET_ID_LEN',6); //Ticket create. when you start getting collisions. Applies only on random ticket ids.

    #Tables being used sytem wide
    define('CONFIG_TABLE',TABLE_PREFIX.'config');
    define('SYSLOG_TABLE',TABLE_PREFIX.'syslog');

    define('STAFF_TABLE',TABLE_PREFIX.'staff');
    define('DEPT_TABLE',TABLE_PREFIX.'department');
    define('TOPIC_TABLE',TABLE_PREFIX.'help_topic');
    define('GROUP_TABLE',TABLE_PREFIX.'groups');
   
   
        define('STAFF_MFA_TABLE',TABLE_PREFIX.'staff_mfa');

   
    define('TICKET_TABLE',TABLE_PREFIX.'ticket');
    define('TICKET_NOTE_TABLE',TABLE_PREFIX.'ticket_note');
    define('TICKET_MESSAGE_TABLE',TABLE_PREFIX.'ticket_message');
    define('TICKET_MESSAGE_BACKUP_TABLE',TABLE_PREFIX.'ticket_message_backup');
    define('TICKET_RESPONSE_TABLE',TABLE_PREFIX.'ticket_response');
    define('TICKET_ATTACHMENT_TABLE',TABLE_PREFIX.'ticket_attachment');
    define('TICKET_PRIORITY_TABLE',TABLE_PREFIX.'ticket_priority');
    define('TICKET_LOCK_TABLE',TABLE_PREFIX.'ticket_lock');
  
    define('EMAIL_TABLE',TABLE_PREFIX.'email');
    define('EMAIL_TEMPLATE_TABLE',TABLE_PREFIX.'email_template');
    define('BANLIST_TABLE',TABLE_PREFIX.'email_banlist');
    define('API_KEY_TABLE',TABLE_PREFIX.'api_key');
    define('TIMEZONE_TABLE',TABLE_PREFIX.'timezone'); 
  
   #olfak
   define('CLIENT_TABLE',TABLE_PREFIX.'clients');
   define('CONTACT_TABLE',TABLE_PREFIX.'contacts');
   define('SERVICE_PLANS_TABLE',TABLE_PREFIX.'contracts');
   define('TIME_LOG_TABLE',TABLE_PREFIX.'timelog');
   define('LOG_REASON_TABLE',TABLE_PREFIX.'logreason');
   define('NOTE_TABLE',TABLE_PREFIX.'notes');
   define('NOTE_ATTACHMENT_TABLE',TABLE_PREFIX.'notes_attachment');
   define('NOTE_FILE_TABLE',TABLE_PREFIX.'notes_file');
   define('TIME_WORKING_TABLE',TABLE_PREFIX.'working');
   define('TICKET_SCHEDULE_TABLE',TABLE_PREFIX.'ticket_schedule');
   define('STATUS_TABLE',TABLE_PREFIX.'working_status');
   define('SURVEY_TABLE',TABLE_PREFIX.'compumatik_survey');
   define('SURVEY_OPTIONS_TABLE',TABLE_PREFIX.'compumatik_survey_options');
   define('KBASE_TABLE',TABLE_PREFIX.'kbase');
   define('KBASE_CATEGORIES_TABLE',TABLE_PREFIX.'kbase_categories');
   

//exit;   
    #Connect to the DB && get configuration from database
    $ferror=null;
    if (!db_connect(DBHOST,DBUSER,DBPASS) || !db_select_database(DBNAME)) {
        $ferror='Unable to connect to the database';
    }elseif(!($cfg=Sys::getConfig())){
        $ferror='Unable to load config info from DB. Get tech support.';
    }elseif(!ini_get('short_open_tag')) {
        $ferror='Short open tag disabled! - osTicket requires it turned ON.';
    }

    if($ferror){ //Fatal error
        Sys::alertAdmin('osTicket Fatal Error',$ferror); //try alerting admin.
        die("<b>Fatal Error:</b> Contact system adminstrator.".$ferror); //Generic error.
        exit;
    }
    //Init
    $cfg->init();
    // Base URL of this help desk (from Admin > Settings > Helpdesk URL); used instead of hard-coded links
    if(!defined('OST_URL')) define('OST_URL', rtrim($cfg->getBaseUrl(),'/'));
    //Set default timezone...staff will overwrite it.
    $_SESSION['TZ_OFFSET']=$cfg->getTZoffset();
    $_SESSION['daylight']=$cfg->observeDaylightSaving();

    #Cleanup magic quotes crap.
    if(function_exists('get_magic_quotes_gpc') && get_magic_quotes_gpc()) {
        $_POST=Format::strip_slashes($_POST);
        $_GET=Format::strip_slashes($_GET);
        $_REQUEST=Format::strip_slashes($_REQUEST);
    }
	
	
	function truncate($text, $maxlength){
		if(strlen($text)<=$maxlength) echo $text;
		else{
			echo substr($text, 0, $maxlength=100).'<br />';
			truncate(substr($text, $maxlength), $maxlength);
		}
	}
	

	function getStringBetween($string, $start, $end){
    	$string = " ".$string;
   		$ini = strpos($string,$start);
    	if ($ini == 0) return "";
    	$ini += strlen($start);
    	$len = strpos($string,$end,$ini) - $ini;
    	return substr($string,$ini,$len);
	}
	



	function getStaffLevel($contact_email){
		if(!$contact_email) return false;
		$client_ids = array();
		//$query = db_query('SELECT contact_level FROM '.CONTACT_TABLE.' WHERE client_id = "'.$client_id.'" AND contact_email = "'.$contact_email.'" ');
		$query = db_query('SELECT client_id FROM '.CONTACT_TABLE.' WHERE contact_status = "1" AND contact_level = "1" AND contact_email = "'.db_real_escape((string)$contact_email).'" '); // was unescaped (SQL injection via client login)
		if(db_num_rows($query)){
			while($ligne = mysqli_fetch_array($query)) array_push($client_ids, $ligne['client_id']);
			return implode(',', $client_ids);
		}
		return false;
	}
	
	
	function getKbaseCategories($id=NULL) { 
		$display = '';
		$res=db_query('SELECT id, title FROM '.KBASE_CATEGORIES_TABLE.' WHERE actif=1 ORDER BY title ASC ');
		//while(list($id2, $title)=db_fetch_row($res)) $display .= '<option value="'.$id2.'" '.($id2==$id?'selected':'').'>'.ucwords($title).'</option>';
		//return '<select name="categories_id">'.$display'</select>';
		$pieces = explode(',',$id);
		while(list($id2, $title)=db_fetch_row($res)) $display .= '<div style="float:left; width:49%"><input type="checkbox" name="categories_id[]" value="'.$id2.'" '.(in_array($id2, $pieces)?'checked':'').'>&nbsp;'.ucwords($title).'</div>';
    	return $display;
	}

	
	
	
	
	
	
	
	
	
	
	
	
	
/**
 * Balances tags of string using a modified stack.
 *
 * @since 2.0.4
 *
 * @author Leonard Lin <leonard@acm.org>
 * @license GPL v2.0
 * @copyright November 4, 2001
 * @version 1.1
 * @todo Make better - change loop condition to $text in 1.2
 * @internal Modified by Scott Reilly (coffee2code) 02 Aug 2004
 *		1.1  Fixed handling of append/stack pop order of end text
 *			 Added Cleaning Hooks
 *		1.0  First Version
 *
 * @param string $text Text to be balanced.
 * @return string Balanced text.
 */
function force_balance_tags( $text ) {
	$tagstack = array(); $stacksize = 0; $tagqueue = ''; $newtext = '';
	$single_tags = array('br', 'hr', 'img', 'input', 'meta'); //Known single-entity/self-closing tags
	$nestable_tags = array('blockquote', 'div', 'span'); //Tags that can be immediately nested within themselves

	# WP bug fix for comments - in case you REALLY meant to type '< !--'
	$text = str_replace('< !--', '<    !--', $text);
	# WP bug fix for LOVE <3 (and other situations with '<' before a number)
	$text = preg_replace('#<([0-9]{1})#', '&lt;$1', $text);

	while (preg_match("/<(\/?\w*)\s*([^>]*)>/",$text,$regex)) {
		$newtext .= $tagqueue;

		$i = strpos($text,$regex[0]);
		$l = strlen($regex[0]);

		// clear the shifter
		$tagqueue = '';
		// Pop or Push
		if ( isset($regex[1][0]) && '/' == $regex[1][0] ) { // End Tag
			$tag = strtolower(substr($regex[1],1));
			// if too many closing tags
			if($stacksize <= 0) {
				$tag = '';
				//or close to be safe $tag = '/' . $tag;
			}
			// if stacktop value = tag close value then pop
			else if ($tagstack[$stacksize - 1] == $tag) { // found closing tag
				$tag = '</' . $tag . '>'; // Close Tag
				// Pop
				array_pop ($tagstack);
				$stacksize--;
			} else { // closing tag not at top, search for it
				for ($j=$stacksize-1;$j>=0;$j--) {
					if ($tagstack[$j] == $tag) {
					// add tag to tagqueue
						for ($k=$stacksize-1;$k>=$j;$k--){
							$tagqueue .= '</' . array_pop ($tagstack) . '>';
							$stacksize--;
						}
						break;
					}
				}
				$tag = '';
			}
		} else { // Begin Tag
			$tag = strtolower($regex[1]);

			// Tag Cleaning

			// If self-closing or '', don't do anything.
			if((substr($regex[2],-1) == '/') || ($tag == '')) {
			}
			// ElseIf it's a known single-entity tag but it doesn't close itself, do so
			elseif ( in_array($tag, $single_tags) ) {
				$regex[2] .= '/';
			} else {	// Push the tag onto the stack
				// If the top of the stack is the same as the tag we want to push, close previous tag
				if (($stacksize > 0) && !in_array($tag, $nestable_tags) && ($tagstack[$stacksize - 1] == $tag)) {
					$tagqueue = '</' . array_pop ($tagstack) . '>';
					$stacksize--;
				}
				$stacksize = array_push ($tagstack, $tag);
			}

			// Attributes
			$attributes = $regex[2];
			if($attributes) {
				$attributes = ' '.$attributes;
			}
			$tag = '<'.$tag.$attributes.'>';
			//If already queuing a close tag, then put this tag on, too
			if ($tagqueue) {
				$tagqueue .= $tag;
				$tag = '';
			}
		}
		$newtext .= substr($text,0,$i) . $tag;
		$text = substr($text,$i+$l);
	}

	// Clear Tag Queue
	$newtext .= $tagqueue;

	// Add Remaining text
	$newtext .= $text;

	// Empty Stack
	while($x = array_pop($tagstack)) {
		$newtext .= '</' . $x . '>'; // Add remaining tags to close
	}

	// WP fix for the bug with HTML comments
	$newtext = str_replace("< !--","<!--",$newtext);
	$newtext = str_replace("<    !--","< !--",$newtext);

	return $newtext; 
}


function froala_cleanup($response){
	
	$response = preg_replace('#<p data-f-id="pbf"(.*?)</p>#', '', stripslashes($response));
	
	$response = str_replace('<p data-f-id="pbf" style="text-align: center; font-size: 14px; margin-top: 30px; opacity: 0.65; font-family: sans-serif;">Powered by Froala Editor</p>','',$response);
	$response = str_replace('<p data-f-id="pbf" style="text-align: center; font-size: 14px; margin-top: 30px; opacity: 0.65; font-family: sans-serif;">Powered by <a href="https://www.froala.com/wysiwyg-editor?pb=1" title="Froala Editor">Froala Editor</a></p>','',$response);
	
	return $response;
	
} 
?>