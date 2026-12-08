<?php
/**
 * @package   lizmap
 * @subpackage announcementAdmin
 * @author    Arnaud Vandecasteele
 * @copyright 2021-2026 GEOLAB
 * @link      https://github.com/arno974/lizmap-announcement
 * @license   GPL 3
 */

namespace AnnouncementAdmin\Commands;

use AnnouncementAdmin\MigratorFromSqlite;
use Jelix\Scripts\ModuleCommandAbstract;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * php console.php announcement:migrate-from-sqlite
 *
 * Same principle as the database:migratelog command of Lizmap.
 */
class MigrateFromSqlite extends ModuleCommandAbstract
{
    protected function configure()
    {
        $this
            ->setName('announcement:migrate-from-sqlite')
            ->setDescription('Copy the messages and closes from the SQLite database to the PostgreSQL database of the announcement profile')
            ->setHelp(
                'Declare the "announcement" profile with the pgsql driver in profiles.ini.php first.'."\n"
                .'The tables are created if needed. Nothing is copied when they already have rows, unless --reset-before is given.'."\n"
                .'The SQLite database is not changed.'
            )
            ->addOption('sqlite-file', null, InputOption::VALUE_REQUIRED, 'SQLite database to copy: Jelix path or absolute path', MigratorFromSqlite::DEFAULT_SQLITE_FILE)
            ->addOption('reset-before', null, InputOption::VALUE_NONE, 'Delete the rows of the PostgreSQL tables before the copy')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $migrator = new MigratorFromSqlite($input->getOption('sqlite-file'));

        try {
            $dates = $migrator->getCurrentDates();
            $res = $migrator->migrate($input->getOption('reset-before'));
        } catch (\UnexpectedValueException $e) {
            $output->writeln('<error>'.$e->getMessage().'</error>');

            return 1;
        } catch (\Exception $e) {
            $output->writeln('<error>Migration cancelled, nothing was copied: '.$e->getMessage().'</error>');

            return 1;
        }

        if ($res === MigratorFromSqlite::RES_ALREADY_MIGRATED) {
            $output->writeln('The PostgreSQL tables already have rows: nothing was copied. Use --reset-before to replace them.');

            return 1;
        }

        foreach ($migrator->getCopiedRows() as $table => $count) {
            $output->writeln($table.': '.$count.' row(s) copied');
        }
        $output->writeln('Migration done.');

        // Dates are stored without time zone: compare the clocks of the two databases
        if (abs(strtotime($dates['sqlite']) - strtotime($dates['pgsql'])) > 120) {
            $output->writeln('<comment>Warning: the local time of PostgreSQL ('.$dates['pgsql'].') is not the local time of SQLite ('.$dates['sqlite'].').</comment>');
            $output->writeln('<comment>The copied dates and the new ones are not comparable: set the timezone of the PostgreSQL connection, for example pg_options="-c timezone=Indian/Reunion" in the announcement profile.</comment>');
        }

        return 0;
    }
}
