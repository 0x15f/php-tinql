<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\TinQL;
$dsn = getenv('TINQL_REFERENCE_DSN');
if (!$dsn) { fwrite(STDERR, "Set TINQL_REFERENCE_DSN to a disposable Lead/TIN Postgres database.\n"); exit(2); }
$pdo = new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$statement = $pdo->prepare('SELECT CAST(? AS text) ==> CAST(? AS text)');
$corpus = json_decode(file_get_contents(__DIR__ . '/corpus.json'), true, flags: JSON_THROW_ON_ERROR);
mt_srand(1515);
$terms = ['tea', 'cake', 'red', 'fox'];
for ($i = 0; $i < 500; ++$i) {
    $a = $terms[array_rand($terms)]; $b = $terms[array_rand($terms)];
    $query = match (mt_rand(0, 8)) {
        0 => "$a AND $b", 1 => "$a OR $b", 2 => "$a AND NOT $b", 3 => "$a THEN/2 $b", 4 => "$a NEAR/2 $b",
        5 => '"' . $a . ' _ ' . $b . '"', 6 => "[$a $b]", 7 => "AT LEAST 50% OF [$a $b tea]", 8 => "$a IN FIRST 2 WORDS",
    };
    $text = ''; for ($j = mt_rand(0, 9); $j > 0; --$j) { $text .= $terms[array_rand($terms)] . ' '; }
    $corpus[] = ['query' => $query, 'text' => trim($text)];
}
$failures = [];
foreach ($corpus as $case) {
    try {
        $statement->execute([$case['text'], $case['query']]); $reference = $statement->fetchColumn();
        $reference = in_array($reference, [true, 1, '1', 't'], true);
        $actual = TinQL::parse($case['query'])->matches($case['text']);
        if ($reference !== $actual) { $failures[] = $case + ['reference' => $reference, 'actual' => $actual]; }
    } catch (Throwable $e) { $failures[] = $case + ['error' => $e->getMessage()]; }
}
$distinct = [];
foreach ($failures as $failure) { $distinct[json_encode([$failure['query'], $failure['text']])] = true; }
$report = ['comparisons' => count($corpus), 'disagreements' => count($failures), 'distinctDisagreements' => count($distinct), 'failures' => $failures];
$reportPath = getenv('TINQL_REFERENCE_REPORT');
if ($reportPath) { file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"); }
if ($failures) { echo json_encode($failures, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n"; }
echo count($corpus) . ' comparisons, ' . count($failures) . " disagreements.\n";
exit($failures ? 1 : 0);
