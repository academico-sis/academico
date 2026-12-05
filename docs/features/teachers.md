# Teacher leaves and hours

Academico records the days when teachers do not teach, makes their classes wait for a substitute, and compares the hours each teacher should teach with the hours they are actually scheduled for.

## The need

Teachers are often paid by the hour, and their schedule changes during the period: holidays, sick days, a colleague to replace. At the end of the month or the period, the director needs to know how many hours each teacher actually taught, and the secretary needs to see, day by day, which classes have no teacher.

## Leaves

- A leave is one day, for one teacher, with a type: *national holiday*, *leave*, *special*, *recovery* or *sick leave*. The types can be changed in the settings.
- Leaves are created in *Organization > Leaves*, for one or several teachers at once, over a range of dates: Academico creates one leave per teacher and per day. This is how a national holiday is recorded for every teacher.
- The sessions of the teacher on that day lose their teacher and wait for a substitute. The secretary then gives each session to another teacher, or leaves it without teacher.
- Deleting a leave, or moving it to another day, gives the unassigned sessions of the teacher's courses on that day back to the teacher.

See [Course sessions](course-sessions.md) for how leaves and course changes work together.

## Hours

The *HR dashboard* (permission `hr.view`) shows, for each teacher, over a period or a range of dates:

| Column | What it counts |
|---|---|
| Planned hours, in person and remote | The volume of the teacher's courses in the period, as entered in each course. Modules are counted, parent courses are not, so that hours are not counted twice. |
| Scheduled hours, in person | The length of the sessions the teacher is assigned to in the range of dates. Sessions taken over from a colleague are counted; sessions without teacher are not. |
| Scheduled hours, remote | The remote volume of the teacher's courses, spread evenly over the weeks of each course, for the weeks in the range of dates. |
| Leave days | The days of leave in the range of dates. |

The difference between planned and scheduled hours shows the classes lost to leaves, holidays or schedule changes, and those taken over from colleagues.

Teachers see their own scheduled hours for the current period on their dashboard.

## Rules

- **A teacher has at most one leave per day.** A second leave on the same day is not saved.
- **Scheduled hours follow the sessions, not the course.** A session given to a substitute counts for the substitute, so that each teacher is credited with the hours they taught.
- **Remote hours have no sessions.** Remote work is described by a volume per course, not by dated sessions, so it is spread evenly over the duration of the course.

## Open questions

- A teacher who takes a leave on a day when they replace a colleague loses the substitution. See [Course sessions](course-sessions.md#open-questions).
- Scheduled hours count every session in the range, past and future, with or without attendance: they are the hours planned in the calendar, not the hours confirmed as taught.
- Academico has no notion of a teacher's contract or hourly rate: comparing hours with a contract, or computing pay, is done outside.

## In the code

- `App\Models\Leave`: one leave per day, and the sessions of the teacher on that day.
- `App\Filament\Resources\Leaves\Pages\CreateLeave`: leaves for several teachers and days.
- `App\Models\Teacher::plannedHoursInPeriod()` and `plannedRemoteHoursInPeriod()`.
- `App\Filament\Pages\HrDashboard`, `App\Filament\Pages\TeacherDashboard`.
- Tests: `tests/Unit/LeaveTest.php`, `tests/Feature/HrDashboardTest.php`.
