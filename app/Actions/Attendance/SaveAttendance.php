<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\User;
use App\Support\Audit;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class SaveAttendance
{
    /**
     * Saves one mark per student. Marks for students who are not actively
     * enrolled in the session's course are dropped. Changed marks are
     * written to the audit log so a corrected absence can be traced.
     *
     * @param  array<int, AttendanceStatus>  $marks  enrollment id => status
     */
    public function handle(CourseSession $session, array $marks, User $by): void
    {
        if ($session->status === SessionStatus::Cancelled) {
            throw new DomainException('A cancelled session takes no attendance.');
        }

        DB::transaction(function () use ($session, $marks, $by) {
            $allowed = Enrollment::where('course_id', $session->course_id)
                ->where('status', EnrollmentStatus::Active)
                ->whereIn('id', array_keys($marks))
                ->pluck('id')
                ->all();

            $existing = Attendance::where('course_session_id', $session->id)
                ->whereIn('enrollment_id', $allowed)
                ->get()
                ->keyBy('enrollment_id');

            $now = CarbonImmutable::now();
            $before = [];
            $after = [];

            foreach ($allowed as $enrollmentId) {
                $status = $marks[$enrollmentId];
                $current = $existing->get($enrollmentId);

                if ($current?->status === $status) {
                    continue;
                }

                if ($current) {
                    $before[$enrollmentId] = $current->status->value;
                    $after[$enrollmentId] = $status->value;
                }

                Attendance::updateOrCreate(
                    ['course_session_id' => $session->id, 'enrollment_id' => $enrollmentId],
                    ['status' => $status, 'marked_by' => $by->id, 'marked_at' => $now],
                );
            }

            if ($session->status !== SessionStatus::Held) {
                $session->update(['status' => SessionStatus::Held]);
            }

            if ($before !== []) {
                Audit::record('attendance_changed', $session, $before, $after, $by->id);
            }
        });
    }
}
