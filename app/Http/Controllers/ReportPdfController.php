<?php

namespace App\Http\Controllers;

use App\Queries\Finance\CollectedPerCourse;
use App\Queries\Finance\MonthlySummary;
use App\Support\Audit;
use App\Support\Pdf\PdfRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportPdfController extends Controller
{
    public function monthly(Request $request, PdfRenderer $pdf): Response
    {
        abort_unless($request->user()->can('finance.reports'), 403);

        $month = preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', (string) $request->query('month'), $m)
            ? CarbonImmutable::create((int) $m[1], (int) $m[2], 1)
            : CarbonImmutable::today()->startOfMonth();

        $locale = in_array($request->query('lang'), ['ar', 'en'], true) ? $request->query('lang') : app()->getLocale();

        $bytes = $pdf->render('pdf.monthly-report', [
            'month' => $month,
            'summary' => MonthlySummary::for($month->year, $month->month),
            'perCourse' => CollectedPerCourse::for($month->year, $month->month),
            'title' => $month->format('Y-m'),
        ], $locale);

        Audit::record('pdf_issued', null, [], ['report' => 'monthly', 'month' => $month->format('Y-m'), 'lang' => $locale]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="finance-'.$month->format('Y-m').'.pdf"',
        ]);
    }
}
