<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{TinQL, Document, TokenizerOptions};

$query = TinQL::parse('(shoe*^2 OR shoe~1 OR (a TO c)^3 OR MATCHES [0-9]+)^0.5 AND NOT ignored^9');
same(['42' => 0.5, 'a' => 1.5, 'b' => 1.5, 'c' => 1.5, 'shoe' => 1.5, 'shoes' => 1.5, 'shop' => 0.5], $query->weights(Document::analyze('shoe shoes shop 42 a b c ignored')));
same([], $query->weights());
same(['beer' => 4.0, 'craft' => 4.0], TinQL::parse('"craft beer"^3 OR (craft THEN/5 beer)')->weights());
same(['run' => 3.0], TinQL::parse('running^2 OR runs')->weights(new TokenizerOptions(stemmer: 'en')));
same(['e' => 1.0], TinQL::parse('e-mail*')->weights());
echo "Expanded, repeated, negative-branch, and stemmed term weights passed.\n";
