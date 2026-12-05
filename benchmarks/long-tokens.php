<?php

declare(strict_types=1);
$options = getopt('', ['autoload:', 'sizes:']);
require $options['autoload'] ?? dirname(__DIR__).'/vendor/autoload.php';
TinQL\Document::analyze('Warm Café');
$report = ['php' => PHP_VERSION,'opcache_cli' => ini_get('opcache.enable_cli'),'cases' => []];
foreach (array_map('intval', explode(',', $options['sizes'] ?? '125000,250000,500000')) as $n) {
    $samples = [];
    $checksum = null;
    $peak = 0;
    for ($i = 0;$i < 3;++$i) {
        memory_reset_peak_usage();
        $start = hrtime(true);
        $document = TinQL\Document::analyze(str_repeat('é', $n));
        $samples[] = (hrtime(true) - $start) / 1e6;
        $hash = hash('sha256', json_encode($document->tokens, JSON_THROW_ON_ERROR));
        if ($checksum !== null && $checksum !== $hash) {
            throw new RuntimeException('Unstable output');
        }
        $checksum = $hash;
        $peak = max($peak, memory_get_peak_usage(true));
    }
    sort($samples);
    $report['cases'][] = ['characters' => $n,'source_bytes' => $n * 2,'tokens' => count($document->tokens),'median_ms' => $samples[1],'min_ms' => $samples[0],'max_ms' => $samples[2],'peak_bytes' => $peak,'checksum' => $checksum];
}
echo json_encode($report, JSON_PRETTY_PRINT)."\n";
