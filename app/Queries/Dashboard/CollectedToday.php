<?php

namespace App\Queries\Dashboard;

use App\Models\ReceiptVoucher;
use App\Support\Money;
use Carbon\CarbonImmutable;

class CollectedToday
{
    public static function total(): string
    {
        $sum = ReceiptVoucher::valid()->whereDate('paid_on', CarbonImmutable::today())->sum('amount');

        return Money::fromMinor(Money::toMinor((string) ($sum ?: '0')));
    }
}
