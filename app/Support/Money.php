<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Amounts travel as decimal strings ("1500.00") and are added as integer
 * minor units, so no total ever goes through a float.
 */
class Money
{
    public static function toMinor(string $decimal): int
    {
        $decimal = trim($decimal);

        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $decimal, $m)) {
            throw new InvalidArgumentException("\"{$decimal}\" is not an amount with at most two decimals.");
        }

        $minor = ((int) $m[2]) * 100 + (int) str_pad($m[3] ?? '0', 2, '0');

        return $m[1] === '-' ? -$minor : $minor;
    }

    public static function fromMinor(int $minor): string
    {
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        return $sign.intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format(string $decimal, ?string $currency = null): string
    {
        $minor = self::toMinor($decimal);
        $sign = $minor < 0 ? '-' : '';
        $minor = abs($minor);

        $whole = number_format(intdiv($minor, 100), 0, '.', ',');
        $cents = str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);

        return $sign.$whole.'.'.$cents.' '.($currency ?? Settings::get('currency'));
    }
}
