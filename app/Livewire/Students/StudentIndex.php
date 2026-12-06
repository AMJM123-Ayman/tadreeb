<?php

namespace App\Livewire\Students;

use App\Models\Student;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Students')]
class StudentIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Student::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, Student> */
    #[Computed]
    public function students(): LengthAwarePaginator
    {
        $term = trim($this->search);
        $digits = preg_replace('/\D+/', '', $term);

        return Student::query()
            ->withCount(['enrollments as active_enrollments' => fn ($q) => $q->where('status', 'active')])
            ->when($term !== '', fn ($q) => $q->where(function ($q) use ($term, $digits) {
                $q->where('name', 'like', "%{$term}%")->orWhere('name_en', 'like', "%{$term}%");

                if ($digits !== '') {
                    $q->orWhere('phone', 'like', "%{$digits}%");
                }
            }))
            ->orderBy('name')
            ->paginate(25);
    }
}
