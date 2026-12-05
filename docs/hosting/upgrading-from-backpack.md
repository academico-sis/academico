# Upgrading from a Backpack version

The Filament version keeps the database structure of the Backpack versions: courses, students, enrollments, attendance, grades and invoices are stored in the same tables, and the migrations upgrade an existing database in place. It is not a drop-in replacement, though. Some features of the Backpack versions are deprecated and removed from the Filament version, together with the tables, columns and settings that held their data:

- Features that were developed for specific institutions, such as their accounting and mailing integrations, enrollment sheets and certificate templates, are no longer part of the core application.
- Features that nothing used anymore, or that the Filament version handles differently, are removed with their data.

The **Removed** sections of the [changelog](https://github.com/academico-sis/academico/blob/main/CHANGELOG.md) list them, release by release, with the columns and tables that the migrations drop. Their data is deleted for good when the migrations run.

Proceed with caution when moving an old (pre-2026) Backpack install to the Filament version:

1. Back up the database and the uploaded files.
2. Read the Removed and Changed sections of the changelog, and export the data you still need from the columns and tables that are dropped.
3. Run the migrations on a copy of the database first (`php artisan academico:migrate`), and check the result in the application before upgrading the real install. Some migrations stop with an explanation when the data needs a decision first, for example when several users share an email address (see `php artisan academico:deduplicate-emails`).

