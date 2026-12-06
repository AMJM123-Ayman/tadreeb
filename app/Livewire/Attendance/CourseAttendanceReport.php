<?php

namespace App\Livewire\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Support\AttendanceRate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class CourseAttendanceReport extends Component
{
    public Course $course;

    public function mount(Course $course): void
    {
        $user = auth()->user();

        abort_unless($user->can('attendance.view'), 403);
        abort_if($user->hasRole(RolePreset::Trainer->value) && $course->trainer_id !== $user->trainer?->id, 403);

        $this->course = $course;
    }

    public function render(): View
    {
        $enrollments = Enrollment::query()
            ->with('student:id,name,name_en')
            ->where('course_id', $this->course->id)
            ->where('status', EnrollmentStatus::Active)
            ->get();

        $students = $enrollments
            ->map(fn (Enrollment $enrollment) => [
                'enrollment' => $enrollment,
                'rate' => AttendanceRate::forEnrollment($enrollment),
            ])
            ->sortBy(fn (array $row) => $row['enrollment']->student->localName())
            ->values();

        $sessions = CourseSession::query()
            ->where('course_id', $this->course->id)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->with('attendance:id,course_session_id,status')
            ->orderBy('date')
            ->orderBy('starts_at')
            ->get()
            ->filter(fn (CourseSession $session) => $session->isHeld())
            ->map(function (CourseSession $session) use ($enrollments) {
                $attended = $session->attendance->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])->count();
                $excused = $session->attendance->where('status', AttendanceStatus::Excused)->count();

                return [
                    'session' => $session,
                    'attended' => $attended,
                    'rate' => AttendanceRate::calculate($enrollments->count(), $attended, 0, $excused),
                ];
            })
            ->values();

        return view('livewire.attendance.course-attendance-report', compact('students', 'sessions'))
            ->title(__('Attendance for :course', ['course' => $this->course->localName('title')]));
    }
}
