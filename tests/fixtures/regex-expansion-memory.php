<?php

declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

use TinQL\Exception\LimitException;
use TinQL\TinQL;

$pattern = match ($argv[1]) {
    'word' => str_repeat('\\w', 2000),
    'source-bounded' => str_repeat('\\w', 20000),
    'branches' => implode('|', array_fill(0, 2000, '\\w')),
    'nested' => str_repeat(str_repeat('\\w', 15).'(', 60).'a'.str_repeat(')', 60),
    'repeated' => str_repeat('\\w?', 2000),
};
try {
    TinQL::parse('MATCHES '.$pattern);
    throw new RuntimeException('Expected the expanded regex limit.');
} catch (LimitException $error) {
    same('Expanded regex byte limit exceeded.', $error->getMessage());
    echo json_encode(['result' => 'limit', 'source_bytes' => strlen($pattern) + 8, 'peak_bytes' => memory_get_peak_usage(true)], JSON_THROW_ON_ERROR)."\n";
}
