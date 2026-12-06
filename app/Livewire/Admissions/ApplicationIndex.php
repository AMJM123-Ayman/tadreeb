<?php

namespace App\Livewire\Admissions;

use App\Enums\ApplicationSource;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Course;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Applications')]
class ApplicationIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $status = 'open';

    #[Url]
    public string $search = '';

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public ?int $course_id = null;

    public string $source = 'walk_in';

    public function mount(): void
    {
        $this->authorize('viewAny', Application::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['status', 'search'], true)) {
            $this->resetPage();
        }
    }

    /** @return LengthAwarePaginator<int, Application> */
    #[Computed]
    public function applications(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return Application::query()
            ->with('course:id,title,title_en')
            ->when($this->status === 'open', fn ($q) => $q->whereIn('status', [ApplicationStatus::New, ApplicationStatus::Contacted]))
            ->when(ApplicationStatus::tryFrom($this->status), fn ($q, $status) => $q->where('status', $status))
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', '%'.preg_replace('/\D+/', '', $term).'%')))
            ->latest('id')
            ->paginate(25);
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function openCourses(): Collection
    {
        return Course::query()->whereIn('status', ['planned', 'running'])->orderBy('starts_on')->get(['id', 'title', 'title_en', 'starts_on']);
    }

    public function create(): void
    {
        $this->authorize('create', Application::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'source' => ['required', Rule::enum(ApplicationSource::class)],
        ]);

        $validated['email'] = $validated['email'] ?: null;

        $application = Application::create($validated);

        $this->reset('name', 'phone', 'email', 'course_id');
        Flux::modal('new-application')->close();
        Flux::toast(variant: 'success', text: __('Application added.'));

        $this->redirectRoute('applications.show', $application, navigate: true);
    }
}
