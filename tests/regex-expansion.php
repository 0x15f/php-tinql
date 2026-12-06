<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Exception\LimitException;
use TinQL\Internal\Regex\Parser;

foreach ([['word', '32M'], ['source-bounded', '128M'], ['branches', '32M'], ['nested', '32M'], ['repeated', '32M']] as [$case, $memory]) {
    $process = proc_open([PHP_BINARY, '-d', 'memory_limit='.$memory, __DIR__.'/fixtures/regex-expansion-memory.php', $case], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if ($process === false) {
        throw new RuntimeException('Could not start regex expansion probe.');
    }
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    same(0, proc_close($process), $case.': '.$error);
    same('limit', json_decode($output, true, flags: JSON_THROW_ON_ERROR)['result']);
}

// Standalone generation isolates the 200000-byte contract from PCRE's separate
// native compilation ceiling. Each pair is exactly at / just above that cap.
$branch = implode('|', array_fill(0, 22221, 'a'));
foreach ([
    [str_repeat('a', 25000), str_repeat('a', 25001)],
    [str_repeat('a?', 15384).'a', str_repeat('a?', 15384).'aa'],
    ['(('.str_repeat('a', 24999).'))', '((('.str_repeat('a', 24999).')))'],
    [$branch.'a', $branch.'aa'],
    ['(?-i)'.str_repeat('a', 25000), '(?-i)'.str_repeat('a', 25001)],
] as [$valid, $oversized]) {
    same(200000, strlen((new Parser($valid))->parse()));
    fails(fn () => (new Parser($oversized))->parse(), LimitException::class);
}
echo "Incremental regex expansion, exact 200000-byte boundaries and isolated memory probes passed.\n";
