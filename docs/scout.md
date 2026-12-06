# Laravel Scout

The same package includes an optional Scout 10/11 driver for Laravel 12/13.
Scout uses dedicated PostgreSQL tables built from `toSearchableArray()`, so
searchable data can differ from your model’s original columns. Writes use
`indexableAs()`; reads use `searchableAs()` or `within()`.

```sh
composer require 0x15f/php-tinql laravel/scout
```

Set `SCOUT_DRIVER=tinql`, add Scout’s `Searchable` trait to a model, then import
existing records as usual:

```sh
php artisan scout:import "App\Models\Article"
```

`TinQLScoutServiceProvider` is discovered separately from the Eloquent provider
and does nothing when Scout is absent. Standalone PHP users need neither Laravel
nor Scout. The configured database connection must already have the TIN
extension. The driver never creates extensions or changes model tables. In
auto-create mode, a missing index returns empty search results without DDL; with
`auto_create=false`, provision it first. Index ownership is checked against the
current database relation on each operation, including long-running workers.

## Index and search

```php
use Laravel\Scout\Searchable;

class Article extends Model
{
    use Searchable;

    public function toSearchableArray(): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'category' => $this->category];
    }
}

$articles = Article::search('craft beer')->take(20)->get();
$articles = Article::search('beer')->where('category', 'drinks')->paginate(20);
```

Normal Scout observers update and delete search documents. `toSearchableArray()`
is stored as JSONB; scalar strings and numbers are also joined into the full-text
column. Booleans and nulls remain available as metadata filters. An empty array
removes an existing search document. Nested JSON data is retained; `where()` and
`orderBy()` address top-level fields.

Default ordering is `tin.score(ctid) DESC` with the Scout key as a stable tie-break.
Explicit `orderBy()` replaces relevance ordering; JSONB comparisons preserve
numeric and Boolean types. `where()`, `whereIn()`, and `whereNotIn()` bind keys
and values. Scout 11 comparison operators `=`, `!=`, `<>`, `<`, `<=`, `>`, and `>=`
are supported. Null equality includes missing fields. Empty `whereIn()` matches
nothing, while empty `whereNotIn()` adds no restriction.

`get()` and `cursor()` preserve index ranking when hydrating original models.
Ordinary cursor hydration fetches at most 250 models per batch. A model query
callback or custom global scope uses one global hydration query over the current engine hit set, so limits,
offsets, grouping, and selection keep their native meaning; that path can
materialize all selected models before yielding. The standard soft-delete scope
keeps the batched path. The raw index result is materialized in either case, so
use `take()` or pagination to bound memory use. Scout paginates index hits before
applying model callbacks and scopes. Model filters or offsets can therefore
shrink a page without changing its index total, just as with Scout’s other
external engines. Use Scout’s `where()` methods for paginated search filters.

```php
$result = Article::search('beer')->take(20)->raw();
// ['hits' => [['key' => '42', 'document' => [...], 'score' => 1.25]], 'total' => 120]
```

Scoring is PostgreSQL TIN scoring, including its dense-term rules. See the
[scoring guide](https://planetscale.com/docs/postgres/search/scoring). Blank plain
text searches return all indexed documents, including tokenless documents;
explicit TinQL `*` keeps TIN’s nonempty-document semantics. Semantic/vector and
hybrid searches are rejected rather than silently converted to lexical search.

## Model keys and callbacks

Scout keys must remain identical when a model is saved and reloaded. Keep the
Scout key column in any `query()` projection. For a native PostgreSQL UUID
column, normalize uppercase input before indexing, for example by returning
`strtolower((string) $this->getAttribute($this->getScoutKeyName()))` from
`getScoutKey()`. Do this only for known UUID columns; text keys are case-sensitive.

Scout’s callback pagination count can load every matching ID before querying
the model table. String IDs use one PostgreSQL parameter each, so a very large
hit set can exceed PostgreSQL’s parameter limit even with a small page size.
Use Scout metadata filters, or an explicit `take()` bound, for these searches.
The same limit applies to the single hydration query used by custom callbacks
and global scopes. Ordinary hydration remains bounded to 250 IDs per query.

## Query syntax

Plain search text uses the shared `tinql.default_mode` (`terms` by default).
Choose a mode per search or supply an explicit query:

```php
use TinQL\{TinQuery, TinQueryMode};

Article::search('craft beer')->options(['tin' => TinQueryMode::Phrase])->get();
Article::search('')->options(['tin_query' => TinQuery::term('craft')->near(3, 'beer')])->get();
```

Explicit `tin_query` takes priority over the optional
`TinQL\Laravel\Scout\TinSearchable::toTinQuery()` model hook, then the per-search
mode, then the configured mode. The hook can return a string, `TinQuery`, or
parsed `TinQL\Query`. Explicit syntax is validated and bound as a SQL parameter.

Scout’s search callback receives the index Query Builder, Scout Builder, and
original text. Use it to add trusted index constraints; the driver owns the
projection, ordering, and pagination. For constraints or eager loading on the
hydrated models, use Scout’s `query()` callback instead.

## Configuration and lifecycle

Publish `config/tinql.php` with `php artisan vendor:publish --tag=tinql-config`:

```php
'scout' => [
    'connection' => null,   // normal default database connection
    'prefix' => 'tinql_',  // separate physical tables
    'auto_create' => true, // create a missing index table on first write
],
```

Each index uses `scout_key varchar(255)`, `content text`, and `document jsonb`.
Physical names are prefixed versions of the logical index name; for example `articles`
becomes `tinql_articles`. Logical index names may be schema-qualified and must
use PostgreSQL identifiers made from letters, digits, and underscores. The
63-byte physical table limit includes Laravel’s connection-level table prefix.
`within()` selects another logical index using the same prefix.

Creation is transactional and serialized per physical table. Lifecycle commands
refuse tables without the driver’s ownership marker. Each operation checks the current relation’s ownership. Workers therefore see
indexes dropped or recreated by another process.

For migration-managed deployments, set `auto_create` to `false` and create the
index before importing:

```sh
php artisan scout:index articles
php artisan scout:import "App\Models\Article"
php artisan scout:flush "App\Models\Article"
php artisan scout:delete-index articles
```

Flush removes search documents while retaining the table and original model
rows. Index deletion removes only a driver-owned search table. Arbitrary SQL
column types/access methods are not configurable. Existing tables from the old
private driver have no ownership marker; reimport into a new prefixed index
rather than adopting or overwriting them automatically.

Scout’s normal queue and soft-delete settings apply. With `scout.soft_delete`
enabled, `withTrashed()` and `onlyTrashed()` use Scout metadata. String/UUID keys
are supported; custom key methods must follow Scout’s own key-name/type contract.
