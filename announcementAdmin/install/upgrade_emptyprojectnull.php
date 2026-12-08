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
 * Since 0.3.0, a repository message or close is stored with a NULL project
 * instead of an empty string: jForms stores NULL for an empty field.
 *
 * Run when upgrading from a version lower than 0.3.0. The version date in
 * module.xml must be on or after $date, otherwise Jelix skips this upgrader.
 */
class announcementAdminModuleUpgrader_emptyprojectnull extends Installer
{
    protected $targetVersions = array('0.3.0');
    protected $date = '2026-12-07';

    public function install(InstallHelpers $helpers)
    {
        $helpers->database()->useDbProfile('announcement');
        // Only SQLite existed before 0.5.0: on PostgreSQL, the tables are created
        // with the current columns by upgrade_pgsql.php or the migration command
        if ($helpers->database()->dbConnection()->dbms !== 'sqlite') {
            return;
        }
        $helpers->database()->execSQLScript('sql/upgrade_emptyprojectnull');
    }
}
