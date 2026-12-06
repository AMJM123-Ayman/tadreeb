<?php

namespace App\Livewire\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Audit log')]
class AuditIndex extends Component
{
    use WithPagination;

    #[Url]
    public ?int $userId = null;

    #[Url]
    public string $module = '';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AuditLog::class);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['userId', 'module', 'from', 'to'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('userId', 'module', 'from', 'to');
        $this->resetPage();
    }

    /** @return LengthAwarePaginator<int, AuditLog> */
    #[Computed]
    public function logs(): LengthAwarePaginator
    {
        return AuditLog::query()
            ->with('user:id,name')
            ->when($this->userId, fn ($q) => $q->where('user_id', $this->userId))
            ->when($this->module !== '', fn ($q) => $q->where('auditable_type', $this->module))
            ->when($this->validDate($this->from), fn ($q) => $q->where('created_at', '>=', $this->from.' 00:00:00'))
            ->when($this->validDate($this->to), fn ($q) => $q->where('created_at', '<=', $this->to.' 23:59:59'))
            ->latest('id')
            ->paginate(50);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::orderBy('name')->get(['id', 'name']);
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function modules(): array
    {
        return AuditLog::query()->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type')->map(fn ($type) => (string) $type)->values()->all();
    }

    private function validDate(string $value): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1;
    }
}
