<?php

declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\Document;
use TinQL\TinQL;
use TinQL\TokenizerOptions;

// Run each revision in a separate PHP process; warm each workload before timing.
$rounds = 7;
$ascii = str_repeat('Red trail running shoes size 42 waterproof hiking boots lightweight summer. ', 120);
$unicode = str_repeat('Café naïve Straße Καλημέρα 日本語 👩‍💻 running shoes. ', 120);
$rules = ['running AND shoes', 'trail THEN/2 shoes', 'AT LEAST 2 OF [red blue shoes]', 'MATCHES [0-9]{2}', 'water*', 'shoe~1'];
$queries = array_map(TinQL::parse(...), $rules);
$shared = Document::analyze($ascii);
$manyQueries = array_map(static fn (int $i) => TinQL::parse('running AND (shoes OR absent'.$i.')'), range(0, 255));
foreach (array_merge($queries, $manyQueries) as $query) {
    $query->compile($shared->options);
}
$spanDocument = Document::analyze(str_repeat('red blue shoes green ', 30));
$denseDocument = Document::analyze(str_repeat('red blue shoes green ', 1000));
$denseQuery = TinQL::parse('red OR shoes');
$spanQueries = array_map(TinQL::parse(...), ['red OR shoes', 'red THEN/2 shoes', '(red AND shoes) WITHIN 4', '"red blue shoes"', 'AT LEAST 2 OF [red blue shoes]']);
$cases = [
    'many_rules_shared_document' => [1024, static fn (int $i): int => (int) $manyQueries[$i % count($manyQueries)]->matches($shared)],
    'mixed_rules_shared_document' => [300, static function (int $i) use ($queries, $shared): int {
        return (int) $queries[$i % count($queries)]->matches($shared);
    }],
    'one_query_many_documents_ascii' => [80, static function (int $i) use ($queries, $ascii): int {
        return (int) $queries[0]->matches($ascii.$i);
    }],
    'analyze_ascii_repeated' => [100, static fn (int $i): int => count(Document::analyze($ascii)->tokens)],
    'analyze_unicode_repeated' => [50, static fn (int $i): int => count(Document::analyze($unicode)->tokens)],
    'analyze_ascii_unique' => [100, static fn (int $i): int => count(Document::analyze(implode(' ', range($i * 1500, ($i + 1) * 1500)))->tokens)],
    'analyze_unicode_stemming' => [30, static fn (int $i): int => count(Document::analyze($unicode, new TokenizerOptions(stemmer: 'en'))->tokens)],
    'parse_compile' => [300, static fn (int $i): int => count(TinQL::parse($rules[$i % count($rules)])->compile()->children)],
    'span_dense_union' => [40, static fn (int $i): int => count($denseQuery->spans($denseDocument))],
    'span_heavy' => [30, static fn (int $i): int => count($spanQueries[$i % count($spanQueries)]->spans($spanDocument))],
];
$fuzzy = TinQL::parse('café0000~2');
$fuzzyDoc = Document::analyze(implode(' ', array_map(static fn (int $i): string => 'café'.$i, range(1, 1500))), new TokenizerOptions(accentFold: false));
$cases['fuzzy_unicode_dictionary'] = [50, static fn (int $i): int => count($fuzzy->spans($fuzzyDoc))];
$asciiFuzzy = TinQL::parse('cafe0000~2');
$asciiFuzzyDoc = Document::analyze(implode(' ', array_map(static fn (int $i): string => 'cafe'.$i, range(1, 1500))));
$cases['fuzzy_ascii_dictionary'] = [50, static fn (int $i): int => count($asciiFuzzy->spans($asciiFuzzyDoc))];
$report = ['php' => PHP_VERSION, 'platform' => php_uname('s').' '.php_uname('m'), 'opcache_cli' => ini_get('opcache.enable_cli'), 'rounds' => $rounds, 'workloads' => []];
foreach ($cases as $name => [$iterations, $run]) {
    $run(0);
    $samples = [];
    $checksum = null;
    for ($round = 0; $round < $rounds; ++$round) {
        $sum = 0;
        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $sum += $run($i);
        }
        $samples[] = (hrtime(true) - $start) / $iterations / 1000;
        if ($checksum !== null && $checksum !== $sum) {
            throw new RuntimeException('Unstable checksum: '.$name);
        }
        $checksum = $sum;
    }
    sort($samples);
    $report['workloads'][$name] = ['iterations' => $iterations, 'checksum' => $checksum, 'median_us' => $samples[3], 'min_us' => $samples[0], 'max_us' => $samples[6], 'samples_us' => $samples];
}
$report['peak_memory_bytes'] = memory_get_peak_usage(true);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
