<?php

use App\Actions\Courses\ScheduleCourse;
use App\Actions\Enrollments\EnrollStudent;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Exceptions\ScheduleClash;
use App\Livewire\Courses\CourseForm;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Room;
use App\Models\Student;
use App\Models\Trainer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00');
});

function courseData(Room $room, Trainer $trainer, array $slots, array $overrides = []): array
{
    return [
        'title' => 'دورة '.fake()->unique()->numberBetween(1, 9999),
        'title_en' => null,
        'type' => 'course',
        'status' => 'planned',
        'room_id' => $room->id,
        'trainer_id' => $trainer->id,
        'fee' => '1500.00',
        'max_seats' => 20,
        'starts_on' => '2027-01-03',
        'ends_on' => '2027-01-31',
        'slots' => $slots,
        ...$overrides,
    ];
}

function sunday(string $from, string $to): array
{
    return [['weekday' => 0, 'starts_at' => $from, 'ends_at' => $to]];
}

it('creates the course and one session per matching date', function () {
    $course = app(ScheduleCourse::class)->handle(courseData(Room::factory()->create(), Trainer::factory()->create(), sunday('18:00', '20:00')));

    expect($course->sessions()->count())->toBe(5)
        ->and($course->slots()->count())->toBe(1);
});

it('refuses a course that overlaps another course in the same room', function () {
    $room = Room::factory()->create();
    $holder = app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('19:00', '21:00')));

    try {
        app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('18:00', '20:00'), ['title' => 'دورة جديدة']));
        $this->fail('Expected a clash.');
    } catch (ScheduleClash $clash) {
        expect($clash->courseTitle)->toBe($holder->title)
            ->and($clash->date->toDateString())->toBe('2027-01-03');
    }

    expect(Course::where('title', 'دورة جديدة')->exists())->toBeFalse()
        ->and(CourseSession::count())->toBe(5);
});

it('refuses a trainer booked in two rooms at once', function () {
    $trainer = Trainer::factory()->create();
    app(ScheduleCourse::class)->handle(courseData(Room::factory()->create(), $trainer, sunday('19:00', '21:00')));

    app(ScheduleCourse::class)->handle(courseData(Room::factory()->create(), $trainer, sunday('20:00', '22:00')));
})->throws(ScheduleClash::class);

it('allows back to back sessions', function () {
    $room = Room::factory()->create();
    app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('18:00', '20:00')));
    app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('20:00', '22:00')));

    expect(CourseSession::count())->toBe(10);
});

it('ignores cancelled sessions when checking clashes', function () {
    $room = Room::factory()->create();
    $holder = app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('19:00', '21:00')));
    $holder->sessions()->update(['status' => SessionStatus::Cancelled]);

    app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('18:00', '20:00')));

    expect(CourseSession::where('status', SessionStatus::Scheduled)->count())->toBe(5);
});

it('only regenerates future sessions when the pattern changes', function () {
    CarbonImmutable::setTestNow('2027-01-01 09:00');
    $room = Room::factory()->create();
    $trainer = Trainer::factory()->create();
    $data = courseData($room, $trainer, sunday('18:00', '20:00'), ['starts_on' => '2026-12-06']);

    CarbonImmutable::setTestNow('2026-12-01 09:00');
    $course = app(ScheduleCourse::class)->handle($data);
    $pastIds = $course->sessions()->where('date', '<', '2027-01-01')->pluck('id')->all();

    CarbonImmutable::setTestNow('2027-01-01 09:00');
    app(ScheduleCourse::class)->handle([...$data, 'slots' => sunday('10:00', '12:00')], $course);

    $course->refresh();
    expect($course->sessions()->whereIn('id', $pastIds)->count())->toBe(count($pastIds))
        ->and($course->sessions()->where('date', '>=', '2027-01-01')->pluck('starts_at')->unique()->all())->toBe(['10:00']);
});

it('keeps a session that already started today when the pattern changes', function () {
    $data = courseData(Room::factory()->create(), Trainer::factory()->create(), sunday('10:00', '12:00'));

    CarbonImmutable::setTestNow('2026-12-01 09:00');
    $course = app(ScheduleCourse::class)->handle($data);
    $morning = $course->sessions()->whereDate('date', '2027-01-03')->sole();

    CarbonImmutable::setTestNow('2027-01-03 15:00');
    app(ScheduleCourse::class)->handle([...$data, 'slots' => sunday('18:00', '20:00')], $course);

    expect(CourseSession::find($morning->id))->not->toBeNull()
        ->and($course->sessions()->whereDate('date', '2027-01-03')->count())->toBe(1)
        ->and($course->sessions()->whereDate('date', '2027-01-10')->value('starts_at'))->toBe('18:00');
});

