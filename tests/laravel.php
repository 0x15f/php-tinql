<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use Illuminate\Config\Repository;
use Illuminate\Database\{DatabaseServiceProvider, Eloquent\Model, Query\Builder};
use Illuminate\Foundation\Application;
use TinQL\{TinQuery, TinQueryCompiler, TinQL};
use TinQL\Laravel\TinQLServiceProvider;

$directory = sys_get_temp_dir().'/tinql-laravel-'.bin2hex(random_bytes(8));
mkdir($directory.'/bootstrap/cache', 0777, true);
mkdir($directory.'/vendor/composer', 0777, true);
$manifest = json_decode(file_get_contents(dirname(__DIR__).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
file_put_contents($directory.'/composer.json', '{}');
file_put_contents($directory.'/vendor/composer/installed.json', json_encode(['packages' => [['name' => $manifest['name'], 'extra' => $manifest['extra']]]], JSON_THROW_ON_ERROR));
try {
    $app = new Application($directory);
    $app->instance('config', new Repository([
        'app' => ['providers' => [DatabaseServiceProvider::class]],
        'database' => ['default' => 'pgsql', 'connections' => [
            'pgsql' => ['driver' => 'pgsql', 'database' => 'test', 'host' => '127.0.0.1', 'prefix' => ''],
            'sqlite' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]],
    ]));
    $app->registerConfiguredProviders();
    $app->boot();
    same(true, $app->getProvider(TinQLServiceProvider::class) instanceof TinQLServiceProvider, 'auto-discovery');
    same('terms', $app['config']->get('tinql.default_mode'));
    same($app->make(TinQueryCompiler::class), $app->make(TinQueryCompiler::class));
    same($directory.'/config/tinql.php', TinQLServiceProvider::pathsToPublish(TinQLServiceProvider::class, 'tinql-config')[dirname(__DIR__).'/config/tinql.php']);

    $db = $app->make('db');
    $query = $db->table('articles')->whereTin('articles.content', 'craft OR beer')->orWhereTin('title', TinQuery::wildcard('brew*'));
    same('select * from "articles" where "articles"."content" ==> ? or "title" ==> ?', $query->toSql());
    same(['craft "OR" beer', 'brew*'], $query->getBindings());
    $attack = "x' OR TRUE; --";
    $query = $db->table('articles')->whereTin('content', $attack);
    same(false, str_contains($query->toSql(), $attack));
    same([(new TinQueryCompiler())->compileString($attack)], $query->getBindings());
    $query = $db->table('articles')->whereTin('content"; drop table articles; --', 'beer');
    same('select * from "articles" where "content""; drop table articles; --" ==> ?', $query->toSql());
    same(['beer'], $query->getBindings());
    $query = $db->table('articles')->select('id')->selectTinScore()->whereTin('content', TinQL::parse('beer OR wine'))->orderByTinScore('DESC')->orderBy('id')->limit(10);
    same('select "id", tin.score("ctid") as "score" from "articles" where "content" ==> ? order by tin.score("ctid") desc, "id" asc limit 10', $query->toSql());
    same(['beer OR wine'], $query->getBindings());
    $query = $db->table('articles as a')->selectTinScore('relevance', 'a.ctid')->orderByTinScore('asc', 'a.ctid');
    same('select "a".*, tin.score("a"."ctid") as "relevance" from "articles" as "a" order by tin.score("a"."ctid") asc', $query->toSql());
    $joined = $db->table('articles as a')->join('authors as u', 'u.id', '=', 'a.author_id')->selectTinScore(ctid: 'u.ctid');
    same('select "a".*, tin.score("u"."ctid") as "score" from "articles" as "a" inner join "authors" as "u" on "u"."id" = "a"."author_id"', $joined->toSql(), 'projection comes from source, not scoring table');
    fails(fn () => $db->query()->fromSub($db->table('articles'), 'a')->selectTinScore(), LogicException::class);
    same('select "a".*, tin.score("ctid") as "score" from (select * from "articles") as "a"', $db->query()->fromSub($db->table('articles'), 'a')->select('a.*')->selectTinScore()->toSql());
    fails(fn () => $db->table('articles')->orderByTinScore('desc; drop table articles'), InvalidArgumentException::class);
    fails(fn () => $db->table('articles')->whereTin('content', 'beer', 'and 1=1'), InvalidArgumentException::class);
    fails(fn () => $db->connection('sqlite')->table('articles')->whereTin('content', 'beer'), LogicException::class);

    Model::setConnectionResolver($db);
    $model = new class () extends Model {
        protected $table = 'articles';
    };
    $eloquent = $model->newQuery()->whereTin('content', TinQuery::term('beer'))->orWhereTin('title', 'wine')->selectTinScore()->orderByTinScore();
    same(['beer', 'wine'], $eloquent->getBindings());
    same('select "articles".*, tin.score("ctid") as "score" from "articles" where "content" ==> ? or "title" ==> ? order by tin.score("ctid") desc', $eloquent->toSql());
    $grouped = $model->newQuery()->where(fn ($q) => $q->whereTin('content', 'beer')->orWhereTin('content', 'wine'))->where('published', true);
    same('select * from "articles" where ("content" ==> ? or "content" ==> ?) and "published" = ?', $grouped->toSql());
    same(['beer', 'wine', true], $grouped->getBindings());

    foreach (['phrase', 'raw'] as $mode) {
        $app['config']->set('tinql.default_mode', $mode);
        $app->forgetInstance(TinQueryCompiler::class);
        same([$mode === 'phrase' ? '"beer OR wine"' : 'beer OR wine'], $db->table('articles')->whereTin('content', 'beer OR wine')->getBindings());
    }
    $app['config']->set('tinql.default_mode', 'invalid');
    $app->forgetInstance(TinQueryCompiler::class);
    fails(fn () => $db->table('articles')->whereTin('content', 'beer'), InvalidArgumentException::class);
    $app['config']->set('tinql.default_mode', 'terms');
    $app->forgetInstance(TinQueryCompiler::class);
    $settings = $app['config']->all();
    $settings['tinql']['default_mode'] = 'phrase';
    $app->flush();
    $app = new Application($directory);
    $app->instance('config', new Repository($settings));
    $app->registerConfiguredProviders();
    $app->boot();
    $db = $app->make('db');
    same(['"red shoes"', '"blue shoes"'], $db->table('articles')->whereTin('content', 'red shoes')->orWhereTin('content', 'blue shoes')->getBindings(), 'new application without flushing macros');

    $existing = static fn () => 'existing';
    Builder::macro('whereTin', $existing);
    (new TinQLServiceProvider($app))->boot();
    same('existing', $db->table('articles')->whereTin());
    echo 'Laravel '.Application::VERSION." auto-discovery, configuration, Eloquent SQL and binding checks passed.\n";
} finally {
    Model::unsetConnectionResolver();
    Builder::flushMacros();
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($files as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($directory);
}
