<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Renders Blade views as A4 PDF files with mPDF.
 */
class PdfRenderer
{
    /**
     * The institution name and logo, for the header shared by the PDF views.
     *
     * @return array{institution: string, logo: ?string}
     */
    public function header(): array
    {
        $logo = config('academico.logo');

        return [
            'institution' => config('academico.company_name'),
            'logo' => $logo && Storage::disk('public')->exists($logo) ? Storage::disk('public')->path($logo) : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  'P'|'L'  $orientation
     */
    public function render(string $view, array $data, string $orientation = 'P'): string
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientation,
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            'setAutoBottomMargin' => 'stretch',
            'tempDir' => storage_path('framework/cache/mpdf'),
        ]);

        $mpdf->WriteHTML(view($view, $data)->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    public function download(string $pdf, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, $filename, ['Content-Type' => 'application/pdf']);
    }
}
