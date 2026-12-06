<?php

use App\Actions\Attendance\SaveAttendance;
use App\Actions\Courses\ScheduleCourse;
use App\Actions\Enrollments\EnrollStudent;
use App\Enums\AttendanceStatus;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Livewire\Attendance\TakeAttendance;
use App\Livewire\Attendance\TodaySessions;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Room;
use App\Models\Student;
use App\Models\Trainer;
use App\Support\AttendanceRate;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-20 12:00');
});

function sessionFor(Course $course, string $date, string $status = 'scheduled'): CourseSession
{
    return $course->sessions()->create([
        'room_id' => $course->room_id,
        'trainer_id' => $course->trainer_id,
        'date' => $date,
        'starts_at' => '10:00',
        'ends_at' => '11:00',
        'status' => $status,
    ]);
}

function trainerUser(): array
{
    $user = staff(RolePreset::Trainer);
    $trainer = Trainer::factory()->create(['user_id' => $user->id]);

    return [$user, $trainer];
}

it('lets a trainer take attendance only for their own sessions', function () {
    [$user, $trainer] = trainerUser();
    $mine = sessionFor(Course::factory()->create(['trainer_id' => $trainer->id, 'status' => 'running']), '2026-12-20');
    $theirs = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs($user);

    $this->get(route('attendance.take', $mine))->assertOk();
    $this->get(route('attendance.take', $theirs))->assertForbidden();
});

it('lets a registrar take attendance for any session', function () {
    $session = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('attendance.take', $session))
        ->assertOk();
});

it('refuses attendance to an accountant', function () {
    $session = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs(staff(RolePreset::Accountant))
        ->get(route('attendance.take', $session))
        ->assertForbidden();
});

it('shows no sessions and no error to a trainer user without a trainer record', function () {
    sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs(staff(RolePreset::Trainer));

    $this->get(route('attendance.today'))->assertOk();
    expect(Livewire::test(TodaySessions::class)->get('sessions'))->toHaveCount(0);
});

it('shows a trainer only their own sessions of the day', function () {
    [$user, $trainer] = trainerUser();
    sessionFor(Course::factory()->create(['trainer_id' => $trainer->id, 'status' => 'running']), '2026-12-20');
    sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs($user);

    expect(Livewire::test(TodaySessions::class)->get('sessions'))->toHaveCount(1);
});

it('refuses edits older than seven days for non admins', function () {
    $session = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-12');

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('attendance.take', $session))
        ->assertForbidden();

    $this->actingAs(staff(RolePreset::Admin))
        ->get(route('attendance.take', $session))
        ->assertOk();
});

it('allows edits up to seven days back', function () {
    $session = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-13');

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('attendance.take', $session))
        ->assertOk();
});

it('saves marks for active students only and marks the session held', function () {
    $course = Course::factory()->create(['status' => 'running']);
    $session = sessionFor($course, '2026-12-20');
    $active = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $gone = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $gone->update(['status' => 'withdrawn']);
    $user = staff(RolePreset::Registrar);

    app(SaveAttendance::class)->handle($session, [
        $active->id => AttendanceStatus::Present,
        $gone->id => AttendanceStatus::Present,
    ], $user);

    expect(Attendance::count())->toBe(1)
        ->and(Attendance::first()->enrollment_id)->toBe($active->id)
        ->and(Attendance::first()->marked_by)->toBe($user->id)
        ->and($session->refresh()->status)->toBe(SessionStatus::Held);
});

it('changes a mark instead of adding a second one', function () {
    $course = Course::factory()->create(['status' => 'running']);
    $session = sessionFor($course, '2026-12-20');
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $user = staff(RolePreset::Registrar);

    app(SaveAttendance::class)->handle($session, [$enrollment->id => AttendanceStatus::Absent], $user);
    app(SaveAttendance::class)->handle($session, [$enrollment->id => AttendanceStatus::Late], $user);

    expect(Attendance::count())->toBe(1)
        ->and(Attendance::first()->status)->toBe(AttendanceStatus::Late);
});

it('saves marks from the attendance screen', function () {
    $course = Course::factory()->create(['status' => 'running']);
    $session = sessionFor($course, '2026-12-20');
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);

    $this->actingAs(staff(RolePreset::Registrar));

    Livewire::test(TakeAttendance::class, ['session' => $session])
        ->set("marks.{$enrollment->id}", 'excused')
        ->call('save')
        ->assertHasNoErrors();

    expect(Attendance::first()->status)->toBe(AttendanceStatus::Excused);
});

