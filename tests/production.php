<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

use TinQL\TinQL;
use TinQL\Exception\ParseException;

$count = 0;
foreach ([__DIR__ . '/reference/tin-1.0.6-disagreements.json', __DIR__ . '/fixtures/tin-1.0.6-matching.json', __DIR__ . '/fixtures/tin-1.0.6-patterns.json', __DIR__ . '/fixtures/tin-1.0.6-composition.json', __DIR__ . '/fixtures/tin-1.0.6-minimal-spans.json'] as $file) {
    $fixture = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    foreach ($fixture['cases'] as $case) {
        if (isset($case['error'])) {
            fails(fn () => TinQL::parse($case['query']), ParseException::class);
        } else {
            same($case['expected'] ?? $case['matched'], TinQL::parse($case['query'])->matches($case['document']), $case['query'] . ' against ' . json_encode($case['document']));
        }
        ++$count;
    }
}
echo $count . " production TIN regressions passed.\n";
