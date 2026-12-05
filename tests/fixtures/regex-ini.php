<?php

declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';

use TinQL\Document;
use TinQL\Exception\LimitException;
use TinQL\TinQL;

$results = [];
foreach ([['MATCHES [a-z]+', 'abc'], ['a*', 'abc'], ['MATCHES (a|aa)+', str_repeat('a', 18).'b']] as [$source, $text]) {
    $query = TinQL::parse($source);
    $document = Document::analyze($text);
    foreach (['matches', 'spans', 'weights'] as $operation) {
        try {
            $result = $query->$operation($document);
            $results[$source][$operation] = is_array($result) ? count($result) : $result;
        } catch (LimitException $error) {
            $results[$source][$operation] = $error::class;
        }
    }
}
echo json_encode($results, JSON_THROW_ON_ERROR)."\n";
