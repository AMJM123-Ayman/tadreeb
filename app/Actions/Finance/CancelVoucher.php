<?php

namespace App\Actions\Finance;

use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CancelVoucher
{
    /**
     * Vouchers are never deleted. A wrong one is marked cancelled with a
     * reason, stays on screen and drops out of every total.
     */
    public function handle(ReceiptVoucher|PaymentVoucher $voucher, string $reason, User $by): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new InvalidArgumentException('A cancelled voucher needs a reason.');
        }

        DB::transaction(function () use ($voucher, $reason, $by) {
            $locked = $voucher::whereKey($voucher->id)->lockForUpdate()->firstOrFail();

            if ($locked->cancelled_at !== null) {
                throw new DomainException("Voucher {$locked->number} is already cancelled.");
            }

            $locked->forceFill([
                'cancelled_at' => CarbonImmutable::now(),
                'cancelled_by' => $by->id,
                'cancel_reason' => $reason,
            ])->saveQuietly();

            Audit::record('voucher_cancelled', $locked, [], ['number' => $locked->number, 'amount' => $locked->amount, 'reason' => $reason], $by->id);

            $voucher->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
