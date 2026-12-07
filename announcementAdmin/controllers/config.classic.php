<?php
/**
* Announcement administration
* @package      lizmap
* @subpackage   announcementAdmin
* @author       Arnaud Vandecasteele - GEOLAB
* @license      GPL 3
*/

class configCtrl extends jController {

    // Configure access via jacl2 rights management
    public $pluginParams = array(
        '*' => array( 'jacl2.right'=>'lizmap.admin.access'),
        'modify' => array( 'jacl2.right'=>'lizmap.admin.services.update'),
        'edit' => array( 'jacl2.right'=>'lizmap.admin.services.update'),
        'save' => array( 'jacl2.right'=>'lizmap.admin.services.update')
    );


    /**
     * Modification of the configuration.
     * @return Redirect to the form display action.
     */
    public function modify(){
        // Create the form
        $form = jForms::create('announcementAdmin~config');

        // redirect to the form display action
        $rep= $this->getResponse("redirect");
        $rep->action="announcementAdmin~config:edit";
        return $rep;
    }

    /**
     * Display the form to modify the config.
     * @return Display the form.
     */
    public function edit(){
        // Get the form
        $form = jForms::get('announcementAdmin~config');

        if (!$form) {
            // No form in session (expired session or direct URL): modify creates it
            $rep = $this->getResponse('redirect');
            $rep->action = 'announcementAdmin~config:modify';
            return $rep;
        }

        $rep = $this->getResponse('html');
        // Display form
        $tpl = new jTpl();

        // DataTables, Bootstrap and jQuery as packaged by Lizmap
        $rep->addAssets('datatables');

        $rep->addCSSLinkModule('announcementAdmin', 'css/announcementAdmin.css');
        $rep->addCSSLinkModule('announcementAdmin', 'css/assets/buttons.bootstrap.min.css');

        // Read by announcementAdmin.js from the #lizmap-vars JSON script
        $rep->addJsVariables(array(
            'announcementAdmin' => array(
                'urlGetMessages' => jUrl::get('announcementAdmin~ajax:getAllAnnouncement'),
                'urlTruncate' => jUrl::get('announcementAdmin~ajax:truncateAnnouncementTable'),
                'urlDelete' => jUrl::get('announcementAdmin~ajax:deleteAnnouncement'),
                'labelTruncate' => jLocale::get('announcementAdmin~announcementAdmin.list.buttons.truncate'),
                'labelRemove' => jLocale::get('announcementAdmin~announcementAdmin.list.label.removerow'),
                'labelConfirmTruncate' => jLocale::get('announcementAdmin~announcementAdmin.list.confirm.truncate'),
            ),
        ));

        // defer: executed after jQuery and DataTables, which are deferred too
        $defer = array('defer' => '');
        $rep->addJSLinkModule('announcementAdmin', 'js/assets/dataTables.buttons.min.js', $defer);
        $rep->addJSLinkModule('announcementAdmin', 'js/assets/buttons.bootstrap.min.js', $defer);
        $rep->addJSLinkModule('announcementAdmin', 'js/assets/moment.min.js', $defer);
        $rep->addJSLinkModule('announcementAdmin', 'js/assets/datetime.js', $defer);
        $rep->addJSLinkModule('announcementAdmin', 'js/announcementAdmin.js', $defer);
        $tpl->assign('form', $form);
        $rep->body->assign('MAIN', $tpl->fetch('announcementAdmin~config_edit'));
        // Highlights the menu item declared in announcementAdmin.listener.php
        $rep->body->assign('selectedMenuItem', 'announcementAdmin_config');
        return $rep;
    }

    /**
     * Save a new message from the form.
     *
     * @return jResponseRedirect to modify (new empty form) on success
     *                           or without form, to edit when the input has errors
     */
    public function save()
    {
        // All exits redirect: to modify (new empty form) by default,
        // to edit only when the input has errors
        $rep = $this->getResponse('redirect');
        $rep->action = 'announcementAdmin~config:modify';

        // No form in session: modify creates an empty one
        $form = jForms::get('announcementAdmin~config');
        if (!$form) {
            return $rep;
        }

        // Also checks the form token
        $form->initFromRequest();

        // Input errors: back to the form, which displays them
        if (!$form->check()) {
            $rep->action = 'announcementAdmin~config:edit';
            $rep->params['errors'] = '1';
            return $rep;
        }

        // All maps and landing page messages have no repository nor project.
        // The choice keeps the values of its other items: empty them, stored as NULL
        if ($form->getData('target') !== 'repository') {
            $form->setData('repository', '');
            $form->setData('project', '');
        }

        // Insert: the form refs have the same names as the DAO properties,
        // the timestamp is filled by the DAO insertpattern
        $form->saveToDao('announcementAdmin~announcementDetails', null, 'announcement');

        // The saved data must not be displayed again in the form
        jForms::destroy('announcementAdmin~config');

        jMessage::add(jLocale::get('announcementAdmin~announcementAdmin.form.inserted'));
        return $rep;
    }
}
