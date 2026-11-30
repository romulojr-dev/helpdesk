<?php

use App\Support\Duration;

it('writes a length of time with its two largest units', function (float $seconds, string $expected) {
    expect(Duration::human($seconds))->toBe($expected);
})->with([
    'under a minute' => [59.4, 'under 1m'],
    'one minute' => [60, '1m'],
    'minutes are rounded' => [89.6 * 60, '1h 30m'],
    'whole hours' => [7200, '2h'],
    'hours and minutes' => [8100, '2h 15m'],
    'days and hours' => [100800, '1d 4h'],
    'minutes drop beyond a day' => [90000 + 600, '1d 1h'],
    'whole days' => [172800, '2d'],
]);
