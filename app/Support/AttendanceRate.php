<?php

namespace App\Support;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\CourseSession;
use App\Models\Enrollment;

class AttendanceRate
{
    /**
     * Percentage of held sessions the student attended, from the day they
     * enrolled. Late counts as attended, excused sessions are left out, and
     * a held session with no mark counts as absent. Null until there is at
     * least one session to count.
     */
    public static function forEnrollment(Enrollment $enrollment): ?float
    {
        $marks = Attendance::where('enrollment_id', $enrollment->id)
            ->pluck('status', 'course_session_id');

        $held = CourseSession::where('course_id', $enrollment->course_id)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->get()
            ->filter(fn (CourseSession $session) => $marks->has($session->id)
                || ($session->isHeld() && $session->date->gte($enrollment->enrolled_on)));

        $count = fn (AttendanceStatus $status) => $held->filter(fn (CourseSession $session) => $marks->get($session->id) === $status)->count();

        return self::calculate(
            held: $held->count(),
            present: $count(AttendanceStatus::Present),
            late: $count(AttendanceStatus::Late),
            excused: $count(AttendanceStatus::Excused),
        );
    }

    public static function calculate(int $held, int $present, int $late, int $excused): ?float
    {
        $counted = $held - $excused;

        if ($counted <= 0) {
            return null;
        }

        return round(($present + $late) * 100 / $counted, 1);
    }
}
