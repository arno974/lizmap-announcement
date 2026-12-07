<?php

class announcementListener extends jEventListener{

    /**
     * True once the landing page assets are added: mainviewGetMaps may be notified several times
     */
    private static $landingAssetsAdded = false;

    function ongetMapAdditions ($event) {
        $bp = jApp::urlBasePath();

        $event->add(
            array(
                'js' => array($bp.'announcement/js/announcement.js'),
                'css' => array($bp.'announcement/css/announcement.css'),
                'jsvars' => array(
                    'announcementConfig' => array(
                        'urlGetLastInfo' => jUrl::get('announcement~ajax:getLastInfo'),
                        'urlSetCloseInfo' => jUrl::get('announcement~ajax:setCloseInfo'),
                        'modalHeader' => jLocale::get('announcement~announcement.modal_header'),
                        'page' => 'map',
                        // Anonymous closes are kept in the browser
                        'isConnected' => jAuth::isConnected(),
                    ),
                ),
            )
        );
    }

    /**
     * Lizmap has no event to add assets to the landing page: mainviewGetMaps is
     * notified while the project list of the landing page is built, before the
     * page is sent. It is also notified for the project list of the map
     * (view~lizAjax) and the "only maps" redirection: only the landing page
     * action is kept. The project list is left unchanged (no $event->add()).
     */
    function onmainviewGetMaps ($event) {
        $coord = jApp::coord();
        if ($coord->moduleName !== 'view' || $coord->actionName !== 'default:index') {
            return;
        }
        $response = $coord->response;
        if (!($response instanceof jResponseHtml) || self::$landingAssetsAdded) {
            return;
        }
        self::$landingAssetsAdded = true;

        $bp = jApp::urlBasePath();
        // jQuery is deferred on the landing page: this script must be deferred too
        $response->addJSLink($bp.'announcement/js/announcement.js', array('defer' => ''));
        $response->addCSSLink($bp.'announcement/css/announcement.css');

        $config = array(
            'urlGetLandingInfo' => jUrl::get('announcement~ajax:getLandingInfo'),
            'urlSetCloseInfo' => jUrl::get('announcement~ajax:setCloseInfo'),
            'modalHeader' => jLocale::get('announcement~announcement.modal_header'),
            'page' => 'landing',
            'isConnected' => jAuth::isConnected(),
        );
        if (method_exists($response, 'addJsVariables')) {
            // Read by announcement.js from the #lizmap-vars JSON script
            $response->addJsVariables(array('announcementConfig' => $config));
        } else {
            $response->addJSCode('var announcementConfig = '.json_encode($config).';');
        }
    }
}
