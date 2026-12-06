<?php

namespace App\Actions\Admissions;

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\ApplicationStatus;
use App\Exceptions\EnrollmentRefused;
use App\Models\Application;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class AcceptApplication
{
    public function __construct(private EnrollStudent $enroll) {}

    /**
     * Finds the student by phone or creates one from the application, then
     * enrolls them. If the enrollment is refused, nothing is kept.
     *
     * @throws EnrollmentRefused
     */
    public function handle(Application $application, ?Course $course = null): Enrollment
    {
        if (! $application->status->isOpen()) {
            throw new DomainException('Only new or contacted applications can be accepted.');
        }

        $course ??= $application->course ?? throw new DomainException('Choose a course to accept into.');

        return DB::transaction(function () use ($application, $course) {
            $student = Student::withTrashed()->firstOrCreate(
                ['phone' => $application->phone],
                ['name' => $application->name, 'email' => $application->email],
            );

            if ($student->trashed()) {
                $student->restore();
            }

            $enrollment = $this->enroll->handle($student, $course);

            $application->update([
                'status' => ApplicationStatus::Accepted,
                'student_id' => $student->id,
                'course_id' => $course->id,
            ]);

            return $enrollment;
        });
    }
}
