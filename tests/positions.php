<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Document;
use TinQL\TinQL;
use TinQL\TokenizerOptions;

$fixture = json_decode(file_get_contents(__DIR__.'/fixtures/tin-1.0.6-position-gaps.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    $options = new TokenizerOptions(longTokenPolicy: 'discard', maxTokenBytes: 4, preservePositionGaps: $case['preservePositionGaps']);
    $document = Document::analyze($case['document'], $options);
    $query = TinQL::parse($case['query']);
    same($case['expected'], $query->matches($document), $case['query'].' on '.$case['document'].' gaps='.(int) $case['preservePositionGaps']);
    same($case['expected'], $query->spans($document) !== [], $case['query']);
    foreach ($query->spans($document) as $span) {
        same(true, in_array(substr($case['document'], $span->startByte, $span->endByte - $span->startByte), ['a', 'b'], true));
    }
}
$document = Document::analyze('a massive b massive', new TokenizerOptions(longTokenPolicy: 'discard', maxTokenBytes: 4));
same(4, $document->positionCount);
same([0, 2], array_column($document->tokens, 'position'));
echo count($fixture['cases'])." production position-gap cases preserve matching, spans and original coordinates.\n";
