<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For vouchers: never deleted, only cancelled with a reason.
 */
trait Cancellable
{
    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function scopeValid(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('cancelled_at'));
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}
