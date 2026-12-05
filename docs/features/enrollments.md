# Enrollments

An enrollment is a student in a course. It carries the price the student pays, a status that follows the payment, the attendance and evaluation of the student in the course, and their result. The secretary handles most enrollments; teachers can enroll students in their own courses.

## The need

A school enrolls most students in a few weeks at the start of each period, often at the front desk, with a queue of people waiting. The secretary needs to find the right course quickly, see whether it still has room, take the payment, and move on. During the period, students change course, stop coming, or get a scholarship, and the figures of the school must stay right: who is enrolled, who has paid, how many students each course has.

## How it works

- Students are enrolled from the student page (*Enroll*), or from the enrollments page of a course. The list of courses shows the schedule, the teacher, the room and the number of students, filtered on the current period.
- A new enrollment is *pending*. Its price is not stored: it follows the price of the course, until someone sets a price for this enrollment.
- The checkout invoices the enrollment and records the payments; *Add a payment* records the next ones. When the invoice is fully paid, the enrollment becomes *paid*. See [Invoicing and payments](invoicing.md).
- From the enrollment page, staff can change the price, change the status, move the student to another course, delete the enrollment, add a scholarship, and add comments.

## Statuses

| Status | Meaning | Counts in statistics and takes a spot |
|---|---|---|
| Pending | Enrolled, not paid yet. | Yes |
| Paid | Paid in full. | Yes |
| Canceled | The student does not take the course. The enrollment is kept for the record. | No |
| Transferred | The student moved to another course or period. | No |
| Refund | The student was refunded. | No |

Only *pending* and *paid* enrollments are active: they count in the statistics, in the number of students of a course and in its spots, and only they are shown in the student portal. The other statuses keep a trace of what happened, and are set by hand from the enrollment page.

When an invoiced enrollment becomes *Canceled* or *Refund*, the status form offers to cancel its invoices too (on by default): nothing is owed on them any more, and their payments are kept. Turn it off when the school keeps what was paid, such as a registration fee.

## Rules

- **A student is enrolled at most once in a course.** Enrolling a student who already has an active enrollment in the course is refused, so that payments and attendance are not split between two enrollments.
- **A full course refuses new students.** A course is full when its active enrollments reach its number of spots. A course without spots, or with 0, has no limit.
- **Enrolling in a parent course enrolls the student in each module.** The enrollments in the modules (child enrollments) follow the status of the enrollment in the parent course. Statistics count the enrollment in the parent course only, so that a student is not counted once per module.
- **Late students are excused for the past.** A student enrolled after the course started is recorded as *excused* for the sessions that already took place, so that the attendance of the course has no gap and the student is not counted as absent.
- **Changing the course of an enrollment starts over.** The attendance, grades and skill evaluations of the student in the previous course are deleted, and so are the child enrollments; the student is enrolled in the modules of the new course. The status, invoices and comments of the enrollment stay, and so does a price set by hand.
- **Only active enrollments are shown to students.**

## Deleting an enrollment

The *Delete* action of the enrollment page, and the bulk deletion of the list of enrollments, delete the enrollment for good, with its child enrollments and the attendance of the student in the course. Use it for mistakes, such as a student enrolled in the wrong course before any payment. An enrollment that is on an invoice, even a canceled one, is always kept, since invoices are kept as issued. It needs the `enrollments.delete` permission (administrators, by default).

To keep a trace of a student who stopped coming or was refunded, change the status of the enrollment to *Canceled*, *Transferred* or *Refund* instead. The confirmation of the *Delete* action says so, because the two have similar names but very different effects.

Schools that must keep every enrollment, for their accounts or their reports, turn off *Enrollments can be deleted* in the [settings](../settings.md#features).

## Edge cases

- Changing the status of the enrollment in a parent course changes the status of its child enrollments too.
- Enrollments of any status, in a course or in its modules, prevent deleting the course.
- Deleting a student deletes their enrollments, as if each one was deleted on its own, and their attendance. A student can only be deleted when each of their enrollments can be.

## Open questions

- Moving a student to another course does not record them as excused for the sessions of the new course that already took place, as a new enrollment does.
- The refund itself is not recorded in Academico: refunding an enrollment cancels its invoices, but keeps their payments.

## In the code

- `App\Models\Student::enroll()` and `getEnrollmentRefusalReason()`: enrolling a student, and the reasons for a refusal.
- `App\Models\Enrollment`: statuses (`ENROLLMENT_STATUSES_TO_COUNT_IN_STATS`), price, `canBeDeleted()`, `canBeCheckedOut()`.
- Listeners: `AddPastAttendance` (late enrollments), `CleanChildrenEnrollments` and `UpdateChildrenEnrollments` (course and status changes), `DeleteEnrollmentData` (child enrollments and attendance of a deleted enrollment).
- Pages: `App\Filament\Resources\Students\Pages\EnrollStudent`, `App\Filament\Resources\Enrollments\Pages\ViewEnrollment` and `ChangeEnrollmentCourse`, `App\Filament\Resources\Courses\Pages\CourseEnrollments`.
