<?php

namespace App\Support;

final class CsvCell
{
    /**
     * Spreadsheet programs treat a cell starting with one of these as a formula
     * (OWASP, "CSV injection"). A leading quote keeps it as text.
     */
    private const string FORMULA_START = '/^[=+\-@\t\r\n＝＋－＠]/u';

    public static function escape(string $value): string
    {
        return preg_match(self::FORMULA_START, $value) === 1 ? "'".$value : $value;
    }
}
