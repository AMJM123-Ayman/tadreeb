<?php

namespace App\Livewire\Finance;

use App\Actions\Finance\RecordExpense;
use App\Models\ExpenseCategory;
use App\Models\PaymentVoucher;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('New expense')]
class ExpenseForm extends Component
{
    use WithFileUploads;

    public ?int $expense_category_id = null;

    public string $amount = '';

    public string $payee = '';

    public string $paid_on = '';

    public string $note = '';

    /** @var TemporaryUploadedFile|null */
    public $attachment = null;

    public function mount(): void
    {
        $this->authorize('create', PaymentVoucher::class);
        $this->paid_on = CarbonImmutable::today()->toDateString();
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ExpenseCategory::where('is_active', true)->orderBy('name')->get();
    }

    public function save(RecordExpense $record): void
    {
        $this->authorize('create', PaymentVoucher::class);

        $this->amount = str_replace([',', ' '], '', trim($this->amount));
        $this->payee = trim($this->payee);

        $validated = $this->validate([
            'expense_category_id' => ['required', 'integer', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'payee' => ['required', 'string', 'max:150'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $validated['note'] = trim((string) $validated['note']) ?: null;

        $voucher = $record->handle($validated, $this->attachment, auth()->user());

        Flux::toast(variant: 'success', text: __('Expense :number recorded.', ['number' => $voucher->number]));

        $this->redirectRoute('expenses.index', ['month' => $voucher->paid_on->format('Y-m')], navigate: true);
    }
}
