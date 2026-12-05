<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\Internal\{Graphemes, Analyzer};
use TinQL\Internal\Regex\Unicode;
use TinQL\TokenizerOptions;

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/graphemes.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    same($case['segments'], Graphemes::split($case['text']), 'Unicode grapheme ' . json_encode($case['text']));
}
echo count($fixture['cases']), " official Unicode grapheme cases passed.\n";
$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/word-breaks.json'), true, flags: JSON_THROW_ON_ERROR);
$analyzer = new Analyzer(new TokenizerOptions(caseFold: false, accentFold: false, graphemes: 'retain'));
foreach ($fixture['cases'] as $case) {
    $expected = [];
    foreach ($case['segments'] as $segment) {
        [$word, , $symbol] = Unicode::classify($segment);
        if (!preg_match('/^\s/u', $segment) && ($word || $symbol)) {
            $expected[] = $segment;
        }
    }
    same($expected, array_column($analyzer->analyze($case['text'])['tokens'], 'term'), 'Unicode word boundary ' . json_encode($case['text']));
}
echo count($fixture['cases']), " official Unicode word-boundary cases passed.\n";
