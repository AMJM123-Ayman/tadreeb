<?php

namespace App\Actions\Courses;

use App\Enums\CourseStatus;
use App\Enums\SessionStatus;
use App\Exceptions\ScheduleClash;
use App\Models\Course;
use App\Models\Room;
use App\Models\Trainer;
use App\Support\Scheduling\ClashFinder;
use App\Support\Scheduling\SessionPlanner;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ScheduleCourse
{
    public function __construct(
        private SessionPlanner $planner,
        private ClashFinder $clashes,
    ) {}

    /**
     * Saves the course and its weekly slots, then rebuilds the sessions from
     * today on. Past sessions and held ones stay as they are. Any clash rolls
     * the whole save back.
     *
     * @param  array{title: string, title_en: ?string, type: string, status: string, room_id: int, trainer_id: int, fee: string, max_seats: int, starts_on: string, ends_on: string, slots: list<array{weekday: int, starts_at: string, ends_at: string}>}  $data
     *
     * @throws ScheduleClash
     * @throws InvalidArgumentException when two slots overlap
     */
    public function handle(array $data, ?Course $course = null): Course
    {
        return DB::transaction(function () use ($data, $course) {
            // Two people scheduling into the same room or with the same trainer
            // wait for each other here, so both cannot pass the clash check.
            Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            Trainer::whereKey($data['trainer_id'])->lockForUpdate()->firstOrFail();

            $course ??= new Course;
            $course->fill(collect($data)->except('slots')->all())->save();

            $course->slots()->delete();
            $course->slots()->createMany($data['slots']);

            $now = CarbonImmutable::now();
            $today = $now->startOfDay();

            // A session that has already started today stays, so its attendance can still be taken.
            $course->sessions()
                ->where('status', SessionStatus::Scheduled)
                ->whereDoesntHave('attendance')
                ->where(fn ($query) => $query
                    ->whereDate('date', '>', $today->toDateString())
                    ->orWhere(fn ($query) => $query
                        ->whereDate('date', $today->toDateString())
                        ->where('starts_at', '>', $now->format('H:i'))))
                ->delete();

            if ($course->status === CourseStatus::Cancelled) {
                return $course;
            }

            $from = CarbonImmutable::parse($data['starts_on'])->max($today);
            $kept = $course->sessions()
                ->whereDate('date', '>=', $from->toDateString())
                ->get()
                ->map(fn ($s) => $s->date->toDateString().' '.$s->starts_at)
                ->all();
            $startedToday = $course->sessions()
                ->whereDate('date', $today->toDateString())
                ->where('starts_at', '<=', $now->format('H:i'))
                ->exists();

            $planned = $this->planner->plan($from, CarbonImmutable::parse($data['ends_on']), $data['slots']);

            foreach ($planned as $session) {
                if (in_array($session['date']->toDateString().' '.$session['starts_at'], $kept, true)) {
                    continue;
                }

                if ($session['date']->isSameDay($today) && ($startedToday || $session['starts_at'] <= $now->format('H:i'))) {
                    continue;
                }

                $clash = $this->clashes->find(
                    $course->room_id,
                    $course->trainer_id,
                    $session['date'],
                    $session['starts_at'],
                    $session['ends_at'],
                    ignoreCourseId: $course->id,
                );

                if ($clash) {
                    throw ScheduleClash::with($clash);
                }

                $course->sessions()->create([
                    'room_id' => $course->room_id,
                    'trainer_id' => $course->trainer_id,
                    'date' => $session['date']->toDateString(),
                    'starts_at' => $session['starts_at'],
                    'ends_at' => $session['ends_at'],
                ]);
            }

            return $course;
        });
    }
}
