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
 * Copies the messages and closes from the SQLite database used before 0.5.0
 * to the database of the announcement profile, PostgreSQL.
 *
 * The rows are read with SQL, not with the DAOs: the DAO insert pattern now()
 * would replace the dates of the copied rows. The ids are kept, then the
 * sequences are moved after the last id. Everything is copied in one transaction.
 *
 * The rows are normalized on the fly, so a SQLite database of any version
 * (0.1 to 0.4) can be copied: an empty project or repository becomes NULL
 * (0.3.0), a missing target becomes 'repository' (0.4.0).
 */
class MigratorFromSqlite
{
    public const PROFILE = 'announcement';

    public const SOURCE_PROFILE = 'announcement_sqlite_source';

    public const DEFAULT_SQLITE_FILE = 'var:db/announcement.db';

    public const RES_OK = 1;

    public const RES_ALREADY_MIGRATED = 2;

    /**
     * Columns copied for each table, with their type
     */
    private const TABLES = array(
        'announcement_details' => array(
            'id' => 'integer',
            'announcement_timestamp' => 'string',
            'repository' => 'nullable',
            'project' => 'nullable',
            'content' => 'string',
            'permanent' => 'boolean',
            'display_type' => 'string',
            'target' => 'target',
        ),
        'announcement_user_close' => array(
            'id' => 'integer',
            'user' => 'string',
            'repository' => 'nullable',
            'project' => 'nullable',
            'date_close_msg' => 'string',
            'target' => 'target',
        ),
    );

    /** @var string */
    private $sqliteFile;

    /** @var int[] number of copied rows by table */
    private $copied = array();

    /**
     * @param string $sqliteFile the SQLite database: a Jelix path (var:db/announcement.db) or an absolute path
     */
    public function __construct($sqliteFile = self::DEFAULT_SQLITE_FILE)
    {
        $this->sqliteFile = $sqliteFile;
    }

    /**
     * @return int[] number of copied rows by table, after migrate()
     */
    public function getCopiedRows()
    {
        return $this->copied;
    }

    /**
     * @param bool $resetBefore delete the rows of the PostgreSQL tables before the copy
     *
     * @return int RES_OK, or RES_ALREADY_MIGRATED when the PostgreSQL tables already have rows
     *
     * @throws \UnexpectedValueException when the profiles or the SQLite file are not usable
     */
    public function migrate($resetBefore = false)
    {
        $target = $this->getTargetConnection();
        $source = $this->getSourceConnection();

        $this->createTables($target);

        if (!$resetBefore && $this->countRows($target) > 0) {
            return self::RES_ALREADY_MIGRATED;
        }

        $target->beginTransaction();

        try {
            foreach (array_keys(self::TABLES) as $table) {
                if ($resetBefore) {
                    $target->exec('DELETE FROM '.$target->prefixTable($table));
                }
                $this->copied[$table] = $this->copyTable($source, $target, $table);
                $this->updateSequence($target, $table);
            }
            $target->commit();
        } catch (\Exception $e) {
            $target->rollback();

            throw $e;
        }

        return self::RES_OK;
    }

    /**
     * Current local date of the SQLite and PostgreSQL databases. Dates are
     * stored without time zone: they must be the same, otherwise the copied
     * dates and the new ones are not comparable.
     *
     * @return string[] 'sqlite' and 'pgsql' dates, Y-m-d H:i:s
     */
    public function getCurrentDates()
    {
        $source = $this->getSourceConnection();
        $target = $this->getTargetConnection();

        return array(
            'sqlite' => $source->query("SELECT datetime('now', 'localtime') AS d")->fetch()->d,
            'pgsql' => $target->query("SELECT to_char(localtimestamp, 'YYYY-MM-DD HH24:MI:SS') AS d")->fetch()->d,
        );
    }

    /**
     * @return \jDbConnection
     */
    private function getTargetConnection()
    {
        try {
            $profile = \jProfiles::get('jdb', self::PROFILE, true);
        } catch (\Exception $e) {
            throw new \UnexpectedValueException('No "'.self::PROFILE.'" profile in profiles.ini.php');
        }
        if ($profile['driver'] !== 'pgsql') {
            throw new \UnexpectedValueException(
                'The "'.self::PROFILE.'" profile uses the '.$profile['driver'].' driver: '
                .'declare it with the pgsql driver in profiles.ini.php before the migration'
            );
        }

        return \jDb::getConnection(self::PROFILE);
    }

