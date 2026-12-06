<?php

namespace App\Livewire\Students;

use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Enrollments\WithdrawEnrollment;
use App\Actions\Students\DeleteStudent;
use App\Exceptions\EnrollmentRefused;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use DomainException;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class StudentShow extends Component
{
    public Student $student;

    public ?int $course_id = null;

    public function mount(Student $student): void
    {
        $this->authorize('view', $student);
        $this->student = $student;
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function openCourses(): Collection
    {
        $taken = $this->student->enrollments()->where('status', 'active')->pluck('course_id');

        return Course::query()
            ->whereIn('status', ['planned', 'running'])
            ->whereNotIn('id', $taken)
            ->withCount(['enrollments as taken_seats' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('starts_on')
            ->get();
    }

    public function enroll(EnrollStudent $enroll): void
    {
        $this->authorize('enroll', $this->student);
        $this->validate(['course_id' => ['required', 'integer', 'exists:courses,id']]);

        try {
            $enroll->handle($this->student, Course::findOrFail($this->course_id));
        } catch (EnrollmentRefused $refused) {
            $this->addError('course_id', $refused->messageForPeople());

            return;
        }

        $this->reset('course_id');
        unset($this->openCourses);
        Flux::toast(variant: 'success', text: __('Student enrolled.'));
    }

    public function withdraw(int $enrollmentId, WithdrawEnrollment $withdraw): void
    {
        $this->authorize('enroll', $this->student);

        $enrollment = Enrollment::where('student_id', $this->student->id)->findOrFail($enrollmentId);
        $withdraw->handle($enrollment);

        unset($this->openCourses);
        Flux::toast(text: __('Student withdrawn from the course.'));
    }

    public function delete(DeleteStudent $delete): void
    {
        $this->authorize('delete', $this->student);

        try {
            $delete->handle($this->student);
        } catch (DomainException) {
            Flux::toast(variant: 'danger', text: __('This student has payments on record, so they can only be deactivated.'));

            return;
        }

        Flux::toast(text: __('Student deleted.'));
        $this->redirectRoute('students.index', navigate: true);
    }

    public function render(): View
    {
        $showMoney = auth()->user()->can('finance.view');

        $enrollments = $this->student->enrollments()
            ->with(array_filter([
                'course:id,title,title_en,status,starts_on,ends_on',
                $showMoney ? 'due.installments' : null,
            ]))
            ->latest('enrolled_on')
            ->get();

        return view('livewire.students.student-show', [
            'enrollments' => $enrollments,
            'showMoney' => $showMoney,
        ])->title($this->student->localName());
    }
}
