<?php

namespace App\Livewire\Finance;

use App\Actions\Finance\CancelVoucher;
use App\Models\ExpenseCategory;
use App\Models\PaymentVoucher;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Expenses')]
class ExpenseIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $month = '';

    #[Url]
    public string $category = '';

    public ?int $cancellingId = null;

    public string $cancelReason = '';

    public function mount(): void
    {
        $this->authorize('viewAny', PaymentVoucher::class);

        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)) {
            $this->month = CarbonImmutable::today()->format('Y-m');
        }
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['month', 'category'], true)) {
            $this->resetPage();
        }
    }

    private function start(): CarbonImmutable
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $this->month)
            ? CarbonImmutable::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay()
            : CarbonImmutable::today()->startOfMonth();
    }

    /**
     * @return Builder<PaymentVoucher>
     */
    private function query(): Builder
    {
        $start = $this->start();

        return PaymentVoucher::query()
            ->whereBetween('paid_on', [$start->toDateString(), $start->endOfMonth()->toDateString()])
            ->when($this->category !== '', fn ($q) => $q->where('expense_category_id', (int) $this->category));
    }

    /** @return LengthAwarePaginator<int, PaymentVoucher> */
    #[Computed]
    public function vouchers(): LengthAwarePaginator
    {
        return $this->query()
            ->with(['category:id,name,name_en', 'creator:id,name'])
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(25);
    }

    #[Computed]
    public function monthTotal(): string
    {
        return Money::fromMinor(Money::toMinor((string) ($this->query()->valid()->sum('amount') ?: '0')));
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    #[Computed]
    public function categories(): Collection
    {
        return ExpenseCategory::orderBy('name')->get();
    }

    public function startCancel(int $id): void
    {
        $voucher = PaymentVoucher::findOrFail($id);
        $this->authorize('cancel', $voucher);

        $this->cancellingId = $voucher->id;
        $this->reset('cancelReason');
        $this->resetErrorBag();
        Flux::modal('cancel-expense')->show();
    }

    public function cancelExpense(CancelVoucher $cancel): void
    {
        $voucher = PaymentVoucher::findOrFail((int) $this->cancellingId);
        $this->authorize('cancel', $voucher);

        $this->validate(['cancelReason' => ['required', 'string', 'min:3', 'max:255']]);

        $cancel->handle($voucher, $this->cancelReason, auth()->user());

        $this->reset('cancellingId', 'cancelReason');
        unset($this->monthTotal, $this->vouchers);
        Flux::modal('cancel-expense')->close();
        Flux::toast(text: __('Voucher :number cancelled.', ['number' => $voucher->number]));
    }
}
