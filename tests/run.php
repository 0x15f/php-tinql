<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{TinQL, Document, ParserOptions, TokenizerOptions, Token, EvaluationOptions};
use TinQL\Exception\{ParseException, LimitException};
$checks = 0;
foreach (json_decode(file_get_contents(__DIR__ . '/corpus.json'), true, flags: JSON_THROW_ON_ERROR) as $case) {
    $query = TinQL::parse($case['query']);
    same($case['expected'], $query->matches($case['text']), json_encode($case));
    same(json_encode($query->ast()), json_encode(TinQL::parse($query->toString())->ast()), 'Roundtrip ' . $case['query']);
    same($query->toString(), TinQL::fromJson(json_encode($query))->toString());
    same($query->toString(), unserialize(serialize($query), ['allowed_classes' => [\TinQL\Query::class]])->toString());
    $checks += 4;
}
$errors = [
    ['', 'Expected', 0], ['[]', 'EmptyAlternatives', 0], ['""', 'EmptyPhrase', 0],
    ['tea^10001', 'BoostOutOfRange', 4], ['tea^1e5', 'BoostOutOfRange', 4], ['tea^ 2', 'Expected', 5], ['tea ^2', 'Expected', 4],
    ['tea~4294967296', 'NumberOutOfRange', 4], ['x THEN/4294967296 y', 'NumberOutOfRange', 7], ['ban* TO cat', 'WildcardInRangeBound', 0],
    ['AT', 'Expected', 2], ['ALL', 'Expected', 3], ['ENCLOSED', 'Expected', 0], ['tea IN bar', 'Expected', 10],
    ['tea :tag', 'Expected', 4], ['tea THEN cake', 'Expected', 9], ['CONTAINS', 'Expected', 8], ['MATCHES', 'Expected', 0],
    ['café AND', 'Expected', 9], ['tea AND NOT', 'Expected', 11], ['(tea', 'Expected', 4],
];
foreach ($errors as [$input, $kind, $offset]) { fails(fn () => TinQL::parse($input), ParseException::class, $kind, $offset); ++$checks; }
foreach (['* NOT ENCLOSES x', 'x NEAR/1 *', '* IN FIRST 2 WORDS', '* WITHIN 2', '(* OR x) THEN/1 y', 'MATCHES (a)\\1', 'MATCHES (?=a)', 'MATCHES a++', 'MATCHES \\K', 'MATCHES [', 'MATCHES (?R)'] as $input) { fails(fn () => TinQL::parse($input), ParseException::class); ++$checks; }
fails(fn () => TinQL::parse('@ TO cat')->matches('cat'), ParseException::class); ++$checks;
same('a AND b AND NOT c', TinQL::parse('a AND b AND NOT c')->toString());
same('a AND NOT b AND c', TinQL::parse('a AND NOT b AND c')->toString());
same('a AND NOT (b AND NOT c)', TinQL::parse('a AND NOT (b AND NOT c)')->toString());
same('a OR b AND c', TinQL::parse('a b AND c', new ParserOptions(implicitOperator: 'OR'))->toString());
same(true, TinQL::parse('tea cake', new ParserOptions(implicitOperator: 'OR'))->matches('tea'));
$doc = Document::analyze('Élan café'); $span = TinQL::parse('cafe')->spans($doc)[0];
same([1, 1, 5, 9, 6, 11], [$span->startPos, $span->endPos, $span->startOffset, $span->endOffset, $span->startByte, $span->endByte]);
same('café', mb_substr('Élan café', $span->startOffset, $span->endOffset - $span->startOffset));
$custom = Document::fromTokens([new Token('tea', 2, 4, 7, 4, 7), new Token('cake', 4, 10, 14, 10, 14)], 8);
same(true, TinQL::parse('"tea _ cake"')->matches($custom));
same(false, TinQL::parse('cake IN LAST 2 WORDS')->matches($custom));
fails(fn () => Document::fromTokens([new Token('a', 0, 0, 1, 0, 1), new Token('b', 0, 2, 3, 2, 3)]), InvalidArgumentException::class);
$long = new TokenizerOptions(maxTokenBytes: 4, longTokenPolicy: 'discard');
$doc = Document::analyze('a massive fox', $long);
same([0, 2], array_column($doc->tokens, 'position'));
same(true, TinQL::parse('"a _ fox"')->matches($doc));
same(false, TinQL::parse('"a fox"')->matches($doc));
fails(fn () => TinQL::parse('massive*')->matches($doc), ParseException::class);
same(false, TinQL::parse('café')->matches(Document::analyze('CAFE', new TokenizerOptions(caseFold: false, accentFold: false))));
same(['cake' => 1.0, 'tea' => 4.0], TinQL::parse('tea^3 OR (tea AND cake AND NOT jam^9)')->weights());
fails(fn () => TinQL::parse(str_repeat('(', 65) . 'a' . str_repeat(')', 65)), LimitException::class);
fails(fn () => TinQL::parse(str_repeat('a ', 100), new ParserOptions(maxNodes: 10)), LimitException::class);
fails(fn () => TinQL::parse('long', new ParserOptions(maxQueryBytes: 2)), LimitException::class);
fails(fn () => TinQL::parse('a NEAR/9 b')->spans('a b a b a b', new EvaluationOptions(maxOperations: 3)), LimitException::class);
fails(fn () => TinQL::parse('a')->spans('a a a', new EvaluationOptions(maxSpans: 2)), LimitException::class);
fails(fn () => TinQL::fromJson('{"version":2,"query":"a","ast":{}}'), InvalidArgumentException::class);
$export = json_decode(json_encode(TinQL::parse('tea')), true); $export['ast']['data']['text'] = 'coffee';
fails(fn () => TinQL::fromJson(json_encode($export)), InvalidArgumentException::class);
$checks += 25;
foreach ([
    '日本語' => ['日', '本', '語'],
    'カタカナ ひらがな 한글' => ['カタカナ', 'ひ', 'ら', 'か', 'な', '한글'],
    'Straße æther Łódź café' => ['straße', 'æther', 'łodz', 'cafe'],
    '🍺 👨‍👩‍👧‍👦 🇺🇸' => ['🍺', '👨‍👩‍👧‍👦', '🇺🇸'],
    'foo_bar 47,000 v2.0' => ['foo_bar', '47,000', 'v2.0'],
] as $text => $terms) { same($terms, array_column(Document::analyze($text)->tokens, 'term')); ++$checks; }
$split = Document::analyze(str_repeat('é', 260));
same([256, 4], array_map(static fn (Token $token): int => strlen($token->term), $split->tokens));
same([0, 256, 0, 512], [$split->tokens[0]->startOffset, $split->tokens[0]->endOffset, $split->tokens[0]->startByte, $split->tokens[0]->endByte]);
same([256, 260, 512, 520], [$split->tokens[1]->startOffset, $split->tokens[1]->endOffset, $split->tokens[1]->startByte, $split->tokens[1]->endByte]);
same(true, TinQL::parse(str_repeat('é', 260))->matches($split));
if (class_exists(\Wamania\Snowball\StemmerFactory::class)) {
    $stem = new TokenizerOptions(stemmer: 'en');
    same(true, TinQL::parse('runs')->matches(Document::analyze('running', $stem)));
    same(true, TinQL::parse('running*')->matches(Document::analyze('runs', $stem)));
    $checks += 2;
}
foreach (['MATCHES \\w+', 'MATCHES \\btea\\b', 'MATCHES \\p{L}+', 'MATCHES [\\d]+'] as $rule) {
    same(true, TinQL::parse($rule)->matches($rule === 'MATCHES [\\d]+' ? '42' : 'tea')); ++$checks;
}
foreach (['MATCHES (*ACCEPT)', 'MATCHES a{', 'MATCHES [a[b]]', 'MATCHES \\g{1}'] as $rule) { fails(fn () => TinQL::parse($rule), ParseException::class); ++$checks; }
$q = TinQL::parse('"a\\ b"'); same(true, $q->ast()->equals(TinQL::parse($q->toString())->ast()));
fails(fn () => TinQL::parse('tea NEAR/1 *'), ParseException::class, 'Expected', 11);
$checks += 6;
echo "Passed {$checks} checks.\n";
