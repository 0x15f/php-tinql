<?php

declare(strict_types=1);

use Illuminate\Config\Repository;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Facade;

/** A real Laravel boot with the package metadata Composer installs for consumers. */
final class ScoutApplication
{
    public readonly Application $app;
    private string $directory;

    public function __construct(array $config = [])
    {
        $this->directory = sys_get_temp_dir().'/tinql-scout-'.bin2hex(random_bytes(8));
        mkdir($this->directory.'/bootstrap/cache', 0777, true);
        mkdir($this->directory.'/vendor/composer', 0777, true);
        $package = json_decode(file_get_contents(dirname(__DIR__, 2).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $scout = json_decode(file_get_contents(dirname(__DIR__, 2).'/vendor/laravel/scout/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        file_put_contents($this->directory.'/composer.json', '{}');
        file_put_contents($this->directory.'/vendor/composer/installed.json', json_encode(['packages' => [$package, $scout]], JSON_THROW_ON_ERROR));
        $this->app = new Application($this->directory);
        Facade::clearResolvedInstances();
        Facade::setFacadeApplication($this->app);
        $this->app->instance('config', new Repository(array_replace_recursive([
            'app' => ['providers' => [DatabaseServiceProvider::class]],
            'scout' => ['driver' => 'tinql', 'queue' => false, 'after_commit' => false, 'soft_delete' => true],
            'database' => ['default' => 'pgsql', 'connections' => ['pgsql' => ['driver' => 'pgsql', 'database' => 'test', 'host' => '127.0.0.1', 'prefix' => '']]],
        ], $config)));
        $this->app->registerConfiguredProviders();
        $this->app->boot();
    }

    public function close(): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }
}
