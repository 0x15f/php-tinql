<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/support/ScoutApplication.php';

use Laravel\Scout\EngineManager;
use TinQL\Laravel\Scout\{TinEngine, TinQLScoutServiceProvider};

$fixture = new ScoutApplication(['tinql' => ['scout' => ['prefix' => 'custom_']]]);
try {
    same(true, $fixture->app->getProvider(TinQLScoutServiceProvider::class) instanceof TinQLScoutServiceProvider);
    same(true, $fixture->app->make(EngineManager::class)->engine('tinql') instanceof TinEngine);
    same(true, $fixture->app->make(EngineManager::class)->engine() instanceof TinEngine);
    same('custom_', $fixture->app['config']->get('tinql.scout.prefix'));
    echo "Optional Scout provider auto-discovers without opening a database connection.\n";
} finally {
    $fixture->close();
}
