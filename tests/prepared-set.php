<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\{Document, PreparedQuerySet, TinQL, TokenizerOptions};

$input = static function (): Generator {
    foreach (['missing', 'red OR blue', 'MATCHES [0-9]+', 'red', 'red', '42', '"blue red"', 'green AND NOT red'] as $rule) {
        yield 'ignored' => TinQL::parse($rule);
    }
};
$set = unserialize(serialize(new PreparedQuerySet($input())));
$doc = Document::analyze('red blue red 42');
same([1, 2, 3, 4, 5, 6], array_keys(iterator_to_array($set->candidates($doc))), 'stable ordinals, duplicate rules and numeric terms');
same([2], array_keys(iterator_to_array($set->candidates(Document::analyze('yellow')))), 'unindexed regex stays eligible');
same([], iterator_to_array((new PreparedQuerySet([]))->candidates($doc)));
fails(fn () => new PreparedQuerySet(['red']), InvalidArgumentException::class);
fails(fn () => iterator_to_array($set->candidates(Document::analyze('red', new TokenizerOptions(caseFold: false)))), InvalidArgumentException::class);

// Both membership and spans matter. A Boolean match can have no spans.
$check = static function (string $rule, string $text, TokenizerOptions $options = new TokenizerOptions()): void {
    $query = TinQL::parse($rule);
    $plan = $query->prepare($options);
    $doc = Document::analyze($text, $options);
    $set = new PreparedQuerySet([$query], $options);
    $candidate = $set->candidates($doc)->current();
    same($plan->matches($doc), $candidate?->matches($doc) ?? false, 'membership: '.$rule.' / '.$text);
    $spans = static fn (array $values): array => array_map(static fn ($span) => $span->jsonSerialize(), $values);
    same($spans($plan->spans($doc)), $spans($candidate?->spans($doc) ?? []), 'spans: '.$rule.' / '.$text);
};
$check('CAFÉ', 'cafe');
$check('running', 'runs', new TokenizerOptions(stemmer: 'en'));
$check('42', '42');
$check('"red blue" OR green', 'green');
$check('café', 'CAFE', new TokenizerOptions(accentFold: false));
$check('green OR MATCHES [0-9]+', '123');
$check('AT LEAST 0 OF [red green]', 'blue');
$check('red AND NOT blue', 'red');
$check('red AND NOT blue', 'red blue');
$check('"red _ blue"', 'red and blue');
$check('red OR blue', '');
$corpus = require __DIR__.'/reference/corpus.php';
foreach ($corpus as $case) {
    $check($case['query'], $case['text']);
}
echo count($corpus)." prepared set corpus comparisons passed.\n";
