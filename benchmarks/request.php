<?php

declare(strict_types=1);

// Router for requests.py; also usable directly for fresh-process measurements.
$start = hrtime(true);
$initialMemory = memory_get_usage();
require dirname(__DIR__).'/vendor/autoload.php';

use TinQL\Document;
use TinQL\TinQL;

$autoloaded = hrtime(true);
$document = Document::analyze('Café naïve Straße Καλημέρα 日本語 👩‍💻 running shoes.');
$analyzed = hrtime(true);
$query = TinQL::parse('MATCHES (?i)\p{L}+');
$parsed = hrtime(true);
$matched = $query->matches($document);
$finished = hrtime(true);
$elapsed = ($finished - $start) / 1000;
$status = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
echo json_encode([
    'php' => PHP_VERSION,
    'sapi' => PHP_SAPI,
    'stages_us' => ['autoload' => ($autoloaded - $start) / 1000, 'analyze' => ($analyzed - $autoloaded) / 1000, 'parse' => ($parsed - $analyzed) / 1000, 'compile_match' => ($finished - $parsed) / 1000],
    'work_us' => $elapsed,
    'memory_delta_bytes' => memory_get_usage() - $initialMemory,
    'peak_memory_bytes' => memory_get_peak_usage(),
    'checksum' => hash('sha256', json_encode([$document->tokens, $matched], JSON_THROW_ON_ERROR)),
    'cached_unicode_tables' => function_exists('opcache_is_script_cached') ? array_values(array_filter(array_map('realpath', glob(dirname(__DIR__).'/resources/unicode/*.php')), static fn (string $path): bool => @opcache_is_script_cached($path))) : [],
    'opcache' => ['enable' => ini_get('opcache.enable'), 'enable_cli' => ini_get('opcache.enable_cli'), 'file_update_protection' => ini_get('opcache.file_update_protection'), 'restrict_api' => ini_get('opcache.restrict_api'), 'memory_consumption' => ini_get('opcache.memory_consumption'), 'status' => $status === false ? false : ['cache_full' => $status['cache_full'], 'memory_usage' => $status['memory_usage'], 'num_cached_scripts' => $status['opcache_statistics']['num_cached_scripts']]],
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