it('moves a session later today that has not started yet', function () {
    $data = courseData(Room::factory()->create(), Trainer::factory()->create(), sunday('18:00', '20:00'));

    CarbonImmutable::setTestNow('2026-12-01 09:00');
    $course = app(ScheduleCourse::class)->handle($data);

    CarbonImmutable::setTestNow('2027-01-03 15:00');
    app(ScheduleCourse::class)->handle([...$data, 'slots' => sunday('19:00', '21:00')], $course);

    expect($course->sessions()->whereDate('date', '2027-01-03')->pluck('starts_at')->all())->toBe(['19:00']);
});

it('refuses to delete a session that has attendance', function () {
    $course = app(ScheduleCourse::class)->handle(courseData(Room::factory()->create(), Trainer::factory()->create(), sunday('18:00', '20:00')));
    $enrollment = app(EnrollStudent::class)->handle(Student::factory()->create(), $course);
    $session = $course->sessions()->first();
    Attendance::create([
        'course_session_id' => $session->id,
        'enrollment_id' => $enrollment->id,
        'status' => 'present',
        'marked_by' => User::factory()->create()->id,
        'marked_at' => now(),
    ]);

    expect(fn () => $session->delete())->toThrow(QueryException::class);
});

it('does not clash a course with its own old sessions when it is edited', function () {
    $room = Room::factory()->create();
    $trainer = Trainer::factory()->create();
    $data = courseData($room, $trainer, sunday('18:00', '20:00'));
    $course = app(ScheduleCourse::class)->handle($data);

    app(ScheduleCourse::class)->handle([...$data, 'slots' => sunday('18:30', '20:30')], $course);

    expect($course->sessions()->count())->toBe(5);
});

it('rejects an end date before the start date', function () {
    $this->actingAs(staff(RolePreset::Admin));

    Livewire::test(CourseForm::class)
        ->set('title', 'دورة')
        ->set('room_id', Room::factory()->create()->id)
        ->set('trainer_id', Trainer::factory()->create()->id)
        ->set('fee', '100')
        ->set('max_seats', 10)
        ->set('starts_on', '2027-02-01')
        ->set('ends_on', '2027-01-01')
        ->call('save')
        ->assertHasErrors('ends_on');
});

it('shows a clash on the form with the other course and date', function () {
    $this->actingAs(staff(RolePreset::Admin));
    $room = Room::factory()->create();
    $holder = app(ScheduleCourse::class)->handle(courseData($room, Trainer::factory()->create(), sunday('19:00', '21:00')));

    Livewire::test(CourseForm::class)
        ->set('title', 'دورة جديدة')
        ->set('room_id', $room->id)
        ->set('trainer_id', Trainer::factory()->create()->id)
        ->set('fee', '100')
        ->set('max_seats', 10)
        ->set('starts_on', '2027-01-03')
        ->set('ends_on', '2027-01-31')
        ->set('times', sunday('18:00', '20:00'))
        ->call('save')
        ->assertHasErrors('times')
        ->assertSee($holder->title);

    expect(Course::count())->toBe(1);
});

it('lets a trainer see courses but not create one', function () {
    $this->actingAs(staff(RolePreset::Trainer));

    $this->get(route('courses.index'))->assertOk();
    $this->get(route('courses.create'))->assertForbidden();
});

it('refuses courses to a user without courses.view', function () {
    $this->actingAs(staff(RolePreset::Trainer, ['dashboard.view']))
        ->get(route('courses.index'))
        ->assertForbidden();
});

it('works out progress from held sessions', function () {
    $course = app(ScheduleCourse::class)->handle(courseData(Room::factory()->create(), Trainer::factory()->create(), sunday('18:00', '20:00')));
    $course->sessions()->orderBy('date')->first()->update(['status' => SessionStatus::Cancelled]);

    CarbonImmutable::setTestNow('2027-01-17 21:00');

    expect($course->fresh()->progressPercent())->toBe(50);
});
