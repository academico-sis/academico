# Evaluation

At the end of a course, teachers evaluate each student, with grades or with skills, and give them a result that says whether they can move on to the next level. Academico prints the result sheets, the results of a whole course, and certificates.

## The need

Schools evaluate in different ways. Some give grades to exams and add them up; others, such as many language schools, check a list of skills for the level, each one acquired or not yet. In both cases, what matters most to the student and to the school is the decision at the end: can the student go to the next level? The school also needs documents to give to students, employers or funders.

## How it works

- Each course has an **evaluation type**, which decides how it is evaluated:
  - **Grades**: a set of [grade types](../glossary.md#attendance-and-evaluation), such as *Oral exam* or *Written test*, each graded out of a maximum (100 by default) and grouped in categories. The total of a student is the sum of their grades.
  - **Skills**: a set of [skills](../glossary.md#attendance-and-evaluation) of the level of the course, grouped by skill type, each evaluated on the skill scale: *not acquired*, *in progress* or *acquired*.
- Evaluation types, grade types and their categories, skills, skill types and the scale are defined in the settings. Each evaluation type comes with its grade types or skills, which apply to every course that uses it.
- Teachers open the grades or the skills of a course from their dashboard. They can go through the students one by one, or fill in a grid of students and criteria. Every change is saved at once.
- Each student gets a **result**: *pass* (may go to the next level), *fail*, or *see the pedagogy department*, with an optional comment. The comment belongs to the result: it can only be written once a result is chosen, and removing the result removes it.
- Downloads:
  - the **result sheet** of a student: their grades by category with subtotals, or their skills by type, and their result;
  - the **course results**: the grades and result of every student of a course, in one document;
  - the **certificate** of a student, when certificates are enabled in the settings.

## Rules

- **Who can evaluate.** The teacher of the course, and users with the `evaluation.edit` permission (administrators, by default). Users with `evaluation.view` (secretaries, by default) can see the grades without changing them.
- **A certificate needs a result.** The certificate can be downloaded once the student has a result. Its text is set in the settings, with placeholders such as `{student}`, `{course}`, `{hours}` and `{result}`.
- **Documents are printed in the institution language**, whatever the language of the person who downloads them, because they are given to people outside the school.
- **Students see their result once their enrollment is paid.** The student portal shows the result of a paid enrollment, and a reminder that the enrollment is unpaid otherwise.
- **Result emails.** When the setting is on, Academico emails the student when their result is given or changed.

## Edge cases

- A course whose evaluation type has neither grade types nor skills cannot be evaluated: the teacher dashboard shows no link to grades or skills for it.

## Open questions

- A certificate can be downloaded for any result, including *fail*.
- The total of the grades is a plain sum. Weighted grades, or a total out of 20 or 100, are not supported.

## In the code

- Models: `App\Models\EvaluationType`, `GradeType`, `GradeTypeCategory`, `Grade`, `Result`, `ResultType`, and `App\Models\Skills\*`.
- Pages: `App\Filament\Pages\GradeEdit`, `App\Filament\Pages\SkillEvaluationPage`.
- Documents: `App\Services\CertificateService`, `App\Filament\Actions\DownloadResultAction`, `DownloadCourseResultsAction`, `DownloadCertificateAction`.
- Permissions: the `view-course-grades`, `edit-course-grades` and `view-enrollment` gates in `App\Providers\AppServiceProvider`.
- Result emails: `App\Listeners\SendResultNotification`.
