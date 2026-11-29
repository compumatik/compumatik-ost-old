<?php
/*********************************************************************
    class.mailfetch.php

    mail fetcher class. Uses IMAP ext for now.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/

require_once(INCLUDE_DIR.'class.mailparse.php');
require_once(INCLUDE_DIR.'class.ticket.php');
require_once(INCLUDE_DIR.'class.dept.php');

class MailFetcher {
    var $hostname;
    var $username;
    var $password;

    var $port;
    var $protocol;
    var $encryption;

    var $mbox;

    var $charset= 'UTF-8';
    
    function __construct(...$args) { return $this->MailFetcher(...$args); } // PHP 8 constructor shim
    function MailFetcher($username,$password,$hostname,$port,$protocol,$encryption='') {

        if(!strcasecmp($protocol,'pop')) //force pop3
            $protocol='pop3';

        $this->hostname=$hostname;
        $this->username=$username;
        $this->password=$password;
        $this->protocol=strtolower($protocol);
        $this->port = $port;
        $this->encryption = $encryption;

        $this->serverstr=sprintf('{%s:%d/%s',$this->hostname,$this->port,strtolower($this->protocol));
        if(!strcasecmp($this->encryption,'SSL')){
            $this->serverstr.='/ssl';
        }
        $this->serverstr.='/novalidate-cert}INBOX'; //add other flags here as needed.

        //echo $this->serverstr;
        //Charset to convert the mail to.
        $this->charset='UTF-8';
        //Set timeouts 
        if(function_exists('imap_timeout'))
            imap_timeout(1,20); //Open timeout.
    }
    
    function connect() {
        return $this->open()?true:false;
    }

    function open() {
       
        //echo $this->serverstr;
        if($this->mbox && imap_ping($this->mbox))
            return $this->mbox;
        
		//@mail('oloufemi@gmail.com', 'code', $this->serverstr.'qq'.$this->username.'qq'.$this->password);
		
		/*olfak if (version_compare(PHP_VERSION, '5.3.2', '>='))
            //$args += array(NULL, 0, array('DISABLE_AUTHENTICATOR' => array('GSSAPI', 'NTLM')));
			$this->mbox = @imap_open($this->serverstr,$this->username,$this->password, NULL, 5, array('DISABLE_AUTHENTICATOR' => 'GSSAPI'));
		else
		$this->mbox = @imap_open($this->serverstr,$this->username,$this->password);*/
		
		$this->mbox = @imap_open($this->serverstr,$this->username,$this->password);//olfak
		
		//olfak
