<?php

namespace App\Queries\Finance;

use App\Models\Course;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CollectedPerCourse
{
    /**
     * @return Collection<int, array{course: Course, collected: string}>
     */
    public static function for(int $year, int $month): Collection
    {
        [$from, $to] = MonthlySummary::range($year, $month);

        $totals = DB::table('receipt_vouchers')
            ->join('dues', 'dues.id', '=', 'receipt_vouchers.due_id')
            ->join('enrollments', 'enrollments.id', '=', 'dues.enrollment_id')
            ->whereNull('receipt_vouchers.cancelled_at')
            ->whereBetween('receipt_vouchers.paid_on', [$from, $to])
            ->groupBy('enrollments.course_id')
            ->selectRaw('enrollments.course_id, sum(receipt_vouchers.amount) as total')
            ->pluck('total', 'course_id');

        $courses = Course::withTrashed()->whereKey($totals->keys())->get()->keyBy('id');

        return $totals
            ->map(fn ($total, $courseId) => [
                'course' => $courses[$courseId],
                'collected' => Money::fromMinor(Money::toMinor((string) $total)),
            ])
            ->sortByDesc(fn (array $row) => Money::toMinor($row['collected']))
            ->values();
    }
}
