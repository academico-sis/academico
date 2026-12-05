<?php

namespace Tests\Feature;

use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\InvoiceDetailsRelationManager;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceType;
use App\Models\Payment;
use App\Models\Paymentmethod;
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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Invoices are canceled rather than changed or deleted. Their payments can still be recorded, until they are
 * canceled, and the statuses of an invoice and of its enrollment only change each other when the user says so.
 */
class InvoiceCancellationTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $enrollment;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('enrollment_status_types')->insert([
            ['id' => 1, 'name' => json_encode(['fr' => 'Pending'])],
            ['id' => 2, 'name' => json_encode(['fr' => 'Paid'])],
            ['id' => 3, 'name' => json_encode(['fr' => 'Canceled'])],
            ['id' => 4, 'name' => json_encode(['fr' => 'Transferred'])],
            ['id' => 5, 'name' => json_encode(['fr' => 'Refund'])],
        ]);
        $this->seed(PermissionsSeeder::class);

        $period = Period::factory()->create(['year_id' => Year::factory()->create()->id]);
        app(Settings::class)->set(['current_period' => $period->id]);

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $this->enrollment = Enrollment::create([
            'student_id' => Student::factory()->create()->id,
            'course_id' => Course::factory()->create(['period_id' => $period->id])->id,
            'status_id' => 1,
        ]);
        $this->invoice = Invoice::factory()->create(['invoice_type_id' => InvoiceType::factory()->create()->id]);
        InvoiceDetail::create([
            'invoice_id' => $this->invoice->id,
            'product_name' => 'Course',
            'product_type' => Enrollment::class,
            'product_id' => $this->enrollment->id,
            'price' => 100,
        ]);
        Payment::factory()->create(['invoice_id' => $this->invoice->id, 'value' => 100]);
    }

    public function test_canceling_an_invoice_keeps_the_status_of_its_enrollment_by_default(): void
    {
        Livewire::test(ViewInvoice::class, ['record' => $this->invoice->id])
            ->callAction('cancelInvoice')
            ->assertHasNoFormErrors();

        $this->assertSame(Invoice::STATUS_CANCELLED, $this->invoice->fresh()->status);
        $this->assertSame(2, $this->enrollment->fresh()->status_id);
        $this->assertDatabaseCount('payments', 1);

        Livewire::test(ViewInvoice::class, ['record' => $this->invoice->id])
            ->assertActionHidden('cancelInvoice');
    }

    public function test_canceling_an_invoice_can_change_the_status_of_its_enrollment(): void
    {
        Livewire::test(ViewInvoice::class, ['record' => $this->invoice->id])
            ->callAction('cancelInvoice', ['enrollment_status_id' => 1])
            ->assertHasNoFormErrors();

        $this->assertSame(Invoice::STATUS_CANCELLED, $this->invoice->fresh()->status);
        $this->assertSame(1, $this->enrollment->fresh()->status_id);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function statusesThatEndTheEnrollment(): array
    {
        return ['canceled' => [3], 'refunded' => [5]];
    }

    #[DataProvider('statusesThatEndTheEnrollment')]
    public function test_canceling_or_refunding_an_enrollment_cancels_its_invoices_unless_the_user_keeps_them(int $statusId): void
    {
        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->callAction('edit_status', ['status_id' => $statusId, 'cancel_invoices' => false]);

        $this->assertSame($statusId, $this->enrollment->fresh()->status_id);
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);

        $this->enrollment->update(['status_id' => 2]);

        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->callAction('edit_status', ['status_id' => $statusId]);

        $this->assertSame($statusId, $this->enrollment->fresh()->status_id);
        $this->assertSame(Invoice::STATUS_CANCELLED, $this->invoice->fresh()->status);
    }

    public function test_a_transferred_enrollment_keeps_its_invoices(): void
    {
        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->mountAction('edit_status')
            ->fillForm(['status_id' => 4])
            ->assertFormFieldHidden('cancel_invoices')
            ->callMountedAction();

        $this->assertSame(4, $this->enrollment->fresh()->status_id);
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);
    }

    public function test_payments_are_recorded_on_the_invoice_page_without_exceeding_its_total(): void
    {
        Payment::query()->delete();
        $paymentMethod = Paymentmethod::factory()->create();

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->callAction(TestAction::make('create')->table(), ['payment_method' => $paymentMethod->code, 'value' => 100.5, 'date' => now()->toDateString()])
            ->assertHasFormErrors(['value']);

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->callAction(TestAction::make('create')->table(), ['payment_method' => $paymentMethod->code, 'value' => 100, 'date' => now()->toDateString()])
            ->assertHasNoFormErrors();

        $payment = Payment::sole();
        $this->assertSame(Invoice::STATUS_PAID, $this->invoice->fresh()->status);

        // a payment being corrected is not counted twice
        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->callAction(TestAction::make('edit')->table($payment), ['value' => 60])
            ->assertHasNoFormErrors();

        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $this->invoice->fresh()->status);
        $this->assertSame(1, $this->enrollment->fresh()->status_id);
    }

    public function test_the_lines_of_an_invoice_and_the_payments_of_a_canceled_invoice_cannot_be_changed(): void
    {
        Livewire::test(InvoiceDetailsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->assertActionDoesNotExist(TestAction::make('create')->table())
            ->assertActionDoesNotExist(TestAction::make('edit')->table(InvoiceDetail::sole()));

        $this->invoice->cancel();

        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice->fresh(), 'pageClass' => ViewInvoice::class])
            ->assertActionHidden(TestAction::make('create')->table())
            ->assertActionHidden(TestAction::make('delete')->table(Payment::sole()));
    }
}
