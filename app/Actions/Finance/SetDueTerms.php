<?php

namespace App\Actions\Finance;

use App\Exceptions\DueTermsLocked;
use App\Models\Due;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SetDueTerms
{
    /**
     * @param  array<int, array{amount: string, due_on: string}>  $installments
     *
     * @throws DueTermsLocked
     * @throws InvalidArgumentException
     */
    public function handle(Due $due, string $discount, array $installments): Due
    {
        return DB::transaction(function () use ($due, $discount, $installments) {
            $due = Due::whereKey($due->id)->lockForUpdate()->firstOrFail();

            if ($due->receipts()->valid()->exists()) {
                throw new DueTermsLocked;
            }

            $amount = Money::toMinor($due->amount);
            $discountMinor = Money::toMinor($discount);

            if ($discountMinor < 0 || $discountMinor > $amount) {
                throw new InvalidArgumentException('The discount must be between zero and the fee.');
            }

            $net = $amount - $discountMinor;
            $parts = array_map(fn (array $row) => Money::toMinor((string) $row['amount']), $installments);

            if (array_sum($parts) !== $net || ($net > 0 && $installments === []) || min($parts ?: [1]) <= 0) {
                throw new InvalidArgumentException('Installments must be positive and add up to the net amount.');
            }

            $due->update(['discount' => Money::fromMinor($discountMinor), 'net_amount' => Money::fromMinor($net)]);
            $due->installments()->delete();

            $sorted = collect($installments)->sortBy('due_on')->values();

            foreach ($sorted as $index => $row) {
                $due->installments()->create([
                    'sequence' => $index + 1,
                    'amount' => Money::fromMinor(Money::toMinor((string) $row['amount'])),
                    'due_on' => CarbonImmutable::parse($row['due_on'])->toDateString(),
                ]);
            }

            return $due->refresh();
        });
    }
}
