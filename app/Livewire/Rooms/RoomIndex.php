<?php

namespace App\Livewire\Rooms;

use App\Models\Room;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Rooms')]
class RoomIndex extends Component
{
    use WithPagination;

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Room::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, Room> */
    #[Computed]
    public function rooms(): LengthAwarePaginator
    {
        $term = trim($this->search);

        return Room::query()
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('name_en', 'like', "%{$term}%")))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(20);
    }
}
