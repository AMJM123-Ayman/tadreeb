<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\RecordExpense;
use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\SetDueTerms;
use App\Enums\PaymentMethod;
use App\Enums\RolePreset;
use App\Models\Course;
use App\Models\Due;
use App\Models\ExpenseCategory;
use App\Models\Student;
use App\Models\User;
use App\Queries\Finance\CollectedPerCourse;
use App\Queries\Finance\MonthlySummary;
use App\Queries\Finance\OutstandingDues;
use Carbon\CarbonImmutable;

beforeEach(function () {
    CarbonImmutable::setTestNow('2027-03-20 10:00');
});

function reportDue(string $fee, ?Course $course = null, ?Student $student = null): Due
{
    return app(EnrollStudent::class)
        ->handle($student ?? Student::factory()->create(), $course ?? Course::factory()->create(['fee' => $fee]))
        ->due;
}

function receive(Due $due, string $amount, string $on, User $by)
{
    return app(RecordPayment::class)->handle($due, $amount, PaymentMethod::Cash, CarbonImmutable::parse($on), $by);
}

it('sums a month of income and expenses without cancelled vouchers', function () {
    $accountant = staff(RolePreset::Accountant);
    $rent = ExpenseCategory::factory()->create(['name' => 'إيجار']);

    receive(reportDue('1000'), '500', '2027-03-02', $accountant);
    receive(reportDue('1000'), '300', '2027-03-15', $accountant);
    $wrong = receive(reportDue('1000'), '100', '2027-03-16', $accountant);
    app(CancelVoucher::class)->handle($wrong, 'Wrong student', $accountant);
    receive(reportDue('1000'), '999', '2027-02-28', $accountant);

    app(RecordExpense::class)->handle(['expense_category_id' => $rent->id, 'amount' => '200', 'payee' => 'المالك', 'paid_on' => '2027-03-01', 'note' => null], null, $accountant);

    $summary = MonthlySummary::for(2027, 3);

    expect($summary['income'])->toBe('800.00')
        ->and($summary['expenses'])->toBe('200.00')
        ->and($summary['net'])->toBe('600.00')
        ->and($summary['expensesByCategory'])->toBe(['إيجار' => '200.00']);
});

it('adds up what each course collected in the month', function () {
    $accountant = staff(RolePreset::Accountant);
    $course = Course::factory()->create(['fee' => '1000']);

    receive(reportDue('1000', $course), '400', '2027-03-03', $accountant);
    receive(reportDue('1000', $course), '250.50', '2027-03-04', $accountant);

    $rows = CollectedPerCourse::for(2027, 3);

    expect($rows)->toHaveCount(1)
        ->and($rows->first()['collected'])->toBe('650.50')
        ->and($rows->first()['course']->is($course))->toBeTrue();
});

it('lists a student whose first installment was due yesterday as overdue', function () {
    $late = reportDue('1000');
    app(SetDueTerms::class)->handle($late, '0', [
        ['amount' => '500', 'due_on' => '2027-03-19'],
        ['amount' => '500', 'due_on' => '2027-04-19'],
    ]);

    $onTime = reportDue('1000');
    app(SetDueTerms::class)->handle($onTime, '0', [
        ['amount' => '500', 'due_on' => '2027-03-21'],
        ['amount' => '500', 'due_on' => '2027-04-21'],
    ]);

    $paidUp = reportDue('1000');
    receive($paidUp, '1000', '2027-03-01', staff(RolePreset::Accountant));

    $overdue = OutstandingDues::get(overdueOnly: true);
    $outstanding = OutstandingDues::get();

    expect($overdue->pluck('id')->all())->toBe([$late->id])
        ->and($overdue->first()->overdue_amount)->toBe('500.00')
        ->and($outstanding->pluck('id')->sort()->values()->all())->toBe(collect([$late->id, $onTime->id])->sort()->values()->all());
});

it('does not count a covered installment as overdue', function () {
    $due = reportDue('1000');
    app(SetDueTerms::class)->handle($due, '0', [
        ['amount' => '500', 'due_on' => '2027-03-01'],
        ['amount' => '500', 'due_on' => '2027-04-01'],
    ]);
    receive($due, '500', '2027-03-01', staff(RolePreset::Accountant));

    expect(OutstandingDues::get(overdueOnly: true))->toHaveCount(0)
        ->and(OutstandingDues::get())->toHaveCount(1);
});

it('opens the reports only with finance.reports', function () {
    $this->actingAs(staff(RolePreset::Accountant))->get(route('reports.finance'))->assertOk();
    $this->actingAs(staff(RolePreset::Registrar))->get(route('reports.finance'))->assertForbidden();

    $withoutReports = staff(RolePreset::Accountant, array_values(array_diff(RolePreset::Accountant->permissionValues(), ['finance.reports'])));
    $this->actingAs($withoutReports)->get(route('reports.finance'))->assertForbidden();
    $this->actingAs($withoutReports)->get(route('reports.finance.pdf', ['month' => '2027-03']))->assertForbidden();
});

it('prints the monthly report as a pdf', function () {
    $response = $this->actingAs(staff(RolePreset::Accountant))->get(route('reports.finance.pdf', ['month' => '2027-03']));

    $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

it('keeps the minus sign in front of a negative amount on arabic screens', function () {
    $accountant = staff(RolePreset::Accountant);
    $accountant->update(['locale' => 'ar']);
    $rent = ExpenseCategory::factory()->create(['name' => 'إيجار']);
    app(RecordExpense::class)->handle(['expense_category_id' => $rent->id, 'amount' => '200', 'payee' => 'المالك', 'paid_on' => '2027-03-01', 'note' => null], null, $accountant);

    $this->actingAs($accountant)->get(route('reports.finance'))
        ->assertOk()
        ->assertSee('<span dir="ltr">-200.00 EGP</span>', false);
});
