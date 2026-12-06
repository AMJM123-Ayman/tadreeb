<?php

namespace App\Queries\Dashboard;

use App\Support\AttendanceRate;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AttendanceToday
{
    /**
     * Rate over the marks saved today so far, with the same rule as the
     * per-student rate: late counts as attended, excused is left out.
     */
    public static function rate(): ?float
    {
        $counts = DB::table('attendance')
            ->join('course_sessions', 'course_sessions.id', '=', 'attendance.course_session_id')
            ->whereDate('course_sessions.date', CarbonImmutable::today())
            ->groupBy('attendance.status')
            ->selectRaw('attendance.status, count(*) as total')
            ->pluck('total', 'status');

        return AttendanceRate::calculate(
            held: (int) $counts->sum(),
            present: (int) ($counts['present'] ?? 0),
            late: (int) ($counts['late'] ?? 0),
            excused: (int) ($counts['excused'] ?? 0),
        );
    }
}
