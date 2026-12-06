<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';
require __DIR__.'/support/ScoutApplication.php';

use Illuminate\Database\Eloquent\{Model, SoftDeletes};
use Laravel\Scout\{Builder, EngineManager, Searchable};
use TinQL\{TinQuery, TinQueryMode};
use TinQL\Laravel\Scout\{IndexStore, TinSearchable};

class TinQLScoutArticle extends Model
{
    use Searchable;
    use SoftDeletes;
    protected $table = 'scout_articles';
    protected $guarded = [];
    protected $casts = ['active' => 'boolean', 'price' => 'integer'];
    public $timestamps = false;
    public bool $skipSearch = false;

    public function toSearchableArray(): array
    {
        return $this->skipSearch ? [] : ['title' => $this->title, 'body' => $this->body, 'price' => $this->price, 'active' => $this->active, 'tag' => $this->tag, 'nullable' => $this->nullable];
    }
}
class TinQLScoutRebuildArticle extends TinQLScoutArticle
{
    public function indexableAs(): string
    {
        return 'scout_rebuild';
    }
}
class TinQLScoutTokenlessArticle extends TinQLScoutArticle
{
    public function toSearchableArray(): array
    {
        return ['body' => '---'];
    }
}
class TinQLScoutLimitedArticle extends TinQLScoutArticle
{
    protected static function booted(): void
    {
        static::addGlobalScope('one', static fn ($query) => $query->limit(1));
    }
}
class TinQLScoutUuidArticle extends TinQLScoutArticle
{
    protected $table = 'scout_uuid_articles';
    protected $keyType = 'string';
    public $incrementing = false;
}
class TinQLScoutHookArticle extends TinQLScoutArticle implements TinSearchable
{
    public function toTinQuery(string $query, Builder $builder): string|TinQuery
    {
        return TinQuery::phrase($query);
    }
}

