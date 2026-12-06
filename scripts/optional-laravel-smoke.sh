#!/usr/bin/env bash
set -euo pipefail
fixture=$(mktemp -d)
trap 'rm -rf "$fixture"' EXIT
mkdir -p "$fixture/package" "$fixture/consumer"
git archive HEAD | tar -x -C "$fixture/package"
php -r '
$package = $argv[1];
$consumer = $argv[2];
$version = $argv[3];
file_put_contents($consumer."/composer.json", json_encode([
    "name" => "tinql/optional-laravel-smoke",
    "require" => ["0x15f/php-tinql" => "*@dev", "laravel/framework" => "^".$version.".0"],
    "repositories" => [["type" => "path", "url" => $package, "options" => ["symlink" => false]]],
    "config" => ["allow-plugins" => (object) []],
], JSON_THROW_ON_ERROR));
' "$fixture/package" "$fixture/consumer" "${LARAVEL_VERSION:-12}"
cd "$fixture/consumer"
composer install --no-dev --prefer-dist --no-interaction --no-progress
php <<'PHP'
<?php
require 'vendor/autoload.php';
if (class_exists(Laravel\Scout\EngineManager::class)) { throw new RuntimeException('Scout was installed as a runtime dependency'); }
mkdir('bootstrap/cache', 0777, true);
$app = new Illuminate\Foundation\Application(getcwd());
$app->instance('config', new Illuminate\Config\Repository([
    'app' => ['providers' => [Illuminate\Database\DatabaseServiceProvider::class]],
    'database' => ['default' => 'pgsql', 'connections' => ['pgsql' => ['driver' => 'pgsql', 'database' => 'test', 'host' => '127.0.0.1', 'prefix' => '']]],
]));
$app->registerConfiguredProviders();
$app->boot();
if (!$app->getProvider(TinQL\Laravel\TinQLServiceProvider::class)) { throw new RuntimeException('Laravel auto-discovery failed'); }
$query = $app->make('db')->table('articles')->whereTin('content', 'craft beer');
if ($query->getBindings() !== ['craft beer']) { throw new RuntimeException('Laravel query macro failed'); }
echo 'Laravel '.Illuminate\Foundation\Application::VERSION." installs and auto-discovers without Scout.\n";
PHP
