<?php

namespace App\Livewire\Attendance;

use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Models\CourseSession;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class TodaySessions extends Component
{
    #[Url]
    public string $date = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->canAny(['attendance.take', 'attendance.view']), 403);

        if (! $this->validDate()) {
            $this->date = CarbonImmutable::today()->toDateString();
        }
    }

    private function validDate(): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->date)
            && CarbonImmutable::createFromFormat('Y-m-d', $this->date)?->format('Y-m-d') === $this->date;
    }

    public function shiftDay(int $days): void
    {
        $this->date = CarbonImmutable::parse($this->date)->addDays($days)->toDateString();
        unset($this->sessions);
    }

    /**
     * A trainer sees only the sessions they teach; a trainer account with no
     * trainer record linked to it sees none.
     *
     * @return Collection<int, CourseSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        $user = auth()->user();
        $isTrainer = $user->hasRole(RolePreset::Trainer->value);

        if ($isTrainer && ! $user->trainer) {
            return collect();
        }

        return CourseSession::query()
            ->with(['course:id,title,title_en', 'room:id,name,name_en', 'trainer:id,name,name_en'])
            ->withCount('attendance')
            ->whereDate('date', $this->date)
            ->where('status', '!=', SessionStatus::Cancelled)
            ->when($isTrainer, fn ($q) => $q->where('trainer_id', $user->trainer->id))
            ->orderBy('starts_at')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.attendance.today-sessions')->title(__('Attendance'));
    }
}
