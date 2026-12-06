<?php

namespace App\Actions\Enrollments;

use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Exceptions\EnrollmentRefused;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class EnrollStudent
{
    /**
     * Enrolls the student and opens a due at the full course fee, payable
     * today in one installment. The accountant can split it later.
     *
     * @throws EnrollmentRefused
     */
    public function handle(Student $student, Course $course): Enrollment
    {
        return DB::transaction(function () use ($student, $course) {
            // Locking the course row makes two registrars take the last seat one at a time.
            $course = Course::whereKey($course->id)->lockForUpdate()->firstOrFail();

            if (in_array($course->status, [CourseStatus::Finished, CourseStatus::Cancelled], true)) {
                throw EnrollmentRefused::closed();
            }

            $existing = Enrollment::where('student_id', $student->id)->where('course_id', $course->id)->first();

            if ($existing?->status === EnrollmentStatus::Active) {
                throw EnrollmentRefused::alreadyEnrolled();
            }

            if ($course->activeEnrollmentsCount() >= $course->max_seats) {
                throw EnrollmentRefused::full();
            }

            if ($existing) {
                // Coming back after withdrawing: same row, the old due stays as it was.
                $existing->update(['status' => EnrollmentStatus::Active, 'enrolled_on' => CarbonImmutable::today()]);

                return $existing;
            }

            $enrollment = Enrollment::create([
                'student_id' => $student->id,
                'course_id' => $course->id,
                'enrolled_on' => CarbonImmutable::today(),
                'status' => EnrollmentStatus::Active,
            ]);

            $due = $enrollment->due()->create([
                'amount' => $course->fee,
                'discount' => '0.00',
                'net_amount' => $course->fee,
            ]);

            $due->installments()->create([
                'sequence' => 1,
                'amount' => $course->fee,
                'due_on' => CarbonImmutable::today(),
            ]);

            return $enrollment;
        });
    }
}
