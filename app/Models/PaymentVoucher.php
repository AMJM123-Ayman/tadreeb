<?php

namespace App\Models;

use App\Models\Concerns\Audited;
use App\Models\Concerns\Cancellable;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $number
 * @property int $expense_category_id
 * @property string $amount
 * @property string $payee
 * @property CarbonImmutable $paid_on
 * @property string|null $note
 * @property string|null $attachment_path
 * @property int $created_by
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancel_reason
 */
class PaymentVoucher extends Model
{
    use Audited, Cancellable;

    protected $fillable = ['number', 'expense_category_id', 'amount', 'payee', 'paid_on', 'note', 'attachment_path', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_on' => 'immutable_date',
            'cancelled_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<ExpenseCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
