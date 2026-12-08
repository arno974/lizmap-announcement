<?php
/**
 * @package   lizmap
 * @subpackage announcementAdmin
 * @author    Arnaud Vandecasteele
 * @copyright 2021-2026 GEOLAB
 * @link      https://github.com/arno974/lizmap-announcement
 * @license   GPL 3
 */

use Jelix\Installer\Module\API\InstallHelpers;

class announcementAdminModuleInstaller extends \Jelix\Installer\Module\Installer
{
    public function install(InstallHelpers $helpers)
    {
        $helpers->database()->useDbProfile('announcement');
        $cnx = $helpers->database()->dbConnection();
        if ($cnx->dbms === 'pgsql') {
            // The module autoload may not be active during the installation
            if (!class_exists('AnnouncementAdmin\\PgsqlSchema')) {
                require __DIR__.'/../lib/PgsqlSchema.php';
            }
            \AnnouncementAdmin\PgsqlSchema::createFirstSchema($cnx);
        }
        $helpers->database()->execSQLScript('sql/install');
    }
}
