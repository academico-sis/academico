# Reports

The reports show how the school is doing, period after period: how many students it has, how many come back, how many hours it teaches and sells, and how attendance goes. They are meant for the director, and need the `reports.view` permission (administrators, by default).

## The need

A small school does not have an analyst. The director needs a few figures they can trust, compared with the previous periods and years: is the school growing, do students come back after their first course, which levels and rhythms fill up, which courses lose their students. They also report some of these figures to partners, funders or the board.

## The reports

| Report | What it shows |
|---|---|
| **Internal report** | For each period and each year, from the period chosen in the settings: students, enrollments, new students, retention rate, hours taught and hours sold. |
| **Courses report** | For one period: the internal courses with their number of enrollments, level, rhythm, teacher and volume. |
| **Levels & rhythms report** | For one period: the enrollments by level and by rhythm. |
| **Gender report** | For each period and year: the students by gender. |
| **External report** and **External summary** | The same figures for [external courses](../glossary.md#courses), by period and by partner. Shown when external courses are enabled. |
| **Attendance report**, **Attendance per course**, **Attendance by level & rhythm** | The attendance records by type (present, partial presence, excused, absent). Shown when *Attendance reports* is enabled in the settings. |

The *Attendance monitor* is described in [Attendance](attendance.md), and the hours of each teacher in [Teacher leaves and hours](teachers.md).

The dashboard also shows, to users who can view enrollments, the enrollments (paid and pending), students and new students of the current period.

## How the figures are counted

- **Enrollments** are the active enrollments (*pending* and *paid*) in parent courses and standalone courses: a student enrolled in a course with three modules counts once.
- **Students** are the distinct students with at least one active enrollment. A student enrolled in two courses of the period counts once.
- **New students** are the students of the period who were never enrolled in an earlier period.
- **Retention rate** (*acquisition rate* in the code) is the share of the students of the previous period who are enrolled again in this period.
- **Hours taught** are the sum of the volumes (in person and remote) of the courses of the period, without the modules, so that a course is not counted twice.
- **Hours sold** are the volume of each course multiplied by its number of active enrollments: the hours the school delivered, student by student.
- For **external courses**, the number of students, new students and enrollments are not computed from enrollments: they are entered in each external course (head count and new students), since the students of external courses are not enrolled in Academico.

## Rules

- **Reports start from a period chosen in the settings** (*Reports start from period*), to leave out older periods, such as those with incomplete data. Without it, they start from the first period. The external reports have their own starting period.
- **Figures are computed when the report is opened**, from the current data: changing an enrollment status changes the reports of its period.

## Open questions

- Every night, Academico builds a cached copy of the internal report (`academico:build-report`). The reports read the data directly and do not use this copy. The nightly job also fails when no starting period is set in the settings.
- The retention rate compares a period with the one created just before it, which is not always the same period of the previous year: schools with a summer term may prefer to compare with the same term a year earlier.

## In the code

- `App\Services\StatService`: the counts.
- `App\Models\Period`: retention rate (`getAcquisitionRateAttribute()`), new students.
- Pages: `App\Filament\Pages\InternalReport`, `CoursesReport`, `LevelsAndRhythmsReport`, `GenderReport`, `ExternalReport`, `ExternalSummaryReport`, `AttendanceReport`, `AttendanceForCourseReport`, `AttendanceByLevelAndRhythmReport`.
- Dashboard widgets: `App\Filament\Widgets\StatsOverview`, `PeriodInfo`, `DailyOverview`.
- Cached report: `App\Services\ReportService`, `App\Console\Commands\BuildCachedReport`.
