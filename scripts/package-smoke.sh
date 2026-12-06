#!/usr/bin/env bash
set -euo pipefail
package_dir=$(mktemp -d)
trap 'rm -rf "$package_dir"' EXIT
git archive HEAD | tar -x -C "$package_dir"
cd "$package_dir"
composer install --no-dev --prefer-dist --no-interaction --no-progress
for opcache_enabled in 0 1; do
php -d opcache.enable_cli="$opcache_enabled" -d opcache.file_update_protection=0 <<'PHP'
<?php
require 'vendor/autoload.php';
if (class_exists(Illuminate\Support\ServiceProvider::class)) { throw new RuntimeException('Standalone installation unexpectedly requires Laravel'); }
if (!TinQL\TinQuery::term('shoes')->toQuery()->matches('shoes')) { throw new RuntimeException('Fluent builder missing from archive'); }
if (count(glob('resources/unicode/*.php')) !== 4 || !is_file('resources/unicode/LICENSE')) { throw new RuntimeException('Missing generated PHP tables or Unicode license'); }
$document = TinQL\Document::analyze('Running shoes', new TinQL\TokenizerOptions(stemmer: 'en'));
$query = TinQL\TinQL::parse('run THEN/0 shoe');
if (!$query->matches($document) || count($query->spans($document)) !== 1) { throw new RuntimeException('Archive consumer smoke test failed'); }
if (!TinQL\TinQL::parse('MATCHES (?i)\\p{L}+')->matches('é')) { throw new RuntimeException('Missing Unicode resources'); }
echo "Source archive installs and matches with Unicode and Snowball resources.\n";
PHP
done
