<?php
/**
 * Commands of the module, run with php lizmap/console.php
 */
use AnnouncementAdmin\Commands\MigrateFromSqlite;

if (isset($application)) {
    $application->add(new MigrateFromSqlite());
}
