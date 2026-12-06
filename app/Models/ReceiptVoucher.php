<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\Audited;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $number
 * @property int $due_id
 * @property int $student_id
 * @property string $amount
 * @property PaymentMethod $method
 * @property CarbonImmutable $paid_on
 * @property int $received_by
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 */
class ReceiptVoucher extends Model
{
    use Audited;

    protected $fillable = ['number', 'due_id', 'student_id', 'amount', 'method', 'paid_on', 'received_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_on' => 'immutable_date',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * @param  Builder<ReceiptVoucher>  $query
     */
    public function scopeValid(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    public function due(): BelongsTo
    {
        return $this->belongsTo(Due::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
