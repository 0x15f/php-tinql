<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{Document, TokenizerOptions};

$fixture = json_decode(file_get_contents(__DIR__ . '/fixtures/tin-1.0.6-tokenizers.json'), true, flags: JSON_THROW_ON_ERROR);
$failures = [];
foreach ($fixture['cases'] as $case) {
    $c = $case['config'];
    $options = new TokenizerOptions(caseFold: $c['case_folding'] === 'fold', accentFold: $c['accent_folding'] === 'fold', maxTokenBytes: $c['max_token_bytes'], longTokenPolicy: $c['long_tokens'], preservePositionGaps: $c['position_gaps'] === 'preserve', graphemes: $c['graphemes'], tokenizer: $c['tokenizer']);
    $actual = array_column(Document::analyze($case['document'], $options)->tokens, 'term');
    if ($actual !== $case['tokens']) {
        $failures[] = $case + ['actual' => $actual];
    }
}
if ($failures) {
    echo json_encode($failures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
    exit(1);
}
echo count($fixture['cases']), " production tokenizer configurations passed.\n";
