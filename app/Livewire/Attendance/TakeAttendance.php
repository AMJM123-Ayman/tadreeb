<?php

namespace App\Livewire\Attendance;

use App\Actions\Attendance\SaveAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\CourseSession;
use App\Models\Enrollment;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * @property-read Collection<int, Enrollment> $enrollments
 */
class TakeAttendance extends Component
{
    public CourseSession $session;

    /** @var array<int, string> enrollment id => status */
    public array $marks = [];

    public function mount(CourseSession $session): void
    {
        $this->authorize('take', $session);
        $this->session = $session;

        $this->marks = $session->attendance()
            ->pluck('status', 'enrollment_id')
            ->map(fn (AttendanceStatus $status) => $status->value)
            ->all();
    }

    /**
     * @return Collection<int, Enrollment>
     */
    #[Computed]
    public function enrollments(): Collection
    {
        return Enrollment::query()
            ->with('student:id,name,name_en')
            ->where('course_id', $this->session->course_id)
            ->where('status', EnrollmentStatus::Active)
            ->get()
            ->sortBy(fn (Enrollment $enrollment) => $enrollment->student->localName())
            ->values();
    }

    public function markAll(string $status): void
    {
        $status = AttendanceStatus::from($status)->value;

        foreach ($this->enrollments as $enrollment) {
            $this->marks[$enrollment->id] = $status;
        }
    }

    public function save(SaveAttendance $save): void
    {
        $this->authorize('take', $this->session);

        $this->validate([
            'marks' => ['array'],
            'marks.*' => ['nullable', Rule::enum(AttendanceStatus::class)],
        ]);

        $marks = collect($this->marks)
            ->filter()
            ->mapWithKeys(fn (string $status, int|string $id) => [(int) $id => AttendanceStatus::from($status)])
            ->all();

        $save->handle($this->session, $marks, auth()->user());

        $this->session->refresh();
        Flux::toast(variant: 'success', text: __('Attendance saved.'));
    }

    public function render(): View
    {
        return view('livewire.attendance.take-attendance')
            ->title(__('Attendance for :course', ['course' => $this->session->course->localName('title')]));
    }
}
