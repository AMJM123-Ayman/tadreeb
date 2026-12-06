<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\RecordExpense;
use App\Actions\Finance\RecordPayment;
use App\Enums\PaymentMethod;
use App\Enums\RolePreset;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\ExpenseCategory;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Models\Student;
use App\Support\Pdf\PdfRenderer;
use Carbon\CarbonImmutable;

function receiptFor(Student $student): ReceiptVoucher
{
    $due = app(EnrollStudent::class)->handle($student, Course::factory()->create(['fee' => '1000.00']))->due;

    return app(RecordPayment::class)->handle($due, '300', PaymentMethod::Cash, CarbonImmutable::today(), staff(RolePreset::Accountant));
}

function expenseVoucher(): PaymentVoucher
{
    return app(RecordExpense::class)->handle([
        'expense_category_id' => ExpenseCategory::factory()->create()->id,
        'amount' => '450',
        'payee' => 'مكتبة النور',
        'paid_on' => CarbonImmutable::today()->toDateString(),
        'note' => 'أوراق وأحبار',
    ], null, staff(RolePreset::Accountant));
}

it('prints a receipt as a pdf and records it', function () {
    $receipt = receiptFor(Student::factory()->create());

    $response = $this->actingAs(staff(RolePreset::Accountant))->get(route('receipts.pdf', $receipt));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF')
        ->and(AuditLog::where('action', 'pdf_issued')->where('auditable_id', $receipt->id)->count())->toBe(1);
});

it('prints an expense voucher as a pdf', function () {
    $voucher = expenseVoucher();

    $response = $this->actingAs(staff(RolePreset::Accountant))->get(route('expenses.pdf', $voucher));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('refuses voucher pdfs without finance access', function () {
    $receipt = receiptFor(Student::factory()->create());
    $voucher = expenseVoucher();
    $this->actingAs(staff(RolePreset::Registrar));

    $this->get(route('receipts.pdf', $receipt))->assertForbidden();
    $this->get(route('expenses.pdf', $voucher))->assertForbidden();
});

it('prints the arabic name on an english receipt when the english name is empty', function () {
    $receipt = receiptFor(Student::factory()->create(['name' => 'منى عبد الرحمن', 'name_en' => null]));

    $html = app(PdfRenderer::class)->html('pdf.receipt', ['receipt' => $receipt], 'en');

    expect($html)->toContain('منى عبد الرحمن')
        ->and($html)->toContain($receipt->number)
        ->and($html)->toContain('dir="ltr"');
});

it('lays out an arabic receipt right to left', function () {
    $receipt = receiptFor(Student::factory()->create(['name' => 'منى عبد الرحمن']));

    expect(app(PdfRenderer::class)->html('pdf.receipt', ['receipt' => $receipt], 'ar'))->toContain('dir="rtl"');
});

it('stamps a cancelled receipt', function () {
    $receipt = receiptFor(Student::factory()->create());
    app(CancelVoucher::class)->handle($receipt, 'Wrong amount', staff(RolePreset::Accountant));

    $html = app(PdfRenderer::class)->html('pdf.receipt', ['receipt' => $receipt->refresh()], 'en');

    expect($html)->toContain('Cancelled')->toContain('Wrong amount');
});
