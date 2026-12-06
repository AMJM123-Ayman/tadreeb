<?php

namespace App\Policies;

use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Models\CourseSession;
use App\Models\User;
use Carbon\CarbonImmutable;

class CourseSessionPolicy
{
    /**
     * Marks can be fixed for a week. Older sessions are closed to everyone
     * but the admin, so monthly reports do not shift under the manager.
     */
    public const EDIT_WINDOW_DAYS = 7;

    public function take(User $user, CourseSession $session): bool
    {
        if (! $user->can('attendance.take') || $session->status === SessionStatus::Cancelled) {
            return false;
        }

        $today = CarbonImmutable::today();

        if ($session->date->gt($today)) {
            return false;
        }

        if ($user->hasRole(RolePreset::Trainer->value) && $session->trainer_id !== $user->trainer?->id) {
            return false;
        }

        if ($session->date->lt($today->subDays(self::EDIT_WINDOW_DAYS))) {
            return $user->hasRole(RolePreset::Admin->value);
        }

        return true;
    }
}
