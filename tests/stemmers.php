<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{Document, TokenizerOptions};

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/tin-1.0.6-stemmers.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    same($case['tokens'], array_column(Document::analyze($case['document'], new TokenizerOptions(stemmer: $case['language']))->tokens, 'term'), $case['language']);
}
echo count($fixture['cases']), " production stemmer languages passed.\n";
