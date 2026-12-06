<?php

use App\Actions\Courses\CancelSession;
use App\Actions\Courses\MoveSession;
use App\Actions\Courses\ScheduleCourse;
use App\Enums\RolePreset;
use App\Enums\SessionStatus;
use App\Exceptions\ScheduleClash;
use App\Livewire\Schedule\WeeklyRoomSchedule;
use App\Models\Room;
use App\Models\Trainer;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00');
});

function plannedCourse(Room $room, Trainer $trainer, string $from, string $to)
{
    return app(ScheduleCourse::class)->handle([
        'title' => 'دورة '.fake()->unique()->numberBetween(1, 9999),
        'title_en' => null,
        'type' => 'course',
        'status' => 'planned',
        'room_id' => $room->id,
        'trainer_id' => $trainer->id,
        'fee' => '1000',
        'max_seats' => 20,
        'starts_on' => '2027-01-03',
        'ends_on' => '2027-01-31',
        'slots' => [['weekday' => 0, 'starts_at' => $from, 'ends_at' => $to]],
    ]);
}

it('moves one session to a free time', function () {
    $course = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $course->sessions()->orderBy('date')->first();

    $moved = app(MoveSession::class)->handle($session, [
        'date' => '2027-01-04',
        'starts_at' => '18:00',
        'ends_at' => '20:00',
        'room_id' => $session->room_id,
        'trainer_id' => $session->trainer_id,
    ]);

    expect($moved->date->toDateString())->toBe('2027-01-04')
        ->and($course->sessions()->count())->toBe(5);
});

it('refuses to move a session onto a clash', function () {
    $room = Room::factory()->create();
    plannedCourse($room, Trainer::factory()->create(), '18:00', '20:00');
    $other = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $other->sessions()->orderBy('date')->first();

    app(MoveSession::class)->handle($session, [
        'date' => '2027-01-03',
        'starts_at' => '19:00',
        'ends_at' => '21:00',
        'room_id' => $room->id,
        'trainer_id' => $session->trainer_id,
    ]);
})->throws(ScheduleClash::class);

it('does not clash a session with itself when only its time changes', function () {
    $course = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $course->sessions()->orderBy('date')->first();

    $moved = app(MoveSession::class)->handle($session, [
        'date' => '2027-01-03',
        'starts_at' => '19:00',
        'ends_at' => '21:00',
        'room_id' => $session->room_id,
        'trainer_id' => $session->trainer_id,
    ]);

    expect($moved->starts_at)->toBe('19:00');
});

it('cancels a session with a note', function () {
    $course = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $course->sessions()->orderBy('date')->first();

    app(CancelSession::class)->handle($session, 'إجازة رسمية');

    expect($session->fresh()->status)->toBe(SessionStatus::Cancelled)
        ->and($session->fresh()->note)->toBe('إجازة رسمية');
});

it('refuses to cancel a session that was already held', function () {
    $course = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $course->sessions()->orderBy('date')->first();
    $session->update(['status' => SessionStatus::Held]);

    app(CancelSession::class)->handle($session, 'x');
})->throws(DomainException::class);

it('lets only users with courses.update move a session from the schedule', function () {
    $course = plannedCourse(Room::factory()->create(), Trainer::factory()->create(), '18:00', '20:00');
    $session = $course->sessions()->orderBy('date')->first();

    $this->actingAs(staff(RolePreset::Trainer));

    Livewire::test(WeeklyRoomSchedule::class, ['week' => '2027-01-03'])
        ->call('editSession', $session->id)
        ->assertForbidden();
});
