<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Exception\LimitException;
use TinQL\Internal\{Budget, Fuzzy};

foreach (['han-short', 'ascii-short', 'han-budget', 'ascii-budget', 'han-admitted', 'ascii-admitted'] as $case) {
    foreach (['matches', 'spans', 'weights'] as $operation) {
        $process = proc_open([PHP_BINARY, '-d', 'memory_limit=32M', __DIR__.'/fixtures/fuzzy-memory.php', $operation, $case], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if ($process === false) {
            throw new RuntimeException('Could not start fuzzy memory probe.');
        }
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        same(0, proc_close($process), $case.'/'.$operation.': '.$error);
        $actual = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        $expected = str_ends_with($case, 'budget') ? 'limit' : (str_ends_with($case, 'short') ? false : true);
        same($operation === 'matches' || $expected === 'limit' ? $expected : (int) $expected, $actual['result'], $case.'/'.$operation);
    }
}

// Existing ordinary-token DP boundaries do not acquire a per-byte surcharge.
same(true, Fuzzy::matches('abc', 'axc', 0, 1, new Budget(9)));
fails(fn () => Fuzzy::matches('abc', 'axc', 0, 1, new Budget(8)), LimitException::class);
same(true, Fuzzy::matches('漢éa', '漢éb', 0, 1, new Budget(9)));
fails(fn () => Fuzzy::matches('漢éa', '漢éb', 0, 1, new Budget(8)), LimitException::class);

// Independent complete Levenshtein rows, with no band or early abandonment.
$distance = static function (string $left, string $right): int {
    $a = mb_str_split($left, 1, 'UTF-8');
    $b = mb_str_split($right, 1, 'UTF-8');
    $previous = range(0, count($b));
    foreach ($a as $i => $character) {
        $row = [$i + 1];
        foreach ($b as $j => $other) {
            $row[] = min($previous[$j + 1] + 1, $row[$j] + 1, $previous[$j] + (int) ($character !== $other));
        }
        $previous = $row;
    }
    return $previous[count($b)];
};
$words = [''];
for ($length = 1, $level = ['']; $length <= 3; ++$length) {
    $next = [];
    foreach ($level as $prefix) {
        foreach (['a', 'é', '漢'] as $character) {
            $next[] = $prefix.$character;
        }
    }
    array_push($words, ...$next);
    $level = $next;
}
$count = 0;
foreach ($words as $left) {
    foreach ($words as $right) {
        $actualDistance = $distance($left, $right);
        foreach ([0, 1, 2, 4] as $prefix) {
            $fixed = min($prefix, mb_strlen($left, 'UTF-8'));
            $samePrefix = mb_substr($left, 0, $fixed, 'UTF-8') === mb_substr($right, 0, $fixed, 'UTF-8');
            for ($allowed = 0; $allowed <= 3; ++$allowed) {
                same($samePrefix && $actualDistance <= $allowed, Fuzzy::matches($left, $right, $prefix, $allowed, new Budget(1000000)), json_encode([$left, $right, $prefix, $allowed]));
                ++$count;
            }
        }
    }
}
echo "$count independent fuzzy comparisons, exact budgets and isolated 32MB custom-token probes passed.\n";