$dsn = getenv('TINQL_REFERENCE_DSN');
if (!$dsn) {
    throw new RuntimeException('Set TINQL_REFERENCE_DSN to a disposable local PostgreSQL database with TIN.');
}
$pdo = new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]);
$fixture = new ScoutApplication();
$app = $fixture->app;
$connection = $app->make('db')->connection();
$connection->setPdo($pdo);
$connection->setReadPdo($pdo);
$engine = $app->make(EngineManager::class)->engine();
$connection->beginTransaction();
try {
    $connection->statement('CREATE TEMP TABLE scout_articles (id bigint PRIMARY KEY, title text, body text, price int, active boolean, tag text, nullable text, deleted_at timestamp)');
    $connection->statement('CREATE TEMP TABLE scout_uuid_articles (id varchar(36) PRIMARY KEY, title text, body text, price int, active boolean, tag text, nullable text, deleted_at timestamp)');
    same([], TinQLScoutArticle::search('beer')->get()->all(), 'empty import needs no index DDL on search');
    same(0, TinQLScoutArticle::search('beer')->paginate(20)->total());
    $unprovisioned = new \TinQL\Laravel\Scout\TinEngine(new IndexStore($connection, 'tinql_', false), new \TinQL\TinQueryCompiler());
    fails(fn () => $unprovisioned->search(new Builder(new TinQLScoutArticle(), 'beer')), LogicException::class);
    $rebuild = new TinQLScoutRebuildArticle(['id' => 888, 'title' => 'rebuild', 'body' => 'beer']);
    $engine->update(new \Illuminate\Database\Eloquent\Collection([$rebuild]));
    same(1, $connection->table('tinql_scout_rebuild')->count());
    $engine->delete(new \Illuminate\Database\Eloquent\Collection([$rebuild]));
    same(0, $connection->table('tinql_scout_rebuild')->count());
    $engine->update(new \Illuminate\Database\Eloquent\Collection([$rebuild]));
    $engine->flush($rebuild);
    same(0, $connection->table('tinql_scout_rebuild')->count());
    // A second store invalidates the first store's previously observed relation.
    $storeA = new IndexStore($connection);
    $storeB = new IndexStore($connection);
    $storeA->ensure('recreated');
    $storeB->drop('recreated');
    $storeA->ensure('recreated');
    same(0, $connection->table('tinql_recreated')->count());
    $connection->statement('CREATE SCHEMA "tinql.tenant-test"');
    $connection->statement('SET LOCAL search_path TO "tinql.tenant-test", public');
    $quotedStore = new IndexStore($connection);
    $quotedStore->ensure('quoted_schema');
    $quotedStore->clear('quoted_schema');
    $quotedStore->drop('quoted_schema');
    $connection->statement('SET LOCAL search_path TO public');
    $a = TinQLScoutArticle::create(['id' => 42, 'title' => 'One', 'body' => 'craft beer', 'price' => 2, 'active' => true, 'tag' => 'a']);
    $b = TinQLScoutArticle::create(['id' => 7, 'title' => 'Two', 'body' => 'craft local beer', 'price' => 10, 'active' => false, 'tag' => 'b', 'nullable' => 'set']);
    $c = TinQLScoutArticle::create(['id' => 99, 'title' => 'Three', 'body' => 'wine', 'price' => 1, 'active' => true, 'tag' => 'a']);
    same(3, $connection->table('tinql_scout_articles')->count(), 'Scout observers index models without setup calls');
    same([42, 7], TinQLScoutArticle::search('beer')->orderBy('price')->get()->pluck('id')->all(), 'numeric order, not lexical order');
    same([7, 42], TinQLScoutArticle::search('beer')->orderBy('price', 'desc')->get()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('beer')->where('active', true)->get()->pluck('id')->all());
    same([7], TinQLScoutArticle::search('beer')->where('active', false)->get()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('beer')->where('nullable', null)->get()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('beer')->whereIn('tag', ['a'])->whereNotIn('tag', ['b'])->get()->pluck('id')->all());
    same([], TinQLScoutArticle::search('beer')->whereIn('tag', [])->get()->all());
    same(2, TinQLScoutArticle::search('beer')->whereNotIn('tag', [])->get()->count());
    same([42], TinQLScoutArticle::search('craft beer')->options(['tin' => TinQueryMode::Phrase])->get()->pluck('id')->all());
    same([42], TinQLScoutHookArticle::search('craft beer')->get()->pluck('id')->all());
    same([99], TinQLScoutHookArticle::search('ignored')->options(['tin_query' => TinQuery::term('wine')])->get()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('ignored')->options(['tin_query' => '"craft beer"'])->get()->pluck('id')->all());
    $ranked = TinQLScoutArticle::search('ignored')->options(['tin_query' => 'beer^1'])->raw();
    same(2, $ranked['total']);
    same(true, $ranked['hits'][0]['score'] >= $ranked['hits'][1]['score']);
    same(true, $ranked['hits'][0]['score'] > 0);
    $expected = array_map('intval', array_column($ranked['hits'], 'key'));
    same($expected, TinQLScoutArticle::search('ignored')->options(['tin_query' => 'beer^1'])->get()->pluck('id')->all());
    same($expected, TinQLScoutArticle::search('ignored')->options(['tin_query' => 'beer^1'])->cursor()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('beer')->query(static fn ($query) => $query->where('active', true))->get()->pluck('id')->all(), 'native model query callback');
    $page = TinQLScoutArticle::search('beer')->orderBy('price')->paginate(1, 'page', 2);
    same(2, $page->total());
    same([7], $page->getCollection()->pluck('id')->all());
    $c->body = 'beer';
    $c->save();
    same(3, TinQLScoutArticle::search('beer')->get()->count(), 'observer updates existing key');
    $a->delete();
    same([7, 99], TinQLScoutArticle::search('beer')->orderBy('price', 'desc')->get()->pluck('id')->all());
    same([42], TinQLScoutArticle::search('beer')->onlyTrashed()->get()->pluck('id')->all());
    same(3, TinQLScoutArticle::search('beer')->withTrashed()->get()->count());
    $a->restore();
    same(3, TinQLScoutArticle::search('beer')->get()->count());
    $c->forceDelete();
    same(2, $connection->table('tinql_scout_articles')->count());
    $b->skipSearch = true;
    $engine->update($b->newCollection([$b]));
    same([42], TinQLScoutArticle::search('beer')->get()->pluck('id')->all(), 'empty array removes stale index entry');
    $b->skipSearch = false;
    $engine->update($b->newCollection([$b, $b]));
    same(2, TinQLScoutArticle::search('beer')->get()->count(), 'duplicate index updates deduplicate keys');

    $uuid = 'a10f15e0-0000-4000-8000-000000000001';
    TinQLScoutUuidArticle::create(['id' => $uuid, 'title' => 'UUID', 'body' => 'beer', 'price' => 3, 'active' => true, 'tag' => 'a']);
    same([$uuid], TinQLScoutUuidArticle::search('beer')->get()->pluck('id')->all());
    $engine->createIndex('other_articles');
    $connection->table('tinql_other_articles')->insert(['scout_key' => '42', 'content' => 'special', 'document' => '{"active":true,"__soft_deleted":0}']);
    same([42], TinQLScoutArticle::search('special')->within('other_articles')->get()->pluck('id')->all());
    $engine->deleteIndex('other_articles');
    same(false, $connection->getSchemaBuilder()->hasTable('tinql_other_articles'));
    $engine->deleteIndex('other_articles');
    $connection->statement('CREATE TEMP TABLE tinql_foreign (id int)');
    fails(fn () => $engine->createIndex('foreign'), LogicException::class);
    fails(fn () => $engine->deleteIndex('foreign'), LogicException::class);
    same(true, $connection->selectOne("SELECT to_regclass('tinql_foreign') IS NOT NULL AS present")->present);
    $engine->flush(new TinQLScoutArticle());
    same(0, $connection->table('tinql_scout_articles')->count());
    same(2, TinQLScoutArticle::withTrashed()->count(), 'flush leaves model rows intact');

    $tokenless = TinQLScoutTokenlessArticle::create(['id' => 88, 'title' => '', 'body' => '---', 'price' => 0, 'active' => true, 'tag' => '']);
    same([88], TinQLScoutTokenlessArticle::search('')->get()->pluck('id')->all(), 'blank search includes tokenless documents');
    same([], TinQLScoutTokenlessArticle::search('')->options(['tin_query' => TinQuery::all()])->get()->all(), 'explicit match-all keeps TIN semantics');
    $tokenless->forceDelete();
    $rows = [];
    for ($i = 0; $i < 251; ++$i) {
        $rows[] = ['id' => 1000 + $i, 'title' => 'Batch', 'body' => 'batchword', 'price' => $i, 'active' => true, 'tag' => 'batch'];
    }
    $connection->table('scout_articles')->insert($rows);
    $batchModels = TinQLScoutArticle::where('id', '>=', 1000)->get();
    $engine->update($batchModels);
    $search = TinQLScoutArticle::search('batchword')->orderBy('price');
    $raw = $search->raw();
    $hydrationQueries = 0;
    $connection->beforeExecuting(static function ($sql) use (&$hydrationQueries): void {
        if (str_starts_with($sql, 'select * from "scout_articles"')) {
            ++$hydrationQueries;
        }
    });
    $lazy = $engine->lazyMap($search, $raw, new TinQLScoutArticle());
    same(0, $hydrationQueries);
    same(1000, $lazy->first()->id);
    same(1, $hydrationQueries, 'first yield hydrates only one bounded batch');
    same(251, $lazy->count());
    same(3, $hydrationQueries, 'full iteration hydrates two batches in rank order');

    same(1, TinQLScoutArticle::search('batchword')->query(static fn ($query) => $query->limit(1))->get()->count(), 'model callback limit applies globally');
    same(1, TinQLScoutArticle::search('batchword')->query(static fn ($query) => $query->limit(1))->cursor()->count());
    same([1250], TinQLScoutArticle::search('batchword')->query(static fn ($query) => $query->orderBy('id')->offset(250)->limit(1))->get()->pluck('id')->all());
    same(0, TinQLScoutArticle::search('batchword')->query(static fn ($query) => $query->orderBy('id')->offset(250)->limit(1))->paginate(20)->count(), 'native Scout callbacks apply after index pagination');
    fails(fn () => TinQLScoutArticle::search('batchword')->query(static fn ($query) => $query->select('title'))->get(), InvalidArgumentException::class);
    same(1, TinQLScoutLimitedArticle::search('batchword')->get()->count(), 'global scope limit applies globally');
    same(1, TinQLScoutLimitedArticle::search('batchword')->cursor()->count());

    $store = new IndexStore($connection);
    $connection->beginTransaction();
    $store->ensure('rolled_back');
    $connection->rollBack();
    same(false, $connection->getSchemaBuilder()->hasTable('tinql_rolled_back'));
    $store->ensure('rolled_back');
    same(true, $connection->getSchemaBuilder()->hasTable('tinql_rolled_back'), 'creation cache must not survive rollback');
    $store->drop('rolled_back');
    echo 'Scout '.Laravel\Scout\Scout::VERSION." observer indexing, filters, ranking, pagination, lazy mapping, soft deletes, ownership and rollback checks passed.\n";
} finally {
    $connection->rollBack();
    Model::unsetConnectionResolver();
    $fixture->close();
}

// Separate committed sessions reproduce a worker observing an external drop.
$connections = [];
foreach ([0, 1] as $i) {
    $connections[$i] = new \Illuminate\Database\PostgresConnection(new PDO($dsn, getenv('TINQL_REFERENCE_USER') ?: 'postgres', getenv('TINQL_REFERENCE_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]), 'postgres');
}
$connections[0]->setReadPdo(static function (): PDO {
    throw new RuntimeException('Mutation reached the read replica');
});
$worker = new IndexStore($connections[0]);
$command = new IndexStore($connections[1]);
try {
    $worker->ensure('worker_recreated');
    $command->drop('worker_recreated');
    $worker->ensure('worker_recreated');
    same(0, $connections[0]->table('tinql_worker_recreated')->useWritePdo()->count(), 'worker recreates an index dropped by another session');
} finally {
    $command->drop('worker_recreated');
}
