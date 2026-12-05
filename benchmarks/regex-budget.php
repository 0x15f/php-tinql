<?php

declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\{Document, Query, TinQL, TokenizerOptions};
use TinQL\Exception\LimitException;

$report = ['php' => PHP_VERSION, 'pcre' => PCRE_VERSION, 'jit' => ini_get('pcre.jit'), 'host_match_limit' => ini_get('pcre.backtrack_limit'), 'workloads' => []];
$measure = static function (string $name, Query $query, Document $document, int $terms, int $clauses) use (&$report): void {
    $query->compile($document->options);
    foreach (['matches', 'spans', 'weights'] as $operation) {
        $samples = [];
        $outcomes = [];
        for ($round = 0; $round < 3; ++$round) {
            $start = hrtime(true);
            try {
                $result = $query->$operation($document);
                $outcomes[] = is_array($result) ? count($result) : $result;
            } catch (LimitException $error) {
                $outcomes[] = $error->getMessage();
            }
            $samples[] = (hrtime(true) - $start) / 1000000;
        }
        sort($samples);
        $report['workloads']["$name/$terms/$clauses/$operation"] = ['terms' => $terms, 'clauses' => $clauses, 'samples_ms' => $samples, 'outcomes' => $outcomes];
    }
};
if (($argv[1] ?? 'all') !== 'ordinary') {
    foreach ([100, 500] as $terms) {
        foreach ([1, 8, 32] as $clauses) {
            foreach (['cheap' => 'MATCHES z+', 'backtracking' => 'MATCHES (a|aa)+'] as $kind => $source) {
                $document = Document::analyze(implode(' ', array_map(static fn (int $i): string => str_repeat('a', 18).'b'.$i, range(0, $terms - 1))));
                $query = TinQL::parse(implode(' OR ', array_fill(0, $clauses, $source)));
                $measure($kind, $query, $document, $terms, $clauses);
            }
        }
    }
}
$words = Document::analyze(implode(' ', array_map(static fn (int $i): string => 'item'.$i, range(0, 1499))));
$measure('ordinary_regex', TinQL::parse('MATCHES [a-z0-9]+'), $words, 1500, 1);
$measure('ordinary_wildcard', TinQL::parse('item*'), $words, 1500, 1);
$unicode = [];
for ($i = 0; $i < 1500; ++$i) {
    $unicode[] = 'café'.chr(97 + intdiv($i, 676)).chr(97 + intdiv($i % 676, 26)).chr(97 + $i % 26);
}
$document = Document::analyze(implode(' ', $unicode), new TokenizerOptions(accentFold: false));
$measure('ordinary_unicode', TinQL::parse('MATCHES (?i)\p{L}+'), $document, 1500, 1);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
