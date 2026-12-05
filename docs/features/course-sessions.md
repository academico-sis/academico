# Course sessions

Academico creates the sessions (classes) of a course from its dates and weekly time slots, and keeps them up to date when the course changes or when its teacher takes a leave. Attendance is taken for each session, and the calendars, the teacher dashboard and the hours of the teachers are computed from them.

## The need

A course is planned once, at the start of the period: "Monday and Wednesday, 6 to 8 pm, from September to December, with this teacher, in this room". But plans change during the term: the teacher changes, a holiday moves a class, the course is extended, a room becomes unavailable. The secretary has to make these changes without losing what already happened: the attendance taken, the hours taught by each teacher.

## How it works

- Each [time slot](../glossary.md#courses) of the course creates one session per matching day between the start and the end date of the course, with the teacher and the room of the course.
- When the course is edited, the form asks from which date the changes apply to the sessions: today by default. Changes of dates, time slots, teacher, room and attendance exemption only affect the sessions from that date.
- Sessions can also be changed one by one: given to a substitute, moved to another room, renamed.
- When a teacher takes a [leave](../glossary.md#teachers), their sessions on that day lose their teacher and wait for a substitute.

## Rules

- **Past sessions are history.** Sessions before the date chosen in the form keep their date, time, teacher and room, so that the hours taught and the attendance of the past stay true.
- **Sessions with attendance are never deleted.** Shortening a course, removing a time slot or moving it to another day deletes the upcoming sessions that have no attendance only. Attendance is evidence that a class took place.
- **Changes made by hand win over the course.** When the teacher or room of the course changes, only the sessions that still had the previous teacher or room, or none, follow. A session already given to a substitute or moved to another room keeps it.
- **Only the time changed: the sessions stay.** When a time slot keeps its day but changes its hours, the upcoming sessions keep their date and their attendance, and only their times change. When it moves to another day, its upcoming sessions are deleted and created again on the new day.
- **Renaming the course renames its sessions**, except the sessions that were renamed by hand.
- **A session still takes place when the teacher is on leave.** It is created or kept without teacher, instead of being deleted, so that the school sees that it needs a substitute.
- **A teacher has at most one leave per day.** Deleting a leave, or moving it to another day, gives the unassigned sessions of the teacher's courses on that day back to the teacher.

## Edge cases

- When the dates of a course are shortened, sessions with attendance can remain outside the new dates. The course form shows a warning that lists them.
- When a time slot is removed, its past sessions are kept as standalone sessions, with their attendance.
- `php artisan academico:resync-coursetimes {course_ids*}` rebuilds the sessions of some courses from their schedule: it creates the missing sessions and deletes those outside the schedule, but never deletes sessions with attendance. Sessions added by hand are not linked to a time slot, so they are left alone.

## Decisions

- **Applying the changes from a chosen date, rather than to every session.** Before 4.0.0, a change of the course applied to all its sessions, including those of the past. See the 4.0.0 entry of the [changelog](https://github.com/academico-sis/academico/blob/main/CHANGELOG.md).
- **Creating sessions without teacher on a leave day, rather than not creating them.** Before 4.0.0, no session was created on a day the teacher was on leave, so the class did not appear anywhere and no substitute could be assigned to it.

## Open questions

- A teacher who takes a leave on a day when they replace a colleague loses that substitution: the session waits for a substitute again, and deleting the leave only gives back the sessions of the teacher's own courses.
- National holidays are recorded as a leave of each teacher, which makes their sessions wait for a substitute. Academico has no holiday for the whole institution, which would cancel or move the sessions of every course on that day.

## In the code

- `App\Services\CourseEventScheduler`: applies the changes of a course and of its time slots to its sessions.
- `App\Models\CourseTime`, `App\Models\Event` and `App\Models\Leave`: their model events call the scheduler and handle leaves.
- `App\Filament\Resources\Courses\Pages\EditCourse`: the date from which the changes apply.
- Tests: `tests/Feature/CourseEventSchedulerTest.php`, `tests/Unit/LeaveTest.php`.
