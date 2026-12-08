<?php
/**
 * @package   lizmap
 * @subpackage announcementAdmin
 * @author    Arnaud Vandecasteele
 * @copyright 2021-2026 GEOLAB
 * @link      https://github.com/arno974/lizmap-announcement
 * @license   GPL 3
 */

namespace AnnouncementAdmin;

/**
 * The tables are created in the first schema of the search_path of the
 * announcement profile: create this schema when it does not exist, so the
 * administrator does not have to connect to the database.
 *
 * Used by the installer, the upgrader and the migration command.
 */
class PgsqlSchema
{
    /**
     * @param \jDbConnection $cnx a PostgreSQL connection
     *
     * @return bool true when the schema was created
     */
    public static function createFirstSchema($cnx)
    {
        $schema = $cnx->getSearchPath()[0];
        // "$user" is resolved by PostgreSQL itself: nothing to create
        if ($schema === '' || $schema[0] === '$') {
            return false;
        }

        // Checked first: CREATE SCHEMA IF NOT EXISTS needs the CREATE right on the
        // database even when the schema exists, which a database owner may not give
        $rs = $cnx->query('SELECT 1 AS found FROM pg_namespace WHERE nspname = '.$cnx->quote($schema));
        if ($rs->fetch()) {
            return false;
        }
        $cnx->exec('CREATE SCHEMA '.$cnx->encloseName($schema));

        return true;
    }
}
