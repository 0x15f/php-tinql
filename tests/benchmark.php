<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{TinQL, Document};
$document = Document::analyze('red trail running shoes size 42 waterproof');
$rules = ['running AND shoes', 'trail THEN/2 shoes', 'AT LEAST 2 OF [red blue shoes]', 'MATCHES [0-9]{2}', 'water*', 'shoe~1'];
$queries = array_map(static fn (string $rule) => TinQL::parse($rule), $rules);
foreach ($queries as $query) { $query->matches($document); }
$checks = 60000; $matches = 0; $start = hrtime(true);
for ($i = 0; $i < $checks; ++$i) { $matches += (int) $queries[$i % count($queries)]->matches($document); }
$elapsed = hrtime(true) - $start;
printf("PHP %s; %d checks; %.2f microseconds/check; %d matches\n", PHP_VERSION, $checks, $elapsed / $checks / 1000, $matches);
