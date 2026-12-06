<?php

declare(strict_types=1);
$project = getenv('TINQL_BUILDER_PROJECT') ?: dirname(__DIR__);
$source = getenv('TINQL_BUILDER_SOURCE') ?: $project;
$loader = require $project.'/vendor/autoload.php';
$loader->setPsr4('TinQL\\', $source.'/src');
$loader->setPsr4('TinQL\\Vendor\\Snowball\\', $source.'/resources/snowball');

use TinQL\TinQuery as Q;

$cases = [];
foreach ([4, 8, 16, 32, 63] as $terms) {
    foreach (['raw', 'shared', 'new_leaf'] as $mode) {
        $cases[$mode.'_'.$terms] = static function () use ($terms, $mode): array {
            $q = Q::term('a');
            $shared = Q::term('b');
            for ($i = 1; $i < $terms; ++$i) {
                $q = $q->and(match ($mode) {
                    'raw' => 'b', 'shared' => $shared, 'new_leaf' => Q::term('b'),
                });
            }
            return [$q];
        };
    }
}
$cases['rules300'] = static function (): array {
    $rules = [];
    for ($i = 0; $i < 300; ++$i) {
        $rules[] = match ($i % 8) {
            0 => Q::term('boot'), 1 => Q::term('dress'), 2 => Q::anyOf(['red', 'blue', 'green']),
            3 => Q::phrase('red dress'), 4 => Q::matches('^[0-9]+$'),
            5 => Q::term('size')->then(2, Q::matches('^[0-9]+$')),
            6 => Q::term('red')->near(3, Q::term('dress')),
            7 => Q::anyOf(['red', 'gift'])->inFirstWords(2),
        };
    }
    return $rules;
};
$report = ['php' => PHP_VERSION, 'source' => (new ReflectionClass(Q::class))->getFileName(), 'platform' => php_uname('s').' '.php_uname('m'), 'opcache_cli' => ini_get('opcache.enable_cli'), 'rounds' => 7, 'cases' => []];
foreach ($cases as $name => $build) {
    foreach ($build() as $q) {
        $q->toQuery();
    }
    $construction = [];
    $materialize = [];
    $checksum = null;
    for ($round = 0; $round < 7; ++$round) {
        $start = hrtime(true);
        $queries = $build();
        $construction[] = (hrtime(true) - $start) / 1000;
        $start = hrtime(true);
        foreach ($queries as $q) {
            $q->toQuery();
        }
        $materialize[] = (hrtime(true) - $start) / 1000;
        $sum = hash('sha256', implode("\n", array_map(static fn (Q $q): string => $q->toTin().' '.json_encode($q->toQuery()->ast(), JSON_THROW_ON_ERROR), $queries)));
        if ($checksum !== null && $checksum !== $sum) {
            throw new RuntimeException('Unstable builder result.');
        }
        $checksum = $sum;
    }
    sort($construction);
    sort($materialize);
    $report['cases'][$name] = ['construction_median_us' => $construction[3], 'first_toQuery_median_us' => $materialize[3], 'construction_samples_us' => $construction, 'first_toQuery_samples_us' => $materialize, 'checksum' => $checksum];
}
$report['peak_memory_bytes'] = memory_get_peak_usage(true);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
