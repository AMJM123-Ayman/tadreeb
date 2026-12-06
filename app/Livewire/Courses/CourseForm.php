<?php

namespace App\Livewire\Courses;

use App\Actions\Courses\ScheduleCourse;
use App\Enums\CourseStatus;
use App\Enums\CourseType;
use App\Exceptions\ScheduleClash;
use App\Models\Course;
use App\Models\Room;
use App\Models\Trainer;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class CourseForm extends Component
{
    public ?Course $course = null;

    public string $title = '';

    public string $title_en = '';

    public string $type = 'course';

    public string $status = 'planned';

    public ?int $room_id = null;

    public ?int $trainer_id = null;

    public string $fee = '';

    public ?int $max_seats = null;

    public string $starts_on = '';

    public string $ends_on = '';

    /** @var array<int, array{weekday: int|string, starts_at: string, ends_at: string}> */
    public array $times = [];

    public function mount(?Course $course = null): void
    {
        if ($course?->exists) {
            $this->authorize('update', $course);
            $this->course = $course;
            $this->title = $course->title;
            $this->title_en = (string) $course->title_en;
            $this->type = $course->type->value;
            $this->status = $course->status->value;
            $this->room_id = $course->room_id;
            $this->trainer_id = $course->trainer_id;
            $this->fee = (string) $course->fee;
            $this->max_seats = $course->max_seats;
            $this->starts_on = $course->starts_on->toDateString();
            $this->ends_on = $course->ends_on->toDateString();
            $this->times = $course->slots->map(fn ($s) => [
                'weekday' => $s->weekday,
                'starts_at' => $s->starts_at,
                'ends_at' => $s->ends_at,
            ])->all();

            return;
        }

        $this->authorize('create', Course::class);
        $this->course = null;
        $this->times = [['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00']];
    }

    public function addSlot(): void
    {
        $this->times[] = ['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00'];
    }

    public function removeSlot(int $index): void
    {
        unset($this->times[$index]);
        $this->times = array_values($this->times);
    }

    /**
     * @return Collection<int, Room>
     */
    #[Computed]
    public function rooms(): Collection
    {
        return Room::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->course?->room_id))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Trainer>
     */
    #[Computed]
    public function trainers(): Collection
    {
        return Trainer::query()
            ->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $this->course?->trainer_id))
            ->orderBy('name')
            ->get();
    }

    public function save(ScheduleCourse $schedule): void
    {
        $this->course
            ? $this->authorize('update', $this->course)
            : $this->authorize('create', Course::class);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'type' => ['required', Rule::enum(CourseType::class)],
            'status' => ['required', Rule::enum(CourseStatus::class)],
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'trainer_id' => ['required', 'integer', 'exists:trainers,id'],
            'fee' => ['required', 'decimal:0,2', 'min:0', 'max:9999999999'],
            'max_seats' => ['required', 'integer', 'between:1,500'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'times' => ['required', 'array', 'min:1', 'max:14'],
            'times.*.weekday' => ['required', 'integer', 'between:0,6'],
            'times.*.starts_at' => ['required', 'date_format:H:i'],
            'times.*.ends_at' => ['required', 'date_format:H:i', 'after:times.*.starts_at'],
        ], attributes: [
            'times.*.weekday' => __('day'),
            'times.*.starts_at' => __('start time'),
            'times.*.ends_at' => __('end time'),
        ]);

        $validated['title_en'] = trim((string) $validated['title_en']) ?: null;
        $validated['slots'] = array_map(fn ($slot) => [
            'weekday' => (int) $slot['weekday'],
            'starts_at' => $slot['starts_at'],
            'ends_at' => $slot['ends_at'],
        ], $validated['times']);
        unset($validated['times']);

        try {
            $course = $schedule->handle($validated, $this->course);
        } catch (ScheduleClash $clash) {
            $this->addError('times', $clash->messageForPeople());

            return;
        } catch (InvalidArgumentException) {
            $this->addError('times', __('Two time slots of this course overlap on the same day.'));

            return;
        }

        Flux::toast(variant: 'success', text: __('Course saved and its sessions scheduled.'));

        $this->redirectRoute('courses.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.courses.course-form')
            ->title($this->course ? __('Edit course') : __('New course'));
    }
}
