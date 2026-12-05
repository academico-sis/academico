# Features

One page per feature, written for anyone who wants to understand or change how Academico behaves: developers, designers, and people who run a school.

A feature page explains the decisions that the code does not: the need behind the feature, the rules it follows, the edge cases, and what was decided against. It is updated in the same pull request as the behaviour it describes.

## Pages

- [Course sessions](course-sessions.md): how the sessions of a course follow its schedule, its teacher and their leaves.
- [Enrollments](enrollments.md): statuses, modules, course changes and cancellations.
- [Attendance](attendance.md): taking attendance, following up absences, and the notifications.
- [Evaluation](evaluation.md): grades, skills, results, result sheets and certificates.
- [Invoicing and payments](invoicing.md): checkout, invoices, payments, invoice statuses.
- [Teacher leaves and hours](teachers.md): leaves, substitutes, and the hours of each teacher.
- [Reports](reports.md): the figures of the school, and how they are counted.

[Who does what during a term](../workflows.md) shows how these features fit together over a period.

## Template

Copy this outline to start a new page. Leave out the sections that have nothing to say.

```markdown
# Feature name

One or two sentences: what the feature does, and who uses it.

## The need

The situation in a school that the feature answers. Who has the problem, when during the term, and how they handled it before.

## How it works

The behaviour, as a user sees it. Link the words of the [glossary](../glossary.md).

## Rules

The business rules, one per bullet, each with its reason. These are the rules that a change must not break without a discussion.

## Edge cases

What happens in the less common situations, and why.

## Decisions

The options that were considered and set aside, and why. Link the issues or pull requests where they were discussed.

## Open questions

What is not settled yet. A good place to start a discussion.

## In the code

The models, services, events and tests to read first.
```
