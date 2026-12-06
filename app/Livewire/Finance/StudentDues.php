<?php

namespace App\Livewire\Finance;

use App\Actions\Finance\CancelVoucher;
use App\Actions\Finance\SetDueTerms;
use App\Exceptions\DueTermsLocked;
use App\Models\Due;
use App\Models\ReceiptVoucher;
use App\Models\Student;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Component;

class StudentDues extends Component
{
    public Student $student;

    public ?int $cancellingId = null;

    public string $cancelReason = '';

    public ?int $termsDueId = null;

    public string $discount = '0.00';

    /** @var array<int, array{amount: string, due_on: string}> */
    public array $plan = [];

    public function mount(Student $student): void
    {
        abort_unless(auth()->user()->can('finance.view'), 403);
        $this->student = $student;
    }

    public function startCancel(int $receiptId): void
    {
        $receipt = $this->receipt($receiptId);
        $this->authorize('cancel', $receipt);

        $this->cancellingId = $receipt->id;
        $this->reset('cancelReason');
        $this->resetErrorBag();
        Flux::modal('cancel-receipt')->show();
    }

    public function cancelReceipt(CancelVoucher $cancel): void
    {
        $receipt = $this->receipt((int) $this->cancellingId);
        $this->authorize('cancel', $receipt);

        $this->validate(['cancelReason' => ['required', 'string', 'min:3', 'max:255']]);

        $cancel->handle($receipt, $this->cancelReason, auth()->user());

        $this->reset('cancellingId', 'cancelReason');
        Flux::modal('cancel-receipt')->close();
        Flux::toast(text: __('Receipt :number cancelled.', ['number' => $receipt->number]));
    }

    public function editTerms(int $dueId): void
    {
        $due = $this->dueOf($dueId);
        $this->authorize('update', $due);

        $this->termsDueId = $due->id;
        $this->discount = $due->discount;
        $this->plan = $due->installments->map(fn ($i) => ['amount' => $i->amount, 'due_on' => $i->due_on->toDateString()])->all();
        $this->resetErrorBag();
        Flux::modal('due-terms')->show();
    }

    public function addInstallment(): void
    {
        $last = end($this->plan);
        $this->plan[] = [
            'amount' => '0.00',
            'due_on' => $last ? CarbonImmutable::parse($last['due_on'])->addMonth()->toDateString() : now()->toDateString(),
        ];
    }

    public function removeInstallment(int $index): void
    {
        unset($this->plan[$index]);
        $this->plan = array_values($this->plan);
    }

    public function saveTerms(SetDueTerms $setTerms): void
    {
        $due = $this->dueOf((int) $this->termsDueId);
        $this->authorize('update', $due);

        $this->validate([
            'discount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'plan' => ['array', 'max:24'],
            'plan.*.amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'plan.*.due_on' => ['required', 'date'],
        ]);

        $net = Money::toMinor($due->amount) - Money::toMinor($this->discount);
        $sum = array_sum(array_map(fn ($row) => Money::toMinor($row['amount']), $this->plan));

        if ($net < 0) {
            $this->addError('discount', __('The discount cannot be more than the fee.'));

            return;
        }

        if ($sum !== $net) {
            $this->addError('plan', __('The installments add up to :sum but the amount to pay is :net.', ['sum' => Money::fromMinor($sum), 'net' => Money::fromMinor($net)]));

            return;
        }

        try {
            $setTerms->handle($due, $this->discount, $this->plan);
        } catch (DueTermsLocked $locked) {
            $this->addError('plan', $locked->messageForPeople());

            return;
        } catch (InvalidArgumentException) {
            $this->addError('plan', __('Each installment must be more than zero.'));

            return;
        }

        $this->reset('termsDueId', 'plan');
        Flux::modal('due-terms')->close();
        Flux::toast(variant: 'success', text: __('Payment plan saved.'));
    }

    private function receipt(int $id): ReceiptVoucher
    {
        return ReceiptVoucher::where('student_id', $this->student->id)->findOrFail($id);
    }

    private function dueOf(int $id): Due
    {
        return Due::whereHas('enrollment', fn ($q) => $q->where('student_id', $this->student->id))->findOrFail($id);
    }

    public function render(): View
    {
        $enrollments = $this->student->enrollments()
            ->with(['course:id,title,title_en', 'due.installments', 'due.receipts' => fn ($q) => $q->with('receiver:id,name')->orderBy('paid_on')->orderBy('id')])
            ->latest('enrolled_on')
            ->get();

        return view('livewire.finance.student-dues', ['enrollments' => $enrollments])
            ->title(__('Dues of :name', ['name' => $this->student->localName()]));
    }
}
