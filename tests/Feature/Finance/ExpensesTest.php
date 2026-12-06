<?php

use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\RecordExpense;
use App\Enums\RolePreset;
use App\Livewire\Finance\ExpenseCategories;
use App\Livewire\Finance\ExpenseForm;
use App\Livewire\Finance\ExpenseIndex;
use App\Models\AuditLog;
use App\Models\ExpenseCategory;
use App\Models\PaymentVoucher;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2027-03-10 10:00');
    Storage::fake('local');
});

function fakePdf(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('invoice.pdf', '%PDF-1.4
1 0 obj << /Type /Catalog >> endobj
trailer << /Root 1 0 R >>
%%EOF
');
}

function expense(string $amount = '200', ?UploadedFile $file = null, ?User $by = null): PaymentVoucher
{
    return app(RecordExpense::class)->handle([
        'expense_category_id' => ExpenseCategory::factory()->create()->id,
        'amount' => $amount,
        'payee' => 'شركة الكهرباء',
        'paid_on' => '2027-03-05',
        'note' => null,
    ], $file, $by ?? staff(RolePreset::Accountant));
}

it('numbers expense vouchers on their own series', function () {
    expect(expense()->number)->toBe('P-2027-00001')
        ->and(expense()->number)->toBe('P-2027-00002');
});

it('stores an invoice privately', function () {
    $voucher = expense(file: fakePdf());

    expect($voucher->attachment_path)->toStartWith('expenses/');
    Storage::disk('local')->assertExists($voucher->attachment_path);
});

it('refuses a php file renamed to pdf', function () {
    $file = UploadedFile::fake()->createWithContent('invoice.pdf', "<?php echo 'hello';");

    expect(fn () => expense(file: $file))->toThrow(ValidationException::class);
    expect(PaymentVoucher::count())->toBe(0);
});

it('refuses an image with the wrong extension', function () {
    expect(fn () => expense(file: UploadedFile::fake()->image('invoice.gif')))->toThrow(ValidationException::class);
});

it('refuses an invoice over five megabytes', function () {
    expect(fn () => expense(file: UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')))
        ->toThrow(ValidationException::class);
});

it('serves the invoice only to finance users', function () {
    $voucher = expense(file: fakePdf());

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('expenses.attachment', $voucher))
        ->assertForbidden();

    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('expenses.attachment', $voucher))
        ->assertOk();
});

it('drops a cancelled expense out of the month total', function () {
    $accountant = staff(RolePreset::Accountant);
    expense('200', by: $accountant);
    $wrong = expense('75.50', by: $accountant);

    $this->actingAs($accountant);
    expect(Livewire::test(ExpenseIndex::class)->set('month', '2027-03')->get('monthTotal'))->toBe('275.50');

    app(CancelVoucher::class)->handle($wrong, 'Paid twice by mistake', $accountant);

    expect(Livewire::test(ExpenseIndex::class)->set('month', '2027-03')->get('monthTotal'))->toBe('200.00')
        ->and(AuditLog::where('action', 'voucher_cancelled')->count())->toBe(1);
});

it('records an expense from the form', function () {
    // Livewire drops a fake upload's metadata when the clock is moved, so this
    // test runs on the real date.
    CarbonImmutable::setTestNow();
    $category = ExpenseCategory::factory()->create();
    $this->actingAs(staff(RolePreset::Accountant));

    Livewire::test(ExpenseForm::class)
        ->set('expense_category_id', $category->id)
        ->set('amount', '1,250.00')
        ->set('payee', 'مكتبة النور')
        ->set('paid_on', CarbonImmutable::today()->toDateString())
        ->set('attachment', UploadedFile::fake()->image('invoice.jpg'))
        ->call('save')
        ->assertHasNoErrors();

    $voucher = PaymentVoucher::firstOrFail();
    expect($voucher->amount)->toBe('1250.00')
        ->and($voucher->attachment_path)->not->toBeNull();
});

it('refuses the expense pages to a registrar', function () {
    $this->actingAs(staff(RolePreset::Registrar));

    $this->get(route('expenses.index'))->assertForbidden();
    $this->get(route('expenses.create'))->assertForbidden();
});

it('lets the admin add and rename categories', function () {
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(ExpenseCategories::class)
        ->set('name', 'إيجار')
        ->set('name_en', 'Rent')
        ->call('save')
        ->assertHasNoErrors();

    $category = ExpenseCategory::where('name', 'إيجار')->firstOrFail();

    Livewire::test(ExpenseCategories::class)
        ->call('edit', $category->id)
        ->set('name', 'إيجار المقر')
        ->call('save');

    expect($category->refresh()->name)->toBe('إيجار المقر');
});

it('refuses the category list to an accountant', function () {
    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('expense-categories.index'))
        ->assertForbidden();
});
