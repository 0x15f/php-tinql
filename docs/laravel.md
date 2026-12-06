# Laravel and Eloquent

Laravel support is optional. In an existing Laravel 12 or 13 application,
install the same package:

```sh
composer require 0x15f/php-tinql
```

Laravel discovers `TinQL\Laravel\TinQLServiceProvider` automatically. The provider
registers the search-text compiler and Query Builder macros; Eloquent forwards
the same methods. A standalone PHP installation does not install Illuminate.
If your application disables package discovery, register that provider in
`bootstrap/providers.php`.

## Search an indexed column

Use your normal PostgreSQL connection with the TIN extension and a TIN index on
the searched column. This package adds query methods; it does not change your
database connection or create extensions and indexes automatically.

```php
use App\Models\Article;
use TinQL\TinQuery;

$articles = Article::query()
    ->whereTin('content', $searchText)
    ->limit(20)
    ->get();

$articles = Article::query()
    ->whereTin('content', TinQuery::term('craft')->near(3, TinQuery::term('beer')))
    ->get();
```

Plain strings use `TinQueryCompiler` in `terms` mode: each word is literal,
joined by implicit AND. For example, `craft OR beer` becomes `craft "OR" beer`.
A blank plain-text search becomes `*`; filter it in your application if you
prefer to show no results for an empty search box.

Pass a `TinQuery` or parsed `TinQL\Query` to supply query syntax explicitly. Its
string is still a bound SQL parameter. Arbitrary `Stringable` objects are not
accepted as query syntax; choose an explicit string or query object instead.

```php
use Illuminate\Support\Facades\DB;
use TinQL\TinQuery;

$query = DB::table('articles')
    ->where(function ($query) {
        $query->whereTin('title', 'beer')
            ->orWhereTin('content', TinQuery::wildcard('brew*'));
    })
    ->where('published', true);
```

`whereTin(column, query, boolean = 'and')` and `orWhereTin(column, query)` return
the builder. The SQL operator is `==>`. Laravel quotes the column through its
PostgreSQL grammar, and all search values are bound. Choose columns in your
application code as you would for other query-builder methods. A non-PostgreSQL
grammar raises `LogicException` before execution.

## Rank results

```php
$articles = Article::query()
    ->select('id', 'title')
    ->selectTinScore()
    ->whereTin('content', $searchText)
    ->orderByTinScore()
    ->orderBy('id')
    ->limit(20)
    ->get();
```

`selectTinScore(as = 'score', ctid = 'ctid')` adds
`tin.score("ctid") as "score"`, retaining the source table’s fields when no columns were selected (for
example, `"articles".*`). This avoids duplicate model IDs from joined tables.
For a subquery source, select its columns explicitly before adding a score. `orderByTinScore(direction = 'desc', ctid = 'ctid')`
orders by the same score expression. Directions are `asc` or `desc`,
case-insensitive. Qualify the `ctid` argument for joined or aliased tables:

```php
DB::table('articles as a')
    ->select('a.id')
    ->selectTinScore('relevance', 'a.ctid')
    ->whereTin('a.content', 'beer')
    ->orderByTinScore('desc', 'a.ctid')
    ->limit(20)
    ->get();
```

Scoring runs in PostgreSQL, using TIN’s index and query context. The in-process
PHP matcher does not calculate corpus scores. See PlanetScale’s
[scoring documentation](https://planetscale.com/docs/postgres/search/scoring)
for database setup and ranking behavior.

## Configuration

Defaults work without publishing configuration. To change the plain-text mode:

```sh
php artisan vendor:publish --tag=tinql-config
```

Edit `config/tinql.php`:

```php
return ['default_mode' => 'phrase']; // terms, phrase, or raw
```

`phrase` treats the entire trimmed input as a phrase. `raw` enables TinQL syntax
in plain strings; choose it when your application intentionally exposes a query
language. Invalid mode names fail when the compiler is resolved. The compiler
is also available through `app(TinQL\TinQueryCompiler::class)`.

Existing macros with these names are preserved. When migrating from
`0x15f/laravel-planetscale-tin`, remove that integration to let this provider own
the macros, change query imports to namespace `TinQL`, and migrate the old
`planetscale-tin.default_mode` setting to `tinql.default_mode`. The old configurable
operator is replaced by the fixed TIN `==>` operator. The optional [Scout driver](scout.md) supplies model hooks and search-driver
registration through a separate provider in this package.
