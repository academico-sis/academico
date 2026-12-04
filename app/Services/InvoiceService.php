<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use Illuminate\Support\Number;
use Illuminate\Support\Traits\Localizable;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Invoices as PDF files, in the institution's language.
 */
class InvoiceService
{
    use Localizable;

    public function __construct(private PdfRenderer $pdfRenderer) {}

    public function download(Invoice $invoice): StreamedResponse
    {
        $pdf = $this->withLocale(config('academico.locale'), fn (): string => $this->pdfRenderer->render('pdf.invoice', [
            ...$this->pdfRenderer->header(),
            'number' => $this->number($invoice),
            'date' => $invoice->date?->format('d/m/Y'),
            'seller' => [
                'name' => config('academico.company_name'),
                'details' => array_filter([
                    __('Address') => config('academico.company_address'),
                    __('Tax ID') => config('academico.company_id'),
                    __('Phone') => config('academico.company_phone'),
                ]),
            ],
            'buyer' => [
                'name' => $invoice->client_name,
                'details' => array_filter([
                    __('Address') => $invoice->client_address,
                    __('ID Number') => $invoice->client_idnumber,
                    __('Email') => $invoice->client_email,
                ]),
            ],
            'items' => $invoice->invoiceDetails->map(fn (InvoiceDetail $detail): array => [
                'title' => $detail->product_name,
                'description' => $this->description($detail),
                'quantity' => Number::format((float) $detail->quantity, maxPrecision: 2, locale: app()->getLocale()),
                'price' => $this->formatAmount($detail->price),
                'total' => $this->formatAmount($detail->quantity * $detail->price),
            ])->values()->all(),
            'total' => $this->formatAmount($invoice->totalPrice()),
            'notes' => array_values(array_filter([
                $invoice->invoiceType?->notes,
                ...$invoice->comments->map(fn (Comment $comment): ?string => $comment->body),
            ])),
            'footer' => config('invoicing.invoice_footer'),
        ]));

        return $this->pdfRenderer->download($pdf, 'invoice-'.$this->number($invoice).'.pdf');
    }

    /**
     * The reference shown in the panel, or the id of an invoice that has none.
     */
    private function number(Invoice $invoice): string
    {
        return (string) ($invoice->invoice_reference ?? $invoice->id);
    }

    /**
     * The course details of an enrollment line, and the comment of the line.
     *
     * @return list<string>
     */
    private function description(InvoiceDetail $detail): array
    {
        $course = $detail->product instanceof Enrollment ? $detail->product->course : null;

        return array_values(array_filter([
            $course?->name ? __('Course').': '.$course->name : null,
            $course?->period?->name ? __('Period').': '.$course->period->name : null,
            $course?->level?->name ? __('Level').': '.$course->level->name : null,
            $detail->comment,
        ]));
    }

    private function formatAmount(int|float|string|null $amount): string
    {
        $value = Number::format((float) $amount, precision: 2, locale: app()->getLocale());
        $symbol = config('academico.currency_symbol');

        return config('academico.currency_position') === 'before' ? $symbol.' '.$value : $value.' '.$symbol;
    }
}
