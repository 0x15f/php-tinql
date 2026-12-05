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

// Analyze identical source pieces both singly and repeatedly. Every source offset
// must still refer to its own occurrence, including split tokens and empty stems.
$unit = "ABC Café Cafe\u{0301} Straße running Ελληνικά 日本語 👩‍💻 + 00 0 ".str_repeat('É', 40)."\r\n";
$configurations = [];
foreach (['unicode', 'whitespace'] as $tokenizer) {
    foreach (['split', 'truncate', 'discard'] as $policy) {
        foreach (['emoji', 'retain', 'discard'] as $graphemes) {
            foreach ([true, false] as $gaps) {
                foreach ([true, false] as $fold) {
                    $configurations[] = new TokenizerOptions(caseFold: $fold, accentFold: $fold, maxTokenBytes: 4, longTokenPolicy: $policy, preservePositionGaps: $gaps, graphemes: $graphemes, tokenizer: $tokenizer);
                }
            }
        }
    }
}
foreach (array_keys(\TinQL\Internal\Stemmer::LANGUAGES) as $language) {
    $configurations[] = new TokenizerOptions(stemmer: $language);
}
foreach ($configurations as $options) {
    $single = Document::analyze($unit, $options);
    $expected = [];
    for ($repeat = 0; $repeat < 4; ++$repeat) {
        foreach ($single->tokens as $token) {
            $expected[] = new \TinQL\Token($token->term, $token->position + $repeat * $single->positionCount, $token->startOffset + $repeat * mb_strlen($unit, 'UTF-8'), $token->endOffset + $repeat * mb_strlen($unit, 'UTF-8'), $token->startByte + $repeat * strlen($unit), $token->endByte + $repeat * strlen($unit));
        }
    }
    $actual = Document::analyze(str_repeat($unit, 4), $options);
    same(json_encode($expected), json_encode($actual->tokens), $options->cacheKey());
    same($single->positionCount * 4, $actual->positionCount, $options->cacheKey());
}
// Exhaust the bounded cache before revisiting cached and uncached terms.
$unique = implode(' ', range(0, 300)).' Café';
$single = Document::analyze($unique);
$double = Document::analyze($unique.' '.$unique);
same(array_merge(array_column($single->tokens, 'term'), array_column($single->tokens, 'term')), array_column($double->tokens, 'term'));
fails(fn () => Document::analyze("\xff"), InvalidArgumentException::class);
echo count($configurations), " repeated-piece configurations preserve terms, positions and original offsets.\n";
