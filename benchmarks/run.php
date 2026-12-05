<?php

declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\Document;
use TinQL\TinQL;

$document = Document::analyze('red trail running shoes size 42 waterproof hiking boots lightweight summer red shoes');
$sets = [
    'mixed' => ['running AND shoes', 'trail THEN/2 shoes', 'AT LEAST 2 OF [red blue shoes]', 'MATCHES [0-9]{2}', 'water*', 'shoe~1'],
    'exact' => ['red', 'shoes', 'missing', 'red AND shoes', 'missing AND boots', 'summer OR absent', 'red AND NOT blue'],
    'patterns' => ['shoe~1', 'water*', 'MATCHES [a-z]+', '[a TO z]'],
    'spans' => ['trail THEN/2 shoes', '"red shoes"', '(red AND shoes) WITHIN 3 WORDS', 'shoes IN LAST 3 WORDS'],
];
$report = ['php' => PHP_VERSION, 'platform' => php_uname('s').' '.php_uname('m'), 'opcache_cli' => ini_get('opcache.enable_cli'), 'rounds' => 7, 'workloads' => []];
foreach ($sets as $name => $rules) {
    $queries = array_map(TinQL::parse(...), $rules);
    foreach ($queries as $query) {
        $query->matches($document);
    }
    $samples = [];
    $checksum = null;
    $checks = 30000;
    for ($round = 0; $round < 7; ++$round) {
        $matches = 0;
        $start = hrtime(true);
        for ($i = 0; $i < $checks; ++$i) {
            $matches += (int) $queries[$i % count($queries)]->matches($document);
        }
        $samples[] = (hrtime(true) - $start) / $checks / 1000;
        if ($checksum !== null && $checksum !== $matches) {
            throw new RuntimeException('Unstable benchmark result');
        }
        $checksum = $matches;
    }
    sort($samples);
    $report['workloads'][$name] = ['checks_per_round' => $checks, 'matched' => $checksum, 'median_us' => $samples[3], 'min_us' => $samples[0], 'max_us' => $samples[6]];
}
$report['peak_memory_bytes'] = memory_get_peak_usage(true);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
