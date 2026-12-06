<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Database\{ConnectionResolver, PostgresConnection, Eloquent\Model};
use TinQL\TinQueryCompiler;
use TinQL\Laravel\DatabaseMacros;

$dsn = getenv('TINQL_REFERENCE_DSN');
if (!$dsn) {
    throw new RuntimeException('Set TINQL_REFERENCE_DSN to a disposable local PostgreSQL database with TIN.');
}
$pdo = new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$connection = new PostgresConnection($pdo, 'postgres', '', ['driver' => 'pgsql']);
$resolver = new ConnectionResolver(['default' => $connection]);
$resolver->setDefaultConnection('default');
Model::setConnectionResolver($resolver);
$container = new Container();
$container->instance(TinQueryCompiler::class, new TinQueryCompiler());
Container::setInstance($container);
DatabaseMacros::register();

class TinQLTestCountry extends Model
{
    protected $table = 'tinql_laravel_countries';
    public $timestamps = false;

    public function articles()
    {
        return $this->hasManyThrough(TinQLTestArticle::class, TinQLTestAuthor::class, 'country_id', 'author_id');
    }
}
class TinQLTestAuthor extends Model
{
    protected $table = 'tinql_laravel_authors';
    public $timestamps = false;
}
class TinQLTestArticle extends Model
{
    protected $table = 'tinql_laravel_articles';
    public $timestamps = false;
}

$connection->beginTransaction();
try {
    $connection->statement('CREATE TEMP TABLE tinql_laravel_countries (id bigint PRIMARY KEY)');
    $connection->statement('CREATE TEMP TABLE tinql_laravel_authors (id bigint PRIMARY KEY, country_id bigint)');
    $connection->statement('CREATE TEMP TABLE tinql_laravel_articles (id bigint PRIMARY KEY, author_id bigint, title text, content text)');
    $connection->statement('INSERT INTO tinql_laravel_countries VALUES (1)');
    $connection->statement('INSERT INTO tinql_laravel_authors VALUES (7, 1), (8, 2)');
    $connection->statement("INSERT INTO tinql_laravel_articles VALUES (42, 7, 'Original', 'craft beer'), (7, 8, 'Other', 'wine')");
    $connection->statement('CREATE INDEX ON tinql_laravel_articles USING tin(content)');
    $country = TinQLTestCountry::findOrFail(1);
    $article = $country->articles()->whereTin('tinql_laravel_articles.content', 'beer')->selectTinScore(ctid: 'tinql_laravel_articles.ctid')->orderByTinScore(ctid: 'tinql_laravel_articles.ctid')->firstOrFail();
    same(42, (int) $article->id, 'related ID must not become intermediate author ID');
    same('Original', $article->title);
    same(true, array_key_exists('score', $article->getAttributes()));
    same(1, (int) $article->laravel_through_key);
    $article->title = 'Updated';
    $article->save();
    same('Updated', TinQLTestArticle::findOrFail(42)->title);
    same('Other', TinQLTestArticle::findOrFail(7)->title, 'saving ranked result must not update another row');
    echo "Ranked hasManyThrough hydration and save target passed against disposable TIN SQL.\n";
} finally {
    $connection->rollBack();
    Model::unsetConnectionResolver();
}
