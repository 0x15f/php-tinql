<?php

declare(strict_types=1);
require dirname(__DIR__) . '/bootstrap.php';
use TinQL\TinQL;

$cases = require __DIR__ . '/corpus.php';
$rows = [];
foreach (array_slice($cases, (int) ($argv[1] ?? 0), (int) ($argv[2] ?? count($cases)), true) as $id => $case) {
    $rows[] = ['id' => $id, 'document' => $case['text'], 'query' => $case['query'], 'php' => TinQL::parse($case['query'])->matches($case['text'])];
}
echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
