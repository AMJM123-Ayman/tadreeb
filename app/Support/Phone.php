<?php

namespace App\Support;

class Phone
{
    /**
     * Digits only, with a leading + kept, so "0100 111-2222" and
     * "01001112222" are the same number.
     */
    public static function normalize(?string $phone): string
    {
        $phone = trim((string) $phone);
        $plus = str_starts_with($phone, '+') ? '+' : '';

        return $plus.preg_replace('/\D+/', '', $phone);
    }
}
