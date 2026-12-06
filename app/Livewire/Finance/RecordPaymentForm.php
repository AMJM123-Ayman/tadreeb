<?php

namespace App\Livewire\Finance;

use App\Actions\Finance\RecordPayment;
use App\Enums\PaymentMethod;
use App\Exceptions\PaymentExceedsBalance;
use App\Models\Due;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class RecordPaymentForm extends Component
{
    public Due $due;

    public string $amount = '';

    public string $method = 'cash';

    public string $paid_on = '';

    public function mount(Due $due): void
    {
        $this->authorize('pay', $due);
        $this->due = $due;
        $this->amount = $due->balance();
        $this->paid_on = CarbonImmutable::today()->toDateString();
    }

    public function save(RecordPayment $record): void
    {
        $this->authorize('pay', $this->due);

        $this->amount = str_replace([',', ' '], '', trim($this->amount));

        $this->validate([
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        try {
            $receipt = $record->handle($this->due, $this->amount, PaymentMethod::from($this->method), CarbonImmutable::parse($this->paid_on), auth()->user());
        } catch (PaymentExceedsBalance $refused) {
            $this->addError('amount', $refused->messageForPeople());

            return;
        }

        Flux::toast(variant: 'success', text: __('Receipt :number recorded.', ['number' => $receipt->number]));

        $this->redirectRoute('students.dues', $this->due->enrollment->student_id, navigate: true);
    }

    public function render(): View
    {
        $this->due->loadMissing('enrollment.student', 'enrollment.course');

        return view('livewire.finance.record-payment-form')->title(__('Record a payment'));
    }
}
