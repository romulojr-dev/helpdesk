<?php

use App\Support\CsvCell;

// A spreadsheet runs a cell that starts like a formula, so such text is quoted.
it('defuses text a spreadsheet would run as a formula', function (string $value) {
    expect(CsvCell::escape($value))->toBe("'".$value);
})->with([
    '=HYPERLINK("https://evil.example","Open")',
    '+1+1',
    '-2+3',
    '@SUM(A1)',
    "\t=1+1",
    "\r=1+1",
    "\n=1+1",
    '＝1+1',
    '＋1+1',
    '－1+1',
    '＠SUM(A1)',
]);

it('leaves ordinary text alone', function (string $value) {
    expect(CsvCell::escape($value))->toBe($value);
})->with(['Printer prints blank pages', '', 'a=b', '2026-11-30 10:00', "'quoted"]);
