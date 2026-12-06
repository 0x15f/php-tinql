<?php

declare(strict_types=1);

namespace TinQL\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use TinQL\{TinQueryCompiler, TinQueryMode};

final class TinQLServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/tinql.php', 'tinql');
        $this->app->singleton(TinQueryCompiler::class, static function (Container $app): TinQueryCompiler {
            $config = $app->make(Repository::class);
            $mode = TinQueryMode::tryFrom((string) $config->get('tinql.default_mode', 'terms'));
            if ($mode === null) {
                throw new \InvalidArgumentException('tinql.default_mode must be terms, phrase, or raw.');
            }
            return new TinQueryCompiler($mode);
        });
    }

    public function boot(): void
    {
        $this->publishes([dirname(__DIR__, 2).'/config/tinql.php' => $this->app->configPath('tinql.php')], 'tinql-config');
        DatabaseMacros::register($this->app);
    }
}
