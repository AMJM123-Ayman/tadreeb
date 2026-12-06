<?php

use App\Actions\Courses\ScheduleCourse;
use App\Enums\RolePreset;
use App\Models\Room;
use App\Models\Trainer;
use Carbon\CarbonImmutable;

beforeEach(function () {
    CarbonImmutable::setTestNow('2026-12-20 09:00');
});

it('shows a room sunday session in the sunday column of that week', function () {
    $room = Room::factory()->create(['name' => 'قاعة 2']);
    $course = app(ScheduleCourse::class)->handle([
        'title' => 'أساسيات البرمجة',
        'title_en' => null,
        'type' => 'course',
        'status' => 'planned',
        'room_id' => $room->id,
        'trainer_id' => Trainer::factory()->create()->id,
        'fee' => '1000',
        'max_seats' => 20,
        'starts_on' => '2027-01-03',
        'ends_on' => '2027-01-31',
        'slots' => [['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00']],
    ]);

    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('schedule.week', ['week' => '2027-01-03']))
        ->assertOk()
        ->assertSee('data-cell="'.$room->id.'-2027-01-03"', false)
        ->assertSeeInOrder(['data-cell="'.$room->id.'-2027-01-03"', 'أساسيات البرمجة'], false);
});

it('starts the week on saturday', function () {
    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('schedule.week', ['week' => '2027-01-05']))
        ->assertOk()
        ->assertSeeInOrder(['data-day="2027-01-02"', 'data-day="2027-01-08"'], false);
});

it('falls back to the current week for a date that does not parse', function () {
    $this->actingAs(staff(RolePreset::Registrar))
        ->get(route('schedule.week', ['week' => 'not-a-date']))
        ->assertOk()
        ->assertSee('data-day="2026-12-19"', false);
});

it('refuses the schedule to a user without courses.view', function () {
    $this->actingAs(staff(RolePreset::Accountant, ['dashboard.view']))
        ->get(route('schedule.week'))
        ->assertForbidden();
});
