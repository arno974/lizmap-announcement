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
use Jelix\Installer\Module\Installer;

/**
 * Since 0.5.0, the announcement profile can be a PostgreSQL database.
 *
 * When the profile was moved to PostgreSQL before upgrading from 0.4.0, the
 * installer does not run install.php again: create the tables here. They are
 * empty: the messages are copied from SQLite by the announcement:migrate-from-sqlite
 * command. Nothing is done on SQLite, whose tables already exist.
 *
 * Run when upgrading from a version lower than 0.5.0. The version date in
 * module.xml must be on or after $date, otherwise Jelix skips this upgrader.
 */
class announcementAdminModuleUpgrader_pgsql extends Installer
{
    protected $targetVersions = array('0.5.0');
    protected $date = '2026-12-08';

    public function install(InstallHelpers $helpers)
    {
        $helpers->database()->useDbProfile('announcement');
        $cnx = $helpers->database()->dbConnection();
        if ($cnx->dbms !== 'pgsql') {
            return;
        }
        // The module autoload may not be active during the installation
        if (!class_exists('AnnouncementAdmin\\PgsqlSchema')) {
            require __DIR__.'/../lib/PgsqlSchema.php';
        }
        \AnnouncementAdmin\PgsqlSchema::createFirstSchema($cnx);
        // CREATE TABLE IF NOT EXISTS: existing tables are kept
        $helpers->database()->execSQLScript('sql/install');
    }
}
