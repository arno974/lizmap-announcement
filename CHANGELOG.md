# Changelog

## Unreleased

### Documentation

- Installation: run the installer and the console as the web server user, fix the rights of the
  temp directory, check the installed version.
- PostgreSQL: the migration command also switches a new install without any message to PostgreSQL,
  the installer does not create the tables again; check the tables with `psql`.

## 0.5.1 - 2026-12-08

### Security

- A project message is only sent to the users who can open the project: `getLastInfo` checked the
  right on the repository only, and returned the message of a project restricted by its `acl`
  option to the anonymous users and to the users outside its groups.
- A close is only accepted when it is posted by the map script (POST with the `X-Requested-With`
  header): another site could have a connected user close a message by sending them to the
  `setCloseInfo` URL. A browser still running the script of a previous version, which sends the
  close by GET, has it refused until the page is reloaded.

### Changed

- Admin: the list of the messages shows the newest first.

## 0.5.0 - 2026-12-08

### Added

- The messages can be stored in PostgreSQL: declare the `announcement` profile with the `pgsql`
  driver, the installer creates the tables (`install.pgsql.sql`), in the schema given by the
  `search_path` of the profile. This schema is created when it does not exist.
- `php console.php announcement:migrate-from-sqlite` copies the messages and closes from the
  SQLite database to PostgreSQL, in one transaction, with their ids and dates. It accepts a SQLite
  database of any previous version, and warns when the two databases do not have the same local time.

### Changed

- The upgraders of 0.3.0 and 0.4.0 only change a SQLite database. A 0.5.0 upgrader creates the
  PostgreSQL tables when the profile was moved before the upgrade.
- The `permanent` value of the messages is sent as 0 or 1 to the browser, whatever the database:
  PostgreSQL returns `t` / `f`, which the map and the admin list did not read.

### Upgrade

See "Upgrade from version 0.4" and "Move the messages from SQLite to PostgreSQL" in the README.

## 0.4.0 - 2026-12-07

### Added

- A message can target all the maps: it is displayed on every map, before the repository
  and project messages (#13).
- A message can target the landing page: it is displayed above the landing page content,
  which is not changed, through the `mainviewGetMaps` event, with no configuration change (#13).
- The close of an anonymous user is kept in the browser (`localStorage`), on the maps and
  on the landing page (#13).

### Changed

- The messages and closes have a `target` column (`repository`, `all_maps`, `landing`).
  An upgrader adds it, with `repository` for the existing rows (#13).
- Admin: the field *Display on* chooses the target; the repository and project lists only
  apply to a repository message (#13).

### Upgrade

See "Upgrade from version 0.3" in the README.

## 0.3.0 - 2026-12-07

First release for Lizmap Web Client 3.8 to 3.11 (Jelix 1.8). For Lizmap with Jelix 1.6,
use the commit `1e2e509`.

### Changed

- Migrate the modules to Lizmap 3.8 - 3.11: Jelix 1.8 configurators and installers,
  `announcement` database profile in `var/db/announcement.db`, assets loaded with `defer` (#2).
- Use the original datasource classes of Lizmap for the repository and project lists (#1, #5).
- A message or a close without project is stored with a NULL project instead of an empty
  string. An upgrader converts the existing data (#11).
- Admin: remove dead code, highlight the menu item, save the form with `saveToDao` (#10).

### Fixed

- Display of the messages on the map: no more empty alert, the modal close is recorded,
  at most one alert and one modal (#3).
- The project list of the admin form follows the selected repository (#5).
- A closed project message no longer hides the repository message (#9).
- The alert is displayed below the Lizmap header (#8).
- Typos and wording in the locales (#6).

### Security

- The user is taken from the Lizmap session instead of a request parameter, and the
  messages are only returned for the repositories the user can view (#7).
- The admin ajax actions require the admin rights, the deletions are sent in POST with
  the form token (#4).

### Upgrade

See "Upgrade from version 0.2" in the README.