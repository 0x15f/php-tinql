<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Document;
use TinQL\TinQL;

$document = Document::analyze('Café naïve Straße Καλημέρα 日本語 👩‍💻 running shoes.');
$matched = TinQL::parse('MATCHES (?i)\p{L}+')->matches($document);
same('03e78328b26d5dae14dbf6f5441d939200c434a6e16df3e374178666781f6d0b', hash('sha256', json_encode([$document->tokens, $matched], JSON_THROW_ON_ERROR)), 'Unicode property matching and original-source token offsets');
if (isset($argv[1]) && function_exists('opcache_is_script_cached')) {
    foreach (glob(dirname(__DIR__).'/resources/unicode/*.php') as $path) {
        if ($argv[1] === 'limited' && basename($path) !== 'properties.php') {
            continue;
        }
        same($argv[1] === 'cached', @opcache_is_script_cached(realpath($path)), basename($path).' cache selection');
    }
}
echo "Optional OPcache Unicode loading preserves matching and original offsets.\n";
