<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\{Document, PreparedQuerySet, Query, TinQL};

const RULE_COUNT = 250;

/** @return Generator<int, Query> */
function queries(string $shape): Generator
{
    for ($i = 0; $i < RULE_COUNT; ++$i) {
        yield TinQL::parse(match ($shape) {
            'terms' => "item$i",
            'phrases' => "\"red canvas item$i\" OR ([red blue] THEN/0 [canvas cotton] THEN/0 item$i) OR [redcanvasitem$i bluecottonitem$i]",
            'broad' => "canvas OR item$i",
        });
    }
}

function measure(string $shape, bool $compact): array
{
    $document = Document::analyze('red canvas item42');
    $start = hrtime(true);
    $rules = $compact ? new PreparedQuerySet(queries($shape)) : [];
    if (!$compact) {
        foreach (queries($shape) as $query) {
            $rules[] = $query->prepare();
        }
        unset($query);
    }
    $build = hrtime(true) - $start;
    $cache = serialize($rules);
    unset($rules);
    gc_collect_cycles();
    $before = memory_get_usage();
    $rules = unserialize($cache);
    $retained = memory_get_usage() - $before;
    $bytes = strlen($cache);
    unset($cache);
    $times = [];
    for ($i = 0; $i < 35; ++$i) {
        $hits = [];
        $candidates = 0;
        $start = hrtime(true);
        foreach ($compact ? $rules->candidates($document) : $rules as $id => $rule) {
            ++$candidates;
            if ($rule->matches($document)) {
                $hits[] = $id;
            }
        }
        unset($rule);
        if ($i >= 5) {
            $times[] = hrtime(true) - $start;
        }
        if ($hits !== ($shape === 'broad' ? range(0, RULE_COUNT - 1) : [42])) {
            throw new RuntimeException('Unexpected matches for '.$shape);
        }
    }
    sort($times);
    return [
        'build_ms' => round($build / 1e6, 2),
        'cache_bytes' => $bytes,
        'retained_bytes' => $retained,
        'candidates' => $candidates,
        'median_us' => round(($times[14] + $times[15]) / 2000, 2),
    ];
}

$report = ['php' => PHP_VERSION, 'rules' => RULE_COUNT, 'zlib' => function_exists('gzdeflate') && function_exists('gzinflate')];
foreach (['terms', 'phrases', 'broad'] as $shape) {
    // Warm autoloading and native patterns for both representations.
    measure($shape, false);
    $report[$shape] = ['prepared' => measure($shape, false), 'set' => measure($shape, true)];
}
echo json_encode($report, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), "\n";
