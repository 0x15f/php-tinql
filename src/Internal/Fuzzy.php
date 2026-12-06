<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\LimitException;

final class Fuzzy
{
    // Above every normally emitted token size; ordinary DP charges stay intact.
    private const INPUT_SCAN_THRESHOLD = 4096;

    public static function matches(string $query, string $term, int $prefix, int $distance, ?Budget $budget = null): bool
    {
        if (strlen($query) > self::INPUT_SCAN_THRESHOLD) {
            $budget?->charge(strlen($query));
        }
        $m = mb_strlen($query, 'UTF-8');
        $bytes = strlen($term);
        // A UTF-8 scalar uses one to four bytes. Impossible length differences
        // can be rejected without scanning/materializing a custom token.
        $minimum = intdiv($bytes, 4) + (int) ($bytes % 4 !== 0);
        if (($minimum > $m && $minimum - $m > $distance) || ($m > $bytes && $m - $bytes > $distance)) {
            return false;
        }
        $prefix = min($prefix, $m);
        if ($prefix !== 0 && mb_substr($query, 0, $prefix, 'UTF-8') !== mb_substr($term, 0, $prefix, 'UTF-8')) {
            return false;
        }
        if ($bytes > self::INPUT_SCAN_THRESHOLD) {
            $budget?->charge($bytes);
        }
        if ($query === $term) {
            return true;
        }
        $ascii = !preg_match('/[^\x00-\x7f]/', $query) && !preg_match('/[^\x00-\x7f]/', $term);
        $n = $ascii ? $bytes : mb_strlen($term, 'UTF-8');
        if (abs($m - $n) > $distance) {
            return false;
        }
        if ($distance >= max($m, $n)) {
            return true;
        }
        if ($ascii) {
            self::charge($budget, $m, $n);
            return levenshtein($query, $term) <= $distance;
        }
        $band = $distance >= intdiv($n, 2) ? $n : 2 * $distance + 1;
        self::charge($budget, $m, $band);
        // The banded cells are symmetric. Preserve the original admission cost,
        // but put the shorter operand in columns and stream oversized rows.
        if ($m < $n) {
            [$query, $term] = [$term, $query];
            [$m, $n] = [$n, $m];
        }
        $a = strlen($query) > self::INPUT_SCAN_THRESHOLD ? Graphemes::characters($query) : mb_str_split($query, 1, 'UTF-8');
        $b = mb_str_split($term, 1, 'UTF-8');
        $previous = range(0, $n);
        $infinity = $distance + 1;
        $i = 0;
        foreach ($a as $character) {
            ++$i;
            $row = [0 => $i];
            $lo = max(1, $i - $distance);
            $hi = min($n, $i + $distance);
            $minimum = $infinity;
            for ($j = $lo; $j <= $hi; ++$j) {
                $row[$j] = min(($previous[$j] ?? $infinity) + 1, ($row[$j - 1] ?? $infinity) + 1, ($previous[$j - 1] ?? $infinity) + ($character === $b[$j - 1] ? 0 : 1));
                $minimum = min($minimum, $row[$j]);
            }
            if ($hi >= $lo && $minimum > $distance) {
                return false;
            }
            $previous = $row;
        }
        return ($previous[$n] ?? $infinity) <= $distance;
    }

    private static function charge(?Budget $budget, int $rows, int $columns): void
    {
        if ($budget === null) {
            return;
        }
        if ($rows > 0 && $columns > intdiv(PHP_INT_MAX, $rows)) {
            throw new LimitException('Evaluation operation limit exceeded.');
        }
        $budget->charge(max(1, $rows * $columns));
    }
}
