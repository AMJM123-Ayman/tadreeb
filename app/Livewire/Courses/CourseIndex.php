<?php

namespace App\Livewire\Courses;

use App\Enums\CourseStatus;
use App\Models\Course;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Courses')]
class CourseIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    #[Url]
    public string $status = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Course::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'status'], true)) {
            $this->resetPage();
        }
    }

    /** @return LengthAwarePaginator<int, Course> */
    #[Computed]
    public function courses(): LengthAwarePaginator
    {
        $term = trim($this->search);
        $status = CourseStatus::tryFrom($this->status);

        return Course::query()
            ->with(['trainer:id,name,name_en', 'room:id,name,name_en'])
            ->withCount(['sessions', 'sessions as cancelled_sessions_count' => fn ($q) => $q->where('status', 'cancelled')])
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$term}%")
                ->orWhere('title_en', 'like', "%{$term}%")))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderByDesc('starts_on')
            ->paginate(20);
    }
}
