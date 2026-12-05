<?php

namespace App\Listeners;

use App\Events\StudentDeleting;
use App\Models\Attendance;
use App\Models\Enrollment;

class DeleteStudentData
{
    /** Each enrollment is deleted on its own, so that its invoice lines, and the invoices left empty, go with it */
    public function handle(StudentDeleting $event): void
    {
        Attendance::where('student_id', $event->student->id)->delete();

        foreach (Enrollment::where('student_id', $event->student->id)->whereNull('parent_id')->get() as $enrollment) {
            $enrollment->delete();
        }

        foreach (Enrollment::where('student_id', $event->student->id)->get() as $enrollment) {
            $enrollment->delete();
        }
    }
}