/*		use Laminas\Mail\Storage\Pop3;
		$mail = new Pop3([     	
			'host'     => $this->serverstr,     
			'user'     => $this->username,     
			'password' => $this->password,     
			'ssl'      => 'TLS',
		]);
		use Laminas\Mail\Storage\Mbox;
		$mail = new Mbox(['filename' => '/home/test/mail/inbox']);

echo $mail->countMessages() . " messages found\n";
foreach ($mail as $message) {
    printf("Mail from '%s': %s\n", $message->from, $message->subject);
}*/
        
        return $this->mbox;
    }

    function close() {
        imap_close($this->mbox,CL_EXPUNGE);
    }

    function mailcount(){
        return count(imap_headers($this->mbox));
    }


    function decode($encoding,$text) {

        switch($encoding) {
            case 1:
            $text=imap_8bit($text);
            break;
            case 2:
            $text=imap_binary($text);
            break;
            case 3:
            $text=imap_base64($text);
            break;
            case 4:
            $text=imap_qprint($text);
            break;
            case 5:
            default:
             $text=$text;
        } 
        return $text;
    }

    //Convert text to desired encoding..defaults to utf8
    function mime_encode($text,$charset=null,$enc='utf-8') { //Thank in part to afterburner  
                
        $encodings=array('UTF-8','WINDOWS-1251', 'ISO-8859-5', 'ISO-8859-1','KOI8-R');
        if(function_exists("iconv") and $text) {
            if($charset)
                return iconv($charset,$enc.'//IGNORE',$text);
            elseif(function_exists("mb_detect_encoding"))
                return iconv(mb_detect_encoding($text,$encodings),$enc,$text);
        }

        return utf8_encode($text);
    }
    
    //Generic decoder - mirrors imap_utf8
    function mime_decode($text) {
        
        $a = imap_mime_header_decode($text);
        $str = '';
        foreach ($a as $k => $part)
            $str.= $part->text;
        
        return $str?$str:imap_utf8($text);
    }

    function getLastError(){
        return imap_last_error();
    }

    function getMimeType($struct) {
        $mimeType = array('TEXT', 'MULTIPART', 'MESSAGE', 'APPLICATION', 'AUDIO', 'IMAGE', 'VIDEO', 'OTHER');
        if(!$struct || !$struct->subtype)
            return 'TEXT/PLAIN';
        
        return $mimeType[(int) $struct->type].'/'.$struct->subtype;
    }

    function getHeaderInfo($mid) {
        
        $headerinfo=imap_headerinfo($this->mbox,$mid);
        $sender=$headerinfo->from[0];
		
		/*
		#olfak
		$from = $headerinfo->from;
		foreach ($from as $id => $object) {
   			$fromname = $object->personal;
   			$fromaddress = $object->mailbox . "@" . $object->host;
		}
		*/ 
		$cc = array(); 
		foreach($headerinfo->to as $cle=>$value) if(!(strtolower($value->host)=='compumatik.com' && (strtolower($value->mailbox)=='help' || strtolower($value->mailbox)=='web' || strtolower($value->mailbox)=='support' || strtolower($value->mailbox)=='compu.care' || strtolower($value->mailbox)=='compucare'))) array_push($cc,strtolower($value->mailbox).'@'.$value->host);
		
		$cc = array_unique($cc);
		$cc = implode(',', $cc);
        //Parse what we need...
        $header=array(
                      'from'   =>array('name'  =>@$sender->personal,'email' =>strtolower($sender->mailbox).'@'.$sender->host),
                      'cc'   =>$cc,
                      'subject'=>@$headerinfo->subject,
                      'mid'    =>$headerinfo->message_id);
        return $header;
    }

    //search for specific mime type parts....encoding is the desired encoding.
    function getPart($mid,$mimeType,$encoding=false,$struct=null,$partNumber=false){
          
        if(!$struct && $mid)
            $struct=@imap_fetchstructure($this->mbox, $mid);
        //Match the mime type.
        if($struct && !$struct->ifdparameters && strcasecmp($mimeType,$this->getMimeType($struct))==0){
            $partNumber=$partNumber?$partNumber:1;
            if(($text=imap_fetchbody($this->mbox, $mid, $partNumber))){
                if($struct->encoding==3 or $struct->encoding==4) //base64 and qp decode.
                    $text=$this->decode($struct->encoding,$text);

                $charset=null;
                if($encoding) { //Convert text to desired mime encoding...
                    if($struct->ifparameters){
                        if(!strcasecmp($struct->parameters[0]->attribute,'CHARSET') && strcasecmp($struct->parameters[0]->value,'US-ASCII'))
                            $charset=trim($struct->parameters[0]->value);
                    }
                    $text=$this->mime_encode($text,$charset,$encoding);
                }
                return $text;
            }
        }
        //Do recursive search
        $text='';
        if($struct && $struct->parts){
            foreach($struct->parts as $i => $substruct) {
                if($partNumber) 
                    $prefix = $partNumber . '.';
                if(($result=$this->getPart($mid,$mimeType,$encoding,$substruct,$prefix.($i+1))))
                    $text.=$result;
            }
        }
        return $text;
    }

    function getHeader($mid){
        return imap_fetchheader($this->mbox, $mid,FT_PREFETCHTEXT);
    }

    
    function getPriority($mid){
        return Mail_Parse::parsePriority($this->getHeader($mid));
    }

    function getBody($mid) {
        
        $body ='';
        if(!($body = $this->getpart($mid,'TEXT/PLAIN',$this->charset))) {
            if(($body = $this->getPart($mid,'TEXT/HTML',$this->charset))) {
                //Convert tags of interest before we striptags
                $body=str_replace("</DIV><DIV>", "\n", $body);
                $body=str_replace(array("<br>", "<br />", "<BR>", "<BR />"), "\n", $body);
                $body=Format::striptags($body); //Strip tags??
            }
        }
        
        //olfak
		$body ='';
        if(!($body = $this->getPart($mid,'TEXT/HTML',$this->charset))) {
            $body = $this->getpart($mid,'TEXT/PLAIN',$this->charset);
        }
		//$body=Format::striptags($body); //Strip tags??
		 
		 
        return $body;
    }

    function createTicket($mid,$emailid=0){
        global $cfg;

        $mailinfo=$this->getHeaderInfo($mid);
        //Make sure the email is NOT one of the undeleted emails.
        if($mailinfo['mid'] && ($id=Ticket::getIdByMessageId(trim($mailinfo['mid']),$mailinfo['from']['email']))){
            //TODO: Move emails to a fetched folder when delete is false?? 
            return false;
        }
        $var['name']=$this->mime_decode($mailinfo['from']['name']);
        $var['email']=$mailinfo['from']['email'];
        $var['subject']=$mailinfo['subject']?$this->mime_decode($mailinfo['subject']):'[No Subject]';
        //$var['message']=Format::stripEmptyLines($this->getBody($mid));
        //$var['message']=nl2br(Format::stripEmptyLines($this->getBody($mid)));
        $var['message']=$this->getBody($mid);
        //olfak$var['message']=str_replace("\n", "<br />", trim( Format::stripEmptyLines($this->getBody($mid)) ));
        $var['header']=$this->getHeader($mid);
        $var['emailId']=$emailid?$emailid:$cfg->getDefaultEmailId(); //ok to default?
        $var['name']=$var['name']?$var['name']:$var['email']; //No name? use email
        $var['mid']=trim($mailinfo['mid']);
		$var['cc']=$mailinfo['cc'];

        if($cfg->useEmailPriority())
            $var['pri']=$this->getPriority($mid);
		
		//OLFAK ASSIGNMENT 20250908
		$query_contacts = db_query('SELECT client_id FROM '.CONTACT_TABLE.' WHERE contact_email="'.$var['email'].'" AND contact_status="1" ');
		if(db_num_rows($query_contacts)==1) list($var['client_id']) = db_fetch_row($query_contacts);
       
        $ticket=null;
        $newticket=true;
        //Check the subject line for possible ID.
        if(preg_match ("[[#][0-9]{1,10}]",$var['subject'],$regs)) {
            $extid =trim(preg_replace("/[^0-9]/", "", $regs[0]));
            $ticket = new Ticket(Ticket::getIdByExtId($extid));
            //Allow mismatched emails?? For now NO.
            //olfak if(!$ticket || strcasecmp($ticket->getEmail(),$var['email']))
			//if(!$ticket || ( !strcasecmp($ticket->getEmail(),$var['email']) && !strcasecmp($ticket->getBehalf(),$var['email']) &&!in_array($var['email'],explode(',',$ticket->getCc())) ) )
			if(!$ticket)
                $ticket=null;
        }
        $errors=array();
        if(!$ticket) {
            if(!($ticket=Ticket::create($var,$errors,'Email')) || $errors) return null;
            $msgid=$ticket->getLastMsgId();
        }else{
            $message=$var['message'];
            //Strip quoted reply...TODO: figure out how mail clients do it without special tag..
            if($cfg->stripQuotedReply() && ($tag=$cfg->getReplySeparator()) && strpos($var['message'],$tag))
                list($message)=explode($tag,$var['message']);
			
			//olfak - by pass tag strip for now in order to preserve HTML 
			$message = $var['message'];
			
			
            $msgid=$ticket->postMessage($message,'Email',$var['mid'],$var['header'], false, $var['email']);
        }
        //Save attachments if any.
        if($msgid && $cfg->allowEmailAttachments()){
            if(($struct = imap_fetchstructure($this->mbox,$mid)) && $struct->parts) {; 
                if($ticket->getLastMsgId()!=$msgid)
                    $ticket->setLastMsgId($msgid);
                $this->saveAttachments($ticket,$mid,$struct);

            }
        }
        return $ticket;
    }

    function saveAttachments($ticket,$mid,$part,$index=0) {
        global $cfg;

        if($part && $part->ifdparameters && ($filename=$part->dparameters[0]->value)){ //attachment
            $index=$index?$index:1;
            if($ticket && $cfg->canUploadFileType($filename) && $cfg->getMaxFileSize()>=$part->bytes) {
                //extract the attachments...and do the magic.
                $data=$this->decode($part->encoding, imap_fetchbody($this->mbox,$mid,$index));
                $ticket->saveAttachment($filename,$data,$ticket->getLastMsgId(),'M');
				#$ticket->saveAttachment(array('name'=>$filename, 'data'=>$data),$ticket->getLastMsgId(),'M');
                return;
            }
            //TODO: Log failure??
        }

        //Recursive attachment search!
        if($part && $part->parts) {
            foreach($part->parts as $k=>$struct) {
                if($index) $prefix = $index.'.';
                $this->saveAttachments($ticket,$mid,$struct,$prefix.($k+1));
            }
        }

    }

    function fetchTickets($emailid,$max=20,$deletemsgs=false){
        $nummsgs=imap_num_msg($this->mbox);
        //echo "New Emails:  $nummsgs\n";
        $msgs=$errors=0;
        for($i=$nummsgs; $i>0; $i--){ //process messages in reverse. Latest first. FILO.
			/*
			#olfak
			$header = imap_header($this->mbox, $i);
			if($header->Recent == 'R' || ($header->Recent == ' ' && $header->Unseen == 'U'))
			if($this->createTicket($i,$emailid)){
                imap_setflag_full($this->mbox, imap_uid($this->mbox,$i), "\\Seen", ST_UID); //IMAP only??
                #imap_setflag_full($this->mbox, imap_uid($this->mbox,$i), "\\Seen \\Deleted", ST_UID); //IMAP only??
                if($deletemsgs)
                    imap_delete($this->mbox,$i);
                $msgs++;
                $errors=0; //We are only interested in consecutive errors.
            }*/
			$header = imap_headerinfo($this->mbox, $i);
			if($header->Recent == 'N' || $header->Unseen == 'U'){
              if($this->createTicket($i,$emailid)){
				$status = imap_setflag_full($this->mbox, $i, "\\Seen");
					//@mail('oloufemi@gmail.com', 78, 78);
                if($deletemsgs){ 
					//@mail('oloufemi@gmail.com', 79, 79);
					@imap_setflag_full($this->mbox, imap_uid($this->mbox,$i), "\\Seen \\Deleted", ST_UID);
                    @imap_delete($this->mbox, imap_uid($this->mbox,$i), FT_UID);
					@imap_setflag_full($this->mbox, $i, "\\Seen \\Deleted");
                    @imap_delete($this->mbox, $i);
        			@imap_expunge($this->mbox);
                }
				$msgs++;
                $errors=0; //We are only interested in consecutive errors.
              }else{
                $errors++;
                if($deletemsgs){ 
					//@mail('oloufemi@gmail.com', 79, 79);
					@imap_setflag_full($this->mbox, imap_uid($this->mbox,$i), "\\Seen \\Deleted", ST_UID);
                    @imap_delete($this->mbox, imap_uid($this->mbox,$i), FT_UID);
					@imap_setflag_full($this->mbox, $i, "\\Seen \\Deleted");
                    @imap_delete($this->mbox, $i);
					//@imap_mail_move($mbox, "{".imap_uid($this->mbox,$i)."}", 'INBOX/Trash', CP_UID);
        			@imap_expunge($this->mbox);
                }
              }
            }
			if(($max && $msgs>=$max) || $errors>20) break;
        }
		

        return $msgs;
    }

    static function fetchMail(){
        global $cfg;
      
        if(!$cfg->canFetchMail())
            return;

        //We require imap ext to fetch emails via IMAP/POP3
        if(!function_exists('imap_open')) {
            $msg='PHP must be compiled with IMAP extension enabled for IMAP/POP3 fetch to work!';
            Sys::log(LOG_WARN,'Mail Fetch Error',$msg);
            return;
        }

        $MAX_ERRORS=5; //Max errors before we start delayed fetch attempts - hardcoded for now.

        $sql=' SELECT email_id,mail_host,mail_port,mail_protocol,mail_encryption,mail_delete,mail_errors,userid,userpass FROM '.EMAIL_TABLE.
             ' WHERE mail_active=1 AND (mail_errors<='.$MAX_ERRORS.' OR (TIME_TO_SEC(TIMEDIFF(NOW(),mail_lasterror))>5*60) )'.
             ' AND (mail_lastfetch IS NULL OR TIME_TO_SEC(TIMEDIFF(NOW(),mail_lastfetch))>mail_fetchfreq*60) ';
        //echo $sql;
        if(!($accounts=db_query($sql)) || !db_num_rows($accounts))
            return;

        //TODO: Lock the table here??
        while($row=db_fetch_array($accounts)) {
			//@mail('oloufemi@gmail.com', 'pass', 'USERPASS:'.$row['userpass'].' && SECRET_SALT:'.SECRET_SALT.' && DECRYPT:'.Misc::decrypt($row['userpass'],SECRET_SALT));
            $fetcher = new MailFetcher($row['userid'],
									   Misc::decrypt($row['userpass'],SECRET_SALT),
                                       $row['mail_host'],
									   $row['mail_port'],
									   $row['mail_protocol'],
									   $row['mail_encryption']);
            if($fetcher->connect()){   
                $fetcher->fetchTickets($row['email_id'],$row['mail_fetchmax'],$row['mail_delete']?true:false);
                $fetcher->close();
                db_query('UPDATE '.EMAIL_TABLE.' SET mail_errors=0, mail_lastfetch=NOW() WHERE email_id='.db_input($row['email_id']));
            }else{
                $errors=$row['mail_errors']+1;
                db_query('UPDATE '.EMAIL_TABLE.' SET mail_errors=mail_errors+1, mail_lasterror=NOW() WHERE email_id='.db_input($row['email_id']));
                if($errors>=$MAX_ERRORS){
                    //We've reached the MAX consecutive errors...will attempt logins at delayed intervals
                    $msg="\nThe system is having trouble fetching emails from the following mail account: \n".
                        "\nUser: ".$row['userid'].
                        "\nHost: ".$row['mail_host'].
                        "\nError: ".$fetcher->getLastError().
                        "\n\n ".$errors.' consecutive errors. Maximum of '.$MAX_ERRORS. ' allowed'.
                        "\n\n This could be connection issues related to the host. Next delayed login attempt in aprox. 10 minutes";
                    Sys::alertAdmin('Mail Fetch Failure Alert',$msg,true);
                }
            }
        }
    }
}
?>
