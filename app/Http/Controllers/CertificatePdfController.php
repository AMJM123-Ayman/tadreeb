<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Setting;
use App\Models\Student;
use App\Support\Audit;
use App\Support\Pdf\PdfRenderer;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CertificatePdfController extends Controller
{
    public function show(Request $request, Certificate $certificate, PdfRenderer $pdf): Response
    {
        Gate::authorize('view', $certificate);

        $certificate->load('enrollment.student', 'enrollment.course');
        $locale = in_array($request->query('lang'), ['ar', 'en'], true) ? $request->query('lang') : app()->getLocale();

        $bytes = $pdf->render('pdf.certificate', ['certificate' => $certificate, 'title' => $certificate->serial], $locale, 'L', [
            'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
        ]);

        Audit::record('pdf_issued', $certificate, [], ['serial' => $certificate->serial, 'lang' => $locale]);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$certificate->serial.'.pdf"',
        ]);
    }

    /**
     * A sample certificate with made-up names, to check the template.
     */
    public function preview(Request $request, PdfRenderer $pdf): Response
    {
        Gate::authorize('update', Setting::class);

        $locale = in_array($request->query('lang'), ['ar', 'en'], true) ? $request->query('lang') : app()->getLocale();

        $course = new Course(['title' => 'دبلومة المحاسبة المالية', 'title_en' => 'Financial Accounting Diploma', 'starts_on' => now()->subMonths(3), 'ends_on' => now()]);
        $enrollment = (new Enrollment)->setRelation('course', $course)->setRelation('student', new Student(['name' => 'منى عبد الرحمن', 'name_en' => 'Mona Abdelrahman']));
        $certificate = (new Certificate(['serial' => 'TD-'.now()->year.'-000000', 'issued_on' => now()]))->setRelation('enrollment', $enrollment);

        $bytes = $pdf->render('pdf.certificate', ['certificate' => $certificate, 'title' => __('Preview')], $locale, 'L', [
            'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
        ]);

        return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="certificate-preview.pdf"']);
    }
}
