<?php

namespace App\Listeners;

use App\Events\EnrollmentDeleting;
use App\Models\Attendance;
use App\Models\InvoiceDetail;
use App\Traits\ReportsErrors;

/**
 * Deletes what belongs to a deleted enrollment: its module enrollments, the attendance of the student in the
 * course, and its invoice lines, with the invoices left without any line.
 */
class DeleteEnrollmentData
{
    use ReportsErrors;

    public function handle(EnrollmentDeleting $event): void
    {
        $enrollment = $event->enrollment;

        try {
            // each module enrollment is deleted on its own, so that its attendance and invoice lines go too
            foreach ($enrollment->childrenEnrollments()->get() as $childEnrollment) {
                $childEnrollment->delete();
            }

            Attendance::where('student_id', $enrollment->student_id)
                ->whereHas('event', fn ($query) => $query->where('course_id', $enrollment->course_id))
                ->delete();

            /** @var InvoiceDetail $invoiceDetail */
            foreach ($enrollment->invoiceDetails as $invoiceDetail) {
                $invoiceDetail->delete();
                if ($invoiceDetail->invoice->invoiceDetails->count() === 0) {
                    $invoiceDetail->invoice->delete();
                }
            }
        } catch (\Throwable $e) {
            $this->reportError($e, 'DeleteEnrollmentData::handle', [
                'enrollment_id' => $enrollment->id,
            ]);
        }
    }
}
