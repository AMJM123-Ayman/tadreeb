<?php

use App\Support\AttendanceRate;

it('counts present over held sessions', function () {
    expect(AttendanceRate::calculate(held: 10, present: 8, late: 0, excused: 0))->toBe(80.0);
});

it('counts late as attended and leaves excused sessions out', function () {
    expect(AttendanceRate::calculate(held: 10, present: 6, late: 1, excused: 2))->toBe(87.5);
});

it('has no rate before any session is held', function () {
    expect(AttendanceRate::calculate(held: 0, present: 0, late: 0, excused: 0))->toBeNull();
});

it('has no rate when every held session was excused', function () {
    expect(AttendanceRate::calculate(held: 3, present: 0, late: 0, excused: 3))->toBeNull();
});
