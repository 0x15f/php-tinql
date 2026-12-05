<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\Internal\Regex;
use TinQL\Exception\ParseException;

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/regex.json'), true, flags: JSON_THROW_ON_ERROR);
$failures = [];
foreach ($fixture['cases'] as $case) {
    try {
        $compiled = Regex::compile($case['pattern']);
        if (!$case['valid']) {
            $failures[] = $case + ['reason' => 'accepted invalid Rust syntax'];
            continue;
        }
        $actual = Regex::matches($compiled, $case['text']);
        if ($actual !== $case['matches']) {
            $failures[] = $case + ['actual' => $actual];
        }
    } catch (ParseException $e) {
        if ($case['valid']) {
            $failures[] = $case + ['reason' => $e->getMessage()];
        }
    } catch (Throwable $e) {
        $failures[] = $case + ['reason' => $e::class . ': ' . $e->getMessage()];
    }
}
if ($failures) {
    file_put_contents('/tmp/php-tinql-regex-failures.json', json_encode($failures, JSON_UNESCAPED_UNICODE));
    echo json_encode(array_slice($failures, 0, 25), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
    fwrite(STDERR, count($failures) . ' / ' . count($fixture['cases']) . " regex comparisons failed.\n");
    exit(1);
}
echo count($fixture['cases']) . " Rust-regex comparisons passed.\n";
