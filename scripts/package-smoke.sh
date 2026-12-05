#!/usr/bin/env bash
set -euo pipefail
package_dir=$(mktemp -d)
trap 'rm -rf "$package_dir"' EXIT
git archive HEAD | tar -x -C "$package_dir"
cd "$package_dir"
composer install --no-dev --prefer-dist --no-interaction --no-progress
php <<'PHP'
<?php
require 'vendor/autoload.php';
$document = TinQL\Document::analyze('Running shoes', new TinQL\TokenizerOptions(stemmer: 'en'));
$query = TinQL\TinQL::parse('run THEN/0 shoe');
if (!$query->matches($document) || count($query->spans($document)) !== 1) { throw new RuntimeException('Archive consumer smoke test failed'); }
if (!TinQL\TinQL::parse('MATCHES \\p{L}+')->matches('é')) { throw new RuntimeException('Missing Unicode resources'); }
echo "Source archive installs and matches with Unicode and Snowball resources.\n";
PHP
