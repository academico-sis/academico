# Academico documentation

From a technical standpoint, Academico is a simple application: most of its value lies in the decisions behind each feature, so that it fits the way schools actually work. This documentation explains these decisions, the vocabulary of the domain, and how to host the application.

## Understanding the domain

- [Glossary](glossary.md): the words used in the application and in the code (period, rhythm, session, enrollment status, scholarship...), and the roles of the people who use it.
- [Who does what during a term](workflows.md): the director, the secretary, the teacher and the student, from the planning of a period to its reports.
- [Features](features/README.md): one page per feature, with the need it answers, its business rules and edge cases, and the options that were set aside.
  - [Course sessions](features/course-sessions.md): how the class sessions of a course follow its schedule, and what happens to them when the course or the teacher's availability changes.
  - [Enrollments](features/enrollments.md): statuses, modules, course changes and cancellations.
  - [Attendance](features/attendance.md): taking attendance, following up absences, and the notifications.
  - [Evaluation](features/evaluation.md): grades, skills, results, result sheets and certificates.
  - [Invoicing and payments](features/invoicing.md): checkout, invoices, payments, price categories.
  - [Teacher leaves and hours](features/teachers.md): leaves, substitutes, and the hours of each teacher.
  - [Reports](features/reports.md): the figures of the school, and how they are counted.
- [Settings](settings.md): what each setting changes.

## Hosting Academico

The [README](https://github.com/academico-sis/academico/blob/main/README.md#getting-started) covers the development environment and the production Docker image.

- [Serving several institutions](hosting/multi-tenancy.md): one install for several schools, each with its own database, files and domains, including a Traefik setup.
- [Upgrading from a Backpack version](hosting/upgrading-from-backpack.md): moving a pre-2026 install to the current version.

## Where to start contributing

Every feature page ends with open questions: behaviours that are not settled, or that do not match what schools need. They are good starting points for a discussion or a first contribution, including for people who do not write code. Open an issue to discuss one.

## Writing documentation

- Write for someone who knows schools but not this code, or the other way around: define domain words in the [glossary](glossary.md) and link to it.
- Explain *why*: the need, the rule, the edge cases and what was decided against. The code already says *how*.
- When a pull request changes a business rule, update the page that describes it in the same pull request.
- Write in English. Translations of the documentation may come later.
- Link to files outside `docs/`, such as the changelog, with their full GitHub address: relative links to them work on GitHub but not on the published site.
- Add a new page to the `nav` of [`mkdocs.yml`](https://github.com/academico-sis/academico/blob/main/mkdocs.yml), or it is published without a place in the menu.
- Preview the site with `uvx zensical serve`. The CI builds it in strict mode, which fails on a broken link or anchor.
