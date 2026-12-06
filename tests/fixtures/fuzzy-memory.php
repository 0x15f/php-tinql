<?php

declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

use TinQL\{Document, EvaluationOptions, TinQL, Token};
use TinQL\Exception\LimitException;

[$operation, $case] = array_slice($argv, 1);
$han = str_starts_with($case, 'han');
$characters = 500000;
$term = str_repeat($han ? '漢' : 'a', $characters);
$document = Document::fromTokens([new Token($term, 0, 0, $characters, 0, strlen($term))]);
$distance = str_ends_with($case, 'short') ? 1 : $characters - 1;
$budget = str_ends_with($case, 'admitted') ? 3000000 : 10;
try {
    $result = TinQL::parse(($han ? '漢' : 'a').'~0:'.$distance)->$operation($document, new EvaluationOptions(maxOperations: $budget));
    echo json_encode(['result' => is_array($result) ? count($result) : $result, 'peak_bytes' => memory_get_peak_usage(true)], JSON_THROW_ON_ERROR)."\n";
} catch (LimitException $error) {
    echo json_encode(['result' => 'limit', 'peak_bytes' => memory_get_peak_usage(true)], JSON_THROW_ON_ERROR)."\n";
}
