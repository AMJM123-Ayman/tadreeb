<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * MySQL returns TIME as HH:MM:SS; the app works in HH:MM.
 */
trait HasClockTimes
{
    /** @return Attribute<string, string> */
    protected function startsAt(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => $value === null ? null : substr($value, 0, 5));
    }

    /** @return Attribute<string, string> */
    protected function endsAt(): Attribute
    {
        return Attribute::make(get: fn (?string $value) => $value === null ? null : substr($value, 0, 5));
    }
}
