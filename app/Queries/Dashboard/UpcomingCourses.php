<?php

namespace App\Queries\Dashboard;

use App\Enums\CourseStatus;
use App\Models\Course;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class UpcomingCourses
{
    /**
     * @return Collection<int, Course>
     */
    public static function get(int $limit = 5): Collection
    {
        return Course::query()
            ->with('room:id,name,name_en')
            ->where('status', CourseStatus::Planned)
            ->whereDate('starts_on', '>=', CarbonImmutable::today())
            ->orderBy('starts_on')
            ->limit($limit)
            ->get();
    }
}
