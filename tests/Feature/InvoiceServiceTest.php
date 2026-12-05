<?php

namespace Tests\Feature;

use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Models\Comment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\InvoiceType;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class InvoiceServiceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Data passed to the invoice view.
     *
     * @var array<string, mixed>
     */
    private array $viewData = [];

    protected function setUp(): void
    {
        parent::setUp();

        View::composer('pdf.invoice', function (\Illuminate\View\View $view): void {
            $this->viewData = $view->getData();
        });
    }

    public function test_download_is_a_pdf_named_after_the_invoice_reference(): void
    {
        $invoice = $this->createInvoice();

        $response = app(InvoiceService::class)->download($invoice);

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('invoice-'.$invoice->invoice_reference.'.pdf', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', TestResponse::fromBaseResponse($response)->streamedContent());
    }

    public function test_number_is_the_reference_given_when_the_invoice_was_issued(): void
    {
        $invoice = $this->createInvoice([
            'invoice_type_id' => InvoiceType::factory()->create(['name' => 'FA'])->id,
            'receipt_number' => 'R-2026-7',
            'date' => '2026-03-01',
        ]);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame('FA26-1', $this->viewData['number']);
        $this->assertSame('01/03/2026', $this->viewData['date']);

        config(['invoicing.invoice_numbering' => 'manual']);

        $response = app(InvoiceService::class)->download($invoice->fresh());

        $this->assertSame('FA26-1', $this->viewData['number']);
        $this->assertStringContainsString('invoice-FA26-1.pdf', $response->headers->get('Content-Disposition'));
    }

    public function test_seller_is_built_from_institution_config(): void
    {
        config([
            'academico.company_name' => 'Example School',
            'academico.company_address' => '1 Main Street',
            'academico.company_id' => 'TAX-123',
            'academico.company_phone' => null,
        ]);

        app(InvoiceService::class)->download($this->createInvoice());

        $this->assertSame([
            'name' => 'Example School',
            'details' => ['Address' => '1 Main Street', 'Tax ID' => 'TAX-123'],
        ], $this->viewData['seller']);
    }

    public function test_buyer_is_built_from_invoice_client_data(): void
    {
        $invoice = $this->createInvoice([
            'client_name' => 'Jane Doe',
            'client_idnumber' => 'ID-42',
            'client_address' => '2 High Street',
            'client_email' => null,
        ]);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame([
            'name' => 'Jane Doe',
            'details' => ['Address' => '2 High Street', 'ID Number' => 'ID-42'],
        ], $this->viewData['buyer']);
    }

    public function test_lines_and_total_are_formatted_with_the_currency(): void
    {
        config(['academico.currency_symbol' => '€', 'academico.currency_position' => 'after']);
        $invoice = $this->createInvoice();
        $this->addLine($invoice, ['product_name' => 'Books', 'price' => 12.5, 'quantity' => 2]);
        $this->addLine($invoice, ['product_name' => 'Fee', 'price' => 1000, 'quantity' => 1]);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame(
            [['Books', '2', '12.50 €', '25.00 €'], ['Fee', '1', '1,000.00 €', '1,000.00 €']],
            array_map(fn (array $item): array => [$item['title'], $item['quantity'], $item['price'], $item['total']], $this->viewData['items']),
        );
        $this->assertSame('1,025.00 €', $this->viewData['total']);
        $this->assertFalse($this->viewData['hasTaxes'], 'Without tax, prices are what the client pays');

        config(['academico.currency_symbol' => '$', 'academico.currency_position' => 'before']);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame('$ 1,025.00', $this->viewData['total']);
    }

    public function test_download_is_in_the_institution_language(): void
    {
        config(['academico.locale' => 'fr', 'academico.currency_symbol' => '€', 'academico.currency_position' => 'after']);
        app()->setLocale('en');
        $invoice = $this->createInvoice();
        $this->addLine($invoice, ['price' => 12.5]);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame('12,50 €', $this->viewData['total']);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_lines_only_show_what_the_invoice_kept(): void
    {
        $course = Course::factory()->create(['name' => 'B1 Morning']);
        $invoice = $this->createInvoice();
        $this->addLine($invoice, [
            'product_name' => $course->name,
            'product_id' => Enrollment::factory()->create(['course_id' => $course->id])->id,
            'product_type' => Enrollment::class,
            'comment' => 'Second semester',
        ]);
        $course->update(['name' => 'C1 Evening']);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame('B1 Morning', $this->viewData['items'][0]['title']);
        $this->assertSame(['Second semester'], $this->viewData['items'][0]['description']);
    }

    public function test_taxed_invoices_show_amounts_before_and_after_tax(): void
    {
        config(['academico.currency_symbol' => '€', 'academico.currency_position' => 'after']);
        $invoice = $this->createInvoice();
        $this->addLine($invoice, ['product_name' => 'Course', 'price' => 100, 'tax_name' => 'VAT', 'tax_rate' => 20]);
        $this->addLine($invoice, ['product_name' => 'Books', 'price' => 12.5, 'quantity' => 2, 'tax_name' => 'VAT', 'tax_rate' => 5.5]);
        $this->addLine($invoice, ['product_name' => 'Fee', 'price' => 10]);

        $response = app(InvoiceService::class)->download($invoice->fresh());

        $this->assertTrue($this->viewData['hasTaxes']);
        $this->assertSame(
            [['Course', '100.00 €', '20 %', '100.00 €'], ['Books', '12.50 €', '5.5 %', '25.00 €'], ['Fee', '10.00 €', '', '10.00 €']],
            array_map(fn (array $item): array => [$item['title'], $item['price'], $item['tax'], $item['total']], $this->viewData['items']),
        );
        $this->assertSame('135.00 €', $this->viewData['subtotal']);
        $this->assertSame([['label' => 'VAT 20 %', 'amount' => '20.00 €'], ['label' => 'VAT 5.5 %', 'amount' => '1.38 €']], $this->viewData['taxes']);
        $this->assertSame('156.38 €', $this->viewData['total']);
        $this->assertStringStartsWith('%PDF', TestResponse::fromBaseResponse($response)->streamedContent());
    }

    public function test_notes_and_footer_are_escaped(): void
    {
        config(['invoicing.invoice_footer' => "Thank you\n<b>for your payment</b>"]);
        $invoice = $this->createInvoice(['invoice_type_id' => InvoiceType::factory()->create(['notes' => 'Paid by <i>transfer</i>'])->id]);
        Comment::factory()->create(['commentable_id' => $invoice->id, 'commentable_type' => Invoice::class, 'body' => 'Late <script>']);

        app(InvoiceService::class)->download($invoice);

        $this->assertSame(['Paid by <i>transfer</i>', 'Late <script>'], $this->viewData['notes']);

        $html = view('pdf.invoice', $this->viewData)->render();
        $this->assertStringContainsString('Paid by &lt;i&gt;transfer&lt;/i&gt;', $html);
        $this->assertStringContainsString('Late &lt;script&gt;', $html);
        $this->assertStringContainsString('Thank you<br />'."\n".'&lt;b&gt;for your payment&lt;/b&gt;', $html);
    }

    public function test_logo_comes_from_the_public_disk(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('logo.png')->store('settings', 'public');
        config(['academico.logo' => $path]);

        app(InvoiceService::class)->download($this->createInvoice());

        $this->assertSame(Storage::disk('public')->path($path), $this->viewData['logo']);
    }

    public function test_missing_logo_file_is_ignored(): void
    {
        Storage::fake('public');
        config(['academico.logo' => 'settings/missing.png']);

        app(InvoiceService::class)->download($this->createInvoice());

        $this->assertNull($this->viewData['logo']);
    }

    public function test_invoice_page_downloads_the_pdf(): void
    {
        $invoice = $this->createInvoice();
        $this->addLine($invoice);
        $this->actingAs(User::factory()->create()->givePermissionTo(Permission::findOrCreate('invoices.view', 'web')));

        Livewire::test(ViewInvoice::class, ['record' => $invoice->id])
            ->callAction('download_pdf')
            ->assertFileDownloaded('invoice-'.$invoice->invoice_reference.'.pdf');

        Livewire::test(ListInvoices::class)
            ->callTableAction('download_pdf', $invoice)
            ->assertFileDownloaded('invoice-'.$invoice->invoice_reference.'.pdf');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function addLine(Invoice $invoice, array $attributes = []): void
    {
        InvoiceDetail::create([
            'invoice_id' => $invoice->id,
            'product_name' => 'Registration fee',
            'price' => 100,
            'quantity' => 1,
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createInvoice(array $attributes = []): Invoice
    {
        $invoice = Invoice::factory()->create([
            'invoice_type_id' => InvoiceType::factory()->create()->id,
            'date' => now(),
            ...$attributes,
        ]);
        $invoice->setNumber();

        return $invoice;
    }
}
