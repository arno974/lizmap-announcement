<?php

class ajaxCtrl extends jController {

    /**
     * Returns the login of the connected user, or null if the user is not connected.
     */
    private function getUserLogin()
    {
        return jAuth::isConnected() ? jAuth::getUserSession()->login : null;
    }

    /* ***
        Get the last announcement for repository and/or project
    *** */
    public function getLastInfo()
    {
        $repository = $this->param('repository');
        $project = $this->param('project');
        // An empty project means no project: only the repository message is looked for
        if ($project === '') {
            $project = null;
        }
        $profile = 'announcement';
        
        $rep = $this->getResponse('json');
        $rep->data = array();
        // No message for a repository the user cannot view
        if (!jAcl2::check('lizmap.repositories.view', $repository)) {
            return $rep;
        }

        $lastCloseRepo = null;     
        $lastCloseRepoProj = null;
        $user = $this->getUserLogin();
        if ($user !== null) {  
            $dao = jDao::get('announcementAdmin~announcementClose', $profile);
            $lastCloseRepo = $this->getRepoLastAnnouncmentCloseTimeStamp($dao, $user, $repository);
            if ($project !== null) {
                $lastCloseRepoProj = $this->getProjectLastAnnouncmentCloseTimeStamp($dao, $user, $repository, $project);
            }
        }
               
        $dao = jDao::get('announcementAdmin~announcementDetails', $profile);    
        $lastInfo = array(); 
        $lastInfoRepo = $this->getLastInfoRepo($dao, $repository, $lastCloseRepo);        
        $lastInfoProject = array();
        if ($project !== null) {
            $lastInfoProject = $this->getLastInfoProject($dao, $repository, $project, $lastCloseRepoProj);
        }
        if(count($lastInfoRepo)>0){
            $lastInfo['repo'] = $lastInfoRepo;            
        }
        if(count($lastInfoProject)>0){
            $lastInfo['project'] = $lastInfoProject;            
        }        

        $rep->data = $lastInfo;
        return $rep; 
    }

    private function getRepoLastAnnouncmentCloseTimeStamp($dao, $user, $repository)
    {
        $conditions = jDao::createConditions();             
        $conditions->addCondition('user','=', $user);
        $conditions->addCondition('repository','=', $repository);
        // Only the closes of repository messages (NULL project, generated as IS NULL):
        // a closed project message must not hide the repository message
        $conditions->addCondition('project', '=', null);
        $conditions->addItemOrder('date_close_msg','desc'); 
        $lastCloseRepoRec = $dao->findBy($conditions, 0, 1);  
        $lastCloseRepo = NULL;
        foreach ($lastCloseRepoRec as $row) {            
            $lastCloseRepo = $row->date_close_msg;
        }  
        return $lastCloseRepo;
    }

    private function getProjectLastAnnouncmentCloseTimeStamp($dao, $user, $repository, $project)
    {
        // Get last close timestamp for repo and proj 
        $lastCloseRepoProj = NULL;
        $conditions = jDao::createConditions();
        $conditions->addCondition('user','=', $user);   
        $conditions->addCondition('repository','=', $repository); 
        $conditions->addCondition('project', '=', $project);
        $conditions->addItemOrder('date_close_msg','desc'); 
        $lastCloseRepoRec = $dao->findBy($conditions, 0, 1);             
        foreach ($lastCloseRepoRec as $row) {            
            $lastCloseRepoProj = $row->date_close_msg;
        } 
        return $lastCloseRepoProj;
    }

    private function getLastInfoRepo($dao, $repository, $lastCloseRepo)
    {
        // Get message about repository
        $repoAnnouncement = array();
        $conditions = jDao::createConditions();
        $conditions->addCondition('repository','=', $repository);    
        // Repository message: no project (generated as IS NULL)
        $conditions->addCondition('project', '=', null);
        $this->addNotClosedCondition($conditions, $lastCloseRepo);
        $conditions->addItemOrder('timestamp','desc');
        $lastInfoRepoRec = $dao->findBy($conditions, 0, 1);               
        foreach ($lastInfoRepoRec as $row) {            
            $repoAnnouncement['id'] = $row->id;
            $repoAnnouncement['repository'] = $row->repository;
            $repoAnnouncement['content'] = $row->content; 
            $repoAnnouncement['timestamp'] = $row->timestamp;
            $repoAnnouncement['display_type'] = $row->display_type;
            $repoAnnouncement['permanent'] = $row->permanent;
        }
        return $repoAnnouncement;
    }

    private function getLastInfoProject($dao, $repository, $project, $lastCloseRepoProj)
    {
        // Get specific message about project
        $projectAnnouncement = array();
        $conditions = jDao::createConditions();
        $conditions->addCondition('repository','=', $repository);        
        $conditions->addCondition('project','=', $project);
        $this->addNotClosedCondition($conditions, $lastCloseRepoProj);
        $conditions->addItemOrder('timestamp','desc');
        $lastInfoProjectRec = $dao->findBy($conditions, 0, 1);
        foreach ($lastInfoProjectRec as $row) {
            $projectAnnouncement['id'] = $row->id;
            $projectAnnouncement['repository'] = $row->repository;
            $projectAnnouncement['project'] = $row->project;
            $projectAnnouncement['content'] = $row->content;
            $projectAnnouncement['timestamp'] = $row->timestamp;
            $projectAnnouncement['display_type'] = $row->display_type;
            $projectAnnouncement['permanent'] = $row->permanent;
        }
        return $projectAnnouncement;
    }

    /**
     * Keep the messages published after the last close of the user,
     * and the permanent ones, displayed at each page load even when closed
     */
    private function addNotClosedCondition($conditions, $lastClose)
    {
        if (is_null($lastClose)) {
            return;
        }
        $conditions->startGroup('OR');
        $conditions->addCondition('timestamp', '>', $lastClose);
        $conditions->addCondition('permanent', '=', 1);
        $conditions->endGroup();
    }
   

    /* ***
        When the user close the announcement 
        the timestamp is recorded and will not be 
        display again until new message
    *** */
    public function setCloseInfo()
    {
        $rep = $this->getResponse('json');

        $user = $this->getUserLogin();
        if ($user === null) {
            $rep->data = array('result' => 'anonymous');
            return $rep;
        }

        $profile = 'announcement';
        $dao = jDao::get('announcementAdmin~announcementClose', $profile);
        $record = jDao::createRecord('announcementAdmin~announcementClose', $profile);
        $record->user = $user;
        $record->repository = $this->param('repository');
        // The JS sends an empty project for the repository message: stored as NULL
        $project = $this->param('project');
        $record->project = ($project === '' || $project === null) ? null : $project;
        $dao->insert($record); 
        
        $rep->data = array('result' => 'closed');
        return $rep;
        
    }
}