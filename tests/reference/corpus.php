<?php

declare(strict_types=1);
$corpus = json_decode(file_get_contents(dirname(__DIR__) . '/corpus.json'), true, flags: JSON_THROW_ON_ERROR);
mt_srand(1515);
$terms = ['tea', 'cake', 'red', 'fox'];
for ($i = 0; $i < 500; ++$i) {
    $a = $terms[array_rand($terms)];
    $b = $terms[array_rand($terms)];
    $query = match (mt_rand(0, 8)) {
        0 => "$a AND $b", 1 => "$a OR $b", 2 => "$a AND NOT $b", 3 => "$a THEN/2 $b", 4 => "$a NEAR/2 $b",
        5 => '"' . $a . ' _ ' . $b . '"', 6 => "[$a $b]", 7 => "AT LEAST 50% OF [$a $b tea]", 8 => "$a IN FIRST 2 WORDS",
    };
    $text = '';
    for ($j = mt_rand(0, 9); $j > 0; --$j) {
        $text .= $terms[array_rand($terms)] . ' ';
    }
    $corpus[] = ['query' => $query, 'text' => trim($text)];
}

$generate = function (int $depth = 0) use (&$generate): string {
    $leaves = ['a', 'b', 'c', 'd', 'a*', 'b~0:1', 'MATCHES [a-d]', '"a b"', '"a _ b"', '[a b]'];
    if ($depth >= 2 || mt_rand(0, 3) === 0) {
        return $leaves[array_rand($leaves)];
    }
    $a = $generate($depth + 1);
    $b = $generate($depth + 1);
    $operators = ['AND', 'OR', 'AND NOT', 'THEN/1', 'NEAR/2', 'ENCLOSES', 'NOT ENCLOSES', 'ENCLOSED BY', 'NOT ENCLOSED BY', 'OVERLAPPING', 'NOT OVERLAPPING', 'BEFORE', 'AFTER'];
    return match (mt_rand(0, 7)) {
        0, 1, 2 => '((' . $a . ') ' . $operators[array_rand($operators)] . ' (' . $b . '))',
        3 => '(' . $a . ') WITHIN ' . mt_rand(1, 5),
        4 => '(' . $a . ') IN ' . ['FIRST 2 WORDS', 'LAST 2 WORDS', 'MIDDLE 50%', 'WORDS 1 TO 3'][mt_rand(0, 3)],
        5 => 'AT LEAST 2 OF [' . $a . ' ' . $b . ' a]',
        6 => 'ALL OF [' . $a . ' ' . $b . ']',
        7 => '[' . $a . ' ' . $b . ']',
    };
};
for ($i = 0; $i < 2000; ++$i) {
    $query = $generate();
    $text = '';
    for ($j = mt_rand(0, 9); $j > 0; --$j) {
        $text .= ['a', 'b', 'c', 'd'][mt_rand(0, 3)] . ' ';
    }
    $corpus[] = ['query' => $query, 'text' => trim($text)];
}
$grouped = json_decode(file_get_contents(dirname(__DIR__).'/fixtures/grouped-commas.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($grouped['cases'] as $case) {
    $corpus[] = ['query' => $case['query'], 'text' => $case['document']];
}
return $corpus;
