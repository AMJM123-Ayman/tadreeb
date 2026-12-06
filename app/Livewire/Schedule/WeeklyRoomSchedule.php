<?php

namespace App\Livewire\Schedule;

use App\Actions\Courses\CancelSession;
use App\Actions\Courses\MoveSession;
use App\Enums\SessionStatus;
use App\Exceptions\ScheduleClash;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Room;
use App\Models\Trainer;
use Carbon\CarbonImmutable;
use DomainException;
use Flux\Flux;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * @property-read CarbonImmutable $weekStart
 * @property-read Collection<int, CourseSession> $sessions
 */
#[Title('Weekly schedule')]
class WeeklyRoomSchedule extends Component
{
    #[Url]
    public string $week = '';

    public ?int $editingId = null;

    public string $date = '';

    public string $starts_at = '';

    public string $ends_at = '';

    public ?int $room_id = null;

    public ?int $trainer_id = null;

    public string $note = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Course::class);
    }

    /**
     * Saturday of the requested week; the institute week runs Saturday to Friday.
     */
    #[Computed]
    public function weekStart(): CarbonImmutable
    {
        try {
            $day = preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->week) ? CarbonImmutable::parse($this->week) : CarbonImmutable::today();
        } catch (Throwable) {
            $day = CarbonImmutable::today();
        }

        return $day->startOfWeek(CarbonImmutable::SATURDAY);
    }

    /**
     * @return list<CarbonImmutable>
     */
    #[Computed]
    public function days(): array
    {
        return array_map(fn (int $i) => $this->weekStart->addDays($i), range(0, 6));
    }

    /**
     * @return Collection<int, Room>
     */
    #[Computed]
    public function rooms(): Collection
    {
        $usedRoomIds = $this->sessions->pluck('room_id')->unique();

        return Room::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', $usedRoomIds))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, CourseSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        return CourseSession::query()
            ->with(['course:id,title,title_en', 'trainer:id,name,name_en'])
            ->whereBetween('date', [$this->weekStart->toDateString(), $this->weekStart->addDays(6)->toDateString()])
            ->orderBy('starts_at')
            ->get();
    }

    public function goToWeek(int $offset): void
    {
        $this->week = $this->weekStart->addWeeks($offset)->toDateString();
        unset($this->weekStart, $this->days, $this->sessions, $this->rooms);
    }

    public function editSession(int $id): void
    {
        $session = CourseSession::with('course')->findOrFail($id);
        $this->authorize('update', $session->course);

        $this->editingId = $session->id;
        $this->date = $session->date->toDateString();
        $this->starts_at = $session->starts_at;
        $this->ends_at = $session->ends_at;
        $this->room_id = $session->room_id;
        $this->trainer_id = $session->trainer_id;
        $this->note = (string) $session->note;
        $this->resetErrorBag();

        Flux::modal('edit-session')->show();
    }

    public function moveSession(MoveSession $move): void
    {
        $session = $this->editingSession();

        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'trainer_id' => ['required', 'integer', 'exists:trainers,id'],
        ]);

        try {
            $move->handle($session, $data);
        } catch (ScheduleClash $clash) {
            $this->addError('date', $clash->messageForPeople());

            return;
        } catch (DomainException) {
            $this->addError('date', __('This session already has attendance and cannot be changed.'));

            return;
        }

        $this->closeEditor(__('Session moved.'));
    }

    public function cancelSession(CancelSession $cancel): void
    {
        $session = $this->editingSession();

        $this->validate(['note' => ['nullable', 'string', 'max:255']]);

        try {
            $cancel->handle($session, $this->note);
        } catch (DomainException) {
            $this->addError('note', __('This session already has attendance and cannot be cancelled.'));

            return;
        }

        $this->closeEditor(__('Session cancelled.'));
    }

    /**
     * @return Collection<int, Trainer>
     */
    #[Computed]
    public function trainers(): Collection
    {
        return Trainer::where('is_active', true)->orWhere('id', $this->trainer_id)->orderBy('name')->get();
    }

    private function editingSession(): CourseSession
    {
        $session = CourseSession::with('course')->findOrFail($this->editingId);
        $this->authorize('update', $session->course);

        return $session;
    }

    private function closeEditor(string $message): void
    {
        $this->reset('editingId', 'date', 'starts_at', 'ends_at', 'room_id', 'trainer_id', 'note');
        unset($this->sessions, $this->rooms);
        Flux::modal('edit-session')->close();
        Flux::toast(variant: 'success', text: $message);
    }

    public function statusClasses(CourseSession $session): string
    {
        return match ($session->status) {
            SessionStatus::Cancelled => 'border-red-300 bg-red-50 text-red-800 line-through dark:border-red-900 dark:bg-red-950/40 dark:text-red-300',
            SessionStatus::Held => 'border-zinc-200 bg-zinc-100 text-zinc-600 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-400',
            SessionStatus::Scheduled => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-900 dark:bg-sky-950/40 dark:text-sky-200',
        };
    }
}
