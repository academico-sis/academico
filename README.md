# About this project
<!-- ALL-CONTRIBUTORS-BADGE:START - Do not remove or modify this section -->
[![All Contributors](https://img.shields.io/badge/all_contributors-18-orange.svg?style=flat-square)](#contributors-)
<!-- ALL-CONTRIBUTORS-BADGE:END -->

Academico is an open-source, Laravel-based school management platform. Its main features include course management, enrolments management, resources scheduling, reports and stats. It is primarily targeted at small and medium-sized institutions who need a simple and affordable solution to manage their school and courses.

# New 2026 version (Filament-based)
The first versions of this project were built with the awesome Backpack for Laravel framework. However, the application was entirely rewritten with Laravel Filament: version 4.0.0 is the first Filament release, and the Filament version is the only supported one.

## Upgrading from a Backpack version

The Filament version keeps the database structure of the Backpack versions: courses, students, enrollments, attendance, grades and invoices are stored in the same tables, and the migrations upgrade an existing database in place. It is not a drop-in replacement, though. Some features of the Backpack versions are deprecated and removed from the Filament version, together with the tables, columns and settings that held their data:

- Features that were developed for specific institutions, such as their accounting and mailing integrations, enrollment sheets and certificate templates, are no longer part of the core application.
- Features that nothing used anymore, or that the Filament version handles differently, are removed with their data.

The **Removed** sections of the [changelog](CHANGELOG.md) list them, release by release, with the columns and tables that the migrations drop. Their data is deleted for good when the migrations run.

Proceed with caution when moving an old (pre-2026) Backpack install to the Filament version:

1. Back up the database and the uploaded files.
2. Read the Removed and Changed sections of the changelog, and export the data you still need from the columns and tables that are dropped.
3. Run the migrations on a copy of the database first (`php artisan academico:migrate`), and check the result in the application before upgrading the real install. Some migrations stop with an explanation when the data needs a decision first, for example when several users share an email address (see `php artisan academico:deduplicate-emails`).

# Disclaimer
This software is provided "as-is", without any warranties. Please use with caution, and report bugs if you encounter them. Contributions are welcome to make Academico a better, more usable software.

# Contributors welcome! ✨
If you are using this applications and want to make some improvements for your own needs, or just willing to contribute to an open-source project, feel free to open an issue and make some suggestions. Contributions might go from writing code, to extending the documentation or the translations, or simply suggesting new features, UX improvements, and so on.

Thanks goes to these wonderful people for past or current version of this application ([emoji key](https://allcontributors.org/docs/en/emoji-key)):

<!-- ALL-CONTRIBUTORS-LIST:START - Do not remove or modify this section -->
<!-- prettier-ignore-start -->
<!-- markdownlint-disable -->
<table>
  <tbody>
    <tr>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/thdebay"><img src="https://avatars3.githubusercontent.com/u/1422621?v=4&size=100" width="100px" height="100px" alt="Thomas Debay"/><br /><sub><b>Thomas Debay</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=thdebay" title="Code">💻</a> <a href="https://github.com/academico-sis/academico/commits?author=thdebay" title="Documentation">📖</a> <a href="#ideas-thdebay" title="Ideas, Planning, & Feedback">🤔</a> <a href="#maintenance-thdebay" title="Maintenance">🚧</a> <a href="https://github.com/academico-sis/academico/commits?author=thdebay" title="Tests">⚠️</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/marcmarina"><img src="https://avatars3.githubusercontent.com/u/38327883?v=4&size=100" width="100px" height="100px" alt="Marc Marina Miravitlles"/><br /><sub><b>Marc Marina Miravitlles</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=marcmarina" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/damienBAUDET"><img src="https://avatars1.githubusercontent.com/u/51827692?v=4&size=100" width="100px" height="100px" alt="Damien Baudet"/><br /><sub><b>Damien Baudet</b></sub></a><br /><a href="#maintenance-damienBAUDET" title="Maintenance">🚧</a> <a href="https://github.com/academico-sis/academico/commits?author=damienBAUDET" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="http://techarewa.com"><img src="https://avatars3.githubusercontent.com/u/7858376?v=4&size=100" width="100px" height="100px" alt="Mubarak M Aminu"/><br /><sub><b>Mubarak M Aminu</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=mubarak23" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/Aybee5"><img src="https://avatars1.githubusercontent.com/u/42099896?v=4&size=100" width="100px" height="100px" alt="Ibrahim Abdullahi Aliyu"/><br /><sub><b>Ibrahim Abdullahi Aliyu</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=Aybee5" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/AleksandarMitevski"><img src="https://avatars3.githubusercontent.com/u/59975218?v=4&size=100" width="100px" height="100px" alt="AleksandarMitevski"/><br /><sub><b>AleksandarMitevski</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=AleksandarMitevski" title="Tests">⚠️</a> <a href="https://github.com/academico-sis/academico/commits?author=AleksandarMitevski" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/TanoRojas"><img src="https://avatars0.githubusercontent.com/u/7780437?v=4&size=100" width="100px" height="100px" alt="Tano Rojas"/><br /><sub><b>Tano Rojas</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=TanoRojas" title="Tests">⚠️</a> <a href="https://github.com/academico-sis/academico/commits?author=TanoRojas" title="Code">💻</a></td>
    </tr>
    <tr>
      <td align="center" valign="top" width="14.28%"><a href="https://cirkovic.me"><img src="https://avatars0.githubusercontent.com/u/32557332?v=4&size=100" width="100px" height="100px" alt="Nikola Cirkovic"/><br /><sub><b>Nikola Cirkovic</b></sub></a><br /><a href="https://github.com/academico-sis/academico/issues?q=author%3ACirkaN" title="Bug reports">🐛</a> <a href="#maintenance-CirkaN" title="Maintenance">🚧</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/quieneslatern"><img src="https://avatars.githubusercontent.com/u/57142715?v=4&size=100" width="100px" height="100px" alt="quieneslatern"/><br /><sub><b>quieneslatern</b></sub></a><br /><a href="#translation-quieneslatern" title="Translation">🌍</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://bit.ly/doode-website"><img src="https://avatars.githubusercontent.com/u/1921806?v=4&size=100" width="100px" height="100px" alt="Vitor Micillo"/><br /><sub><b>Vitor Micillo</b></sub></a><br /><a href="#maintenance-vitormicillo" title="Maintenance">🚧</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/Dummdevka"><img src="https://avatars.githubusercontent.com/u/87282400?v=4&size=100" width="100px" height="100px" alt="Tatiana Goloviznina"/><br /><sub><b>Tatiana Goloviznina</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=Dummdevka" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/rm-yakovenko"><img src="https://avatars.githubusercontent.com/u/2056667?v=4&size=100" width="100px" height="100px" alt="Rm Yakovenko"/><br /><sub><b>Rm Yakovenko</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=rm-yakovenko" title="Code">💻</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/MizouziE"><img src="https://avatars.githubusercontent.com/u/90829439?v=4&size=100" width="100px" height="100px" alt="Sam"/><br /><sub><b>Sam</b></sub></a><br /><a href="https://github.com/academico-sis/academico/commits?author=MizouziE" title="Code">💻</a> <a href="https://github.com/academico-sis/academico/commits?author=MizouziE" title="Documentation">📖</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/rafaelfariasbsb"><img src="https://avatars.githubusercontent.com/u/4338815?v=4&size=100" width="100px" height="100px" alt="Rafael Farias"/><br /><sub><b>Rafael Farias</b></sub></a><br /><a href="#translation-rafaelfariasbsb" title="Translation">🌍</a></td>
    </tr>
    <tr>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/kta1kri"><img src="https://avatars.githubusercontent.com/u/77656895?v=4&size=100" width="100px" height="100px" alt="kta1kri"/><br /><sub><b>kta1kri</b></sub></a><br /><a href="#security-kta1kri" title="Security">🛡️</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/tonghuaroot"><img src="https://avatars.githubusercontent.com/u/23011166?v=4&size=100" width="100px" height="100px" alt="tonghuaroot (童话)"/><br /><sub><b>tonghuaroot (童话)</b></sub></a><br /><a href="#security-tonghuaroot" title="Security">🛡️</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://github.com/M4ru-0x03"><img src="https://avatars.githubusercontent.com/u/153677080?v=4&size=100" width="100px" height="100px" alt="Nathan Lima"/><br /><sub><b>Nathan Lima</b></sub></a><br /><a href="#security-M4ru-0x03" title="Security">🛡️</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://skillbobby.github.io/spiggle/"><img src="https://avatars.githubusercontent.com/u/314001445?v=4&size=100" width="100px" height="100px" alt="Dez (Spiggle)"/><br /><sub><b>Dez (Spiggle)</b></sub></a><br /><a href="#infra-skillbobby" title="Infrastructure (Hosting, Build-Tools, etc)">🚇</a></td>
    </tr>
  </tbody>
</table>

<!-- markdownlint-restore -->
<!-- prettier-ignore-end -->

<!-- ALL-CONTRIBUTORS-LIST:END -->

This project follows the [all-contributors](https://github.com/all-contributors/all-contributors) specification. Contributions of any kind welcome!


# Getting started

This application runs in Docker using FrankenPHP (a modern PHP application server built on Caddy) and MariaDB.

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/), or Docker Engine with the Compose plugin

Nothing else is needed on your machine: PHP, Composer and Node run inside the containers.

## Quick Start

1. Clone the repository:

```bash
git clone https://github.com/academico-sis/academico.git
cd academico
```

2. Start the containers and wait until the application is ready:

```bash
docker compose up -d --wait
```

The first run builds the image and installs the dependencies, which takes a few minutes. You can follow the progress with `docker compose logs -f app`.

This starts three services:
- **app** — the FrankenPHP application server on `http://localhost:8080`
- **assets** — builds the frontend assets, and rebuilds them when you edit `resources/css` or `resources/js`
- **mariadb** — a MariaDB 11 database server on port `3306`

On startup, the app container creates `.env` from `.env.example` if it does not exist, installs the Composer dependencies, generates the application key and runs the database migrations.

3. Create the administrator account and the reference data:

```bash
docker compose exec app php artisan db:seed
```

4. Open `http://localhost:8080` in your browser and log in with `academico@thomasdebay.com` / `secret`.

5. Go to **Settings > General settings** to enter your institution's name, logo, language, timezone and currency, and to enable the features you need, such as certificates. These settings are stored in the database, not in `.env`.

## Sample data

To explore the application with sample courses, students and enrollments, rebuild the database with the test seeder instead. **This deletes all existing data.**

```bash
docker compose exec app php artisan migrate:fresh --seeder=TestSeeder
```

Then log in with `contact@thomasdebay.com` / `secret`.

## Changing the ports

If port `8080` or `3306` is already used on your machine, set other ports when starting the containers:

```bash
APP_PORT=8081 FORWARD_DB_PORT=3307 docker compose up -d --wait
```

You can also add these two variables to your `.env` file.

## Running commands inside the container

All PHP and artisan commands should be run inside the `app` container:

```bash
# Run tests (they use an in-memory SQLite database, not the MariaDB data)
docker compose exec app php artisan test

# Run the linter
docker compose exec app ./vendor/bin/pint

# Run any artisan command
docker compose exec app php artisan <command>
```

## How the development setup works

Your checkout is mounted into the containers, so code changes are visible immediately. The `vendor` and `node_modules` directories are kept in Docker volumes rather than on your machine, which avoids slow file sharing on macOS and Windows. These two directories therefore stay empty on the host.

After pulling changes that modify `composer.lock` or `package-lock.json`, restart the containers to install the new dependencies:

```bash
docker compose restart
```

Set `AUTO_MIGRATE=false` in the `app` service environment if you prefer to run the migrations yourself.

## Stopping the environment

```bash
docker compose down          # Stop containers (data is preserved in Docker volumes)
docker compose down -v       # Stop containers and delete the database and dependency volumes
```

## Production image

`docker-compose.yml` is meant for development. A production image is built from the same `Dockerfile` and published on Docker Hub as [`academicosis/academico`](https://hub.docker.com/r/academicosis/academico).

## Serving several institutions

An install serves a single institution by default. To serve several, each with its own database, files and domains, set `LANDLORD_DB_DATABASE` to a separate database that holds the list of institutions (the *tenants*) and their domains. The `DB_*` user needs the right to create databases: each institution gets its own database on the same server.

```bash
# Create the landlord tables (and, later, run every migration after an upgrade)
php artisan academico:migrate --force

# Create an institution: its database, files folder, domain and first administrator, who receives a link to choose a password
php artisan academico:tenant:create "Example School" school.example.org --admin-email=admin@example.org --admin-firstname=Jane --admin-lastname=Doe

# Add another domain, make it the primary one (used in links and emails), or remove one
php artisan academico:tenant:domain "Example School" www.example-school.org --primary
php artisan academico:tenant:domain "Example School" school.example.org --remove

# List the institutions
php artisan academico:tenant:list

# Run a command for one institution, or for all of them without --tenant
php artisan tenants:artisan "academico:resync-coursetimes 12" --tenant=1
```

- Each domain must point to the server. Requests on a host name that matches no institution get a 404, unless `TENANCY_DEFAULT_TENANT` names an institution to use instead.
- One scheduler (`php artisan schedule:run` every minute) and one queue worker serve all institutions. Scheduled tasks run for each institution at its time, in its timezone. The queue and the cache are stored in the landlord database.
- The files of each institution are in `storage/tenants/<ID>`.
- Set the database with `DB_HOST`, `DB_PORT`, `DB_USERNAME` and `DB_PASSWORD`: `DB_URL` is refused, because a database named in it would win over the database of each institution. The file cache store is refused as well, because it would share cached data between institutions.
- `academico:migrate` goes on with the other institutions when the migrations of one fail, and then exits with an error.

A single-institution install needs none of this: its database also holds the landlord tables, and its one institution answers on any host name.

### Behind Traefik

One web container serves all institutions, so its routes are best kept in a [file provider](https://doc.traefik.io/traefik/providers/file/) configuration rather than in Docker labels: Traefik reloads the file when it changes, without recreating the container. When you add an institution, add its domains to the file; Traefik then requests their certificates.

```yaml
# traefik/dynamic/academico.yml, loaded with
#   --providers.file.directory=/dynamic
#   --providers.file.watch=true
http:
  routers:
    academico-example-school:
      rule: Host(`school.example.org`) || Host(`www.example-school.org`)
      entryPoints: [websecure]
      service: academico
      tls:
        certResolver: letsencrypt
  services:
    academico:
      loadBalancer:
        servers:
          - url: http://academico:80
```

Redirect HTTP to HTTPS on the `web` entry point (`--entrypoints.web.http.redirections.entrypoint.to=websecure`), or add an HTTP router with a `redirectScheme` middleware.

```yaml
services:
  academico:
    image: academicosis/academico:latest
    # The server starts even when the migrations of one institution fail: the others stay online
    command: sh -c 'php artisan academico:migrate --force; php artisan optimize && frankenphp run --config /etc/caddy/Caddyfile'
    env_file: .env
    environment:
      SERVER_NAME: ":80"    # Traefik handles HTTPS
    volumes:
      - ./storage:/app/storage

  academico-scheduler:
    image: academicosis/academico:latest
    command: sh -c 'while true; do php artisan schedule:run --no-interaction; sleep 60; done'
    env_file: .env
    volumes:
      - ./storage:/app/storage

  academico-worker:
    image: academicosis/academico:latest
    command: php artisan queue:work --tries=3 --timeout=60
    env_file: .env
    volumes:
      - ./storage:/app/storage
```

- One web container, one scheduler and one worker serve all institutions. The storage folder must be writable by `www-data` (UID 33).
- The web container runs the migrations of every institution when it starts. If those of one institution fail, the error is in the container logs (`docker compose logs academico`); fix the cause, then run `php artisan academico:migrate --force` again.
- Set `TRUSTED_PROXIES=*` when the application container publishes no port and can only be reached through Traefik, so that the client IP addresses and HTTPS links are right.
- The database user creates one database per institution, named after `TENANCY_DATABASE_PREFIX` (`academico_` by default) and the institution. With MariaDB, this grant lets it create and use the databases whose name starts with the prefix. Choose a prefix that no other database on the server uses, since the grant covers all of them, and name the landlord database with it, for example `academico_landlord`.

```sql
GRANT ALL PRIVILEGES ON `academico\_%`.* TO 'academico'@'%';
```

# Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for how to set up a development environment and submit changes. Notable changes are listed in [CHANGELOG.md](CHANGELOG.md).

To report a security problem, follow the [security policy](SECURITY.md) instead of opening a public issue.

# License

Academico is open-source software licensed under the [MIT License](LICENSE).
