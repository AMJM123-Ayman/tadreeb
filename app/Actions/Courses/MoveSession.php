<?php

namespace App\Actions\Courses;

use App\Enums\SessionStatus;
use App\Exceptions\ScheduleClash;
use App\Models\CourseSession;
use App\Models\Room;
use App\Models\Trainer;
use App\Support\Audit;
use App\Support\Scheduling\ClashFinder;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Support\Facades\DB;

class MoveSession
{
    public function __construct(private ClashFinder $clashes) {}

    /**
     * @param  array{date: string, starts_at: string, ends_at: string, room_id: int, trainer_id: int}  $data
     *
     * @throws ScheduleClash
     * @throws DomainException
     */
    public function handle(CourseSession $session, array $data): CourseSession
    {
        if ($session->status === SessionStatus::Held) {
            throw new DomainException('A held session cannot be moved.');
        }

        return DB::transaction(function () use ($session, $data) {
            Room::whereKey($data['room_id'])->lockForUpdate()->firstOrFail();
            Trainer::whereKey($data['trainer_id'])->lockForUpdate()->firstOrFail();

            $clash = $this->clashes->find(
                (int) $data['room_id'],
                (int) $data['trainer_id'],
                CarbonImmutable::parse($data['date']),
                $data['starts_at'],
                $data['ends_at'],
                ignoreSessionId: $session->id,
            );

            if ($clash) {
                throw ScheduleClash::with($clash);
            }

            $before = $session->only(['date', 'starts_at', 'ends_at', 'room_id', 'trainer_id']);
            $before['date'] = $session->date->toDateString();

            $session->update([
                'date' => $data['date'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'room_id' => $data['room_id'],
                'trainer_id' => $data['trainer_id'],
                'status' => SessionStatus::Scheduled,
            ]);

            Audit::record('session_moved', $session, $before, $data);

            return $session->refresh();
        });
    }
}