it('counts unmarked held sessions as absent in the rate', function () {
    $course = Course::factory()->create(['status' => 'running']);
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $enrollment->update(['enrolled_on' => '2026-12-01']);
    $user = staff(RolePreset::Registrar);

    $marked = sessionFor($course, '2026-12-14');
    sessionFor($course, '2026-12-15');
    sessionFor($course, '2026-12-16', 'cancelled');
    sessionFor($course, '2026-12-27');

    app(SaveAttendance::class)->handle($marked, [$enrollment->id => AttendanceStatus::Present], $user);

    expect(AttendanceRate::forEnrollment(Enrollment::find($enrollment->id)))->toBe(50.0);
});

it('keeps a session that has attendance when the pattern changes', function () {
    $room = Room::factory()->create();
    $trainer = Trainer::factory()->create();
    $data = [
        'title' => 'دورة الحضور',
        'title_en' => null,
        'type' => 'course',
        'status' => 'running',
        'room_id' => $room->id,
        'trainer_id' => $trainer->id,
        'fee' => '1500.00',
        'max_seats' => 20,
        'starts_on' => '2026-12-20',
        'ends_on' => '2027-01-31',
        'slots' => [['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00']],
    ];
    $course = app(ScheduleCourse::class)->handle($data);
    $today = $course->sessions()->whereDate('date', '2026-12-20')->firstOrFail();
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    app(SaveAttendance::class)->handle($today, [$enrollment->id => AttendanceStatus::Present], staff(RolePreset::Admin));

    app(ScheduleCourse::class)->handle([...$data, 'slots' => [['weekday' => 1, 'starts_at' => '18:00', 'ends_at' => '20:00']]], $course);

    expect(CourseSession::find($today->id))->not->toBeNull()
        ->and(Attendance::where('course_session_id', $today->id)->count())->toBe(1);
});

it('opens the attendance reports and keeps a trainer to their own course', function () {
    [$user, $trainer] = trainerUser();
    $mine = Course::factory()->create(['trainer_id' => $trainer->id, 'status' => 'running']);
    $other = Course::factory()->create(['status' => 'running']);
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $mine);
    app(SaveAttendance::class)->handle(sessionFor($mine, '2026-12-20'), [$enrollment->id => AttendanceStatus::Late], $user);

    $this->actingAs($user);
    $this->get(route('courses.attendance', $mine))->assertOk()->assertSee('100%');
    $this->get(route('courses.attendance', $other))->assertForbidden();

    $this->actingAs(staff(RolePreset::Registrar));
    $this->get(route('attendance.today'))->assertOk();
    $this->get(route('students.attendance', $enrollment->student_id))->assertOk()->assertSee('100%');
});

it('keeps a registrar without the all sessions permission to their own sessions', function () {
    $user = staff(RolePreset::Registrar, ['attendance.view', 'attendance.take']);
    $trainer = Trainer::factory()->create(['user_id' => $user->id]);
    $mine = sessionFor(Course::factory()->create(['trainer_id' => $trainer->id, 'status' => 'running']), '2026-12-20');
    $theirs = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs($user);

    $this->get(route('attendance.take', $mine))->assertOk();
    $this->get(route('attendance.take', $theirs))->assertForbidden();
    expect(Livewire::test(TodaySessions::class)->get('sessions')->pluck('id')->all())->toBe([$mine->id]);
});

it('lets a trainer with the all sessions permission take any session', function () {
    [$user] = trainerUser();
    $user->givePermissionTo('attendance.all');
    $theirs = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-20');

    $this->actingAs($user)->get(route('attendance.take', $theirs))->assertOk();
});

it('lets old attendance be edited by permission and not by the admin label', function () {
    $session = sessionFor(Course::factory()->create(['status' => 'running']), '2026-12-01', 'held');

    $labelOnly = staff(RolePreset::Admin, array_values(array_diff(RolePreset::Admin->permissionValues(), ['attendance.edit_old'])));
    $registrar = staff(RolePreset::Registrar, [...RolePreset::Registrar->permissionValues(), 'attendance.edit_old']);

    expect($labelOnly->can('take', $session))->toBeFalse()
        ->and($registrar->can('take', $session))->toBeTrue();
});
