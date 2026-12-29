# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html). Versions before 4.0.0 were not tagged: their entries are reconstructed from the git history, and list notable changes only.

## [Unreleased]

## [4.3.1] - 2026-12-29

This release fixes a security issue in the enrollment page of students. It only affects installs where teachers were given the `enrollments.view` permission, which they do not have by default. There are no migrations to run.

### Changed

- The sample accounts created by the test seeder have the password `academico-demo` instead of `secret`, which browsers report as found in a data breach. The administrator created by the default seeder keeps `secret`, to be changed after the first login.

### Security

- Teachers can only enroll students in their own courses from the *Enroll* page of a student, unless they have the `enrollments.edit` permission. Teachers who had been given `enrollments.view`, which they do not have by default, could enroll students in the courses of other teachers. The page now only lists the courses the user can enroll students in. Reported by [@carfeii](https://github.com/carfeii) and Ugur Celik ([@ucsurf](https://github.com/ucsurf)).

## [4.3.0] - 2026-12-28

Invoicing is made more reliable: invoices get a status, are kept as issued and canceled rather than deleted, and an enrollment can be paid in several times. Taxes are applied on each invoice line and printed on the PDF, invoices get their own permissions, given to secretaries, and scholarships can have places and a discount. The interface is also available in Arabic and Hindi.

This release fixes known vulnerabilities in the dependencies and hardens the Docker image: upgrading is recommended for all installs.

The migrations fill in the status and reference of existing invoices, drop the price categories, reset the tax rate of existing invoice lines, which was never applied, and give the invoice permissions to the roles that could check out: back up the database before upgrading.

### Added

- Arabic translation (`ar`). The student pages are shown right to left in Arabic, like the admin panel.
- Hindi translation of the interface, the validation, login, password reset and pagination messages. Hindi can be chosen in *Settings > General settings* and in the user profile, like the other languages.
- Invoices have a status: *Unpaid*, *Partially paid*, *Paid* or *Canceled*, shown and filterable in the list of invoices, and on the enrollment page. A migration computes the status of existing invoices from their lines and payments, and leaves the statuses of enrollments as they are.
- *Cancel the invoice*, on the invoice page and in the list of invoices. A canceled invoice keeps its number and its payments. The action asks for the new status of the enrollment it bills (such as *Pending*, to check it out again), and keeps the current one by default.
- Changing the status of an invoiced enrollment to *Canceled* or *Refund* offers to cancel its invoices too (on by default).
- *Add a payment* on the enrollment page, for users who can edit invoices, while its invoice is not paid in full. Payments can also be added from the invoice page, which no longer needs the edit page.
- New institutions get a default invoice type, *FAC*: the checkout could not be used without one.
- Taxes are a rate on each invoice line, with the name of the tax. Prices are given before tax; a line without tax costs its price. At checkout, each line gets the default tax, which can be changed, and the cart shows the tax it includes. Invoices show their totals before tax, each tax and the total with tax, on their page and on their PDF, and payments are checked against the total with tax. Taxes can be marked as default in *Settings > Taxes*.
- Two permissions: `invoices.view` (invoices, payments and their PDF) and `invoices.edit` (checkout, payments, cancellation). Administrators and secretaries have both. A migration gives them to the administrators and to the roles that could check out, which used to follow `enrollments.edit`, so that nobody loses access; the invoices and payments, until now for administrators only, are also shown to these roles.
- The *Enrollments can be marked as paid by hand* setting, in *Settings > Invoicing* (on by default). Off, enrollments become paid only through the payments of their invoices.
- Scholarships can have a number of places per period, with a warning when they are given beyond it, and a discount, added to the cart at checkout. The list of scholarships shows how many enrollments hold each one in the current period.
- On a public demo, the accounts listed on the login page (the `demo_accounts` setting of the demo seeder) keep their email and password, and get no password reset link, which would land in the public mailbox: a visitor could lock the others out until the next reset.
- `DB_BUSY_TIMEOUT`, `DB_JOURNAL_MODE` and `DB_SYNCHRONOUS` set the SQLite options of the same name. With several users at once, `DB_BUSY_TIMEOUT=5000`, `DB_JOURNAL_MODE=wal` and `DB_SYNCHRONOUS=normal` avoid "database is locked" errors.

### Changed

- The status of an invoice, and the paid status of its enrollments, are computed again each time a payment is added, corrected or removed. Paying in several times used to leave the enrollment pending. Canceled, transferred and refunded enrollments are never changed by a payment, and an invoice of 0 is paid.
- Amounts are added up in cents: an invoice paid to the cent could stay unpaid because of rounding errors.
- Payments can no longer exceed the total of the invoice, at checkout and afterwards.
- Checkout is only offered, and only accepted, for a pending enrollment that has no invoice that is not canceled, and that is not the enrollment in a module: canceled, transferred and refunded enrollments could be invoiced, and an enrollment could be invoiced twice.
- The checkout is validated when it is saved: an invoice could be saved without client, invoice type or payment method, which then broke the list of invoices. The cart must contain the enrollment, and manual receipt numbers are required and unique.
- The reference of an invoice is given when it is issued, and kept: switching to manual numbering, or renaming an invoice type, no longer changes the references of existing invoices. A migration stores the reference that each invoice showed until now. With automatic numbering, the year of the reference is the year of the invoice date instead of the day it was entered, and two checkouts saved at the same time can no longer get the same number.
- Invoices are kept as issued: their lines, client, type, number and date can no longer be changed. To correct an invoice, cancel it and check out the enrollment again.
- An enrollment that is on an invoice can no longer be deleted, and deleting an enrollment no longer deletes invoice lines.
- Taxes used to be separate lines, computed once when the checkout opened, on the price of the enrollment only. A migration sets the tax rate of existing lines to 0, since it was never applied: their totals do not change.
- Discounts at checkout apply to the whole line (price times quantity), and keep the tax of the line.
- The invoice PDF no longer shows the course, period and level of the enrollment, which were read when the PDF was printed and changed with the enrollment: lines show what the invoice kept.
- The scholarships can be managed before the first one exists: their page was hidden until then, so no institution could create one.
- The administrator account created by the seeders is now `admin@academico.test` (password `secret`), like the other sample accounts, instead of a personal address. Databases seeded before keep their account and its address.

### Removed

- Deleting invoices, and the *Invoices can be deleted* setting: deleting an invoice left its enrollment paid, lost its payments and gave its number to the next invoice. Cancel the invoice instead.
- The *Add tax* action of the checkout: taxes are chosen on each line.
- The final price of invoice lines (`final_price`), a copy of their price that nothing read: a migration drops the column.
- Unused payment helpers of enrollments: `markAsPaid()`, `markAsUnpaid()`, `isPaid()`, and the balance and total paid of an enrollment.
- The unused `has_book_for_course` attribute of enrollments.
- Price categories: the prices B and C of courses, the category of students and the *Price categories* setting, made for a single institution. When the setting was on, a migration stores the price of the student's category on each enrollment that followed it, so that its price does not change.

### Security

- Updated the PHP dependencies, which fixes the 61 security advisories known for those of 4.2.0, one of them critical (`symfony/psr-http-message-bridge`) and 12 high (among others in Symfony, Guzzle, `openspout/openspout` and `kirschbaum-development/eloquent-power-joins`). The Docker image is updated to PHP 8.5.14 and FrankenPHP 1.14.3.
- Image uploads (logo, certificate signature and background, student photos) refuse SVG files, which can run scripts when opened.
- The Docker image ships its own Caddyfile: the default one of FrankenPHP, with the same environment variables, that only runs `public/index.php`. It used to run any PHP file under `public/`, including `public/storage`, where uploaded files are served; uploaded files also get `Content-Security-Policy: script-src 'none'` and `X-Content-Type-Options: nosniff`. Installs that mount their own Caddyfile are not affected.
- The Docker image uses the production `php.ini` of PHP. It had none, so PHP ran with its built-in defaults, which display errors (`display_errors`) and announce PHP in the response headers (`expose_php`).

## [4.2.0] - 2026-12-05

More features inherited from the Backpack versions are removed, and invoices are generated with mPDF. The migrations drop the data that the removed features held: back up the database before upgrading.

### Added

- Two settings, in *Settings > General settings > Features*, choose whether enrollments and invoices can be deleted for good. Both are on, as before. When enrollments cannot be deleted, staff change their status to Canceled, Transferred or Refund instead, and students who have enrollments cannot be deleted either. When invoices cannot be deleted, invoices are kept once issued, and so are the enrollments they bill, since deleting an enrollment deletes its invoice lines.

### Changed

- The "Cancel enrollment" button of the enrollment page is now "Delete", since it deleted the enrollment rather than giving it the Canceled status. Its confirmation explains that the deletion cannot be undone, and that changing the status keeps a record of the enrollment. It now requires the permission to delete enrollments (`enrollments.delete`) instead of the permission to edit them, so secretaries no longer see it.
- Deleting an enrollment, from its page, from the list or by deleting the student, always deletes its module enrollments, the attendance of the student in the course and its invoice lines, with the invoices left without lines. Deleting it from the list used to leave its attendance and module enrollments behind, and deleting the student left the invoice lines of their enrollments.
- A result comment can only be written once a result is given. Writing a comment used to give the student the *pass* result, and send them the result email, when they had no result yet. Removing a result now also removes its comment.
- Invoices are generated with mPDF, like certificates, instead of the `laraveldaily/laravel-invoices` package, which was GPL-licensed and brought a second PDF engine (dompdf). The invoice footer from the settings is now printed at the bottom of each page with the page numbers, line descriptions are shown on separate lines instead of with literal `<br>` tags, notes and comments keep their line breaks, and amounts use the separators of the institution's language. The invoice number printed on the PDF is now the reference shown in the panel and used in the file name (for example `FA26-7`, or the receipt number with manual numbering) instead of the `FA26.00007` format of the package.

### Removed

- Four settings that had no effect: *Teachers can edit the results of their students*, *Teachers can view room calendars*, *Include takings in reports* and *Adding a scholarship marks the enrollment as paid*. Teachers still give results in their own courses, and the calendars still follow the `calendars.view` permission.
- The *Evaluation ready* checkbox of courses, and the *Evaluation complete* column of the list of courses, which had no other effect.
- The cached copy of the internal report, built every night by `academico:build-report`, which no report read: the reports compute their figures from the current data when they are opened. A migration drops the `cached_reports` table, and the command is removed.
- Scheduled payments (installments of an enrollment, each invoiced on its own), inherited from the Backpack versions, and the *Scheduled payments* setting. They could no longer be created or checked out since 4.0.0: an enrollment paid in several times is one invoice that receives several payments. A migration drops the `scheduled_payments` table and the setting, and detaches the invoice lines that billed an installment: these invoices keep their lines, amounts and payments. Export the `scheduled_payments` table before upgrading if you still need the due dates of pending installments.
- Coupons, which could be defined in the settings but were never used by the checkout. A migration drops the `coupons` table. Use discounts instead.
- The "amount in words" and "pay until" lines of invoices. The payment deadline was always the invoice date plus 7 days, whatever the institution's terms.
- `config/invoices.php` and the `lang/vendor/invoices` translations.

## [4.1.0] - 2026-12-04

More features inherited from the Backpack version are removed from the core application. The migrations drop the data they held: back up the database before upgrading.

### Removed

- The monthly report, which emailed the hours of each teacher on the 20th of the month, and the external courses report, which emailed a billing summary of each partner's classes on a day of the month, with their settings, the report day of partners and the `academico:monthly-report` and `academico:external-courses-report` commands. A migration drops `partners.send_report_on` and removes their settings.
- The banking information of students (IBAN and BIC) and the "Collect student banking information" setting. A migration drops the `iban` and `bic` columns of the `students` table.
- The Members module: its page, its setting in the Modules section of the settings, and the `members` table, which a migration drops with the members it holds. Export them first if you need to keep them.

## [4.0.0] - 2026-12-04

The Filament version: Academico is rewritten with Filament instead of Backpack for Laravel. It starts from the database structure of the Backpack versions, but features that were developed for specific institutions, or that nothing used anymore, are removed from the core application, with the tables and columns that held their data (see Removed). Back up the database and files, and read [Upgrading from a Backpack version](docs/hosting/upgrading-from-backpack.md), before running the migrations on a Backpack install.

### Added

- Development Docker image and entrypoint: `docker compose up` now installs PHP and Node dependencies, creates `.env`, generates the application key and runs the migrations. Nothing but Docker is needed on the host.
- `assets` Compose service that builds the frontend assets and rebuilds them on change.
- `APP_PORT` and `FORWARD_DB_PORT` variables to change the ports published by Docker Compose.
- Continuous integration: tests, code style check and production image build on every pull request.
- Versioned Docker images are published when a `v*` tag is pushed.
- `LICENSE`, `SECURITY.md`, `CONTRIBUTING.md`, issue forms and a pull request template.
- A "General settings" page in the Settings area to edit the institution settings: name, address, contact details and logo, language, timezone, currency, notifications, features, registration and invoicing. The logo is shown in the panel, on the student pages and on invoices.
- Certificates, result sheets and course results as PDF documents, in the institution language. They can be downloaded from the enrollment, course and grades pages and from the teacher dashboard. Certificates are disabled by default; their title, text (with placeholders such as `{student}`, `{course}` and `{hours}`), place, signer, signature and background image are set in the Certificates tab of the settings.
- **Multi-tenancy:** one install can serve several institutions, each with its own database, files and domains, using `spatie/laravel-multitenancy`. The institution is found from the host name of the request, and its settings, language, URL, files, cache and permissions are switched accordingly. Queued jobs run for the institution that queued them. Host names that match no institution get a 404. A single-institution install keeps one database and works as before: a migration adds the `tenants` and `tenant_domains` tables to it and registers it as its only tenant, which answers on any host name. To serve several institutions, set `LANDLORD_DB_DATABASE` to a separate landlord database (see `.env.example`).
- Commands to run several institutions: `academico:tenant:create` creates an institution with its database (named after `TENANCY_DATABASE_PREFIX` and the institution), files folder, domain and first administrator, who receives a link to choose a password; `academico:tenant:domain` adds, makes primary or removes a domain; `academico:tenant:list` lists the institutions; `academico:migrate` runs the migrations of the landlord database and of every institution after an upgrade. The README explains the setup.
- A MariaDB job in continuous integration: it runs the migrations (and rolls back the latest ones) for a single institution, creates two institutions with the tenant commands, runs the queue worker, and checks that web requests reach the institution of their host name.
- The README shows how to run several institutions behind Traefik: one web container, one scheduler and one worker for all institutions, with the routes of their domains in a Traefik file provider configuration.
- Error reports sent to Sentry carry the ID of the institution.
- The login page can list demo accounts, with a button that fills the form. The sample data (`TestSeeder`) lists an administrator, a secretary, a teacher and a student (password `secret`), and names the institution after its tenant in a multi-tenant install. Other installs list no account.
- On a demo install, the login page warns visitors that what they enter is public and must not include real names or email addresses. With `DEMO_MAILBOX_URL` set, it also links the public mailbox where the emails of the demo are caught (such as Mailpit).

### Changed

- Upgraded `spatie/laravel-activitylog` to v5. A migration moves the tracked changes of existing activities from `properties` to the new `attribute_changes` column and drops the unused `batch_uuid` column. The `ACTIVITY_LOGGER_ENABLED` variable is still honoured, `ACTIVITYLOG_ENABLED` takes precedence.
- Upgraded `spatie/laravel-permission` to v8, `laravel/tinker` to v3, `phpunit/phpunit` to v13 and `concurrently` to v10 (requires Node.js 22).
- The test suite always uses the in-memory SQLite database, even when `DB_*` environment variables are set. Previously, running the tests inside the Docker container wiped the development database.
- Course changes now only apply to the class sessions from a date chosen in the course form (today by default): earlier sessions keep their date, time, teacher and room, and sessions with recorded attendance are never deleted. Sessions given to a substitute, moved to another room or renamed keep these changes. A warning lists the sessions left outside the course dates.
- A class session on a day the teacher is on leave is now created without teacher (waiting for a substitute) instead of not being created.
- `academico:resync-coursetimes` creates the missing sessions and deletes those outside the schedule, but no longer deletes sessions with attendance or sessions added by hand.
- **Institution settings are no longer read from `.env`.** They are stored in the database and edited in Settings > General settings, so after upgrading, enter them again there. This covers the `COMPANY_*`, `CURRENCY_*`, `SEND_EMAILS_FOR_*`, `INCLUDE_TAKINGS_IN_REPORTS`, `MANAGER_EMAIL`, `REPORTS_EMAIL`, `SECRETARY_EMAIL`, `COURSES_TIMEZONE`, `PARTNERSHIP_ALERTS`, `EXTERNAL_COURSES_*`, `MONTHLY_REPORT`, `TEACHERS_CAN_*`, `ATTENDANCE_REPORTS_ENABLED`, `REGISTRATION_PICTURE_*`, `ENSURE_EMAIL_UNICITY`, `ACCOUNTING_ENABLED`, `ALLOW_SCHEDULED_PAYMENTS`, `INVOICE_NUMBERING`, `PRICE_CATEGORIES_ENABLED` and `MEMBERS_ENABLED` variables. The institution name is also used as application name and mail sender name.
- The institution language is set in the settings (English by default) and no longer follows `APP_LOCALE`. It is used by queued jobs and scheduled tasks, by the documents, and for visitors whose browser asks for no supported language (they previously got the first supported language).
- The `config` table (current and enrollment periods, report start periods, invoice footer) is moved into the new `settings` table by a migration.
- Scheduled tasks that depend on a setting (monthly report, external courses report) are always registered and check the setting when they run, so changing it takes effect without restarting the scheduler.
- **Email addresses are unique, and usernames are removed.** Users log in with their email address. The registration, student and teacher forms refuse an address that another user already has, and the "Refuse an email address that is already registered" setting is removed. Students can still be created without an email address. A migration adds a unique index on `users.email` and drops `users.username`. It stops if several users share an email address: run `php artisan academico:deduplicate-emails` to list them, then change them, or run the command again with `--fix` to keep each address on its oldest account and change the others to `name+ID@domain`. Then run the migrations again.
- The grade and skill evaluation buttons of the enrollment page are shown to users who can edit the grades of the course (`evaluation.edit`), instead of to administrators only.
- **Scheduled tasks run at their time in the institution timezone** (the Timezone setting) instead of UTC: the period check and the monthly report at midnight, the external courses report at 03:15 (previously 02:10 UTC), the report cache at 05:15 and the attendance reminders at 08:15. They are Artisan commands that can also be run by hand: `academico:check-periods`, `academico:monthly-report`, `academico:external-courses-report`, `academico:build-report` and `academico:attendance-reminders`. The scheduler still needs `php artisan schedule:run` every minute. The external courses report also uses the date in the institution timezone to find the partners whose report day is today.
- Private files (student photos, certificate signatures) are served under `/private/` instead of `/storage/`. Files of the public disk that are not under the `public/storage` link, such as those of other institutions, are served by the application.
- Scheduled tasks run for each institution, at its time and in its timezone. A failure for one institution is reported and the others still run. Each task accepts `--tenant` to run for some institutions only.
- The database queue, job batches, failed jobs and the database cache use the landlord connection, shared by all institutions (`DB_QUEUE_CONNECTION` and `DB_CACHE_CONNECTION` can still change it). For a single institution, this is the same database as before. Queued jobs are now dispatched once the database transaction that queued them is committed.
- The sample data (`TestSeeder`) covers several school years: four terms a year from three years ago up to the next term, the CEFR levels (A1.1 to C2) with their books, skills and grades, growing enrollments, results, attendance, teacher leaves and partner courses, so that every report has data to compare. It runs in a few seconds.
- The reference data (enrollment statuses, results, attendance and leave types, campuses…) is seeded in the institution language, with Portuguese values added. These names are stored in a single language: previously the seeder kept the last language of each list, so a French interface showed "PAYÉ" next to "PRESENT" and "PASS".

### Fixed

- Missing and wrong translations in French, Spanish and Portuguese: labels that Filament built from English field and relation names (such as "Enrollments" on the student page), Laravel's validation, login, password reset and pagination messages, recent Filament strings ("No results", "Loading..."), dates with English month names, missing keys and typos. A test now checks that every translation key used in the code exists in every language.
- The year totals of the external courses report always showed 0 partnerships. They now count each partner of the year once.
- The development container trusts the bind-mounted checkout, so startup no longer reports a fatal Git "dubious ownership" error.
- The seeded attendance types now have a color, so each series of the attendance reports is displayed in a different color instead of the grey fallback.
- The taught and sold hours of the reports counted 0 hours for courses without a remote volume (or without an in-person volume).
- Creating a teacher or a student with the same first and last name as an existing user failed with a server error.
- Enrolling a student, from the student or from the course, now enrolls them in the submodules of the course, and refuses duplicate enrollments and courses without spots left. Changing the course of an enrollment also refuses full courses. Enrollments no longer store the course price, so they follow the student's price category.
- A course can no longer end before it starts, and a time slot can no longer end before it begins: such courses were saved without any class.
- Deleting a course that has enrollments failed with a server error. The delete button is now disabled with an explanation, and the bulk delete skips these courses.
- Birthdates in the future and negative weekly hours for teachers are refused.
- Saving a course, even without any change, deleted and re-created all its class sessions, with their attendance. Changing the course dates or weekly schedule did the same, and the re-created sessions could keep the previous dates.
- Changing the teacher, room or name of a course rewrote every session of the course, including past sessions (whose hours moved to the new teacher) and sessions given to a substitute.
- Assigning a teacher on leave to a class session failed with a server error. The event form now refuses it.
- An existing leave could not be edited, and deleting or moving a leave did not give the sessions of that day back to the teacher.
- The sample data (`TestSeeder`) created class sessions that did not match the course schedules.
- Invoices printed hard-coded Spanish labels for the course and the customer details, and the bulk invoice download email was only in French. Both are now translated.
- Teachers could not open the attendance pages of their own classes and courses, nor the skill evaluation page of their own courses, and nothing linked to these pages. The teacher dashboard now links each pending class to its attendance page, and each course to its attendance, grades and skills pages. Attendance can only be recorded for students enrolled in the course.
- Invoices were printed in the language of the user who downloaded them. They are now printed in the institution language, like certificates. The month of the monthly report is also named in the institution language.
- Password reset links could not be sent, because the table holding the reset tokens had been renamed back to its former name. A migration restores the `password_reset_tokens` table.
- Teachers were reminded of their classes without attendance only when the absence emails to students were turned on. The reminders have their own setting in the Notifications tab of the settings, which a migration turns on where the absence emails were on.
- Failed queued jobs could not be recorded, because the `failed_jobs` table had no `uuid` column. A migration adds it.

### Security

- Upgraded Filament from 5.2 to 5.10.2, which fixes several security advisories (XSS in image columns and summarizers, unauthenticated uploads on auth pages, attach/associate scope, multi-factor authentication). The custom login page now relies on Filament's authentication, so it gets the timing-safe login and no longer reveals whether the password of an account without panel access is valid.
- Users who can view courses, events, periods, partners, external courses, enrollments, students, teachers or leaves can no longer create, edit or delete them without the matching permission (`courses.edit`, `courses.delete`, `enrollments.edit`, `enrollments.delete`, `hr.manage`). ([GHSA-w76j-4qgr-3r9f](https://github.com/academico-sis/academico/security/advisories/GHSA-w76j-4qgr-3r9f))
- The resources of the Settings cluster are restricted to administrators: they were reachable by URL by any user with panel access, including teachers.
- The grade and skill evaluation pages check that the enrollment belongs to the course before saving grades, results, comments or skill evaluations, and their course and read-only state can no longer be changed by the client. ([GHSA-x47v-xg6f-42xj](https://github.com/academico-sis/academico/security/advisories/GHSA-x47v-xg6f-42xj))
- The registration form only validated the step shown when it was submitted, and the browser could change that step, or turn off the mandatory picture and the acceptance of the terms and rules. It now validates every step on submission, and its steps and settings can no longer be changed from the browser.
- The student dashboard and account pages were open to every logged-in user, and saving the personal information there gave teachers and staff a student record, after which they were treated as students. These pages are now restricted to students, and the forced profile update can no longer be skipped from the browser.
- Passwords must have at least 8 characters (previously 6) at registration, in the student account and when resetting a password. Students must enter their current password to change it.
- Users who could view enrollments could also change their price, status and course, cancel them, attach or detach scholarships, and edit or delete any comment. These actions now require `enrollments.edit`. Comments can be added by users who can edit the enrollment or the student, and changed or deleted by their author or by users with the `comments.edit` permission (administrators by default). Setting the current or enrollment period requires `courses.edit`.
- The dashboard widgets were shown to every user of the panel, so teachers and viewers saw the enrollment and student figures and the classes of every teacher. The figures now require `enrollments.view`, the daily classes `calendars.view` and the period information `courses.view`.
- **Student photos are private.** They were stored on the public disk, where anyone could download them without logging in, at addresses built from sequential numbers. Photos are now stored on the private disk and shown through links that expire after 30 minutes. After upgrading, run `php artisan academico:move-student-photos` to move the existing photos to the private disk.
- **The `X-Forwarded-*` headers are only trusted from the proxies listed in the new `TRUSTED_PROXIES` variable.** They were trusted from any client, so anyone reaching the application directly could fake their IP address, for example to get around the registration rate limit. Behind a reverse proxy or load balancer, set `TRUSTED_PROXIES` to its addresses, or to `*` if the application cannot be reached without it, otherwise links may use HTTP instead of HTTPS.
- Session cookies are only sent over HTTPS when `APP_URL` starts with `https://`. `SESSION_SECURE_COOKIE` still overrides this.
- The production Docker image runs as `www-data` instead of root, and its base images are pinned to exact versions, which Dependabot now updates. Volumes mounted on `/app/storage` must be writable by `www-data` (UID 33). Local logs, sessions, caches and uploads are no longer copied into images built from a working copy.

### Removed

- The unused `.env.docker` file.
- The `8443` port mapping from Docker Compose (HTTPS is disabled in the development Caddyfile).
- The Ecuasolutions accounting integration and the invoicing drivers (`INVOICING_SYSTEM`, `ECUASOLUTIONS_*`), with the "send to accounting" option of the checkout and its retry action. Receipt numbers can still be entered at checkout when invoice numbering is manual.
- The MailerLite integration (`EXTERNAL_MAILING_ENABLED`, `MAILING_SYSTEM`, `MAILERLITE_API_KEY`, `*_MAILING_LIST_ID`) and the `mailerlite/mailerlite-api-v2-php-sdk` package.
- The enrollment sheet (`ENROLLMENT_SHEET_STYLE`), which was only implemented for one school, and the `phpoffice/phpword` package.
- The school-specific certificate templates (`CERTIFICATES_STYLE`, `CERTIFICATES_SIG_*`). They were not reachable from the interface.
- The hook for a custom login view.
- The unused `books_module`, `admin_email`, `allowed_blank_fields`, `app_url`, `sentry_laravel_dsn` and `languages` keys of `config/academico.php`, with the `BOOKS_MODULE_ENABLED`, `ADMIN_EMAIL` and `ALLOWED_EMPTY_INVOICE_FIELDS` variables.
- Partnership contracts: their start and end dates, tacit renewal, the expiry alerts and their setting, and the Partnerships report. Partners remain as the institutions of external courses, with the day their monthly report is sent. A migration drops the `started_on`, `expired_on`, `auto_renewal` and `last_alert_sent_at` columns of the `partners` table.
- The bulk invoice download (a zip archive sent by email), which nothing triggered.
- The unused `maatwebsite/excel` and `laravel/sail` packages.
- Unused code inherited from the Backpack version: events without listeners, traits and model methods.
- A migration drops unused tables (`lead_types`, `remote_events`, `schedule_presets`, `titles`) and columns (`lms_id` of `courses`, `levels`, `rhythms` and `users`, `courses.sync_to_lms`, `users.api_token`, `users.preferred_course_view`, `students.lead_type_id`, `students.how_did_you_know_us`, `enrollments.invoice_id` and `invoices.company_id`).
- The `leads.manage` and `student.edit` permissions, which nothing checked. A migration removes them; editing students still requires `enrollments.edit`.

## [3.0.0] - 2019-11-12

The interface is rebuilt on Backpack for Laravel 4 and its CoreUI theme, with Laravel 6. Version 3 then followed Laravel and Backpack upgrades until 2025.

### Added

- **Courses and calendars:** a new courses list, custom course colors in the calendars, course times edited in the course form, remote hours on courses, course cloning, filters by date, and no classes created on the days a teacher is on leave. Teachers can be allowed to view room calendars.
- **Attendance:** an overview of the attendance status of courses, the attendance ratio of each student, the number of absences in the notification emails, attendance editing from the student page, and attendance statistics.
- **Grades and certificates:** a course evaluation screen, evaluation presets, a bulk import of skills, certificates that require an approved course, and a customizable signature on certificates.
- **Students:** a student details page with their attendance, phone numbers and contacts, institutions, profile pictures (optional or mandatory at registration), gender, an age filter, more personal fields, and unsubscribing a student from the enrollment counts.
- **Invoicing:** invoices and payments stored in the application, prices stored in cents, a configurable currency, invoice series and numbering modes, invoices without enrollments, per-product discounts, administrative fees, price categories, editable invoices, scheduled payments, an "enrollments only" mode that computes the balance of each enrollment, and PDF invoices with comments.
- **Reports:** HR reports for a custom period with remote hours, statistics per level and rhythm, by year, and by gender, reports generated asynchronously and cached, a custom order and the archiving of periods, and reports for users who have the permissions without being administrators.
- **Users and settings:** an interface translated into several languages, with a language switcher and a configurable default language, the activity log of the main models, login with a username, a demo login page and a viewer role.
- **Integrations:** a synchronization with an LMS (Apolearn) and the export of an enrollment sheet. Several integrations were developed for specific institutions, and the Filament version removes them.
- Continuous integration, a test suite, Laravel Sail and Laravel Pint.

### Changed

- Upgraded to Laravel 7 and Backpack 4.1 (2020), Laravel 8 (2020), PHP 8.0 (2021), Laravel 9 and Backpack 5 (2022), and Laravel 10 (2024).
- Users, students and teachers share the same ID.
- The accounting and mailing integrations are moved behind drivers, so that institutions can use other systems.
- Soft deletes are dropped where they were not needed, so that foreign key constraints protect the data.

### Removed

- Client-specific features and fields, which were taken out of the main branch (2020).
- The Moodle login.
- The leads feature, disabled in 2022.

## [2.0.0] - 2019-02-08

Academico is rewritten with Laravel 5.7 and Backpack for Laravel 3. This is the first version in this repository.

### Added

- Periods, courses (with child courses), rooms, teachers, students and enrollments, with enrollment from the course and attendance pages.
- Room and teacher calendars, and classes (events) that follow the course schedule.
- Attendance with justifications and attendance policies, absence notifications, and attendance reminders to teachers. Courses or classes can be exempted from attendance.
- Results, skills evaluation and the export of the syllabus.
- Comments on students and enrollments, some of which call for an action.
- Teacher leaves, which remove their classes, and an HR dashboard.
- Leads and their statuses.
- External courses with their partner institutions and hourly prices.
- A cart to bill enrollments and fees, with payments, and invoices sent to an external accounting system.
- Reports, statistics and exports.
- A new student registration form (2019).
- A synchronization of students with a mailing list (MailerLite), a Moodle login and an API.

## [1.0.0] - 2016

The first version of Academico, built with CodeIgniter. It is not part of this repository.

[Unreleased]: https://github.com/academico-sis/academico/compare/v4.3.1...HEAD
[4.3.1]: https://github.com/academico-sis/academico/compare/v4.3.0...v4.3.1
[4.3.0]: https://github.com/academico-sis/academico/compare/v4.2.0...v4.3.0
[4.2.0]: https://github.com/academico-sis/academico/compare/v4.1.0...v4.2.0
[4.1.0]: https://github.com/academico-sis/academico/compare/v4.0.0...v4.1.0
[4.0.0]: https://github.com/academico-sis/academico/releases/tag/v4.0.0
