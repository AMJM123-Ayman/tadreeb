<?php

namespace App\Queries\Finance;

use App\Models\ExpenseCategory;
use App\Models\PaymentVoucher;
use App\Models\ReceiptVoucher;
use App\Support\Money;
use Carbon\CarbonImmutable;

class MonthlySummary
{
    /**
     * Income and expenses of one month, cancelled vouchers left out.
     *
     * @return array{income: string, expenses: string, net: string, expensesByCategory: array<string, string>}
     */
    public static function for(int $year, int $month): array
    {
        [$from, $to] = self::range($year, $month);

        $income = Money::toMinor((string) (ReceiptVoucher::valid()->whereBetween('paid_on', [$from, $to])->sum('amount') ?: '0'));
        $expenses = Money::toMinor((string) (PaymentVoucher::valid()->whereBetween('paid_on', [$from, $to])->sum('amount') ?: '0'));

        $byCategory = PaymentVoucher::valid()
            ->whereBetween('paid_on', [$from, $to])
            ->selectRaw('expense_category_id, sum(amount) as total')
            ->groupBy('expense_category_id')
            ->pluck('total', 'expense_category_id');

        $names = ExpenseCategory::whereKey($byCategory->keys())->get()->mapWithKeys(fn (ExpenseCategory $c) => [$c->id => $c->localName()]);

        return [
            'income' => Money::fromMinor($income),
            'expenses' => Money::fromMinor($expenses),
            'net' => Money::fromMinor($income - $expenses),
            'expensesByCategory' => $byCategory
                ->mapWithKeys(fn ($total, $id) => [$names[$id] => Money::fromMinor(Money::toMinor((string) $total))])
                ->sortDesc()
                ->all(),
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public static function range(int $year, int $month): array
    {
        $start = CarbonImmutable::create($year, $month, 1);

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }
}
