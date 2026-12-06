<?php

namespace App\Livewire\Admissions;

use App\Actions\Admissions\AcceptApplication;
use App\Enums\ApplicationStatus;
use App\Exceptions\EnrollmentRefused;
use App\Models\Application;
use App\Models\Course;
use App\Models\Student;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ApplicationShow extends Component
{
    public Application $application;

    public ?int $course_id = null;

    public string $noteBody = '';

    public function mount(Application $application): void
    {
        $this->authorize('view', $application);
        $this->application = $application;
        $this->course_id = $application->course_id;
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function openCourses(): Collection
    {
        return Course::query()
            ->whereIn('status', ['planned', 'running'])
            ->withCount(['enrollments as taken_seats' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('starts_on')
            ->get();
    }

    public function addNote(): void
    {
        $this->authorize('update', $this->application);
        $this->validate(['noteBody' => ['required', 'string', 'max:2000']]);

        $this->application->notes()->create(['user_id' => auth()->id(), 'body' => trim($this->noteBody)]);
        $this->reset('noteBody');
    }

    public function markContacted(): void
    {
        $this->authorize('update', $this->application);

        if ($this->application->status === ApplicationStatus::New) {
            $this->application->update(['status' => ApplicationStatus::Contacted]);
        }
    }

    public function reject(): void
    {
        $this->authorize('update', $this->application);

        if ($this->application->status->isOpen()) {
            $this->application->update(['status' => ApplicationStatus::Rejected]);
            Flux::toast(text: __('Application rejected.'));
        }
    }

    public function accept(AcceptApplication $accept): void
    {
        $this->authorize('update', $this->application);
        $this->authorize('create', Student::class);

        $this->validate(['course_id' => ['required', 'integer', 'exists:courses,id']]);

        try {
            $enrollment = $accept->handle($this->application, Course::findOrFail($this->course_id));
        } catch (EnrollmentRefused $refused) {
            $this->addError('course_id', $refused->messageForPeople());

            return;
        }

        Flux::toast(variant: 'success', text: __('Accepted and enrolled.'));

        $this->redirectRoute('students.show', $enrollment->student_id, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.admissions.application-show', [
            'notes' => $this->application->notes()->with('user:id,name')->get(),
        ])->title($this->application->name);
    }
}
