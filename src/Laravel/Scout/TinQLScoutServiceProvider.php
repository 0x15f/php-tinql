<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;
use TinQL\TinQueryCompiler;
use TinQL\Laravel\TinQLServiceProvider;

final class TinQLScoutServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (!class_exists(EngineManager::class)) {
            return;
        }
        $this->app->register(TinQLServiceProvider::class);
        $this->callAfterResolving(EngineManager::class, static function (EngineManager $manager): void {
            $manager->extend('tinql', static function (Container $app): TinEngine {
                $config = $app->make('config');
                $settings = $config->get('tinql.scout', []);
                $connection = $app->make('db')->connection($settings['connection'] ?? null);
                $store = new IndexStore(
                    $connection,
                    $settings['prefix'] ?? 'tinql_',
                    (bool) ($settings['auto_create'] ?? true),
                );
                return new TinEngine(
                    $store,
                    $app->make(TinQueryCompiler::class),
                    (bool) $config->get('scout.soft_delete', false),
                );
            });
        });
    }
}
