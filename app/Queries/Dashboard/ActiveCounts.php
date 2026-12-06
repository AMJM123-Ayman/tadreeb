<?php

namespace App\Queries\Dashboard;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Course;
use App\Models\Enrollment;

class ActiveCounts
{
    public static function courses(): int
    {
        return Course::where('status', CourseStatus::Running)->count();
    }

    /**
     * Students enrolled in at least one planned or running course.
     */
    public static function students(): int
    {
        return Enrollment::where('status', EnrollmentStatus::Active)
            ->whereIn('course_id', Course::select('id')->whereIn('status', [CourseStatus::Planned, CourseStatus::Running]))
            ->distinct()
            ->count('student_id');
    }
}
