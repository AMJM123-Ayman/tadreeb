<?php

namespace App\Queries\Dashboard;

use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class OutstandingTotals
{
    /**
     * Everything still owed, and how many dues have an installment that fell
     * due before today and is not covered. Same rules as OutstandingDues,
     * in one query.
     *
     * @return array{outstanding: string, overdue_count: int}
     */
    public static function get(): array
    {
        $today = CarbonImmutable::today()->toDateString();

        $row = DB::query()
            ->fromSub(function ($q) use ($today) {
                $q->from('dues')
                    ->join('enrollments', 'enrollments.id', '=', 'dues.enrollment_id')
                    ->join('students', 'students.id', '=', 'enrollments.student_id')
                    ->whereNull('students.deleted_at')
                    ->select('dues.net_amount')
                    ->selectRaw('(select coalesce(sum(r.amount), 0) from receipt_vouchers r where r.due_id = dues.id and r.cancelled_at is null) as paid')
                    ->selectRaw('(select coalesce(sum(i.amount), 0) from installments i where i.due_id = dues.id and i.due_on < ?) as past_due', [$today]);
            }, 'd')
            ->whereColumn('net_amount', '>', 'paid')
            ->selectRaw('coalesce(sum(net_amount - paid), 0) as outstanding')
            ->selectRaw('coalesce(sum(case when past_due > paid then 1 else 0 end), 0) as overdue_count')
            ->first();

        return [
            'outstanding' => Money::fromMinor(Money::toMinor((string) $row->outstanding)),
            'overdue_count' => (int) $row->overdue_count,
        ];
    }
}
