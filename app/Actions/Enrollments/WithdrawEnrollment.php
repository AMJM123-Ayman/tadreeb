<?php

namespace App\Actions\Enrollments;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;

class WithdrawEnrollment
{
    /**
     * The student leaves the course. Due and payments stay untouched;
     * refunds are not part of version 1.
     */
    public function handle(Enrollment $enrollment): void
    {
        if ($enrollment->status !== EnrollmentStatus::Active) {
            return;
        }

        $enrollment->update(['status' => EnrollmentStatus::Withdrawn]);
    }
}
