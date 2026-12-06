<?php

namespace App\Actions\Finance;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentExceedsBalance;
use App\Models\Due;
use App\Models\ReceiptVoucher;
use App\Models\User;
use App\Support\Money;
use App\Support\VoucherNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecordPayment
{
    /**
     * @throws PaymentExceedsBalance
     */
    public function handle(Due $due, string $amount, PaymentMethod $method, CarbonImmutable $paidOn, User $by): ReceiptVoucher
    {
        return DB::transaction(function () use ($due, $amount, $method, $paidOn, $by) {
            // The lock makes a second payment wait until the first one is saved,
            // so both are checked against the balance that is really left.
            $due = Due::whereKey($due->id)->lockForUpdate()->firstOrFail();

            $balance = $due->balance();
            $minor = Money::toMinor($amount);

            if ($minor <= 0 || $minor > Money::toMinor($balance)) {
                throw new PaymentExceedsBalance($balance);
            }

            return ReceiptVoucher::create([
                'number' => VoucherNumber::next(VoucherNumber::RECEIPT),
                'due_id' => $due->id,
                'student_id' => $due->enrollment->student_id,
                'amount' => Money::fromMinor($minor),
                'method' => $method,
                'paid_on' => $paidOn->toDateString(),
                'received_by' => $by->id,
            ]);
        });
    }
}
