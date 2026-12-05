<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Document;
use TinQL\Internal\Graphemes;
use TinQL\TokenizerOptions;

$fixture = json_decode(file_get_contents(__DIR__.'/fixtures/long-token-offsets.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    $document = Document::analyze($case['document'], new TokenizerOptions(...$case['options']));
    same($case['positionCount'], $document->positionCount);
    same($case['tokens'], json_decode(json_encode($document->tokens, JSON_THROW_ON_ERROR), true, flags: JSON_THROW_ON_ERROR), json_encode([$case['document'], $case['options']]));
}
// Exercise UAX run states across the bounded UTF-8 scalar-reader boundary.
foreach ([
    [65532, "👩\u{200D}💻"],
    [65535, "\r\n"],
    [65532, '🇺🇸'],
    [65533, "क्\u{200D}क"],
    [65535, "a\u{301}\u{301}"],
] as [$prefixLength, $cluster]) {
    $input = str_repeat('x', $prefixLength).$cluster.'z';
    $segments = Graphemes::split($input);
    same($prefixLength + 2, count($segments));
    same([$cluster, 'z'], array_slice($segments, -2));
    same($input, implode('', $segments));
}
// The iterable API preserves every official segmentation, including GB9c/GB11.
$official = json_decode(file_get_contents(__DIR__.'/fixtures/graphemes.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($official['cases'] as $case) {
    same($case['segments'], iterator_to_array(Graphemes::iterate($case['text']), false));
}
// One megabyte of a single source word: every chunk maps directly to its own
// source characters/bytes. Runtime scaling is measured separately, not timed here.
$characters = 500000;
$document = Document::analyze(str_repeat('é', $characters));
same((int) ceil($characters / 256), count($document->tokens));
foreach ($document->tokens as $i => $token) {
    $begin = $i * 256;
    $end = min($characters, $begin + 256);
    same(str_repeat('e', $end - $begin), $token->term);
    same([$i, $begin, $end, 2 * $begin, 2 * $end], [$token->position, $token->startOffset, $token->endOffset, $token->startByte, $token->endByte]);
}
$truncated = Document::analyze(str_repeat('é', $characters), new TokenizerOptions(longTokenPolicy: 'truncate'));
same(1, count($truncated->tokens));
same([0, 256, 0, 512], [$truncated->tokens[0]->startOffset, $truncated->tokens[0]->endOffset, $truncated->tokens[0]->startByte, $truncated->tokens[0]->endByte]);
// A single huge grapheme is split into scalars, but all chunks must keep the
// whole cluster's bounds, including across the UTF-8 reader's byte blocks.
$cluster = 'a'.str_repeat("\u{301}", 40000);
$shared = Document::analyze($cluster, new TokenizerOptions(caseFold: false, accentFold: false, maxTokenBytes: 4));
same($cluster, implode('', array_column($shared->tokens, 'term')));
foreach ($shared->tokens as $token) {
    same([0, 40001, 0, strlen($cluster)], [$token->startOffset, $token->endOffset, $token->startByte, $token->endByte]);
}
$empty = Document::analyze($cluster, new TokenizerOptions(caseFold: false, accentFold: false, longTokenPolicy: 'truncate', maxTokenBytes: 4));
same([], $empty->tokens);
same(1, $empty->positionCount);
echo count($fixture['cases'])." captured long-token cases, streaming boundaries and 1MB source offsets passed.\n";
