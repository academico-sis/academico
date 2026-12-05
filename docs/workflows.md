# Who does what during a term

Academico follows the life of a [period](glossary.md#the-institution-and-its-calendar): courses are planned, students enroll and pay, classes take place and attendance is taken, students are evaluated, and the institution looks back at the figures. This page follows a period from start to end, and shows what each person does at each stage.

The people below are those of a typical small school. In a smaller institution, one person often holds several of these roles.

## The people

**The director** (`admin` role)
: Sets up the institution, the periods and the courses, follows the figures in the reports and the hours of the teachers, and decides on the exceptions. Administrators have every permission, and they are the only ones who see the settings, the reports and the HR pages by default.

**The secretary** (`secretary` role)
: The first contact of students: registers and enrolls them, takes their payments, answers questions about schedules, and checks that attendance is taken. By default, secretaries can manage enrollments, invoices and attendance, and view courses, evaluation and calendars.

**The teacher**
: Teaches courses, takes attendance at each class, evaluates the students and gives their results. Teachers have no role: being a teacher gives access to their own courses, sessions, students and hours. They can also enroll students in their own courses.

**The student**
: Registers online, then sees their enrollments, payment status and results in the student portal. Students do not use the administration panel.

The `viewer` role opens the panel without any permission: it is a starting point for giving specific permissions to someone, such as an accountant. The permissions of each role are listed in the [glossary](glossary.md#people-and-roles).

## Before the period: planning

**The director:**

1. Creates the period in *Academic > Periods*, within its year, and checks which period is set as *current* and which one as *enrollment period*. See [Periods](glossary.md#the-institution-and-its-calendar) for what happens when none is set.
2. Creates the courses of the period: level, rhythm, teacher, room, dates, weekly time slots, number of spots, price, evaluation type and books. A course that is taught in several parts gets [modules](glossary.md#courses).
3. Records the known leaves of the teachers, such as national holidays, so that the sessions of those days wait for a substitute. See [Teacher leaves and hours](features/teachers.md).

Academico creates the sessions of each course from its schedule, and keeps them up to date when the course changes. See [Course sessions](features/course-sessions.md).

## Enrollments

**The student** registers online on the `/register` page: account, personal information, picture, contacts (family or employer), and acceptance of the terms and rules. This creates a student account, but no enrollment.

**The secretary:**

1. Creates the students who did not register online, or completes their details.
2. Enrolls each student in a course, from the student page or from the course page. A course that is full, or in which the student is already enrolled, is refused.
3. Takes the payment at checkout, which creates the invoice and records the payments. A fully paid enrollment becomes *paid*.
4. Handles the changes: moving a student to another course, changing the status of an enrollment when a student stops coming, adding a scholarship.

See [Enrollments](features/enrollments.md) and [Invoicing and payments](features/invoicing.md).

**The student** sees their enrollments in the student portal, and whether they are paid.

## During the period: classes and attendance

**The teacher:**

1. Opens their dashboard: their courses of the current period, the classes that still have no attendance, and their hours.
2. Takes attendance at each class: present, partial presence, excused or absent.
3. Takes over the classes of a colleague on leave, when the secretary gives them a session.

**The secretary:**

1. Assigns a substitute to the sessions of a teacher on leave.
2. Enrolls the students who arrive late: their past classes are recorded as *excused*.
3. Follows up the absences. When the setting is on, Academico emails the student and their contacts after each absence.

**The director** follows the courses with missing attendance and the students with the most absences in the *Attendance monitor*. When the setting is on, Academico also reminds the teachers by email of their classes without attendance.

See [Attendance](features/attendance.md).

## End of the period: evaluation

**The teacher:**

1. Enters the grades, or evaluates the skills, of each student, depending on the evaluation type of the course.
2. Gives each student a result (*pass*, *fail*, or *see the pedagogy department*), with a comment.
3. Downloads the result sheets, and the certificates when they are enabled.

**The secretary** checks that every course has results, and hands out the certificates.

**The student** sees their result in the student portal once their enrollment is paid. When the setting is on, they receive an email when their result is given.

See [Evaluation](features/evaluation.md).

## After the period: looking back

**The director:**

1. Looks at the reports: students, enrollments, new students, retention from one period to the next, hours taught and sold, and their breakdown by level, rhythm and gender.
2. Checks the hours of each teacher in the HR dashboard: hours planned in the courses, hours actually scheduled, and days of leave.
3. Archives the period when it is over.

When a period ends, Academico forgets the current period chosen in the settings, so that the next period becomes the current one. See [Reports](features/reports.md).
