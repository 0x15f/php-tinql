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
