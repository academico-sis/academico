# Attendance

Teachers record, for each class, whether each student was there. Attendance tells the school who is following the course and who needs a call, and it backs up the hours taught.

## The need

Teachers take attendance quickly, at the start of the class. The school then needs to see which students miss classes, warn them and their families or employers early, and know which teachers have not taken attendance yet. Some courses, such as self-study or exam preparation, have no attendance at all.

## How it works

- Attendance is recorded per [session](../glossary.md#courses) and per student, with one of four types: *present*, *partial presence* (late or left early), *excused* or *absent*.
- Teachers take attendance from their dashboard, either for one session (all the students of the class) or for the whole course (a grid of students and sessions). Staff can also open the attendance of a student across a course.
- The teacher dashboard lists the sessions of the teacher that still have no attendance, from 20 minutes before they start, so that attendance can be taken at the beginning of the class.
- The *Attendance monitor* shows, for a period and optionally a teacher, the students with the most absences and the courses with the most sessions without attendance.

## Rules

- **Pending attendance is a past session with a student who has no record.** A session counts as pending as soon as one active student of the course has no attendance for it. The teacher dashboard and the reminders leave out the sessions and courses that are exempt from attendance; the Attendance monitor shows which courses are exempt.
- **Who can take attendance.** The teacher of the session, the teacher of the course, and users with the `attendance.edit` permission (secretaries, by default). A substitute can take the attendance of the sessions they teach.
- **The attendance ratio counts a partial presence as 75% of a presence.** Excused and absent count as not present.
- **The Attendance monitor counts excused and absent sessions together as absences**, because both are classes the student missed.
- **Late students are excused for the past.** A student enrolled after the course started is recorded as *excused* for the sessions that already took place. See [Enrollments](enrollments.md#rules).

## Notifications

Both are off by default, and turned on in *Settings > Notifications*.

- **Absence emails.** When a student is marked absent, Academico waits 30 minutes, then emails the student if they are still marked absent, with a copy to their contacts, the teacher of the session and the addresses listed in the settings. The delay lets the teacher correct a mistake without sending an email. Partial presence and excused do not send any email.
- **Reminders to teachers.** Every morning at 8:15, in the institution timezone, Academico emails each teacher the list of their sessions of the current period that still have no attendance a day after they took place.

## Edge cases

- When an enrollment is moved to another course or cancelled, the attendance of the student in the previous course is deleted. See [Enrollments](enrollments.md).
- Sessions with attendance are never deleted when the schedule of a course changes. See [Course sessions](course-sessions.md#rules).
- The *Attendance monitor* needs the `reports.view` permission, which secretaries do not have by default.

## Open questions

- Absence emails go to every contact of the student, whatever the relationship. A school that teaches adults may want to email the employer but not the family, or nobody but the student.
- The four attendance types are fixed in the code (their IDs are used in the rules above), even though their names can be translated.

## In the code

- `App\Models\Attendance`, `App\Models\AttendanceType`.
- Pages: `App\Filament\Pages\EventAttendance` (one session), `CourseAttendance` (one course), `StudentAttendance` (one student), `AttendanceMonitor`.
- Notifications: `App\Listeners\SendAttendanceNotification` and `App\Jobs\WatchAttendance` (absence emails), `App\Console\Commands\SendAttendanceReminders` (reminders, scheduled in `routes/console.php`).
- Pending attendance: `App\Models\Teacher::events_with_pending_attendance()`, `App\Models\Period::getCoursesWithPendingAttendanceAttribute()`.
