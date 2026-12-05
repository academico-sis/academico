<?php

namespace App\Listeners;

use App\Events\EnrollmentDeleting;
use App\Models\Attendance;
use App\Traits\ReportsErrors;

/**
 * Deletes what belongs to a deleted enrollment: its module enrollments and the attendance of the student in the
 * course. Invoices are kept as issued: an invoiced enrollment cannot be deleted from the panel.
 */
class DeleteEnrollmentData
{
    use ReportsErrors;

    public function handle(EnrollmentDeleting $event): void
    {
        $enrollment = $event->enrollment;

        try {
            // each module enrollment is deleted on its own, so that its attendance goes too
            foreach ($enrollment->childrenEnrollments()->get() as $childEnrollment) {
                $childEnrollment->delete();
            }

            Attendance::where('student_id', $enrollment->student_id)
                ->whereHas('event', fn ($query) => $query->where('course_id', $enrollment->course_id))
                ->delete();
        } catch (\Throwable $e) {
            $this->reportError($e, 'DeleteEnrollmentData::handle', [
                'enrollment_id' => $enrollment->id,
            ]);
        }
    }
}
