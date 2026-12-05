<?php

declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\Document;
use TinQL\EvaluationOptions;
use TinQL\TinQL;

// Run unchanged against both revisions. Hash all public results, original-source
// offsets and resource-limit failures, rather than only counting matches/spans.
$hash = hash_init('sha256');
$count = 0;
$exceptions = 0;
foreach (require dirname(__DIR__).'/tests/reference/corpus.php' as $case) {
    $query = TinQL::parse($case['query']);
    $document = Document::analyze($case['text']);
    hash_update($hash, json_encode($document->tokens, JSON_THROW_ON_ERROR)."\n");
    foreach ([new EvaluationOptions(), new EvaluationOptions(maxOperations: 8), new EvaluationOptions(maxSpans: 2)] as $limits) {
        foreach (['matches', 'spans', 'weights'] as $operation) {
            try {
                $result = $query->$operation($document, $limits);
            } catch (Throwable $error) {
                $result = ['exception' => $error::class, 'message' => $error->getMessage()];
                ++$exceptions;
            }
            hash_update($hash, json_encode($result, JSON_THROW_ON_ERROR)."\n");
            ++$count;
        }
    }
}
echo json_encode(['operations' => $count, 'exceptions' => $exceptions, 'sha256' => hash_final($hash)], JSON_PRETTY_PRINT)."\n";
