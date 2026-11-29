<?php
/*********************************************************************
    class.nav.php

    Navigation helper classes. Pointless BUT helps keep navigation clean and free from errors.

    Peter Rotich <peter@osticket.com>
    Copyright (c)  2006-2010 osTicket
    http://www.osticket.com

    Released under the GNU General Public License WITHOUT ANY WARRANTY.
    See LICENSE.TXT for details.

    vim: expandtab sw=4 ts=4 sts=4:
    $Id: $
**********************************************************************/
class StaffNav {
    var $tabs=array();
    var $submenu=array();

    var $activetab;
    var $ptype;

    function __construct(...$args) { return $this->StaffNav(...$args); } // PHP 8 constructor shim
    function StaffNav($pagetype='staff'){
        global $thisuser;

        $this->ptype=$pagetype;
        $tabs=array();
        if($thisuser->isAdmin() && strcasecmp($pagetype,'admin')==0) {
            $tabs['dashboard']=array('desc'=>'Dashboard','href'=>'admin.php?t=dashboard','title'=>'Admin Dashboard');
            $tabs['settings']=array('desc'=>'Settings','href'=>'admin.php?t=settings','title'=>'System Settings');
            $tabs['emails']=array('desc'=>'Emails','href'=>'admin.php?t=email','title'=>'Email Settings');
            $tabs['topics']=array('desc'=>'Help Topics','href'=>'admin.php?t=topics','title'=>'Help Topics');
            $tabs['staff']=array('desc'=>'Staff','href'=>'admin.php?t=staff','title'=>'Staff Members');
            $tabs['clients']=array('desc'=>'Clients','href'=>'admin.php?t=clients','title'=>'Clients'); #olfak
            #$tabs['depts']=array('desc'=>'Departments','href'=>'admin.php?t=depts','title'=>'Departments');
            #$tabs['statistics']=array('desc'=>'Statistics','href'=>'admin.php?t=statistics','title'=>'Statistics & Analytics');
            $tabs['reports']=array('desc'=>'Reports','href'=>'admin.php?t=reports','title'=>'Reports');
            $tabs['invoicing']=array('desc'=>'Invoicing','href'=>'admin.php?t=invoicing&a=new','title'=>'Invoicing');
        }else {
            $tabs['tickets']=array('desc'=>'Tickets','href'=>'tickets.php','title'=>'Ticket Queue');
            if($thisuser && $thisuser->canManageKb()){
             	//$tabs['kbase']=array('desc'=>'Notes','href'=>'knowledge.php','title'=>'Notes');#olfak
             	#$tabs['kbase']=array('desc'=>'Knowledge Base','href'=>'knowledge.php','title'=>'Knowledge Base: Premade');
            }
            $tabs['directory']=array('desc'=>'Directory/Reply','href'=>'directory.php','title'=>'Staff Directory');
            $tabs['profile']=array('desc'=>'My Account','href'=>'profile.php','title'=>'My Profile');
            //if($thisuser->canCreateTickets()) $tabs['survey']=array('desc'=>'Survey','href'=>'survey.php','title'=>'Clients Feedback');
            // if($thisuser->canManageKb()) $tabs['z1_kbase']=array('desc'=>'KB','href'=>'kbase.php','title'=>'Operations Manual');
        }
        $this->tabs=$tabs;    
    }
    
    
    function setTabActive($tab){
            
        if($this->tabs[$tab]){
            $this->tabs[$tab]['active']=true;
            if($this->activetab && $this->activetab!=$tab && $this->tabs[$this->activetab])
                 $this->tabs[$this->activetab]['active']=false;
            $this->activetab=$tab;
            return true;
        }
        return false;
    }
    
    function addSubMenu($item,$tab=null) {
        
        $tab=$tab?$tab:$this->activetab;
        $this->submenu[$tab][]=$item;
    }

    
    
    function getActiveTab(){
        return $this->activetab;
    }        

    function getTabs(){
        return $this->tabs;
    }

    function getSubMenu($tab=null){
      
        $tab=$tab?$tab:$this->activetab;  
        return $this->submenu[$tab];
    }
    
}
?>
