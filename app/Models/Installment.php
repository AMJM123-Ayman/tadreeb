<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $due_id
 * @property int $sequence
 * @property string $amount
 * @property CarbonImmutable $due_on
 */
class Installment extends Model
{
    protected $fillable = ['sequence', 'amount', 'due_on'];

    protected function casts(): array
    {
        return [
            'sequence' => 'integer',
            'amount' => 'decimal:2',
            'due_on' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Due, $this> */
    public function due(): BelongsTo
    {
        return $this->belongsTo(Due::class);
    }
}
