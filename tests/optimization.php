<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Document;
use TinQL\EvaluationOptions;
use TinQL\Internal\Evaluator;
use TinQL\TinQL;

$count = 0;
foreach (require __DIR__.'/reference/corpus.php' as $case) {
    $query = TinQL::parse($case['query']);
    $document = Document::analyze($case['text']);
    $expected = $document->tokens !== [] && (new Evaluator($document))->evaluate($query->compile($document->options))->matched;
    same($expected, $query->matches($document), $case['query'].' on '.$case['text']);
    ++$count;
}
// Repeated terms, slop and nested width limits exercise the linear phrase/proximity paths.
foreach (['"a b"', '"a a"', '"a b c"~2', '(a NEAR/3 b) WITHIN 2', '(a THEN/0 a) WITHIN 2'] as $rule) {
    $query = TinQL::parse($rule);
    for ($mask = 0; $mask < 729; ++$mask) {
        $value = $mask;
        $words = [];
        for ($i = 0; $i < 6; ++$i) {
            $words[] = ['a', 'b', 'c'][$value % 3];
            $value = intdiv($value, 3);
        }
        $document = Document::analyze(implode(' ', $words));
        same((new Evaluator($document))->evaluate($query->compile())->matched, $query->matches($document), $rule.' on '.implode(' ', $words));
        ++$count;
    }
}
fails(fn () => TinQL::parse('abcdefgh~3')->matches('abcxefgh', new EvaluationOptions(maxOperations: 4)), \TinQL\Exception\LimitException::class);
echo "$count optimized/reference evaluator comparisons passed.\n";

// Dense unions exercise ordering and minimalization without a Cartesian product.
// Keep every occurrence and the original-source fields, and retain exact limits.
$dense = Document::analyze(str_repeat('a b c ', 1000));
$union = TinQL::parse('a OR c');
$expected = [];
foreach ($dense->tokens as $token) {
    if ($token->term !== 'b') {
        $expected[] = \TinQL\Span::token($token)->jsonSerialize();
    }
}
same($expected, array_map(static fn (\TinQL\Span $span): array => $span->jsonSerialize(), $union->spans($dense, new EvaluationOptions(maxOperations: 2003, maxSpans: 2000))));
fails(fn () => $union->spans($dense, new EvaluationOptions(maxOperations: 2002)), \TinQL\Exception\LimitException::class);
fails(fn () => $union->spans($dense, new EvaluationOptions(maxSpans: 1999)), \TinQL\Exception\LimitException::class);
$nested = Document::analyze(str_repeat('a b c ', 50));
$expected = array_map(static fn (\TinQL\Token $token): array => \TinQL\Span::token($token)->jsonSerialize(), $nested->occurrences('a'));
foreach (['a OR "a b"', 'a OR (a AND b)', '(a OR "a b") WITHIN 1'] as $rule) {
    same($expected, array_map(static fn (\TinQL\Span $span): array => $span->jsonSerialize(), TinQL::parse($rule)->spans($nested)), $rule);
}
echo "Dense span ordering, containment, offsets and exact resource boundaries passed.\n";
