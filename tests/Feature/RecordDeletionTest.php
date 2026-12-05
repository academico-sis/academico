<?php

namespace Tests\Feature;

use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Students\Pages\EditStudent;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Event;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceType;
use App\Models\Period;
use App\Models\Student;
use App\Models\User;
use App\Models\Year;
use App\Services\Settings;
use Database\Seeders\PermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Enrollments can be deleted for good, unless the settings keep them for the record. Invoices are always kept,
 * and so are the enrollments they bill. Filament refuses to run hidden actions, so checking that an action is
 * hidden is enough.
 */
class RecordDeletionTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('enrollment_status_types')->insert([
            ['id' => 1, 'name' => json_encode(['fr' => 'Pending'])],
            ['id' => 2, 'name' => json_encode(['fr' => 'Paid'])],
        ]);
        $this->seed(PermissionsSeeder::class);

        $this->period = Period::factory()->create(['year_id' => Year::factory()->create()->id]);
        app(Settings::class)->set(['current_period' => $this->period->id]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_deleting_an_enrollment_deletes_its_modules_and_attendance(): void
    {
        $course = Course::factory()->create(['period_id' => $this->period->id]);
        $module = Course::factory()->create(['period_id' => $this->period->id, 'parent_course_id' => $course->id]);
        $student = Student::factory()->create();
        $enrollment = Enrollment::create(['student_id' => $student->id, 'course_id' => $course->id, 'status_id' => 1]);
        $moduleEnrollment = Enrollment::create(['student_id' => $student->id, 'course_id' => $module->id, 'parent_id' => $enrollment->id, 'status_id' => 1]);
        $attendance = Attendance::factory()->create([
            'student_id' => $student->id,
            'event_id' => Event::factory()->create(['course_id' => $module->id])->id,
        ]);

        Livewire::test(ViewEnrollment::class, ['record' => $enrollment->id])
            ->callAction('delete')
            ->assertRedirect();

        $this->assertModelMissing($enrollment);
        $this->assertModelMissing($moduleEnrollment);
        $this->assertModelMissing($attendance);
    }

    public function test_enrollments_cannot_be_deleted_when_the_settings_keep_them(): void
    {
        config()->set('settings.enrollments_can_be_deleted', false);
        $enrollment = $this->enrollment();

        Livewire::test(ViewEnrollment::class, ['record' => $enrollment->id])
            ->assertActionHidden('delete');

        Livewire::test(ListEnrollments::class)
            ->assertActionHidden(TestAction::make('delete')->table()->bulk());

        $this->assertModelExists($enrollment);
    }

    public function test_invoices_and_the_enrollments_they_bill_are_kept(): void
    {
        $invoicedEnrollment = $this->enrollment();
        $invoice = $this->invoice($invoicedEnrollment);
        $invoicedStudent = $invoicedEnrollment->student;
        $enrollment = $this->enrollment();

        Livewire::test(ViewEnrollment::class, ['record' => $invoicedEnrollment->id])
            ->assertActionHidden('delete');
        Livewire::test(EditStudent::class, ['record' => $invoicedStudent->id])
            ->assertActionHidden('delete');
        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
            ->assertActionDoesNotExist('delete')
            ->assertActionDoesNotExist('edit');
        Livewire::test(ListInvoices::class)
            ->assertActionDoesNotExist(TestAction::make('delete')->table($invoice))
            ->assertActionDoesNotExist(TestAction::make('delete')->table()->bulk());
        $this->assertFalse(InvoiceResource::canDelete($invoice));
        $this->assertFalse(InvoiceResource::canEdit($invoice));

        Livewire::test(ListEnrollments::class)
            ->selectTableRecords([$invoicedEnrollment->id, $enrollment->id])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertModelExists($invoicedEnrollment);
        $this->assertModelExists($invoice);
        $this->assertModelMissing($enrollment);
    }

    public function test_students_cannot_be_deleted_when_their_enrollments_are_kept(): void
    {
        config()->set('settings.enrollments_can_be_deleted', false);
        $enrolledStudent = $this->enrollment()->student;
        $student = Student::factory()->create();

        Livewire::test(EditStudent::class, ['record' => $enrolledStudent->id])
            ->assertActionHidden('delete');
        Livewire::test(EditStudent::class, ['record' => $student->id])
            ->callAction('delete');

        $this->assertModelExists($enrolledStudent);
        $this->assertModelMissing($student);
    }

    private function enrollment(): Enrollment
    {
        return Enrollment::create([
            'student_id' => Student::factory()->create()->id,
            'course_id' => Course::factory()->create(['period_id' => $this->period->id])->id,
            'status_id' => 1,
        ]);
    }

    private function invoice(Enrollment $enrollment): Invoice
    {
        $invoice = Invoice::factory()->create(['invoice_type_id' => InvoiceType::factory()->create()->id]);
        InvoiceDetail::factory()->create([
            'invoice_id' => $invoice->id,
            'product_type' => Enrollment::class,
            'product_id' => $enrollment->id,
        ]);

        return $invoice;
    }
}
