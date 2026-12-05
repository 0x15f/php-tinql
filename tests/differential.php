<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\TinQL;

$dsn = getenv('TINQL_REFERENCE_DSN');
if (!$dsn) {
    fwrite(STDERR, "Set TINQL_REFERENCE_DSN to a disposable Lead/TIN Postgres database.\n");
    exit(2);
}
$pdo = new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$statement = $pdo->prepare('SELECT CAST(? AS text) ==> CAST(? AS text)');
$corpus = require __DIR__ . '/reference/corpus.php';
$failures = [];
foreach ($corpus as $case) {
    try {
        $statement->execute([$case['text'], $case['query']]);
        $reference = $statement->fetchColumn();
        $reference = in_array($reference, [true, 1, '1', 't'], true);
        $actual = TinQL::parse($case['query'])->matches($case['text']);
        if ($reference !== $actual) {
            $failures[] = $case + ['reference' => $reference, 'actual' => $actual];
        }
    } catch (Throwable $e) {
        $failures[] = $case + ['error' => $e->getMessage()];
    }
}
$distinct = [];
foreach ($failures as $failure) {
    $distinct[json_encode([$failure['query'], $failure['text']])] = true;
}
$report = ['comparisons' => count($corpus), 'disagreements' => count($failures), 'distinctDisagreements' => count($distinct), 'failures' => $failures];
$reportPath = getenv('TINQL_REFERENCE_REPORT');
if ($reportPath) {
    file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n");
}
if ($failures) {
    echo json_encode($failures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
}
echo count($corpus) . ' comparisons, ' . count($failures) . " disagreements.\n";
exit($failures ? 1 : 0);
