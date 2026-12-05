<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{TinQL, Document};
use TinQL\Exception\{ParseException, LimitException};

mt_srand(1515);
function expression(int $depth = 0): string
{
    $leaves = ['tea', 'cake', 'café', 'wi-fi', 'C++', 'https://test.local/a', 'x\\?y', 'é~0:1', 't?a', 'MATCHES t[a-z]+', '"red _ fox"', '"[red orange] fox"'];
    if ($depth > 2 || mt_rand(0, 2) === 0) {
        return $leaves[array_rand($leaves)];
    }
    $a = expression($depth + 1);
    $b = expression($depth + 1);
    return match (mt_rand(0, 5)) {
        0 => '((' . $a . ') AND NOT (' . $b . '))',
        1 => '((' . $a . ') OR (' . $b . '))',
        2 => '((' . $a . ') NEAR/2 (' . $b . '))',
        3 => '[' . $a . ' ' . $b . ']',
        4 => '(' . $a . ')^1.5',
        5 => '(' . $a . ') IN FIRST 50%',
    };
}
$doc = Document::analyze('tea cake red fox café wi fi x y');
for ($i = 0; $i < 2000; ++$i) {
    $q = TinQL::parse(expression());
    $printed = $q->toString();
    same(json_encode($q->ast()), json_encode(TinQL::parse($printed)->ast()), $printed);
    same($q->matches($doc), TinQL::parse($printed)->matches($doc), $printed);
}
$alphabet = str_split('abcABC012 []()"~^*/?\\,:%');
for ($i = 0; $i < 5000; ++$i) {
    $s = '';
    for ($j = mt_rand(0, 120); $j > 0; --$j) {
        $s .= $alphabet[array_rand($alphabet)];
    }
    try {
        $q = TinQL::parse($s);
        same(json_encode($q->ast()), json_encode(TinQL::parse($q->toString())->ast()), $s);
    } catch (ParseException|LimitException $e) {
    }
}
echo "Passed 2000 generated roundtrips/evaluations and 5000 malformed-input probes.\n";
