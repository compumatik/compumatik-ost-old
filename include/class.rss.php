<?php
include_once('./../main.inc.php');
include_once(INCLUDE_DIR.'class.staff.php');
include_once(INCLUDE_DIR.'class.email.php');
include_once(INCLUDE_DIR.'class.dept.php');
include_once(INCLUDE_DIR.'class.topic.php');
include_once(INCLUDE_DIR.'class.lock.php');
include_once(INCLUDE_DIR.'class.banlist.php');
include_once(INCLUDE_DIR.'class.ticket.php');

class RSS
{
	var $key;
	function __construct(...$args) { return $this->RSS(...$args); } // PHP 8 constructor shim
	public function RSS()
	{
		$this->feedKey       =  $_GET['feedKey'];
	}
	public function GetFeed()
	{
		return $this->getDetails() . $this->getItems();
	}
	private function getDetails()
	{
		if($this->feedKey){
			$query_staff = db_query('SELECT staff_id, email, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive = "1" ');
			$tech = '';
			while($ligne_staff = mysqli_fetch_array($query_staff)) if(md5($ligne_staff['staff_id'])==$this->feedKey) $tech = ' - '.ucwords($ligne_staff['firstname']).' '.ucwords($ligne_staff['lastname']);
		}
		$details = '<?xml version="1.0" encoding="UTF-8"?>
				<rss version="2.0"
					xmlns:dc="http://purl.org/dc/elements/1.1/"
					xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" 
					xmlns:content="http://purl.org/rss/1.0/modules/content/"
					xmlns:atom="http://www.w3.org/2005/Atom">
					<channel>
						<title><![CDATA[COMPUMATIK | osTicket Feed'.$tech.']]></title>
						<link>http://os.compumatik.com/scp</link>
						<description><![CDATA[FOR PERSONAL USE ONLY]]></description>
						<language>en-us</language>
						<pubDate>'.date("D, d M Y H:i:s O").'</pubDate>
						<lastBuildDate>'.date("D, d M Y H:i:s O").'</lastBuildDate>
						<atom:link href="http://os.compumatik.com/rss/feed/'.$this->feedKey.'" rel="self" type="application/rss+xml" />
    					<copyright><![CDATA[Copyright: (C) Compumatik.]]></copyright>
						<ttl>5</ttl>
						<image>
							<title><![CDATA[COMPUMATIK | osTicket Feed'.$tech.']]></title>
							<url>http://os.compumatik.com/scp/images/logo-support.gif</url>
							<link>http://os.compumatik.com/scp</link>
							<width>144</width>
							<height>55</height>
						</image>
						';
		return $details;
	}
	private function getItems()
	{
		//$sql = "SELECT * FROM ".RSS_TABLE." ORDER BY updated DESC LIMIT 100";
		if($this->feedKey){
			$query_staff = db_query('SELECT staff_id, email, firstname, lastname FROM '.STAFF_TABLE.' WHERE isactive = "1" ');
			$where = '';
			while($ligne_staff = mysqli_fetch_array($query_staff)){
				if(md5($ligne_staff['staff_id'])==$this->feedKey){
					$where .= ' staff_id = "'.$ligne_staff['staff_id'].'"';
					if($ligne_staff['email']) $where .= ' OR creator_email = "'.$ligne_staff['email'].'"';
					if($ligne_staff['firstname'] || $ligne_staff['lastname']) $where .= ' OR creator_fullname = "'.ucwords($ligne_staff['firstname']).' '.ucwords($ligne_staff['lastname']).'"';
					break;
				}
			}
		}
		if($where) $where = 'WHERE '.$where.' OR ticket_id = "0" OR staff_id = "0" ';
		$sql = 'SELECT * FROM '.RSS_TABLE.' '.$where.' ORDER BY id DESC LIMIT 100';
		$query = db_query($sql);
		while($ligne = mysqli_fetch_array($query)){
			
			if($ligne["content"]=='Ticket Updated' 
				|| $ligne["content"]=='Ticket Deleted' 
					|| ($this->feedKey && $ligne["type"]=='note' && !$ligne["staff_id"])
			) continue;
			
			$action = '';
			
			$items .= '<item>
				';
			
			//title
			if($ligne["type"]=='ticket'){
				$items .= '<title><![CDATA[New ticket | Ticket#'. $ligne["ticketID"] . ($ligne["subject"]?': '.$ligne["subject"]:'') . ']]></title>
				'; 
				$action = preg_match("/Ticket created by staff/i", $ligne["content"]) || !$ligne["creator_email"] ? 'New ticket' : 'New ticket opened by email';
			}
			elseif($ligne["type"]=='note') $items .= '<title><![CDATA['. $ligne["subject"] . ($ligne["extra"]?': '.$ligne["extra"]:'')  . ']]></title>
				';
			else{
				$items .= '<title><![CDATA['.ucwords($ligne["type"]).' added to Ticket'. $ligne["ticketID"] . ($ligne["subject"]?': '.$ligne["subject"]:'') . ']]></title>
				';
				$action = ucwords($ligne["type"]).' added'.($ligne["status"]=='closed'?' / Ticket closed':'');
			}
			
			//creator
			$creator = '';
			if($ligne["creator_email"] && $ligne["creator_fullname"]) $creator = $ligne["creator_email"].' ('.$ligne["creator_fullname"].') ';
			elseif($ligne["creator_email"] && !$ligne["creator_fullname"]) $creator = $ligne["creator_email"];
			elseif(!$ligne["creator_email"] && $ligne["creator_fullname"]) $creator = $ligne["creator_fullname"];
			
			//content 
			//preg_replace('#(<[a-z ]*)(style=("|\')(.*?)("|\'))([a-z ]*>)#', '\\1\\6', $ligne["content"]) .']]></description>
			//preg_replace('/(<[^>]+) style=".*?"/i', '$1', $ligne["content"])
			$content = $ligne["content"];
			$content = preg_replace('/\sclass=[\'|"][^\'"]+[\'|"]/', '', $content);
			$content = preg_replace('/\sstyle=[\'|"][^\'"]+[\'|"]/', '', $content);
			//$content =  preg_replace('#(<[a-z ]*)(style=("|\')(.*?)("|\'))([a-z ]*>)#', '\\1\\6', $content);
			$subject = $ligne["subject"];
			if($ligne["type"]=='note') $subject = $ligne["extra"];
			else $subject = $ligne["subject"];
			$items .= '<description><![CDATA['.
				''.($ligne["client_id"]?'<strong><u>Client</u>: '.$ligne["client_name"].'</strong><br />':'<strong><u>Client</u>: UNASSIGNED</strong><br />').
				''.($subject?'<u><strong>Ticket Subject</u>: '.$subject.'</strong><br />':'').
				''.($ligne["staff_id"]?'<u>Assigned Technician</u>: '.$ligne["staff_name"].'<br />':'').
				''.($ligne["ticketID"]?'<u>Ticket#</u>: '.$ligne["ticketID"].'<br />':'').
				''.($creator?'<u>Updated By</u>: '.$creator.'<br />':'').
				
				''.($ligne["onbehalfof"]?'<u>On Behalf Of</u>: '.$ligne["onbehalfof"].'<br />':'').
				''.($ligne["type"]=='ticket'?'<u>Status</u>: '.$ligne["working_status"].'<br />':'').
				
				''.($action?'<br />'.$action.'<br />':'').
			 	'<hr /><br />'.
				$content .']]></description>
				<link>http://os.compumatik.com/scp/tickets.php?id='. $ligne["ticket_id"] .'</link>
				';
			
			if($ligne["type"]=='ticket' && (preg_match("/Ticket created by staff/i", $ligne["content"]) || !$ligne["creator_email"])) $items .= '<title><![CDATA[New ticket - Ticket#'. $ligne["ticketID"] . ($ligne["subject"]?': '.$ligne["subject"]:'') . ']]></title>
				';
			//subject
			//if($ligne["subject"]) $items .= '<dc:subject><![CDATA['. $ligne["subject"] .']]></dc:subject>';
			
			//creator
			//if($ligne["creator_email"] && $ligne["creator_fullname"]) $items .= '<dc:creator><![CDATA['. $ligne["creator_email"].' ('.$ligne["creator_fullname"].')]]></dc:creator>';
			//elseif($ligne["creator_email"] && !$ligne["creator_fullname"]) $items .= '<dc:creator><![CDATA['. $ligne["creator_email"].']]></dc:creator>';
			//elseif(!$ligne["creator_email"] && $ligne["creator_fullname"]) $items .= '<dc:creator><![CDATA['. $ligne["creator_fullname"].']]></dc:creator>';
			
			//onbehalfof
			//if($ligne["onbehalfof"]) $items .= '<dc:rights><![CDATA['. $ligne["onbehalfof"] .']]></dc:rights>';
			
			//others	
			$items .= '<dc:type><![CDATA['. $ligne["type"] .']]></dc:type>
				<guid isPermaLink="false">'. ucwords($ligne["type"]) .'#'. $ligne["native_id"] .'</guid>
				<pubDate>'.date("D, d M Y H:i:s O", strtotime($ligne["updated"])).'</pubDate>
			</item>
			';
		}
		$items .= '</channel>
				</rss>';
		return $items;
	}
}
?>