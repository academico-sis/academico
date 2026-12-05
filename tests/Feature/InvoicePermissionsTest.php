<?php

namespace Tests\Feature;

use App\Filament\Pages\CheckoutPage;
use App\Filament\Resources\Enrollments\Pages\ViewEnrollment;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Filament\Resources\Invoices\RelationManagers\PaymentsRelationManager;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Course;
use App\Models\Enrollment;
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
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * `invoices.view` shows invoices and payments; `invoices.edit` checks out enrollments, records payments and cancels
 * invoices. Administrators and secretaries have both by default.
 */
class InvoicePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $enrollment;

    private Enrollment $invoicedEnrollment;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('enrollment_status_types')->insert([
            ['id' => 1, 'name' => json_encode(['fr' => 'Pending'])],
            ['id' => 2, 'name' => json_encode(['fr' => 'Paid'])],
        ]);
        $this->seed(PermissionsSeeder::class);
        config(['invoicing.accounting_enabled' => true]);

        $period = Period::factory()->create(['year_id' => Year::factory()->create()->id]);
        app(Settings::class)->set(['current_period' => $period->id]);
        $course = Course::factory()->create(['period_id' => $period->id, 'price' => 100]);

        $this->enrollment = Enrollment::create(['student_id' => Student::factory()->create()->id, 'course_id' => $course->id, 'status_id' => 1]);
        $this->invoicedEnrollment = Enrollment::create(['student_id' => Student::factory()->create()->id, 'course_id' => $course->id, 'status_id' => 1]);
        $this->invoice = Invoice::factory()->create(['invoice_type_id' => InvoiceType::factory()->create()->id]);
        InvoiceDetail::create([
            'invoice_id' => $this->invoice->id,
            'product_name' => 'Course',
            'product_type' => Enrollment::class,
            'product_id' => $this->invoicedEnrollment->id,
            'price' => 100,
        ]);
        $this->invoice->setNumber();
        $this->invoice->refresh();
    }

    public function test_secretaries_can_check_out_record_payments_and_cancel_invoices(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('secretary'));

        $this->assertTrue(InvoiceResource::canAccess());
        $this->assertTrue(PaymentResource::canAccess());
        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))->assertSuccessful();
        Livewire::test(ViewEnrollment::class, ['record' => $this->invoicedEnrollment->id])
            ->assertActionVisible('add_payment')
            ->assertSee($this->invoice->invoice_reference);
        Livewire::test(ViewInvoice::class, ['record' => $this->invoice->id])
            ->assertActionVisible('cancelInvoice');
        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->assertActionVisible(TestAction::make('create')->table());
    }

    public function test_editing_enrollments_does_not_give_access_to_invoices(): void
    {
        $role = Role::create(['name' => 'registrar']);
        $role->givePermissionTo(['enrollments.view', 'enrollments.edit']);
        $this->actingAs(User::factory()->create()->assignRole($role));

        $this->assertFalse(InvoiceResource::canAccess());
        $this->assertFalse(PaymentResource::canAccess());
        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))->assertForbidden();
        Livewire::test(ViewEnrollment::class, ['record' => $this->enrollment->id])
            ->assertActionHidden('checkout');
        Livewire::test(ViewEnrollment::class, ['record' => $this->invoicedEnrollment->id])
            ->assertActionHidden('add_payment')
            ->assertDontSee($this->invoice->invoice_reference);
    }

    public function test_viewing_invoices_does_not_allow_changing_them(): void
    {
        $role = Role::create(['name' => 'accountant']);
        $role->givePermissionTo(['invoices.view', 'enrollments.view']);
        $this->actingAs(User::factory()->create()->assignRole($role));

        $this->assertTrue(InvoiceResource::canAccess());
        Livewire::test(ViewInvoice::class, ['record' => $this->invoice->id])
            ->assertSuccessful()
            ->assertActionHidden('cancelInvoice');
        Livewire::test(PaymentsRelationManager::class, ['ownerRecord' => $this->invoice, 'pageClass' => ViewInvoice::class])
            ->assertActionHidden(TestAction::make('create')->table());
        $this->get(CheckoutPage::getUrl(['enrollment_id' => $this->enrollment->id]))->assertForbidden();
    }

    public function test_upgraded_institutions_give_the_invoice_permissions_to_the_roles_that_could_check_out(): void
    {
        $registrar = Role::create(['name' => 'registrar']);
        $registrar->givePermissionTo('enrollments.edit');
        Permission::whereIn('name', ['invoices.view', 'invoices.edit'])->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        (require database_path('migrations/2026_12_05_124656_add_invoice_permissions.php'))->up();

        foreach (['admin', 'secretary', 'registrar'] as $roleName) {
            $this->assertTrue(Role::findByName($roleName)->hasPermissionTo('invoices.edit'), $roleName);
            $this->assertTrue(Role::findByName($roleName)->hasPermissionTo('invoices.view'), $roleName);
        }
        $this->assertFalse(Role::findByName('viewer')->hasPermissionTo('invoices.view'));
    }
}
