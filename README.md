# Academico

Open-source school management for small and medium institutions: courses, enrollments, attendance, grades, invoicing and reports.

[![CI](https://github.com/academico-sis/academico/actions/workflows/ci.yml/badge.svg)](https://github.com/academico-sis/academico/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/academico-sis/academico)](https://github.com/academico-sis/academico/releases)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

[Website](https://academico-sis.github.io/www/) · [Documentation](https://academico-sis.github.io/www/docs/) · [Discussions](https://github.com/academico-sis/academico/discussions) · [Hosted version](https://academico-sis.github.io/www/#open-source)

| Dashboard | Enrollments | Attendance |
|---|---|---|
| ![The administrator dashboard, with the figures of the period and the calendar of the day](.github/screenshots/admin-dashboard.png) | ![The list of enrollments, with filters by period, status and scholarship](.github/screenshots/enrollments.png) | ![The attendance monitor, with the absences per student and the courses with missing attendance](.github/screenshots/attendance-monitor.png) |

## Getting started

This application runs in Docker using FrankenPHP (a modern PHP application server built on Caddy) and MariaDB.

### Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/), or Docker Engine with the Compose plugin

Nothing else is needed on your machine: PHP, Composer and Node run inside the containers.

### Quick start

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
- **assets** — builds the frontend assets, and rebuilds them when you edit `resources/css`
- **mariadb** — a MariaDB 11 database server on port `3306`

On startup, the app container creates `.env` from `.env.example` if it does not exist, installs the Composer dependencies, generates the application key and runs the database migrations.

3. Create the administrator account and the reference data:

```bash
docker compose exec app php artisan db:seed
```

4. Open `http://localhost:8080` in your browser and log in with `admin@academico.test` / `secret`.

5. Go to **Settings > General settings** to enter your institution's name, logo, language, timezone and currency, and to enable the features you need, such as certificates. These settings are stored in the database, not in `.env`.

### Sample data

To explore the application with sample courses, students and enrollments, rebuild the database with the test seeder instead. **This deletes all existing data.**

```bash
docker compose exec app php artisan migrate:fresh --seeder=TestSeeder
```

Then log in with `admin@academico.test` / `academico-demo`. The test seeder also creates `secretary@academico.test`, `teacher@academico.test` and `student@academico.test`, with the same password.

### Changing the ports

If port `8080` or `3306` is already used on your machine, set other ports when starting the containers:

```bash
APP_PORT=8081 FORWARD_DB_PORT=3307 docker compose up -d --wait
```

You can also add these two variables to your `.env` file.

### Running commands inside the container

All PHP and artisan commands should be run inside the `app` container:

```bash
# Run tests (they use an in-memory SQLite database, not the MariaDB data)
docker compose exec app php artisan test

# Run the linter
docker compose exec app ./vendor/bin/pint

# Run any artisan command
docker compose exec app php artisan <command>
```

### How the development setup works

Your checkout is mounted into the containers, so code changes are visible immediately. The `vendor` and `node_modules` directories are kept in Docker volumes rather than on your machine, which avoids slow file sharing on macOS and Windows. These two directories therefore stay empty on the host.

After pulling changes that modify `composer.lock` or `package-lock.json`, restart the containers to install the new dependencies:

```bash
docker compose restart
```

Set `AUTO_MIGRATE=false` in the `app` service environment if you prefer to run the migrations yourself.

### Stopping the environment

```bash
docker compose down          # Stop containers (data is preserved in Docker volumes)
docker compose down -v       # Stop containers and delete the database and dependency volumes
```

## Reporting bugs and asking questions

- **You have found a bug and can describe it**: [open an issue](https://github.com/academico-sis/academico/issues/new/choose) with the bug report form. Say what happened and what you expected instead, how to reproduce it, and which version you run. Search the [existing issues](https://github.com/academico-sis/academico/issues) first.
- **You are not sure, you have a question, or something does not work and you cannot tell why**: start a [discussion](https://github.com/academico-sis/academico/discussions) instead, and the developers of the project will help you find out what is going on. This is also the right place if you cannot fill in the bug report form, for example because you cannot reproduce the problem or do not know which version you run. If the discussion uncovers a bug, it becomes an issue.
- **You have an idea or a need**: share it in the [Ideas](https://github.com/academico-sis/academico/discussions/categories/ideas) category of the discussions.
- **You have found a security problem**: do not post it publicly, follow the [security policy](SECURITY.md).

Do not post personal data (names, emails, phone numbers of students) or secrets in issues and discussions: remove them from screenshots and logs first.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for how to submit changes. The [documentation](docs/README.md) explains the vocabulary of the domain and the business rules behind the features, and lists open questions that make good first contributions. Notable changes are listed in [CHANGELOG.md](CHANGELOG.md).

## Open source and the hosted version

Academico is fully open source: every feature is in this repository, under the MIT license, and there is no paid edition with extra features. You can self-host it for free.

A [hosted version](https://academico-sis.github.io/www/#open-source) is also offered, for schools that prefer not to run a server. It sells the service around the software (hosting, setup, data migration, backups, updates and support), not the software itself. Even though the pricing is calculated to cover the hosting costs, the small margin that is generated from the SaaS revenue help funds the maintenance of this project.

## Hosting in production

`docker-compose.yml` is meant for development. Production runs the image built from the same `Dockerfile`, published on Docker Hub as [`academicosis/academico`](https://hub.docker.com/r/academicosis/academico). The documentation explains how to [serve several institutions from one install](docs/hosting/multi-tenancy.md), including behind Traefik, and how to [upgrade from a Backpack version](docs/hosting/upgrading-from-backpack.md) (before 2026).

## Contributors ✨

<!-- ALL-CONTRIBUTORS-BADGE:START - Do not remove or modify this section -->
[![All Contributors](https://img.shields.io/badge/all_contributors-20-orange.svg?style=flat-square)](#contributors-)
<!-- ALL-CONTRIBUTORS-BADGE:END -->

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
      <td align="center" valign="top" width="14.28%"><a href="https://pinsay.dev"><img src="https://avatars.githubusercontent.com/u/23304602?v=4&size=100" width="100px" height="100px" alt="Moamen Abdulraouf"/><br /><sub><b>Moamen Abdulraouf</b></sub></a><br /><a href="#translation-moamen-ui" title="Translation">🌍</a></td>
      <td align="center" valign="top" width="14.28%"><a href="https://noorinfotech.co.in/"><img src="https://avatars.githubusercontent.com/u/286460616?v=4&size=100" width="100px" height="100px" alt="Noor Infotech & Software Solutions"/><br /><sub><b>Noor Infotech & Software Solutions</b></sub></a><br /><a href="#translation-noor-infotech" title="Translation">🌍</a></td>
    </tr>
  </tbody>
</table>

<!-- markdownlint-restore -->
<!-- prettier-ignore-end -->

<!-- ALL-CONTRIBUTORS-LIST:END -->

This project follows the [all-contributors](https://github.com/all-contributors/all-contributors) specification. Contributions of any kind welcome!

## License

Academico is open-source software licensed under the [MIT License](LICENSE).
