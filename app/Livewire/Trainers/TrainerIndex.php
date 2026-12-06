<?php

namespace App\Livewire\Trainers;

use App\Models\Trainer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Trainers')]
class TrainerIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Trainer::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, Trainer> */
    #[Computed]
    public function trainers(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return Trainer::query()
            ->with('user:id,email')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('specialty', 'like', "%{$term}%")))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20);
    }
}
