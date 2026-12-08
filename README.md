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
; optional: a dedicated schema, created beforehand by the owner of the database
search_path=announcement,public
```

The PostgreSQL user needs the right to create tables in the schema, then to read and write them.

The dates are stored in the local time of the database. If the admin list shows another time than
the local time, add `pg_options="-c timezone=<your zone>"` to the profile, for example
`pg_options="-c timezone=Indian/Reunion"` (check the server with `SHOW timezone;`).

### Switch an existing installation to PostgreSQL

The messages of the SQLite database are not copied: the PostgreSQL tables start empty.
The SQLite file is not changed, restore the previous profile to go back to it.

* **When upgrading from 0.4**: declare the PostgreSQL profile first, then follow
  "Upgrade from version 0.4": the installer creates the tables.
* **Already in 0.5**: the installer does not run again, create the tables from the `lizmap` directory
  (`PGOPTIONS` is only needed for a dedicated schema):

  ```bash
  PGOPTIONS="-c search_path=announcement,public" psql -h localhost -U lizmap -d lizmap \
      -f my-packages/vendor/arno974/lizmap-announcement/announcementAdmin/install/sql/install.pgsql.sql
  install/clean_vartmp.sh
  ```

### Upgrade from version 0.4

From the `lizmap` directory:

```bash
composer update --working-dir=my-packages arno974/lizmap-announcement
php install/installer.php
install/clean_vartmp.sh
install/set_rights.sh
```

Nothing changes in a SQLite database. With a PostgreSQL profile, the installer creates the tables.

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
  empty, or only on the map of its project.
* **All maps**: the message is displayed on every map, whatever the repository, to the users who can
  view the repository of the map.
* **Landing page**: the message is displayed on the landing page and on the project list of a
  repository, above the landing page content of the Lizmap configuration, which is not changed.

On a map, the last message of each scope is displayed, from the most general to the most specific:
all maps, then the repository, then the project. Only the last message of each target counts.

* Once closed by a connected user, a message is not displayed again to this user,
  until a new message is published.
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
7. With PostgreSQL: the admin list shows the dates and the permanent column (cross or tick).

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
