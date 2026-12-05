<?php

namespace App\Tool\Service;

use Doctrine\DBAL\Connection;

/**
 * The distinct values of one column within one store, read as a "skip scan":
 * one `MIN(col) > previous` probe per value on a (store, col) index.
 *
 * `SELECT col ... WHERE store = ? GROUP BY col` reads every row of the store
 * (677k account_sales rows for the largest store: 150-270 ms) to return a
 * handful of values for a filter dropdown. Each probe here is an index
 * lookup (~0.3 ms), so a few values cost a few milliseconds. MySQL's own
 * loose index scan was not chosen, and forcing it was slower.
 *
 * Returns the same values as the GROUP BY, ascending, NULL first when the
 * store has NULLs (MySQL's ORDER BY ... ASC order). Returns null when there
 * are more than $max values: the caller then runs its GROUP BY, which is
 * the cheaper plan for many values.
 *
 * $table, $column and $scopeColumn are trusted identifiers from code, never
 * user input; the store id is bound.
 */
final class SkipScan
{
    public static function distinctValues(Connection $conn, string $table, string $column, string $scopeColumn, int $scopeId, int $max = 100): ?array
    {
        $values = [];
        if ($conn->fetchOne("SELECT 1 FROM $table WHERE $scopeColumn = ? AND $column IS NULL LIMIT 1", [$scopeId])) {
            $values[] = null;
        }
        $next = $conn->fetchOne("SELECT MIN($column) FROM $table WHERE $scopeColumn = ?", [$scopeId]);
        while ($next !== null && $next !== false) {
            if (count($values) >= $max) {
                return null;
            }
            $values[] = $next;
            $next = $conn->fetchOne("SELECT MIN($column) FROM $table WHERE $scopeColumn = ? AND $column > ?", [$scopeId, $next]);
        }

        return $values;
    }
}
