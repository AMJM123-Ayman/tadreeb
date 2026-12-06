<?php

use App\Support\Scheduling\SessionPlanner;
use Carbon\CarbonImmutable;

it('plans every sunday and tuesday between the two dates', function () {
    $sessions = (new SessionPlanner)->plan(
        CarbonImmutable::parse('2027-01-03'),
        CarbonImmutable::parse('2027-01-31'),
        [
            ['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00'],
            ['weekday' => 2, 'starts_at' => '18:00', 'ends_at' => '20:00'],
        ],
    );

    expect($sessions)->toHaveCount(9)
        ->and($sessions->first()['date']->toDateString())->toBe('2027-01-03')
        ->and($sessions->last()['date']->toDateString())->toBe('2027-01-31')
        ->and($sessions->pluck('date')->map->toDateString()->all())->toBe(
            $sessions->pluck('date')->map->toDateString()->sort()->values()->all()
        );
});

it('includes the start and end dates themselves', function () {
    $sessions = (new SessionPlanner)->plan(
        CarbonImmutable::parse('2027-01-05'),
        CarbonImmutable::parse('2027-01-05'),
        [['weekday' => 2, 'starts_at' => '10:00', 'ends_at' => '12:00']],
    );

    expect($sessions)->toHaveCount(1);
});

it('refuses a slot that ends before it starts', function () {
    (new SessionPlanner)->plan(
        CarbonImmutable::parse('2027-01-03'),
        CarbonImmutable::parse('2027-01-31'),
        [['weekday' => 0, 'starts_at' => '20:00', 'ends_at' => '20:00']],
    );
})->throws(InvalidArgumentException::class);

it('refuses two slots of one course that overlap on the same day', function () {
    (new SessionPlanner)->plan(
        CarbonImmutable::parse('2027-01-03'),
        CarbonImmutable::parse('2027-01-31'),
        [
            ['weekday' => 0, 'starts_at' => '18:00', 'ends_at' => '20:00'],
            ['weekday' => 0, 'starts_at' => '19:00', 'ends_at' => '21:00'],
        ],
    );
})->throws(InvalidArgumentException::class);
