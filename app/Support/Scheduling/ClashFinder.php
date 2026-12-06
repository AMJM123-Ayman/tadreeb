<?php

namespace App\Support\Scheduling;

use App\Enums\SessionStatus;
use App\Models\CourseSession;
use Carbon\CarbonImmutable;

class ClashFinder
{
    /**
     * The first live session that shares the room or the trainer and overlaps
     * the given time on that date. Touching ends (20:00 then 20:00) do not clash.
     */
    public function find(
        int $roomId,
        int $trainerId,
        CarbonImmutable $date,
        string $startsAt,
        string $endsAt,
        ?int $ignoreCourseId = null,
        ?int $ignoreSessionId = null,
    ): ?CourseSession {
        return CourseSession::query()
            ->with('course:id,title,title_en')
            ->whereDate('date', $date->toDateString())
            ->where('status', '!=', SessionStatus::Cancelled)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->where(fn ($q) => $q->where('room_id', $roomId)->orWhere('trainer_id', $trainerId))
            ->when($ignoreCourseId, fn ($q, $id) => $q->where('course_id', '!=', $id))
            ->when($ignoreSessionId, fn ($q, $id) => $q->whereKeyNot($id))
            ->orderBy('starts_at')
            ->first();
    }
}
