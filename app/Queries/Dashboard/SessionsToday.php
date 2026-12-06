<?php

namespace App\Queries\Dashboard;

use App\Enums\SessionStatus;
use App\Models\CourseSession;
use Carbon\CarbonImmutable;

class SessionsToday
{
    public static function count(?int $trainerId = null): int
    {
        return CourseSession::whereDate('date', CarbonImmutable::today())
            ->where('status', '!=', SessionStatus::Cancelled)
            ->when($trainerId, fn ($q) => $q->where('trainer_id', $trainerId))
            ->count();
    }
}
