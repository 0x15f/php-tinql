<?php

declare(strict_types=1);

$loader = require dirname(__DIR__).'/vendor/autoload.php';
// Run the identical harness against another checkout, retaining installed dependencies.
if (($source = getenv('TINQL_BENCH_SOURCE')) !== false) {
    $loader->setPsr4('TinQL\\', $source.'/src');
    $loader->setPsr4('TinQL\\Vendor\\Snowball\\', $source.'/resources/snowball');
}

use TinQL\{Document, TinQuery};

$iterations = (int) (getenv('TINQL_BENCH_ITERATIONS') ?: 20000);
$rounds = 5;
$document = Document::analyze('red dress size 10 for her');
$text = implode(' ', array_column($document->tokens, 'term'));
$report = ['php' => PHP_VERSION, 'platform' => php_uname('s').' '.php_uname('m'), 'opcache_cli' => ini_get('opcache.enable_cli'), 'pcre_jit' => ini_get('pcre.jit'), 'php_jit' => ini_get('opcache.jit'), 'iterations' => $iterations, 'rounds' => $rounds, 'sets' => []];
$time = static function (Closure $call) use ($iterations, $rounds): array {
    $samples = [];
    $checksum = null;
    for ($round = 0; $round < $rounds; ++$round) {
        $sum = 0;
        $start = hrtime(true);
        for ($i = 0; $i < $iterations; ++$i) {
            $sum += (int) $call();
        }
        $samples[] = (hrtime(true) - $start) / $iterations / 1000;
        if ($checksum !== null && $sum !== $checksum) {
            throw new RuntimeException('Unstable benchmark checksum.');
        }
        $checksum = $sum;
    }
    sort($samples);
    return ['median_us' => $samples[intdiv($rounds, 2)], 'checksum' => $checksum];
};
foreach (['posted_slashes' => '/^[0-9]+$/', 'numeric' => '^[0-9]+$'] as $set => $regex) {
    $builders = [
        'absent' => TinQuery::term('boot'),
        'present' => TinQuery::term('dress'),
        'alternatives' => TinQuery::anyOf(['red', 'blue', 'green']),
        'phrase' => TinQuery::phrase('red dress'),
        'regex' => TinQuery::matches($regex),
        'then' => TinQuery::term('size')->then(2, TinQuery::matches($regex)),
        'near' => TinQuery::term('red')->near(3, 'dress'),
        'first' => TinQuery::anyOf(['red', 'gift'])->inFirstWords(2),
    ];
    // Equivalence here is deliberately limited to this ASCII fixture. General
    // Unicode normalization, token gaps and span semantics have separate tests.
    $patterns = ['~(?<!\S)boot(?!\S)~', '~(?<!\S)dress(?!\S)~', '~(?<!\S)(red|blue|green)(?!\S)~', '~(?<!\S)red dress(?!\S)~', $set === 'numeric' ? '~(?<!\S)[0-9]+(?!\S)~' : '~(?!)~', $set === 'numeric' ? '~(?<!\S)size(?: \S+){0,2} [0-9]+(?!\S)~' : '~(?!)~', '~(?<!\S)(red(?: \S+){0,3} dress|dress(?: \S+){0,3} red)(?!\S)~', '~\A(?:\S+ )?\K(red|gift)(?!\S)~'];
    $shapeIndex = 0;
    foreach ($builders as $name => $builder) {
        $query = $builder->toQuery();
        $pattern = $patterns[$shapeIndex++];
        $expected = preg_match($pattern, $text) === 1;
        if ($query->matches($document) !== $expected) {
            throw new RuntimeException('PCRE fixture disagreement: '.$name);
        }
        $methods = ['matches' => static fn (): bool => $query->matches($document), 'spans' => static fn (): int => count($query->spans($document)), 'pcre' => static fn (): bool => preg_match($pattern, $text) === 1];
        if (method_exists($query, 'prepare')) {
            $prepared = $query->prepare();
            $matcher = $prepared->matcher();
            $native = $prepared->toPcre();
            $subject = $document->toPcreSubject();
            $methods['compiled_callable'] = static fn (): bool => $matcher($document);
            if ($native !== null && $subject !== null) {
                $methods['compiled_pcre'] = static fn (): bool => preg_match($native, $subject) === 1;
            }
        }
        foreach ($methods as $method => $call) {
            if ($method !== 'spans' && $call() !== $expected) {
                throw new RuntimeException('Compiled matcher disagreement: '.$name);
            }
            $call();
            $report['sets'][$set]['shapes'][$name][$method] = $time($call);
        }
    }
    $rules = $matchers = $nativePatterns = [];
    $expressions = array_values($builders);
    for ($i = 0; $i < 300; ++$i) {
        $query = TinQuery::raw($expressions[$i % 8]->toTin())->toQuery();
        $query->matches($document);
        $query->spans($document);
        $rules[] = $query;
        if (method_exists($query, 'prepare')) {
            $matchers[] = $query->prepare()->matcher();
            $nativePatterns[] = $query->prepare()->toPcre();
        }
    }
    foreach (['matches', 'spans', 'pcre', 'compiled_callable', 'compiled_pcre'] as $method) {
        if (str_starts_with($method, 'compiled') && $matchers === []) {
            continue;
        }
        $samples = [];
        $checksum = null;
        for ($round = 0; $round < 200; ++$round) {
            $sum = 0;
            $start = hrtime(true);
            foreach ($rules as $i => $query) {
                $sum += match ($method) {
                    'matches' => (int) $query->matches($document),
                    'spans' => count($query->spans($document)),
                    'pcre' => (int) (preg_match($patterns[$i % 8], $text) === 1),
                    'compiled_callable' => (int) $matchers[$i]($document),
                    'compiled_pcre' => (int) (preg_match($nativePatterns[$i], $subject) === 1),
                };
            }
            $samples[] = (hrtime(true) - $start) / 1000000;
            if ($checksum !== null && $sum !== $checksum) {
                throw new RuntimeException('Unstable batch checksum.');
            }
            $checksum = $sum;
        }
        sort($samples);
        $report['sets'][$set]['rules300'][$method] = ['p50_ms' => $samples[100], 'p95_ms' => $samples[189], 'checksum' => $checksum];
    }
    foreach (['compiled_callable', 'compiled_pcre'] as $method) {
        if (isset($report['sets'][$set]['rules300'][$method]) && $report['sets'][$set]['rules300'][$method]['checksum'] !== $report['sets'][$set]['rules300']['matches']['checksum']) {
            throw new RuntimeException('Compiled batch disagreement.');
        }
    }
    if ($report['sets'][$set]['rules300']['matches']['checksum'] !== $report['sets'][$set]['rules300']['pcre']['checksum']) {
        throw new RuntimeException('Batch PCRE fixture disagreement.');
    }
}
$report['peak_memory_bytes'] = memory_get_peak_usage(true);
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
