<?php

namespace App\Support\Pdf;

use Illuminate\Support\Facades\File;
use Mpdf\Mpdf;

class PdfRenderer
{
    /**
     * Renders a Blade view to PDF bytes in the given language. mPDF picks an
     * Arabic font for Arabic runs on its own (autoLangToFont), so an Arabic
     * name inside an English page still joins and reads right to left.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $options
     */
    public function render(string $view, array $data, string $locale, string $orientation = 'P', array $options = []): string
    {
        $html = $this->html($view, $data, $locale);

        $tempDir = storage_path('app/mpdf');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'orientation' => $orientation,
            'tempDir' => $tempDir,
            'default_font' => 'dejavusans',
            'margin_left' => 15,
            'margin_right' => 15,
            'margin_top' => 15,
            'margin_bottom' => 15,
            ...$options,
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        $mpdf->SetDirectionality($locale === 'ar' ? 'rtl' : 'ltr');
        $mpdf->SetTitle(strip_tags((string) ($data['title'] ?? '')));
        $mpdf->WriteHTML($html);

        return $mpdf->OutputBinaryData();
    }

    /**
     * The HTML that goes into the PDF, rendered with the requested locale.
     *
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function html(string $view, array $data, string $locale): string
    {
        $previous = app()->getLocale();
        app()->setLocale($locale);

        try {
            return view($view, [...$data, 'locale' => $locale, 'dir' => $locale === 'ar' ? 'rtl' : 'ltr'])->render();
        } finally {
            app()->setLocale($previous);
        }
    }
}
