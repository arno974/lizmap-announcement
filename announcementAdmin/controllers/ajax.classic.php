<?php

class ajaxCtrl extends jController {

    // Configure access via jacl2 rights management
    public $pluginParams = array(
        '*' => array( 'jacl2.right'=>'lizmap.admin.access'),
        'deleteAnnouncement' => array( 'jacl2.right'=>'lizmap.admin.services.update'),
        'truncateAnnouncementTable' => array( 'jacl2.right'=>'lizmap.admin.services.update'),
    );

    /**
      * Get the last announcement for repository and/or project
      */
    public function getAllAnnouncement()
    {        
        $dao = jDao::get('announcementAdmin~announcementDetails', 'announcement');
        $announcementList = $dao->findAll();  
        $resp = $this->getResponse('json');              
        $announcementArray = [];
        foreach($announcementList as $announcement) {
            $repo = $announcement->repository;
            $proj = $announcement->project;
            // All maps and landing page messages: the target label in the repository column
            if ($announcement->target !== 'repository') {
                $repo = jLocale::get('announcementAdmin~announcementAdmin.form.input.target.'.$announcement->target);
                $proj = '';
            }
            $announcementArray[] = array(
                    'id' => $announcement->id,
                    'timestamp' => $announcement->timestamp,
                    'repo' => $repo,
                    'proj' => $proj,
                    'content' => strip_tags($announcement->content),
                    // 0 or 1: PostgreSQL gives 'f' / 't'
                    'permanent' => in_array(strtolower((string) $announcement->permanent), array('1', 't', 'true', 'on'), true) ? 1 : 0,
                    'display_type' => $announcement->display_type
            );
        }
        $resp->data = array('data' => $announcementArray);
        return $resp;
    }

    /**
      * Delete specific announcement
      * @id announcement id
      * ajax request
      */
    public function deleteAnnouncement()
    {   
        $resp = $this->getResponse('json');
        if (!$this->isValidDeleteRequest()) {
            $resp->setHttpStatus('403', 'Forbidden');
            $resp->data = array('result' => 'forbidden');

            return $resp;
        }
        
        $id = $this->param('id');     
        $cnx = jDb::getConnection( 'announcement' );
        $sql = sprintf('DELETE FROM announcement_details WHERE id=%1$d', $id);
        $cnx->query( $sql );
        $resp->data = array('result'=>'row deleted');
        return $resp;
        
    }

    /**
      * Delete all announcement
      * ajax request
      */
    public function truncateAnnouncementTable()
    {   
        $resp = $this->getResponse('json');
        if (!$this->isValidDeleteRequest()) {
            $resp->setHttpStatus('403', 'Forbidden');
            $resp->data = array('result' => 'forbidden');

            return $resp;
        }

        $cnx = jDb::getConnection( 'announcement' );     
        $sql = "DELETE FROM announcement_details;";        
        $cnx->query( $sql );
        $resp->data = array('result'=>'table truncated');
        return $resp;
        
    }

    /**
     * The deletions must be posted from the administration page,
     * with the token of its form, against CSRF
     */
    private function isValidDeleteRequest()
    {
        $form = jForms::get('announcementAdmin~config');

        return $this->request->isPostMethod()
            && $form
            && $form->isValidToken($this->param('__JFORMS_TOKEN__'));
    }
}