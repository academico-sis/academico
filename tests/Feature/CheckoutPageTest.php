<?php

namespace Tests\Feature;

use App\Filament\Pages\CheckoutPage;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Models\Course;
use App\Models\Discount;
use App\Models\Enrollment;
use App\Models\Fee;
use App\Models\Invoice;
use App\Models\InvoiceType;
use App\Models\Paymentmethod;
use App\Models\Period;
use App\Models\Scholarship;
use App\Models\Student;
use App\Models\Tax;
use App\Models\User;
use App\Models\Year;
use App\Services\Settings;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CheckoutPageTest extends TestCase
{
    use RefreshDatabase;

    private Period $period;

    private Course $course;

    private Enrollment $enrollment;

    private InvoiceType $invoiceType;

    private Paymentmethod $paymentMethod;

    protected function setUp(): void
    {
        parent::setUp();

        \DB::table('enrollment_status_types')->insert([
            ['id' => 1, 'name' => json_encode(['fr' => 'Pending'])],
            ['id' => 2, 'name' => json_encode(['fr' => 'Paid'])],
            ['id' => 3, 'name' => json_encode(['fr' => 'Cancelled'])],
            ['id' => 4, 'name' => json_encode(['fr' => 'Transferred'])],
            ['id' => 5, 'name' => json_encode(['fr' => 'Refund'])],
        ]);

        $year = Year::factory()->create();
        $this->period = Period::factory()->create(['year_id' => $year->id]);
        app(Settings::class)->set(['current_period' => $this->period->id]);

        $this->course = Course::factory()->create([
            'period_id' => $this->period->id,
            'price' => 100,
        ]);

        $student = Student::factory()->create();

        $this->enrollment = Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $this->course->id,
            'status_id' => 1,
        ]);

        $this->invoiceType = InvoiceType::factory()->create();
        $this->paymentMethod = Paymentmethod::factory()->create();

        Permission::findOrCreate('enrollments.edit', 'web');
        Permission::findOrCreate('enrollments.view', 'web');
        Permission::findOrCreate('invoices.edit', 'web');
        Permission::findOrCreate('invoices.view', 'web');
        $role = Role::findOrCreate('admin', 'web');
        $role->givePermissionTo(['enrollments.edit', 'enrollments.view', 'invoices.edit', 'invoices.view']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    public function test_page_loads_with_enrollment_id(): void
    {
        $response = $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]));
        $response->assertSuccessful();
    }

    public function test_page_returns_404_without_enrollment_id(): void
    {
        $response = $this->get(CheckoutPage::getUrl());
        $response->assertNotFound();
    }

    public function test_products_are_prepopulated_from_enrollment(): void
    {
        $component = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $data = $component->get('data');
        $products = $data['products'] ?? [];

        $enrollmentProduct = collect($products)->firstWhere('product_type', Enrollment::class);
        $this->assertNotNull($enrollmentProduct);
        $this->assertEquals($this->enrollment->id, $enrollmentProduct['product_id']);
    }

    public function test_submit_creates_invoice_and_payment(): void
    {
        $component = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $component->set('data.products', [
            [
                'product_name' => $this->course->name,
                'product_code' => '',
                'product_type' => Enrollment::class,
                'product_id' => $this->enrollment->id,
                'price' => 100,
                'quantity' => 1,
                'comment' => '',
            ],
        ]);

        $component->set('data.payments', [
            ['payment_method' => $this->paymentMethod->code, 'value' => 100, 'date' => now()->format('Y-m-d')],
        ]);

        $component->set('data.client_name', 'Test Client');
        $component->set('data.invoice_type_id', $this->invoiceType->id);
        $component->set('data.date', now()->format('Y-m-d'));

        $component->call('submit');

        $this->assertDatabaseCount('invoices', 1);
        $this->assertDatabaseHas('invoices', ['client_name' => 'Test Client']);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('payments', ['value' => 10000]);
    }

    public function test_enrollment_marked_paid_after_full_payment(): void
    {
        $component = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $component->set('data.products', [
            [
                'product_name' => $this->course->name,
                'product_code' => '',
                'product_type' => Enrollment::class,
                'product_id' => $this->enrollment->id,
                'price' => 100,
                'quantity' => 1,
                'comment' => '',
            ],
        ]);

        $component->set('data.payments', [
            ['payment_method' => $this->paymentMethod->code, 'value' => 100, 'date' => now()->format('Y-m-d')],
        ]);

        $component->set('data.client_name', 'Test Client');
        $component->set('data.invoice_type_id', $this->invoiceType->id);
        $component->set('data.date', now()->format('Y-m-d'));

        $component->call('submit');

        $this->enrollment->refresh();
        $this->assertEquals(2, $this->enrollment->status_id);
    }

    public function test_checkout_button_visible_on_unpaid_enrollment(): void
    {
        $this->get(route('filament.admin.resources.enrollments.view', $this->enrollment))
            ->assertSuccessful()
            ->assertSee(__('Checkout enrollment'));
    }

    public function test_checkout_button_hidden_on_paid_enrollment(): void
    {
        $this->enrollment->update(['status_id' => 2]);

        $this->get(route('filament.admin.resources.enrollments.view', $this->enrollment))
            ->assertSuccessful()
            ->assertDontSee(__('Checkout enrollment'));
    }

    public function test_receipt_number_field_visible_with_manual_numbering(): void
    {
        config(['invoicing.invoice_numbering' => 'manual']);

        Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class)
            ->assertFormFieldVisible('receipt_number');
    }

    public function test_receipt_number_field_hidden_with_automatic_numbering(): void
    {
        config(['invoicing.invoice_numbering' => 'auto']);

        Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class)
            ->assertFormFieldHidden('receipt_number');
    }

    public function test_submit_saves_manual_receipt_number(): void
    {
        config(['invoicing.invoice_numbering' => 'manual']);

        $component = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $component->set('data.products', [
            [
                'product_name' => $this->course->name,
                'product_code' => '',
                'product_type' => Enrollment::class,
                'product_id' => $this->enrollment->id,
                'price' => 100,
                'quantity' => 1,
                'comment' => '',
            ],
        ]);

        $component->set('data.payments', [
            ['payment_method' => $this->paymentMethod->code, 'value' => 100, 'date' => now()->format('Y-m-d')],
        ]);

        $component->set('data.client_name', 'Test Client');
        $component->set('data.invoice_type_id', $this->invoiceType->id);
        $component->set('data.date', now()->format('Y-m-d'));
        $component->set('data.receipt_number', 'R-0042');

        $component->call('submit');

        $this->assertDatabaseHas('invoices', ['client_name' => 'Test Client', 'receipt_number' => 'R-0042']);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function statusesThatCannotBeCheckedOut(): array
    {
        return ['paid' => [2], 'canceled' => [3], 'transferred' => [4], 'refunded' => [5]];
    }

    #[DataProvider('statusesThatCannotBeCheckedOut')]
    public function test_only_pending_enrollments_can_be_checked_out(int $statusId): void
    {
        $this->enrollment->update(['status_id' => $statusId]);

        $this->get(route('filament.admin.resources.enrollments.view', $this->enrollment))
            ->assertSuccessful()
            ->assertDontSee(__('Checkout enrollment'));
        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))
            ->assertForbidden();
    }

    public function test_module_enrollments_are_checked_out_with_their_parent_course(): void
    {
        $module = Course::factory()->create(['period_id' => $this->period->id, 'parent_course_id' => $this->course->id]);
        $moduleEnrollment = Enrollment::create([
            'student_id' => $this->enrollment->student_id,
            'course_id' => $module->id,
            'parent_id' => $this->enrollment->id,
            'status_id' => 1,
        ]);

        $this->get(CheckoutPage::getUrl(['enrollment_id' => $moduleEnrollment->id]))
            ->assertForbidden();
    }

    public function test_an_enrollment_is_invoiced_once(): void
    {
        $checkout = $this->checkout(payment: 40);

        $checkout->call('submit');

        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))->assertForbidden();
        $this->get(route('filament.admin.resources.enrollments.view', $this->enrollment))
            ->assertDontSee(__('Checkout enrollment'));

        // a checkout opened before the first one was saved cannot invoice the enrollment again
        $this->checkout(payment: 100)->call('submit');
        $checkout->call('submit');

        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_an_enrollment_whose_invoice_was_canceled_can_be_checked_out_again(): void
    {
        $this->checkout(payment: 100)->call('submit');
        Invoice::sole()->cancel(enrollmentStatusId: 1);

        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))->assertSuccessful();
    }

    public function test_the_invoice_data_and_payments_are_validated(): void
    {
        $this->checkout(payment: 100)
            ->set('data.client_name', '')
            ->set('data.invoice_type_id', null)
            ->set('data.payments', [['payment_method' => null, 'value' => 100, 'date' => now()->format('Y-m-d')]])
            ->call('submit')
            ->assertHasFormErrors(['client_name' => 'required', 'invoice_type_id' => 'required', 'payments.0.payment_method' => 'required']);

        $this->checkout(payment: -10)
            ->call('submit')
            ->assertHasFormErrors(['payments.0.value']);

        $this->checkout(payment: 100)
            ->set('data.invoice_type_id', $this->invoiceType->id + 1)
            ->call('submit')
            ->assertHasFormErrors(['invoice_type_id']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_payments_without_a_payment_method_can_be_allowed(): void
    {
        config(['invoicing.allow_empty_payment_methods' => true]);

        $this->checkout(payment: 100)
            ->set('data.payments.0.payment_method', null)
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_the_payments_cannot_exceed_the_total(): void
    {
        $this->checkout(payment: 100.01)
            ->call('submit')
            ->assertHasErrors(['data.payments']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_the_cart_must_bill_the_enrollment(): void
    {
        $fee = Fee::factory()->create();

        $this->checkout(payment: 100)
            ->set('data.products', [$this->line(['product_type' => Fee::class, 'product_id' => $fee->id])])
            ->call('submit')
            ->assertHasErrors(['data.products']);

        $otherEnrollment = Enrollment::create(['student_id' => Student::factory()->create()->id, 'course_id' => $this->course->id, 'status_id' => 1]);
        $this->checkout(payment: 100)
            ->set('data.products', [$this->line(['product_id' => $otherEnrollment->id])])
            ->call('submit')
            ->assertHasErrors(['data.products']);

        $this->assertDatabaseCount('invoices', 0);
    }

    public function test_an_enrollment_can_be_paid_in_several_times(): void
    {
        $this->checkout(payment: 40)->call('submit');

        $invoice = Invoice::sole();
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->status);
        $this->assertSame(1, $this->enrollment->fresh()->status_id);

        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->callAction('add_payment', ['payment_method' => $this->paymentMethod->code, 'value' => 60.01, 'date' => now()->format('Y-m-d')])
            ->assertHasFormErrors(['value']);
        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->callAction('add_payment', ['payment_method' => $this->paymentMethod->code, 'value' => 60, 'date' => now()->format('Y-m-d')])
            ->assertHasNoFormErrors();

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(2, $this->enrollment->fresh()->status_id);
        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->assertActionHidden('add_payment');
    }

    public function test_an_enrollment_billed_nothing_is_paid(): void
    {
        $this->checkout(payment: 0)
            ->set('data.products', [$this->line(['price' => 0])])
            ->set('data.payments.0.payment_method', null)
            ->call('submit')
            ->assertHasNoFormErrors();

        $this->assertSame(Invoice::STATUS_PAID, Invoice::sole()->status);
        $this->assertSame(2, $this->enrollment->fresh()->status_id);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_manual_receipt_numbers_are_required_and_unique(): void
    {
        config(['invoicing.invoice_numbering' => 'manual']);
        Invoice::factory()->create(['receipt_number' => 'R-0042']);

        $this->checkout(payment: 100)
            ->call('submit')
            ->assertHasFormErrors(['receipt_number' => 'required']);

        $this->checkout(payment: 100)
            ->set('data.receipt_number', 'R-0042')
            ->call('submit')
            ->assertHasFormErrors(['receipt_number' => 'unique']);

        $this->assertDatabaseCount('invoices', 1);
    }

    public function test_the_default_tax_applies_to_each_line_and_the_payment_includes_it(): void
    {
        $vat = Tax::factory()->create(['name' => 'VAT', 'value' => 20, 'default' => true]);
        Tax::factory()->create(['default' => false]);

        $checkout = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $this->assertSame($vat->id, collect($checkout->get('data.products'))->firstWhere('product_type', Enrollment::class)['tax_id']);
        $this->assertEquals(120, $checkout->get('data.payments.0.value'));

        $checkout
            ->set('data.payments.0.payment_method', $this->paymentMethod->code)
            ->set('data.payments.0.value', 120.01)
            ->call('submit')
            ->assertHasErrors(['data.payments']);

        $checkout
            ->set('data.payments.0.value', 120)
            ->call('submit')
            ->assertHasNoErrors();

        $invoice = Invoice::sole();
        $this->assertDatabaseHas('invoice_details', ['invoice_id' => $invoice->id, 'product_type' => Enrollment::class, 'price' => 10000, 'tax_name' => 'VAT', 'tax_rate' => 20]);
        $this->assertSame(120.0, $invoice->totalPrice());
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(2, $this->enrollment->fresh()->status_id);
    }

    public function test_the_discount_of_a_scholarship_is_added_to_the_cart(): void
    {
        $vat = Tax::factory()->create(['name' => 'VAT', 'value' => 20, 'default' => true]);
        $this->enrollment->scholarships()->attach([
            Scholarship::factory()->create(['discount_id' => Discount::factory()->create(['name' => 'Merit', 'value' => 50])->id])->id,
            Scholarship::factory()->create()->id,
        ]);

        $checkout = Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class);

        $discountLines = collect($checkout->get('data.products'))->where('product_type', Discount::class)->values();
        $this->assertCount(1, $discountLines);
        $this->assertSame('Merit', $discountLines[0]['product_name']);
        $this->assertEquals(-50, $discountLines[0]['price']);
        $this->assertSame($vat->id, $discountLines[0]['tax_id']);
        $this->assertEquals(60, $checkout->get('data.payments.0.value'));
    }

    public function test_a_discount_applies_to_the_whole_line_and_keeps_its_tax(): void
    {
        $vat = Tax::factory()->create(['name' => 'VAT', 'value' => 10, 'default' => false]);
        $discount = Discount::factory()->create(['name' => 'Sibling', 'value' => 10]);

        $checkout = $this->checkout(payment: 0)
            ->set('data.products', ['line' => $this->line(['quantity' => 2, 'tax_id' => $vat->id])])
            ->callAction(TestAction::make('addDiscount')->schemaComponent('products', schema: 'form')->arguments(['item' => 'line']), ['discount_id' => $discount->id]);

        $discountLine = collect($checkout->get('data.products'))->firstWhere('product_type', Discount::class);
        $this->assertEquals(-20, $discountLine['price']);
        $this->assertSame($vat->id, $discountLine['tax_id']);
    }

    /**
     * A checkout of the enrollment at the price of the course, with one payment.
     */
    private function checkout(float $payment): Testable
    {
        return Livewire::withQueryParams(['enrollment_id' => $this->enrollment->id])
            ->test(CheckoutPage::class)
            ->set('data.products', [$this->line()])
            ->set('data.payments', [['payment_method' => $this->paymentMethod->code, 'value' => $payment, 'date' => now()->format('Y-m-d')]])
            ->set('data.client_name', 'Test Client')
            ->set('data.invoice_type_id', $this->invoiceType->id)
            ->set('data.date', now()->format('Y-m-d'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function line(array $attributes = []): array
    {
        return [
            'product_name' => $this->course->name,
            'product_code' => '',
            'product_type' => Enrollment::class,
            'product_id' => $this->enrollment->id,
            'price' => 100,
            'quantity' => 1,
            'comment' => '',
            ...$attributes,
        ];
    }
}
