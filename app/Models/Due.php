<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property int $enrollment_id
 * @property string $amount
 * @property string $discount
 * @property string $net_amount
 * @property string|null $paid_total
 * @property string|null $past_due_total
 * @property string|null $balance_amount
 * @property string|null $overdue_amount
 */
class Due extends Model
{
    use Audited;

    protected $fillable = ['amount', 'discount', 'net_amount'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'discount' => 'decimal:2',
            'net_amount' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Enrollment, $this> */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /** @return HasMany<ReceiptVoucher, $this> */
    public function receipts(): HasMany
    {
        return $this->hasMany(ReceiptVoucher::class);
    }

    public function paid(): string
    {
        return Money::fromMinor(Money::toMinor((string) ($this->receipts()->valid()->sum('amount') ?: '0')));
    }

    /**
     * Net amount minus receipts that were not cancelled.
     */
    public function balance(): string
    {
        return Money::fromMinor(Money::toMinor($this->net_amount) - Money::toMinor($this->paid()));
    }

    /**
     * Spreads what was paid over the installments in order. Each row gets
     * paid (amount covered so far) and state: paid, partial, overdue or open.
     *
     * @return Collection<int, array{installment: Installment, paid: string, state: string}>
     */
    public function installmentProgress(): Collection
    {
        $left = Money::toMinor($this->paid());
        $today = CarbonImmutable::today();

        return $this->installments->map(function (Installment $installment) use (&$left, $today) {
            $amount = Money::toMinor($installment->amount);
            $covered = min($amount, max($left, 0));
            $left -= $covered;

            $state = match (true) {
                $covered === $amount => 'paid',
                $installment->due_on->lt($today) => 'overdue',
                $covered > 0 => 'partial',
                default => 'open',
            };

            return ['installment' => $installment, 'paid' => Money::fromMinor($covered), 'state' => $state];
        });
    }

    /** @return HasMany<Installment, $this> */
    public function installments(): HasMany
    {
        return $this->hasMany(Installment::class)->orderBy('sequence');
    }
}
