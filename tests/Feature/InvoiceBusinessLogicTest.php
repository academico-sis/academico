<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceType;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InvoiceBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_numbers_start_from_1_for_each_type_and_year_of_the_invoice_date(): void
    {
        $invoiceType = InvoiceType::factory()->create(['name' => 'FAC']);
        Invoice::factory()->create(['invoice_type_id' => $invoiceType->id, 'invoice_number' => 1, 'date' => '2026-02-01']);
        Invoice::factory()->create(['invoice_type_id' => InvoiceType::factory()->create()->id, 'invoice_number' => 5, 'date' => '2026-02-01']);
        Invoice::factory()->create(['invoice_type_id' => $invoiceType->id, 'invoice_number' => 9, 'date' => '2025-12-31']);

        // entered in January, dated in December: it belongs to the previous year
        $this->travelTo('2026-01-02');
        $lateInvoice = Invoice::factory()->create(['invoice_type_id' => $invoiceType->id, 'date' => '2025-12-31']);
        $invoice = Invoice::factory()->create(['invoice_type_id' => $invoiceType->id, 'date' => '2026-03-01']);

        $lateInvoice->setNumber();
        $invoice->setNumber();

        $this->assertSame('FAC25-10', $lateInvoice->fresh()->invoice_reference);
        $this->assertSame('FAC26-2', $invoice->fresh()->invoice_reference);
    }

    public function test_the_reference_is_kept_when_the_numbering_or_the_invoice_type_changes(): void
    {
        $invoiceType = InvoiceType::factory()->create(['name' => 'FAC']);
        $invoice = Invoice::factory()->create(['invoice_type_id' => $invoiceType->id, 'date' => '2026-03-01', 'receipt_number' => 'R-1']);
        $invoice->setNumber();

        config(['invoicing.invoice_numbering' => 'manual']);
        $invoiceType->forceFill(['name' => 'INV'])->save();

        $this->assertSame('FAC26-1', $invoice->fresh()->invoice_reference);
    }

    public function test_manual_numbering_uses_the_receipt_number(): void
    {
        config(['invoicing.invoice_numbering' => 'manual']);
        $invoice = Invoice::factory()->create(['invoice_type_id' => InvoiceType::factory()->create()->id, 'receipt_number' => 'R-0042']);

        $invoice->setNumber();

        $this->assertSame('R-0042', $invoice->fresh()->invoice_reference);
        $this->assertNull($invoice->fresh()->invoice_number);
    }

    public function test_total_sums_lines_times_quantity(): void
    {
        $invoice = Invoice::factory()->create();
        $this->line($invoice, 50, quantity: 2);
        $this->line($invoice, 30);

        $this->assertSame(130.0, $invoice->fresh()->totalPrice());
    }

    public function test_an_invoice_paid_to_the_cent_is_paid(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 20.10);
        $this->line($invoice, 120.20);
        $this->line($invoice, 25.21);

        $this->pay($invoice, 165.51);

        $invoice->refresh();
        $this->assertSame(0.0, $invoice->balance);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
        $this->assertSame(2, $enrollment->fresh()->status_id);
    }

    public function test_the_status_follows_each_payment(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);
        $this->assertSame(Invoice::STATUS_UNPAID, $invoice->fresh()->status);

        $deposit = $this->pay($invoice, 40);
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertSame(1, $enrollment->fresh()->status_id);

        $this->pay($invoice, 60);
        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(2, $enrollment->fresh()->status_id);

        $deposit->update(['value' => 30]);
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertSame(1, $enrollment->fresh()->status_id);

        $deposit->update(['value' => 40]);
        $this->assertSame(2, $enrollment->fresh()->status_id);

        $deposit->delete();
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->fresh()->status);
        $this->assertSame(1, $enrollment->fresh()->status_id);
    }

    public function test_an_invoice_of_zero_is_paid(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);

        $this->line($invoice, -100);

        $this->assertSame(Invoice::STATUS_PAID, $invoice->fresh()->status);
        $this->assertSame(2, $enrollment->fresh()->status_id);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function inactiveEnrollmentStatuses(): array
    {
        return ['canceled' => [3], 'transferred' => [4], 'refunded' => [5]];
    }

    #[DataProvider('inactiveEnrollmentStatuses')]
    public function test_payments_never_change_canceled_transferred_or_refunded_enrollments(int $statusId): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);
        $enrollment->update(['status_id' => $statusId]);

        $this->pay($invoice, 100);

        $this->assertSame($statusId, $enrollment->fresh()->status_id);
    }

    public function test_a_canceled_invoice_keeps_its_payments_and_status(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);
        $this->pay($invoice, 100);

        $invoice->fresh()->cancel();

        $this->assertSame(Invoice::STATUS_CANCELLED, $invoice->fresh()->status);
        $this->assertSame(100.0, $invoice->fresh()->paidTotal());
        $this->assertSame(2, $enrollment->fresh()->status_id, 'The enrollment keeps its status unless a new one is chosen');

        Payment::query()->first()->delete();

        $this->assertSame(Invoice::STATUS_CANCELLED, $invoice->fresh()->status);
    }

    public function test_canceling_an_invoice_can_give_its_enrollment_a_new_status(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);
        $this->pay($invoice, 100);

        $invoice->fresh()->cancel(enrollmentStatusId: 1);

        $this->assertSame(1, $enrollment->fresh()->status_id);
        $this->assertTrue($enrollment->fresh()->canBeCheckedOut());
    }

    public function test_an_enrollment_invoiced_again_follows_its_new_invoice_only(): void
    {
        $canceledInvoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($canceledInvoice, 100);
        $canceledInvoice->fresh()->cancel();

        $invoice = Invoice::factory()->create();
        $this->line($invoice, 100, product: $enrollment);
        $this->pay($invoice, 100);

        $this->assertSame(2, $enrollment->fresh()->status_id);
    }

    public function test_canceling_the_invoices_of_an_enrollment(): void
    {
        $invoice = Invoice::factory()->create();
        $enrollment = $this->billedEnrollment($invoice, 100);

        $enrollment->cancelInvoices();

        $this->assertSame(Invoice::STATUS_CANCELLED, $invoice->fresh()->status);
        $this->assertTrue($enrollment->activeInvoices()->isEmpty());
    }

    private function billedEnrollment(Invoice $invoice, float $price): Enrollment
    {
        $enrollment = Enrollment::factory()->create(['status_id' => 1]);
        $this->line($invoice, $price, product: $enrollment);

        return $enrollment;
    }

    private function line(Invoice $invoice, float $price, float $quantity = 1, ?Enrollment $product = null): InvoiceDetail
    {
        return InvoiceDetail::create([
            'invoice_id' => $invoice->id,
            'product_name' => 'Line',
            'product_type' => $product ? Enrollment::class : null,
            'product_id' => $product?->id,
            'price' => $price,
            'quantity' => $quantity,
        ]);
    }

    private function pay(Invoice $invoice, float $value): Payment
    {
        return Payment::factory()->create(['invoice_id' => $invoice->id, 'value' => $value]);
    }
}
