# Glossary

The words used in the application, and the models that hold them in the code. Labels in the interface may differ slightly, and they are translated.

## The institution and its calendar

**Institution** (`Tenant`)
: The school that uses Academico. An install serves one institution, or several in a [multi-tenant setup](hosting/multi-tenancy.md), each with its own database, settings and files. Not to be confused with the *institution of a student*, below.

**Settings** (`Setting`)
: The name, address, logo, language, timezone, currency and enabled features of the institution. They are stored in its database and edited in *Settings > General settings*, not in `.env`.

**Year** (`Year`)
: A school year. It groups periods, for yearly totals in the reports.

**Period** (`Period`)
: A term, with a start and an end date, that belongs to a year. Every course belongs to one period. Archived periods are left out of the active periods.

**Current period**
: The period shown by default throughout the application. It is chosen in the settings; when it is not, Academico takes the period in progress or the next one.

**Enrollment period**
: The period preselected when enrolling students. It is chosen in the settings; when it is not, Academico switches to the next period once less than half of the current one remains, because students then enroll for the next term.

**Campus** (`Campus`) and **room** (`Room`)
: The sites of the institution, and the rooms of each site.

## Courses

**Course** (`Course`)
: A class taught during a period. It has a level, a rhythm, a teacher, a room, start and end dates, weekly time slots, a volume of hours (in person and remote), a number of spots, a price and an evaluation type.

**Level** (`Level`)
: The level of a course, such as A1 or B2. Skills belong to a level.

**Rhythm** (`Rhythm`)
: The pace or format of a course, such as intensive or evening classes, with a default volume of hours. Reports group courses by level and rhythm.

**Spots**
: The number of students a course can take. An empty value or 0 means no limit. Only pending and paid enrollments take a spot.

**Time slot** (`CourseTime`)
: A weekly slot of a course: a day of the week, a start time and an end time. Academico creates the sessions of the course from its time slots.

**Session**, or **class** (`Event`)
: One meeting of a course, on a given date, with a teacher and a room. Attendance is taken for each session. See [Course sessions](features/course-sessions.md).

**Unassigned session**
: A session without teacher, because the teacher is on leave that day. It waits for a substitute.

**Exempt from attendance**
: A course or session for which no attendance is expected. It is left out of the pending attendance.

**Parent course** and **modules**
: A course can be split into modules (child courses), for example when each part has its own teacher or schedule. Students enroll in the parent course, and Academico enrolls them in each module. The modules are the courses that actually meet; statistics count the enrollment in the parent course only.

**External course** and **partner** (`Partner`)
: A course given for another organisation, the partner, under an agreement with a start and an expiry date. External courses have an hourly price and are reported separately. They are only shown when the feature is enabled in the settings.

**Books** (`Book`)
: The material of a course. Students can hold a book, with a code and an expiry date, and the enrollment shows whether they have the books of their course.

## Students and enrollments

**Student** (`Student`)
: A person who enrolls in courses. A student is a user: the `Student` and its `User` share the same ID. Students have their own portal, where they can register and see their courses and results.

**Contact** (`Contact`)
: Another person linked to a student, such as a parent or an employer, with the nature of the relationship (family or work).

**Institution of a student** (`Institution`) and **profession** (`Profession`)
: Where the student studies or works, and their job. Students can type a new one when they register.

**Enrollment** (`Enrollment`)
: A student in a course. Its status is one of:
  - **Pending**: enrolled, not paid yet.
  - **Paid**.
  - **Canceled**.
  - **Transferred**: moved to another course.
  - **Refund**: refunded.

  Only pending and paid enrollments count in the statistics and take a spot. See [Enrollments](features/enrollments.md).

**Child enrollment**
: The enrollment of a student in a module of a parent course. It follows the status of the enrollment in the parent course.

**Late enrollment**
: A student who enrolls after the course has started is recorded as *excused* for the sessions that already took place, so that the attendance of the course stays complete.

**Price category**
: When the feature is enabled, a course has up to three prices, and each student has a category that tells which one applies to them.

**Scholarship** (`Scholarship`)
: A scholarship given to an enrollment. See [Invoicing and payments](features/invoicing.md#scholarships-and-scheduled-payments).

## Attendance and evaluation

**Attendance** (`Attendance`) and **attendance types** (`AttendanceType`)
: The presence of a student at a session: *present*, *partial presence*, *excused* or *absent*. The attendance ratio of an enrollment counts a partial presence as 75% of a presence.

**Pending attendance**
: A past session for which an enrolled student has no attendance record yet. The dashboards list the courses and teachers with pending attendance.

**Evaluation type** (`EvaluationType`)
: How a course is evaluated: with grades, or with skills.

**Grade type** (`GradeType`) and **grade type category** (`GradeTypeCategory`)
: The criteria that receive a grade, such as an oral exam, grouped in categories.

**Skill** (`Skill`), **skill type** (`SkillType`) and **skill scale** (`SkillScale`)
: The skills evaluated in a course of a given level, grouped by type, and the scale used to evaluate them: *not acquired*, *in progress* or *acquired*.

**Result** (`Result`) and **result types** (`ResultType`)
: The outcome of an enrollment at the end of the course: *pass* (may go to the next level), *fail*, or *see the pedagogy department*. Results can carry comments, and are printed on result sheets and certificates.

## Teachers

**Teacher** (`Teacher`)
: A person who teaches courses. Like students, a teacher is a user with the same ID. Teachers see their courses, sessions and pending attendance on their dashboard.

**Leave** (`Leave`) and **leave types** (`LeaveType`)
: A day when a teacher does not teach: national holiday, leave, special, recovery or sick leave. A teacher has at most one leave per day. Their sessions on that day become unassigned and wait for a substitute; deleting the leave gives the sessions back to the teacher.

**Planned hours**
: The hours a teacher is scheduled to teach over a range of dates, in person and remote, shown in the HR dashboard.

## Invoicing and payments

**Products**
: What can be invoiced: enrollments, fees, books and scheduled payments.

**Fee** (`Fee`)
: An additional charge, such as a registration fee. Fees marked as default are added to every checkout.

**Discount** (`Discount`)
: A percentage taken off the price at checkout.

**Coupon** (`Coupon`)
: A promotion code. Coupons can be defined in the settings, but the checkout does not use them yet.

**Tax** (`Tax`)
: A tax applied to an invoice.

**Checkout**
: The page where products are put on an invoice and the payments are recorded.

**Invoice** (`Invoice`), **invoice line** (`InvoiceDetail`) and **invoice type** (`InvoiceType`)
: A document listing products, their prices and the taxes, with its number and type.

**Payment** (`Payment`) and **payment method** (`Paymentmethod`)
: An amount received for an invoice, and how it was paid, such as cash or card.

**Scheduled payment** (`ScheduledPayment`)
: An installment of an enrollment paid in several times, with a date, an amount and a status (pending or paid). Each installment can be invoiced on its own.

## People and roles

Access to the administration panel depends on roles and permissions (`spatie/laravel-permission`).

**Administrator** (`admin` role)
: Has every permission, including the settings.

**Secretary** (`secretary` role)
: Manages enrollments and attendance, and views courses, evaluation and calendars.

**Viewer** (`viewer` role)
: Can open the panel, with no permission on its contents unless more are given.

**Teacher**
: Opens the panel without a role: their dashboard shows their courses, sessions and pending attendance.

**Student**
: Uses the student portal, not the administration panel.
