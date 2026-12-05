<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Prices are given before tax. A line without tax costs its price; a taxed line adds its tax, rounded to the cent.
 */
class InvoiceDetailBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_line_without_tax_costs_its_price_times_its_quantity(): void
    {
        $line = InvoiceDetail::factory()->create(['price' => 12.5, 'quantity' => 3]);

        $this->assertSame(3750, $line->subtotalInCents());
        $this->assertSame(0, $line->taxInCents());
        $this->assertSame(3750, $line->totalInCents());
    }

    public function test_the_tax_of_a_line_is_computed_on_its_price_times_its_quantity(): void
    {
        $line = InvoiceDetail::factory()->create(['price' => 12.5, 'quantity' => 2, 'tax_name' => 'VAT', 'tax_rate' => 5.5]);

        $this->assertSame(2500, $line->subtotalInCents());
        $this->assertSame(138, $line->taxInCents());
        $this->assertSame(2638, $line->totalInCents());
    }

    public function test_the_invoice_is_paid_when_its_total_tax_included_is_paid(): void
    {
        $invoice = Invoice::factory()->create();
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'price' => 100, 'tax_name' => 'VAT', 'tax_rate' => 20]);
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'price' => 50, 'tax_name' => 'VAT', 'tax_rate' => 20]);
        InvoiceDetail::factory()->create(['invoice_id' => $invoice->id, 'price' => 10]);

        Payment::factory()->create(['invoice_id' => $invoice->id, 'value' => 160]);
        $this->assertSame(Invoice::STATUS_PARTIALLY_PAID, $invoice->fresh()->status);

        Payment::factory()->create(['invoice_id' => $invoice->id, 'value' => 30]);

        $invoice = $invoice->fresh();
        $this->assertSame(16000, $invoice->subtotalInCents());
        $this->assertSame([['name' => 'VAT', 'rate' => 20.0, 'amount' => 3000]], $invoice->taxBreakdown());
        $this->assertSame(190.0, $invoice->totalPrice());
        $this->assertSame(Invoice::STATUS_PAID, $invoice->status);
    }
}
