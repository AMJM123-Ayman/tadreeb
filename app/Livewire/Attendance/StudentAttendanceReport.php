<?php

namespace App\Livewire\Attendance;

use App\Models\Enrollment;
use App\Models\Student;
use App\Support\AttendanceRate;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class StudentAttendanceReport extends Component
{
    public Student $student;

    public function mount(Student $student): void
    {
        abort_unless(auth()->user()->can('attendance.view') && auth()->user()->can('view', $student), 403);

        $this->student = $student;
    }

    public function render(): View
    {
        $courses = $this->student->enrollments()
            ->with([
                'course:id,title,title_en',
                'attendance' => fn ($q) => $q->with('session:id,date,starts_at,ends_at')->latest('marked_at'),
            ])
            ->latest('enrolled_on')
            ->get()
            ->map(fn (Enrollment $enrollment) => [
                'enrollment' => $enrollment,
                'rate' => AttendanceRate::forEnrollment($enrollment),
            ]);

        return view('livewire.attendance.student-attendance-report', compact('courses'))
            ->title(__('Attendance of :name', ['name' => $this->student->localName()]));
    }
}
