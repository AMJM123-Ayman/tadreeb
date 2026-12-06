<?php

use App\Support\Money;

it('turns decimal strings into minor units and back', function (string $decimal, int $minor) {
    expect(Money::toMinor($decimal))->toBe($minor)
        ->and(Money::fromMinor($minor))->toBe(number_format($minor / 100, 2, '.', ''));
})->with([
    ['0', 0],
    ['0.10', 10],
    ['12.5', 1250],
    ['1500.00', 150000],
    ['3150.50', 315050],
    ['-20.05', -2005],
]);

it('adds money without float drift', function () {
    $total = Money::toMinor('0.10') + Money::toMinor('0.20');

    expect(Money::fromMinor($total))->toBe('0.30');
});

it('refuses text that is not an amount', function () {
    Money::toMinor('12.345');
})->throws(InvalidArgumentException::class);

it('formats with thousands and the currency code', function () {
    expect(Money::format('4321', 'EGP'))->toBe('4,321.00 EGP')
        ->and(Money::format('1234567.5', 'SAR'))->toBe('1,234,567.50 SAR');
});
