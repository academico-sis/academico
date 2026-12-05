# Settings

Academico is used by schools that work in different ways, so some features can be turned on or off, and some lists, such as levels or payment methods, belong to each institution. This page explains what each setting changes.

Settings are stored in the database of the institution, and only administrators can change them, in the *Settings* menu. They are not read from `.env`: the files of `config/` only hold their default values. In a [multi-tenant install](hosting/multi-tenancy.md), each institution has its own settings.

## General settings

### Institution

Name, tax ID, address, phone, email and logo of the institution.

- The name is also the name of the application, shown in the panel and used as the sender name of emails.
- The name, address, tax ID and phone are printed on invoices; the logo is shown in the panel, on the student pages and on invoices.

### Regional settings

| Setting | Effect |
|---|---|
| Default language | The language of visitors, of emails, of scheduled tasks, and of the documents (invoices, certificates, result sheets). Each user can choose their own language for the interface. |
| Timezone | The timezone of the courses and of the scheduled tasks: reminders are sent at 8:15 in this timezone, for example. |
| Currency code, symbol and position | How amounts are shown, for example `120 €` or `$ 120`. |
| Calendars start at | The first hour shown in the calendars (6:00 by default). Set it to the time of the first class of the day, so that the calendars do not open on empty hours. |

The languages offered to users are set by the host, with the `APP_LOCALES` environment variable.

### Notifications

All are off by default. See [Attendance](features/attendance.md#notifications) and [Evaluation](features/evaluation.md#rules).

| Setting | Effect |
|---|---|
| Email students and their contacts when they are absent | 30 minutes after a student is marked absent, emails them, their contacts and the teacher. |
| Also send absence emails to | Addresses that receive a copy of every absence email, separated by commas. |
| Email students when their result is published | Emails the student when their result is given. |
| Remind teachers by email of their classes without attendance | Every morning, emails each teacher their classes of the current period that still have no attendance after a day. |

### Features

| Setting | Effect |
|---|---|
| External courses and partners | Shows the external courses, the partners and the external reports. For schools that also teach courses for other organisations. See [Reports](features/reports.md). |
| Attendance reports | Shows the three attendance reports. |
| Reports start from period | The first period shown in the internal and gender reports. |
| External reports start from period | The first period shown in the external report. |
| Enrollments can be deleted | Lets staff with the `enrollments.delete` permission delete enrollments for good, and delete students who have enrollments (on by default). Off, enrollments are kept for the record: staff change their status to *Canceled*, *Transferred* or *Refund* instead. See [Enrollments](features/enrollments.md#deleting-an-enrollment). |
| Invoices can be deleted | Lets administrators delete invoices (on by default). Off, invoices are kept once issued, and so are the enrollments they bill, since deleting an enrollment deletes its invoice lines. |

### Registration

These settings change the online registration form of students (`/register`).

| Setting | Effect |
|---|---|
| Students can upload a picture | Adds a picture step to the form (on by default). The picture helps teachers recognise their students, for example in the photo roster of a course. |
| The picture is mandatory | Students cannot register without a picture. |
| Terms and conditions URL, Institution rules URL | Links shown on the last step of the form. Students must accept them to register. |

### Invoicing

See [Invoicing and payments](features/invoicing.md).

| Setting | Effect |
|---|---|
| Show invoices and payments | Shows the invoices and payments in the *Accounting* menu. Checkout is available either way. |
| Invoice numbering | *Automatic*: numbered by invoice type and year, such as `FA26-7`. *Manual*: the receipt number entered at checkout. |
| Scheduled payments | Shows the scheduled payments in the *Accounting* menu, to administrators. They cannot be created in the current version. |
| Price categories | Courses have three prices (A, B, C), and each student a category that chooses the price. |
| Add the course books to the cart at checkout | The books of the course are added to the cart (on by default). |
| Invoices only contain enrollments | Hides the *Add fee* field at checkout, and lets Academico compute the balance of each enrollment. |
| Allow payments without a payment method | The payment method becomes optional at checkout. |
| Collapse the invoice data at checkout | The client details are folded at checkout, to save a step. |
| Invoice footer | Text printed at the bottom of each page of the invoices, such as bank details or legal mentions. |

### Certificates

Certificates are off by default. When they are on, staff can download a certificate for every enrollment that has a result. See [Evaluation](features/evaluation.md).

| Setting | Effect |
|---|---|
| Title | The title of the certificate. Empty: *Certificate of completion*, translated. |
| Text | The text, with placeholders replaced by the details of the enrollment: `{student}`, `{course}`, `{level}`, `{period}`, `{hours}`, `{result}`, `{start_date}`, `{end_date}`. Empty: a default text, translated. |
| Place of issue | Printed before the date, such as *Paris, 4 December 2026*. |
| Signer name and position, Signature | The signature block. |
| Background image | An image that covers the whole page, in landscape A4, such as a frame with the logo. |

## Periods

The current period and the enrollment period are chosen in *Academic > Periods*, with the *Set as current* and *Set as enrollment period* actions.

- **Current period**: the period shown by default everywhere. When none is chosen, Academico takes the period in progress, or the next one. Every night, Academico forgets the chosen current period once it has ended, so that the next period takes over.
- **Enrollment period**: the period preselected when enrolling students. When none is chosen, Academico takes the current period, and switches to the next one once less than half of the current period remains. Every night, Academico forgets the chosen enrollment period once it is the current period.

## Lists of the institution

The other entries of the *Settings* menu are lists that each institution fills in for itself. Most schools set them up once, when they start using Academico.

| Group | Lists |
|---|---|
| Academic | Years, levels, rhythms, enrollment statuses |
| Evaluation | Evaluation types, grade types and their categories, skills, skill types, skill scale, result types |
| Organization | Attendance types, leave types |
| Logistics | Campuses, rooms |
| People | Institutions of students, contact relationships |
| Finance | Fees, books, discounts, coupons, taxes, payment methods |

The reference data seeder (`php artisan db:seed`) fills in the lists that Academico needs to work, such as enrollment statuses, attendance types, result types and the skill scale, in the language of the institution. Some of their entries have a meaning in the code, through their ID: renaming them is safe, but deleting them, or giving them another meaning, is not. See the [glossary](glossary.md).
