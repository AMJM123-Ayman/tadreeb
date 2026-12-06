<?php

use App\Actions\Admissions\AcceptApplication;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Enrollments\WithdrawEnrollment;
use App\Enums\ApplicationStatus;
use App\Enums\CourseStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\RolePreset;
use App\Exceptions\EnrollmentRefused;
use App\Livewire\Admissions\ApplicationShow;
use App\Models\Application;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00');
});

it('accepts an application into a course with a free seat', function () {
    $course = Course::factory()->create(['max_seats' => 2, 'fee' => '2400.00']);
    $application = Application::factory()->create(['phone' => '01001112222', 'course_id' => $course->id]);

    $enrollment = app(AcceptApplication::class)->handle($application);

    expect($enrollment->course_id)->toBe($course->id)
        ->and($enrollment->student->phone)->toBe('01001112222')
        ->and($application->fresh()->status)->toBe(ApplicationStatus::Accepted)
        ->and($application->fresh()->student_id)->toBe($enrollment->student_id);
});

it('refuses to accept into a full course and creates nothing', function () {
    $course = Course::factory()->create(['max_seats' => 1]);
    app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $application = Application::factory()->create(['phone' => '01009998888', 'course_id' => $course->id]);

    expect(fn () => app(AcceptApplication::class)->handle($application))->toThrow(EnrollmentRefused::class);

    expect(Student::where('phone', '01009998888')->exists())->toBeFalse()
        ->and(Enrollment::count())->toBe(1)
        ->and($application->fresh()->status)->toBe(ApplicationStatus::New);
});

it('refuses a finished or cancelled course', function (CourseStatus $status) {
    $course = Course::factory()->create(['status' => $status]);

    app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
})->with([CourseStatus::Finished, CourseStatus::Cancelled])->throws(EnrollmentRefused::class);

it('refuses to enroll the same student twice', function () {
    $course = Course::factory()->create();
    $student = Student::factory()->create();
    app(EnrollStudent::class)->handle($student, $course);

    app(EnrollStudent::class)->handle($student, $course);
})->throws(EnrollmentRefused::class);

it('frees the seat when a student withdraws', function () {
    $course = Course::factory()->create(['max_seats' => 1]);
    $first = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);

    app(WithdrawEnrollment::class)->handle($first);
    app(EnrollStudent::class)->handle(Student::factory()->create(), $course);

    expect($first->fresh()->status)->toBe(EnrollmentStatus::Withdrawn)
        ->and($course->enrollments()->where('status', EnrollmentStatus::Active)->count())->toBe(1);
});

it('reuses an existing student with the same phone', function () {
    $student = Student::factory()->create(['phone' => '01001112222']);
    $application = Application::factory()->create(['phone' => '0100 111 2222', 'course_id' => Course::factory()->create()->id]);

    $enrollment = app(AcceptApplication::class)->handle($application);

    expect($enrollment->student_id)->toBe($student->id)
        ->and(Student::count())->toBe(1);
});

it('creates a due equal to the course fee with one installment', function () {
    $course = Course::factory()->create(['fee' => '3150.50']);

    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $due = $enrollment->due;

    expect($due->amount)->toBe('3150.50')
        ->and($due->discount)->toBe('0.00')
        ->and($due->net_amount)->toBe('3150.50')
        ->and($due->installments)->toHaveCount(1)
        ->and($due->installments->first()->amount)->toBe('3150.50')
        ->and($due->installments->first()->due_on->toDateString())->toBe('2026-12-20');
});

it('shows a clear message on the application page when the course is full', function () {
    $course = Course::factory()->create(['max_seats' => 1]);
    app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $application = Application::factory()->create(['course_id' => $course->id]);

    $this->actingAs(staff(RolePreset::Registrar));

    Livewire::test(ApplicationShow::class, ['application' => $application])
        ->set('course_id', $course->id)
        ->call('accept')
        ->assertHasErrors('course_id');

    expect($application->fresh()->status)->toBe(ApplicationStatus::New);
});

it('keeps a note history on the application', function () {
    $application = Application::factory()->create();
    $this->actingAs($registrar = staff(RolePreset::Registrar));

    Livewire::test(ApplicationShow::class, ['application' => $application])
        ->set('noteBody', 'اتصلت بها وطلبت موعد الأحد')
        ->call('addNote')
        ->assertHasNoErrors();

    expect($application->notes()->first()->body)->toBe('اتصلت بها وطلبت موعد الأحد')
        ->and($application->notes()->first()->user_id)->toBe($registrar->id);
});

it('keeps applications away from an accountant', function () {
    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('applications.index'))
        ->assertForbidden();
});
