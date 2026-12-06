<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use Illuminate\Container\Container;
use Illuminate\Database\{PostgresConnection, Eloquent\Model};
use Laravel\Scout\{Builder, Searchable};
use TinQL\{TinQuery, TinQueryCompiler, TinQueryMode};
use TinQL\Laravel\Scout\{IndexStore, TinEngine};

class TinQLScoutQueryModel extends Model
{
    use Searchable;
    protected $table = 'articles';
}

$app = new Container();
$app->instance('config', new Illuminate\Config\Repository(['scout' => ['driver' => 'tinql', 'queue' => false, 'soft_delete' => false]]));
Container::setInstance($app);
Illuminate\Support\Facades\Facade::setFacadeApplication($app);
$connection = new PostgresConnection(new PDO('sqlite::memory:'), 'test', '', ['driver' => 'pgsql']);
$recorded = [];
$connection->beforeExecuting(static function ($sql, $bindings) use (&$recorded): void {
    $recorded[] = ['query' => str_replace(' as "aggregate"', ' as aggregate', $sql), 'bindings' => $bindings];
});
$capture = static function (Closure $callback) use ($connection, &$recorded): array {
    $recorded = [];
    $connection->pretend($callback);
    return $recorded;
};
$store = new IndexStore($connection);
$engine = new TinEngine($store, new TinQueryCompiler());
$model = new TinQLScoutQueryModel();
$builder = (new Builder($model, 'craft OR beer'))->where('active', true)->where('price', 10)->where('missing', null)->whereIn('tag', ['a', 'b'])->whereNotIn('tag', [false]);
$queries = $capture(fn () => $engine->search($builder));
same(2, count($queries));
same('select count(*) as aggregate from "tinql_articles" where "content" ==> ? and "document" -> CAST(? AS text) = CAST(? AS jsonb) and "document" -> CAST(? AS text) = CAST(? AS jsonb) and "document" ->> CAST(? AS text) IS NULL and "document" -> CAST(? AS text) IN (CAST(? AS jsonb), CAST(? AS jsonb)) and "document" -> CAST(? AS text) NOT IN (CAST(? AS jsonb))', $queries[0]['query']);
same(['craft "OR" beer', 'active', 'true', 'price', '10', 'missing', 'tag', '"a"', '"b"', 'tag', 'false'], $queries[0]['bindings']);
same(true, str_contains($queries[1]['query'], 'order by tin.score("ctid") DESC, "scout_key" asc'));
$builder = (new Builder($model, 'beer'))->orderBy('price', 'desc')->take(5);
$queries = $capture(fn () => $engine->search($builder));
same(true, str_contains($queries[1]['query'], 'order by "document" -> CAST(? AS text) desc, "scout_key" asc limit 5'));
same(['beer', 'price'], $queries[1]['bindings']);
$builder = (new Builder($model, ''))->within('archived');
$queries = $capture(fn () => $engine->search($builder));
same('select count(*) as aggregate from "tinql_archived"', $queries[0]['query']);
same(false, str_contains($queries[1]['query'], 'tin.score'));
same(true, str_contains($queries[1]['query'], 'NULL::real'));
$builder = (new Builder($model, 'ignored'))->options(['tin_query' => TinQuery::term('beer')->or('wine')]);
$queries = $capture(fn () => $engine->paginate($builder, 5, 2));
same(['(beer) OR (wine)'], $queries[0]['bindings']);
same(true, str_ends_with($queries[1]['query'], 'limit 5 offset 5'));
$queries = $capture(fn () => $engine->search((new Builder($model, 'craft beer'))->options(['tin' => TinQueryMode::Phrase])));
same(['"craft beer"'], $queries[0]['bindings']);
$attack = 'key") OR TRUE --';
$queries = $capture(fn () => $engine->search((new Builder($model, 'beer'))->where($attack, 'value')->orderBy($attack)));
same(false, str_contains($queries[1]['query'], $attack));
same(true, in_array($attack, $queries[1]['bindings'], true));
$queries = $capture(fn () => $engine->search((new Builder($model, 'beer'))->whereIn('tag', [])->whereNotIn('tag', [])));
same(true, str_contains($queries[0]['query'], 'and false'));
$queries = $capture(fn () => $engine->search((new Builder($model, 'beer'))->take(0)));
same(1, count($queries));
$queries = $capture(fn () => $engine->search(new Builder($model, 'beer', static fn ($query) => $query->whereRaw('"document" ->> ? = ?', ['tenant', 'one']))));
same(['beer', 'tenant', 'one'], $queries[0]['bindings']);
same(['42', '7'], $engine->mapIds(['hits' => [['key' => '42'], ['key' => '7']]])->all());
same(8, $engine->getTotalCount(['total' => 8]));
fails(fn () => $engine->search((new Builder($model, ''))->options(['tin' => 'invalid'])), InvalidArgumentException::class);
fails(fn () => $engine->search(new Builder($model, str_repeat(' ', 65537))), \TinQL\Exception\LimitException::class);
$prefixed = new PostgresConnection(null, 'test', 'app_', ['driver' => 'pgsql']);
$prefixedStore = new IndexStore($prefixed);
fails(fn () => $prefixedStore->table(str_repeat('x', 55).'A'), InvalidArgumentException::class);
fails(fn () => $prefixedStore->table(str_repeat('x', 55).'B'), InvalidArgumentException::class);
same('tinql_'.str_repeat('x', 53), $prefixedStore->table(str_repeat('x', 53)), 'effective table name fits exactly 63 bytes');
fails(fn () => $engine->paginate(new Builder($model, 'beer'), 0, 1), InvalidArgumentException::class);
fails(fn () => $engine->paginate(new Builder($model, 'beer'), 50, PHP_INT_MAX), InvalidArgumentException::class);
fails(fn () => $store->table('articles; DROP TABLE articles'), InvalidArgumentException::class);
fails(fn () => new IndexStore($connection, ''), InvalidArgumentException::class);
fails(fn () => $engine->search((new Builder($model, 'beer'))->within('x.y.z')), InvalidArgumentException::class);
if (property_exists(Builder::class, 'semanticSearch')) {
    fails(fn () => $engine->search((new Builder($model, 'beer'))->semantic()), LogicException::class);
    fails(fn () => $engine->search((new Builder($model, 'beer'))->hybrid()), LogicException::class);
    fails(fn () => $engine->search((new Builder($model, 'beer'))->where('price', 'or true', 1)), InvalidArgumentException::class);
    $queries = $capture(fn () => $engine->search((new Builder($model, 'beer'))->where('price', '>=', 10)));
    same(true, str_contains($queries[0]['query'], '>= CAST(? AS jsonb)'));
}
echo 'Scout '.Laravel\Scout\Scout::VERSION." query modes, typed filters, ranking and bound SQL passed.\n";
