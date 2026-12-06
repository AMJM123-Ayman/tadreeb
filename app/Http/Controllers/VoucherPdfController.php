<?php

namespace App\Http\Controllers;

use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Support\Audit;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class VoucherPdfController extends Controller
{
    public function __construct(private PdfRenderer $pdf) {}

    public function receipt(Request $request, ReceiptVoucher $receipt): Response
    {
        Gate::authorize('view', $receipt);

        $receipt->load('student', 'due.enrollment.course', 'receiver:id,name');

        return $this->send('pdf.receipt', ['receipt' => $receipt, 'title' => $receipt->number], $receipt, $request);
    }

    public function payment(Request $request, PaymentVoucher $voucher): Response
    {
        Gate::authorize('view', $voucher);

        $voucher->load('category', 'creator:id,name');

        return $this->send('pdf.payment-voucher', ['voucher' => $voucher, 'title' => $voucher->number], $voucher, $request);
    }

    /**
     * @param  view-string  $view
     * @param  array<string, mixed>  $data
     */
    private function send(string $view, array $data, ReceiptVoucher|PaymentVoucher $voucher, Request $request): Response
    {
        $locale = in_array($request->query('lang'), ['ar', 'en'], true) ? $request->query('lang') : app()->getLocale();

        $bytes = $this->pdf->render($view, $data, $locale);

        Audit::record('pdf_issued', $voucher, [], ['number' => $voucher->number, 'lang' => $locale]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$voucher->number.'.pdf"',
        ]);
    }
}
