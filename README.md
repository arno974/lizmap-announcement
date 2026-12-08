# lizmap-announcement

This Lizmap module displays messages from the administrator to the users of the maps.

The administrator adds a message for a whole repository, for a single project, for all the maps
or for the landing page, displayed as an alert or as a modal window.

![Screenshot 2022-04-19 at 10-35-28 Administration](https://user-images.githubusercontent.com/425243/163941760-f92d5339-79a0-4151-89d6-964673d40e74.png)

In the administration panel, previous messages can be viewed or deleted.

![Screenshot 2022-04-19 at 10-35-39 Administration](https://user-images.githubusercontent.com/425243/163940926-496925e3-4862-44b0-9e88-4c784d700556.png)

The message is then displayed when a map of the repository or of the project is opened.

![Screenshot 2022-04-19 at 10-38-36 simple - simple - Lizmap](https://user-images.githubusercontent.com/425243/163941732-c3e5b5dd-345c-4a25-a5a8-e0d816b45f19.png)

## Compatibility

Lizmap Web Client 3.8 to 3.11, tested with Lizmap 3.9.6.

For older versions of Lizmap (Jelix 1.6), use the commit
[`1e2e509`](https://github.com/arno974/lizmap-announcement/tree/1e2e509).

The repository contains two Jelix modules:

* `announcementAdmin`: the administration of the messages and the database,
* `announcement`: the display of the messages on the maps. It requires `announcementAdmin`.

The changes of each version are listed in the [CHANGELOG](CHANGELOG.md).

## Installation

The modules are installed with [Composer](https://getcomposer.org), in `lizmap/my-packages`.
The package is not published on Packagist, so declare the GitHub repository first:

```bash
cd lizmap/my-packages
cp -n composer.json.dist composer.json
composer config repositories.announcement vcs https://github.com/arno974/lizmap-announcement
composer require "arno974/lizmap-announcement:^0.5"
```

Then configure and install the modules, from the `lizmap` directory:

```bash
php install/configurator.php announcementAdmin
php install/configurator.php announcement
php install/installer.php
install/clean_vartmp.sh
install/set_rights.sh
```

Run `installer.php`, and `console.php` below, as the user of the web server, for example
`sudo -u www-data php install/installer.php`: the files they create in `temp` and `var` must belong
to it. If the installer says that the content of the temp directory cannot be removed, run
`install/clean_vartmp.sh` then `install/set_rights.sh` with `sudo`: they give these directories
back to the web server user.

To check the installation, `grep -n announcement var/config/installer.ini.php` must give the version
of both modules.

Check that the administration module is declared on the `admin` entry point, in
`lizmap/var/config/localurls.xml`. Otherwise its page is displayed without the administration menu:

```xml
<entrypoint name="admin">
    <url include="urls.xml" module="announcementAdmin" pathinfo="/announcementAdmin"/>
</entrypoint>
```

If a module was already configured, `configurator.php` does nothing for it unless the `-f` option is given.

### Database

The messages are stored in the database of the `announcement` connection profile, in
`lizmap/var/config/profiles.ini.php`: SQLite or PostgreSQL.

* **SQLite** (default): the configurator declares the profile, with a database stored in
  `lizmap/var/db/announcement.db`. The installer creates the tables.
* **PostgreSQL**: declare the profile yourself **before** running the configurator, which keeps an
  existing profile. The installer creates the tables in the first schema of the `search_path`.

```ini
[jdb:announcement]
driver=pgsql
host=localhost
port=5432
database=lizmap
user=lizmap
password=***
; optional: a dedicated schema, created by the installer if it does not exist
search_path=announcement,public
; optional: see "Time zone" below
;pg_options="-c timezone=Indian/Reunion"
```

The installer, and the migration command below, create the first schema of the `search_path` when
it does not exist: no need to connect to the database. The PostgreSQL user then needs the `CREATE`
right on the database; otherwise, have the schema created beforehand with this user as owner.
The user also needs the right to create tables in the schema, then to read and write them.

#### Time zone

The dates are stored without time zone, in the local time of the database: the time zone of the
system for SQLite, the `timezone` setting of the server for PostgreSQL (`SHOW timezone;`).
If PostgreSQL is not in the local time of Lizmap, add `pg_options="-c timezone=<your zone>"` to the
profile. The migration command below warns when the two databases do not have the same local time.

### Move the messages from SQLite to PostgreSQL

This also applies to a new install left on SQLite, even without any message: the command creates the
schema and the tables, and copies nothing. Running `installer.php` again does not create them, since
the modules are already installed at their version.

Upgrade the module to 0.5 first (see below). Then, from the `lizmap` directory:

1. Declare the `announcement` profile with the `pgsql` driver in `var/config/profiles.ini.php`,
   as above. The database must exist; the schema is created if needed. The SQLite file is not changed.
2. Copy the messages and the closes:

   ```bash
   php console.php announcement:migrate-from-sqlite
   ```

   The command creates the tables if needed and copies every row in one transaction, with its id
   and its dates. Keeping the ids matters: the closes of the anonymous users, kept in their browser,
   refer to them, and new messages get greater ids. Nothing is copied if the PostgreSQL tables already have rows: `--reset-before`
   empties them first. `--sqlite-file=<path>` copies another SQLite file than `var:db/announcement.db`,
   for example the file of version 0.1 (see below).
3. Clear the cache: `install/clean_vartmp.sh`.
4. Check the tables in PostgreSQL, with the user and the schema of the profile:

   ```bash
   psql -h localhost -U lizmap -d lizmap -c '\dt announcement.*'
   ```

   The `announcement_details` and `announcement_user_close` tables must be listed. Then publish a
   test message in the administration and check that it is displayed on a map.

The SQLite database of any version (0.1 to 0.4) can be copied: the empty projects become NULL and
the missing target becomes `repository`, as the upgraders do.

To go back to SQLite, restore the previous profile: the SQLite file still has the messages
published before the migration.

### Upgrade from version 0.4

From the `lizmap` directory:

```bash
composer update --working-dir=my-packages arno974/lizmap-announcement
php install/installer.php
install/clean_vartmp.sh
install/set_rights.sh
```

Nothing changes in a SQLite database. If the profile was already moved to PostgreSQL, the installer
creates the empty tables: copy the messages with the migration command above.

### Upgrade from version 0.3

From the `lizmap` directory:

```bash
composer update --working-dir=my-packages arno974/lizmap-announcement
php install/configurator.php -f announcement
php install/installer.php
install/clean_vartmp.sh
install/set_rights.sh
```

* `configurator.php -f` copies again the JavaScript and CSS files to `lizmap/www/announcement/`.
* `installer.php` runs the upgrader of `announcementAdmin`: it adds the `target` column to the messages
  and closes. The existing rows get the `repository` target, which is their meaning.
* Browsers may keep the previous JavaScript file in their cache until the next reload without cache.
  It keeps working with the new version, but ignores the all maps messages until then.

### Upgrade from version 0.2

Follow the upgrade from version 0.3: `installer.php` runs the upgraders in order.
The upgrader of 0.3.0 stores with a NULL project the messages and closes of a whole repository,
which were stored with an empty project.

### Upgrade from version 0.1

The previous installer copied the SQLite database to `lizmap/var/config/db`.

* If `profiles.ini.php` already contains an `announcement` profile, it is kept and the messages too.
* Otherwise, copy the old file to `lizmap/var/db/announcement.db` before running `installer.php`.

## Usage

In the administration, the menu *User Announcements > Announcements management* gives a form
to add a message, and the list of the messages.

The field *Display on* gives the target of the message:

* **A repository**: the message is displayed on the maps of its repository when the project is left
  empty, or only on the map of its project. A project message is only sent to the users who can
  open the project: the groups of its `acl` option (*Restrict to groups* in the Lizmap plugin) apply.
* **All maps**: the message is displayed on every map, whatever the repository, to the users who can
  view the repository of the map.
* **Landing page**: the message is displayed on the landing page and on the project list of a
  repository, above the landing page content of the Lizmap configuration, which is not changed.

On a map, the last message of each scope is displayed, from the most general to the most specific:
all maps, then the repository, then the project. Only the last message of each target counts.

* Once closed by a connected user, a message is not displayed again to this user,
  until a new message is published. The close is posted by the map script; a close sent by GET,
  or without the `X-Requested-With` header, is refused, so another site cannot close a message
  for the user.
* For anonymous users, the close is kept in the browser (`localStorage`): the message is displayed
  again in another browser, or once the browser data is cleared.
* A **permanent** message is displayed each time the page is opened, even after it was closed.

### Landing page

Lizmap has no event to add a script to the landing page. The `announcement` module listens to
`mainviewGetMaps`, notified while the landing page builds its project list, and only acts for the
`view~default:index` action. No configuration change is needed.

This relies on Lizmap internals: after each Lizmap upgrade, run the manual checks below.

### Manual checks after a Lizmap upgrade

The repository has no automated tests. After an upgrade of Lizmap or of this module, check:

1. A landing page message is displayed on `index.php` and on `index.php?repository=<key>`,
   above the landing page content, and the landing page content is unchanged.
2. Nothing is added to the project list of the map (`index.php/view/lizAjax?repository=<key>`
   contains no `announcement`).
3. An all maps message is displayed on the maps of two different repositories, before the
   repository message.
4. Anonymous user: a closed message stays closed after a reload, and a new message is displayed.
5. Connected user: a close adds a row in `announcement_user_close` with its target, and the
   message stays closed after a reload.
6. A permanent message is displayed again at each page load, even after it was closed.
7. With PostgreSQL: the admin list shows the dates and the permanent column (cross or tick),
   and a message saved from the admin form gets the next id after the copied ones.
8. A project message is not returned to a user outside the groups of the project `acl` option:
   `index.php/announcement/ajax/getLastInfo?repository=<key>&project=<project>` has no `project`
   entry, while the map of the project is refused to this user.
9. A close sent by GET (`index.php/announcement/ajax/setCloseInfo?target=all_maps`) is refused
   with a 403 and adds no row in `announcement_user_close`.

## Development

Install the package from your local clone, with a symbolic link, in `lizmap/my-packages`:

```bash
composer config repositories.announcement '{"type": "path", "url": "/path/to/lizmap-announcement", "options": {"symlink": true}}'
composer require "arno974/lizmap-announcement:@dev"
```

The PHP files, templates, forms and locales are read through the link. Run `install/clean_vartmp.sh`
after changing a template, a form or a locale.

The JavaScript and CSS files of the maps are copied to `lizmap/www/announcement/` by the configurator.
After changing them, copy them again with:

```bash
make sync-www
```

The `LIZMAP_WWW` variable (default `/var/www/lizmap/lizmap/www`) gives another Lizmap `www` directory.
