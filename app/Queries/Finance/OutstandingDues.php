<?php

namespace App\Queries\Finance;

use App\Models\Due;
use App\Models\Enrollment;
use App\Models\Student;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OutstandingDues
{
    private const PAID = '(select coalesce(sum(r.amount), 0) from receipt_vouchers r where r.due_id = dues.id and r.cancelled_at is null)';

    private const PAST_DUE = '(select coalesce(sum(i.amount), 0) from installments i where i.due_id = dues.id and i.due_on < ?)';

    /**
     * Dues with something left to pay. Payments cover installments in order,
     * so a due is overdue when what was paid is less than everything that
     * fell due before today. Each row carries paid_total, balance_amount and
     * overdue_amount as decimal strings.
     *
     * @return LengthAwarePaginator<int, Due>
     */
    public static function get(bool $overdueOnly = false, int $perPage = 25): LengthAwarePaginator
    {
        $today = CarbonImmutable::today()->toDateString();

        $page = Due::query()
            ->select('dues.*')
            ->selectRaw(self::PAID.' as paid_total')
            ->selectRaw(self::PAST_DUE.' as past_due_total', [$today])
            ->whereRaw('dues.net_amount > '.self::PAID)
            ->whereIn('enrollment_id', Enrollment::select('id')->whereIn('student_id', Student::select('id')))
            ->when($overdueOnly, fn ($q) => $q->whereRaw(self::PAST_DUE.' > '.self::PAID, [$today]))
            ->with(['enrollment.student:id,name,name_en,phone', 'enrollment.course:id,title,title_en'])
            ->orderBy('dues.id')
            ->paginate($perPage);

        $page->getCollection()->each(function (Due $due) {
            $paid = Money::toMinor((string) $due->paid_total);
            $pastDue = Money::toMinor((string) $due->past_due_total);

            $due->paid_total = Money::fromMinor($paid);
            $due->balance_amount = Money::fromMinor(Money::toMinor($due->net_amount) - $paid);
            $due->overdue_amount = Money::fromMinor(max($pastDue - $paid, 0));
        });

        return $page;
    }
}
