<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class VoucherNumber
{
    public const RECEIPT = 'R';

    public const PAYMENT = 'P';

    public const CERTIFICATE = 'C';

    /**
     * Next number for the type in the current year, e.g. R-2027-00042.
     * Call it inside the transaction that saves the voucher: the counter row
     * stays locked until that transaction ends, so numbers never repeat and
     * a rolled back voucher gives its number back.
     */
    public static function next(string $type): string
    {
        if (! in_array($type, [self::RECEIPT, self::PAYMENT], true)) {
            throw new InvalidArgumentException("Unknown voucher type {$type}.");
        }

        $year = CarbonImmutable::now()->year;

        return sprintf('%s-%d-%05d', $type, $year, self::increment($type, $year));
    }

    /**
     * Certificate serials run on their own counter, e.g. TD-2027-000123.
     */
    public static function nextCertificate(): string
    {
        $year = CarbonImmutable::now()->year;

        return sprintf('TD-%d-%06d', $year, self::increment(self::CERTIFICATE, $year));
    }

    private static function increment(string $type, int $year): int
    {
        $now = CarbonImmutable::now();

        DB::table('voucher_counters')->insertOrIgnore([
            'type' => $type, 'year' => $year, 'last_number' => 0, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $counter = DB::table('voucher_counters')->where('type', $type)->where('year', $year)->lockForUpdate()->first();
        $number = $counter->last_number + 1;

        DB::table('voucher_counters')->where('id', $counter->id)->update(['last_number' => $number, 'updated_at' => $now]);

        return $number;
    }
}
