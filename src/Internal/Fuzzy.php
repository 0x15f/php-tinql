<?php

declare(strict_types=1);

namespace TinQL\Internal;
final class Fuzzy
{
    public static function matches(string $query, string $term, int $prefix, int $distance): bool
    {
        if (mb_substr($query, 0, $prefix, 'UTF-8') !== mb_substr($term, 0, $prefix, 'UTF-8')) { return false; }
        $a = mb_str_split($query, 1, 'UTF-8'); $b = mb_str_split($term, 1, 'UTF-8'); $m = count($a); $n = count($b);
        if (abs($m - $n) > $distance) { return false; }
        $distance = min($distance, max($m, $n));
        $previous = range(0, $n); $infinity = $distance + $m + $n + 1;
        for ($i = 1; $i <= $m; ++$i) {
            $row = [0 => $i]; $lo = max(1, $i - $distance); $hi = min($n, $i + $distance); $minimum = $infinity;
            for ($j = $lo; $j <= $hi; ++$j) {
                $row[$j] = min(($previous[$j] ?? $infinity) + 1, ($row[$j - 1] ?? $infinity) + 1, ($previous[$j - 1] ?? $infinity) + ($a[$i - 1] === $b[$j - 1] ? 0 : 1));
                $minimum = min($minimum, $row[$j]);
            }
            if ($hi >= $lo && $minimum > $distance) { return false; }
            $previous = $row;
        }
        return ($previous[$n] ?? $infinity) <= $distance;
    }
}
