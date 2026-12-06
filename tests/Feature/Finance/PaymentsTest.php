<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\RecordPayment;
use App\Actions\Finance\SetDueTerms;
use App\Actions\Students\DeleteStudent;
use App\Enums\PaymentMethod;
use App\Enums\RolePreset;
use App\Exceptions\DueTermsLocked;
use App\Exceptions\PaymentExceedsBalance;
use App\Livewire\Finance\RecordPaymentForm;
use App\Livewire\Finance\StudentDues;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Due;
use App\Models\ReceiptVoucher;
use App\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2027-03-10 10:00');
});

function dueOf(string $fee = '1000.00'): Due
{
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), Course::factory()->create(['fee' => $fee]));

    return $enrollment->due()->firstOrFail();
}

function pay(Due $due, string $amount, ?User $by = null): ReceiptVoucher
{
    return app(RecordPayment::class)->handle($due, $amount, PaymentMethod::Cash, CarbonImmutable::today(), $by ?? staff(RolePreset::Accountant));
}

it('takes payments off the balance and puts a cancelled one back', function () {
    $due = dueOf();
    $accountant = staff(RolePreset::Accountant);

    $receipt = pay($due, '300', $accountant);
    expect($due->refresh()->balance())->toBe('700.00');

    expect(fn () => pay($due, '800', $accountant))->toThrow(PaymentExceedsBalance::class);
    expect($due->refresh()->balance())->toBe('700.00');

    app(CancelVoucher::class)->handle($receipt, 'Wrong student', $accountant);

    expect($due->refresh()->balance())->toBe('1000.00')
        ->and($receipt->refresh()->cancelled_at)->not->toBeNull()
        ->and($receipt->cancel_reason)->toBe('Wrong student')
        ->and(AuditLog::where('action', 'voucher_cancelled')->count())->toBe(1);
});

it('refuses a zero or negative payment', function (string $amount) {
    expect(fn () => pay(dueOf(), $amount))->toThrow(PaymentExceedsBalance::class);
})->with(['0', '0.00', '-5']);

it('refuses to cancel a voucher twice', function () {
    $receipt = pay(dueOf(), '100');
    $accountant = staff(RolePreset::Accountant);
    app(CancelVoucher::class)->handle($receipt, 'Typo', $accountant);

    expect(fn () => app(CancelVoucher::class)->handle($receipt->refresh(), 'Again', $accountant))->toThrow(DomainException::class);
});

it('numbers receipts in order and starts again each year', function () {
    $due = dueOf();

    expect(pay($due, '100')->number)->toBe('R-2027-00001')
        ->and(pay($due, '100')->number)->toBe('R-2027-00002');

    CarbonImmutable::setTestNow('2028-01-02 09:00');

    expect(pay($due, '100')->number)->toBe('R-2028-00001');
});

it('keeps the balance from going negative when two payments race', function () {
    $due = dueOf();
    $accountant = staff(RolePreset::Accountant);

    DB::transaction(fn () => pay($due, '600', $accountant));

    expect(fn () => DB::transaction(fn () => pay(Due::find($due->id), '600', $accountant)))
        ->toThrow(PaymentExceedsBalance::class);

    expect($due->refresh()->balance())->toBe('400.00')
        ->and(ReceiptVoucher::count())->toBe(1);
});

it('sets a discount and installments while nothing is paid', function () {
    $due = dueOf();

    app(SetDueTerms::class)->handle($due, '100', [
        ['amount' => '450', 'due_on' => '2027-03-15'],
        ['amount' => '450.00', 'due_on' => '2027-04-15'],
    ]);

    $due->refresh();
    expect($due->net_amount)->toBe('900.00')
        ->and($due->installments)->toHaveCount(2)
        ->and($due->balance())->toBe('900.00');
});

it('refuses installments that do not add up to the net amount', function () {
    expect(fn () => app(SetDueTerms::class)->handle(dueOf(), '0', [
        ['amount' => '400', 'due_on' => '2027-03-15'],
        ['amount' => '500', 'due_on' => '2027-04-15'],
    ]))->toThrow(InvalidArgumentException::class);
});

it('refuses new terms once a payment exists', function () {
    $due = dueOf();
    pay($due, '100');

    expect(fn () => app(SetDueTerms::class)->handle($due, '100', [['amount' => '900', 'due_on' => '2027-03-15']]))
        ->toThrow(DueTermsLocked::class);
});

it('lets the accountant record a payment from the screen', function () {
    $due = dueOf();
    $this->actingAs(staff(RolePreset::Accountant));

    Livewire::test(RecordPaymentForm::class, ['due' => $due])
        ->set('amount', '250')
        ->set('method', 'bank_transfer')
        ->call('save')
        ->assertHasNoErrors();

    expect($due->refresh()->balance())->toBe('750.00');
});

it('shows the refusal on the payment screen', function () {
    $due = dueOf();
    $this->actingAs(staff(RolePreset::Accountant));

    Livewire::test(RecordPaymentForm::class, ['due' => $due])
        ->set('amount', '1000.01')
        ->call('save')
        ->assertHasErrors('amount');
});

it('refuses the payment screen and the dues page to a registrar', function () {
    $due = dueOf();
    $this->actingAs(staff(RolePreset::Registrar));

    $this->get(route('dues.pay', $due))->assertForbidden();
    $this->get(route('students.dues', $due->enrollment->student_id))->assertForbidden();
});

it('shows dues, installments and receipts to the accountant', function () {
    $due = dueOf();
    $receipt = pay($due, '300');
    $this->actingAs(staff(RolePreset::Accountant));

    $this->get(route('students.dues', $due->enrollment->student_id))
        ->assertOk()
        ->assertSee($receipt->number)
        ->assertSee('700.00');
});

it('cancels a receipt from the dues page with a reason', function () {
    $due = dueOf();
    $receipt = pay($due, '300');
    $this->actingAs(staff(RolePreset::Accountant));

    Livewire::test(StudentDues::class, ['student' => $due->enrollment->student])
        ->call('startCancel', $receipt->id)
        ->set('cancelReason', '')
        ->call('cancelReceipt')
        ->assertHasErrors('cancelReason')
        ->set('cancelReason', 'Entered twice')
        ->call('cancelReceipt')
        ->assertHasNoErrors();

    expect($receipt->refresh()->cancelled_at)->not->toBeNull();
});

it('does not delete a student who has payments', function () {
    $due = dueOf();
    pay($due, '100');
    $student = $due->enrollment->student;

    expect(fn () => app(DeleteStudent::class)->handle($student))->toThrow(DomainException::class);
    expect(Student::find($student->id))->not->toBeNull();
});

it('deletes a student with no payments', function () {
    $student = dueOf()->enrollment->student;

    app(DeleteStudent::class)->handle($student);

    expect(Student::find($student->id))->toBeNull()
        ->and(Student::withTrashed()->find($student->id))->not->toBeNull();
});
