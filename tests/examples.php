<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\TinQL;

$fixture = json_decode(file_get_contents(__DIR__.'/fixtures/documentation.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    $query = TinQL::parse($case['query']);
    same($case['expected'], $query->matches($case['document']), $case['source'].': '.$case['query']);
    same(true, $query->ast()->equals(TinQL::parse($query->toString())->ast()), $case['query']);
}
echo count($fixture['cases'])." documented examples matched and roundtripped.\n";