    /**
     * @return \jDbConnection
     */
    private function getSourceConnection()
    {
        $file = $this->sqliteFile;
        $path = preg_match('/^(app|lib|var|temp|www):/', $file) ? \jFile::parseJelixPath($file) : $file;
        // SQLite would create an empty database
        if (!is_file($path)) {
            throw new \UnexpectedValueException('No SQLite database '.$path);
        }

        try {
            \jProfiles::get('jdb', self::SOURCE_PROFILE, true);
        } catch (\Exception $e) {
            \jProfiles::createVirtualProfile('jdb', self::SOURCE_PROFILE, array(
                'driver' => 'sqlite3',
                'database' => $path,
            ));
        }

        return \jDb::getConnection(self::SOURCE_PROFILE);
    }

    private function createTables(\jDbConnection $target)
    {
        $file = \jApp::getModulePath('announcementAdmin').'install/sql/install.pgsql.sql';
        $target->beginTransaction();

        try {
            PgsqlSchema::createFirstSchema($target);
            $target->tools()->execSQLScript($file);
            $target->commit();
        } catch (\Exception $e) {
            $target->rollback();

            throw $e;
        }
    }

    private function countRows(\jDbConnection $target)
    {
        $count = 0;
        foreach (array_keys(self::TABLES) as $table) {
            $count += (int) $target->query('SELECT count(*) AS n FROM '.$target->prefixTable($table))->fetch()->n;
        }

        return $count;
    }

    /**
     * @return int number of copied rows
     */
    private function copyTable(\jDbConnection $source, \jDbConnection $target, $table)
    {
        $columns = self::TABLES[$table];
        $sourceColumns = $this->getSqliteColumns($source, $table);
        $fieldList = implode(', ', array_map(array($target, 'encloseName'), array_keys($columns)));
        $insert = 'INSERT INTO '.$target->prefixTable($table).' ('.$fieldList.') VALUES ';

        $count = 0;
        $rows = $source->query('SELECT * FROM '.$table.' ORDER BY id');
        foreach ($rows as $row) {
            $values = array();
            foreach ($columns as $column => $type) {
                $value = in_array($column, $sourceColumns) ? $row->{$column} : null;
                $values[] = $this->toSql($target, $value, $type);
            }
            $target->exec($insert.'('.implode(', ', $values).')');
            ++$count;
        }

        return $count;
    }

    /**
     * @return string[] the column names of a SQLite table
     */
    private function getSqliteColumns(\jDbConnection $source, $table)
    {
        $columns = array();
        foreach ($source->query('PRAGMA table_info('.$table.')') as $column) {
            $columns[] = $column->name;
        }
        if (count($columns) === 0) {
            throw new \UnexpectedValueException('No '.$table.' table in the SQLite database');
        }

        return $columns;
    }

    private function toSql(\jDbConnection $target, $value, $type)
    {
        switch ($type) {
            case 'integer':
                return (string) intval($value);

            case 'boolean':
                // SQLite stores 0 / 1, maybe 'true' / 'false' or NULL from old versions
                return in_array(strtolower((string) $value), array('1', 'true', 't', 'on'), true) ? 'TRUE' : 'FALSE';

            case 'target':
                // No target before 0.4.0: a repository or project message
                return $target->quote(($value === null || $value === '') ? 'repository' : $value);

            case 'nullable':
                // An empty string means "no repository / no project" before 0.3.0
                if ($value === '') {
                    $value = null;
                }
                // no break
            default:
                return $value === null ? 'NULL' : $target->quote($value);
        }
    }

    private function updateSequence(\jDbConnection $target, $table)
    {
        $table = $target->prefixTable($table);
        $sequence = $target->query('SELECT pg_get_serial_sequence('.$target->quote($table).', \'id\') AS s')->fetch()->s;
        if (!$sequence) {
            return;
        }
        // Empty table: the next id is 1
        $target->query(
            'SELECT setval('.$target->quote($sequence).', COALESCE((SELECT max(id) FROM '.$table.'), 0) + 1, false)'
        );
    }
}
