<?php

namespace App\Tool\Service;

/**
 * Index-friendly date filters for raw SQL.
 *
 * `MONTHNAME(col) = :month AND YEAR(col) = :year` wraps the column in a
 * function, so MySQL cannot use a (store, ..., date) index and reads every
 * row of the store. `col >= :start AND col < :end` selects the same rows and
 * uses the index.
 *
 * Both methods return [start, end) as 'Y-m-d H:i:s' strings. A month or
 * year that MySQL's MONTHNAME()/YEAR() could never equal (empty, misspelt)
 * gives an empty range, so the query still returns no rows, as before.
 */
final class SqlDateRange
{
    private const MONTHS = [
        'january' => 1, 'february' => 2, 'march' => 3, 'april' => 4,
        'may' => 5, 'june' => 6, 'july' => 7, 'august' => 8,
        'september' => 9, 'october' => 10, 'november' => 11, 'december' => 12,
    ];

    private const EMPTY = ['1000-01-01 00:00:00', '1000-01-01 00:00:00'];

    /** The month named like MONTHNAME() names it ('November'), in $year. */
    public static function month(mixed $monthName, mixed $year): array
    {
        $month = self::MONTHS[strtolower(trim((string) $monthName))] ?? null;
        $year = self::validYear($year);
        if ($month === null || $year === null) {
            return self::EMPTY;
        }
        $start = sprintf('%04d-%02d-01 00:00:00', $year, $month);
        $end = $month === 12
            ? sprintf('%04d-01-01 00:00:00', $year + 1)
            : sprintf('%04d-%02d-01 00:00:00', $year, $month + 1);

        return [$start, $end];
    }

    /** The month by number ('11', '03', 3), as `YEAR(col) = :year AND MONTH(col) = :month` selects it. */
    public static function monthNumber(mixed $month, mixed $year): array
    {
        $month = trim((string) $month);
        if (!preg_match('/^\d{1,2}$/', $month) || (int) $month < 1 || (int) $month > 12) {
            return self::EMPTY;
        }

        return self::month(array_search((int) $month, self::MONTHS, true), $year);
    }

    /** The whole calendar year, as YEAR(col) = $year selects it. */
    public static function year(mixed $year): array
    {
        $year = self::validYear($year);
        if ($year === null) {
            return self::EMPTY;
        }

        return [sprintf('%04d-01-01 00:00:00', $year), sprintf('%04d-01-01 00:00:00', $year + 1)];
    }

    private static function validYear(mixed $year): ?int
    {
        $year = trim((string) $year);
        if (!preg_match('/^\d{4}$/', $year) || (int) $year < 1001 || (int) $year > 9998) {
            return null;
        }

        return (int) $year;
    }
}
