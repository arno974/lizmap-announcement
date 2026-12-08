<?php

class ajaxCtrl extends jController {

    /**
     * Targets of a message: a repository or project message, all the maps, the landing page
     */
    private const TARGETS = array('repository', 'all_maps', 'landing');

    private const PROFILE = 'announcement';

    /**
     * Returns the login of the connected user, or null if the user is not connected.
     */
    private function getUserLogin()
    {
        return jAuth::isConnected() ? jAuth::getUserSession()->login : null;
    }

    /* ***
        Get the last announcements of a map: all the maps, the repository
        and, when a project is given, the project
    *** */
    public function getLastInfo()
    {
        $repository = $this->param('repository');
        $project = $this->param('project');
        // An empty project means no project: only the repository message is looked for
        if ($project === '') {
            $project = null;
        }

        $rep = $this->getResponse('json');
        $rep->data = array();
        // No message for a repository the user cannot view
        if (!jAcl2::check('lizmap.repositories.view', $repository)) {
            return $rep;
        }

        // From the most general to the most specific: the display order of the map
        $scopes = array(
            'all' => array('all_maps', null, null),
            'repo' => array('repository', $repository, null),
        );
        // The project message is only for the users who can open the project
        if ($project !== null && $this->canViewProject($repository, $project)) {
            $scopes['project'] = array('repository', $repository, $project);
        }

        $lastInfo = array();
        foreach ($scopes as $key => list($target, $scopeRepository, $scopeProject)) {
            $message = $this->findLastNotClosedMessage($target, $scopeRepository, $scopeProject);
            if (count($message) > 0) {
                $lastInfo[$key] = $message;
            }
        }

        $rep->data = $lastInfo;
        return $rep;
    }

    /**
     * True when the user can open the project, as for its map: right on the
     * repository and groups of the acl option of the project. An unknown
     * project cannot be opened either: the answer is the same for a project
     * the user cannot see and for a project that does not exist.
     */
    private function canViewProject($repository, $project)
    {
        try {
            $lproj = lizmap::getProject($repository.'~'.$project);
        } catch (\Exception $e) {
            return false;
        }

        // getProject() also accepts a key starting with a project name: it must be this project
        return $lproj !== null && $lproj->getKey() === $project && $lproj->checkAcl();
    }

    /* ***
        Get the last announcement of the landing page.
        The landing page is public: no repository right is checked
    *** */
    public function getLandingInfo()
    {
        $rep = $this->getResponse('json');
        $rep->data = array();
        $message = $this->findLastNotClosedMessage('landing', null, null);
        if (count($message) > 0) {
            $rep->data = array('landing' => $message);
        }
        return $rep;
    }

    /**
     * Last message of a target and scope, unless the connected user closed it
     *
     * @return array the message, or an empty array
     */
    private function findLastNotClosedMessage($target, $repository, $project)
    {
        $lastClose = null;
        $user = $this->getUserLogin();
        if ($user !== null) {
            $closeDao = jDao::get('announcementAdmin~announcementClose', self::PROFILE);
            $lastClose = $this->findLastClose($closeDao, $user, $target, $repository, $project);
        }
        $dao = jDao::get('announcementAdmin~announcementDetails', self::PROFILE);

        return $this->findLastMessage($dao, $target, $repository, $project, $lastClose);
    }

    /**
     * Date of the last close of a target and scope by the user.
     * A NULL repository or project is generated as IS NULL: a closed project
     * message does not hide the repository message.
     *
     * @return null|string
     */
    private function findLastClose($dao, $user, $target, $repository, $project)
    {
        $conditions = jDao::createConditions();
        $conditions->addCondition('user', '=', $user);
        $conditions->addCondition('target', '=', $target);
        $conditions->addCondition('repository', '=', $repository);
        $conditions->addCondition('project', '=', $project);
        $conditions->addItemOrder('date_close_msg', 'desc');
        $lastClose = null;
        foreach ($dao->findBy($conditions, 0, 1) as $row) {
            $lastClose = $row->date_close_msg;
        }

        return $lastClose;
    }

    /**
     * Last message of a target and scope, published after $lastClose or permanent
     *
     * @return array the message, or an empty array
     */
    private function findLastMessage($dao, $target, $repository, $project, $lastClose)
    {
        $conditions = jDao::createConditions();
        $conditions->addCondition('target', '=', $target);
        $conditions->addCondition('repository', '=', $repository);
        $conditions->addCondition('project', '=', $project);
        $this->addNotClosedCondition($conditions, $lastClose);
        $conditions->addItemOrder('timestamp', 'desc');
        $message = array();
        foreach ($dao->findBy($conditions, 0, 1) as $row) {
            $message = array(
                'id' => $row->id,
                'target' => $row->target,
                'repository' => $row->repository,
                'project' => $row->project,
                'content' => $row->content,
                'timestamp' => $row->timestamp,
                'display_type' => $row->display_type,
                'permanent' => self::toInt($row->permanent),
            );
        }

        return $message;
    }

    /**
     * A boolean read from the database as 0 or 1: SQLite gives '0' / '1',
     * PostgreSQL gives 'f' / 't', which the JS would not read as numbers
     */
    private static function toInt($value)
    {
        return in_array(strtolower((string) $value), array('1', 't', 'true', 'on'), true) ? 1 : 0;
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

        // Against CSRF: a close is posted by announcement.js, with the X-Requested-With
        // header added by jQuery. A page of another site can neither send this header
        // without a CORS agreement nor have a link or a redirection do it
        if (!$this->request->isPostMethod() || !$this->request->isAjax()) {
            $rep->setHttpStatus('403', 'Forbidden');
            $rep->data = array('result' => 'forbidden');
            return $rep;
        }

        $user = $this->getUserLogin();
        if ($user === null) {
            $rep->data = array('result' => 'anonymous');
            return $rep;
        }

        // No target: a JS older than 0.4.0 still in the browser cache, closing a repository or project message
        $target = $this->param('target');
        if ($target === null || $target === '') {
            $target = 'repository';
        }
        if (!in_array($target, self::TARGETS, true)) {
            $rep->data = array('result' => 'invalid');
            return $rep;
        }

        $dao = jDao::get('announcementAdmin~announcementClose', self::PROFILE);
        $record = jDao::createRecord('announcementAdmin~announcementClose', self::PROFILE);
        $record->user = $user;
        $record->target = $target;
        $record->repository = null;
        $record->project = null;
        if ($target === 'repository') {
            $record->repository = $this->param('repository');
            // The JS sends an empty project for the repository message: stored as NULL
            $project = $this->param('project');
            $record->project = ($project === '' || $project === null) ? null : $project;
        }
        $dao->insert($record);

        $rep->data = array('result' => 'closed');
        return $rep;
    }
}
