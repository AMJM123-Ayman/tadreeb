<?php

use App\Actions\Enrollments\EnrollStudent;
use App\Enums\RolePreset;
use App\Models\Application;
use App\Models\Course;
use App\Models\Student;

it('opens every admissions and student page for the admin', function () {
    $application = Application::factory()->create();
    $student = Student::factory()->create();
    app(EnrollStudent::class)->handle($student, Course::factory()->create());

    $this->actingAs(staff(RolePreset::Admin));

    foreach ([
        route('applications.index'),
        route('applications.show', $application),
        route('students.index'),
        route('students.create'),
        route('students.show', $student),
        route('students.edit', $student),
    ] as $url) {
        $this->get($url)->assertOk();
    }
});
