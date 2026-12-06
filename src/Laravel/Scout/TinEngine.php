<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\{Collection, LazyCollection};
use Laravel\Scout\{Builder, Searchable, SearchableScope};
use Laravel\Scout\Engines\Engine;
use TinQL\{Query, TinQuery, TinQueryCompiler, TinQueryMode, TinQL};
use TinQL\Laravel\Scout\Internal\SearchableModel;

/**
 * @phpstan-type ScoutModel Model&SearchableModel
 * @phpstan-type SearchResults array{hits: list<array{key: string, document: array<array-key, mixed>, score: float|null}>, total: int}
 */
final class TinEngine extends Engine
{
    private const HYDRATION_BATCH_SIZE = 250;
    public function __construct(private readonly IndexStore $store, private readonly TinQueryCompiler $compiler, private readonly bool $softDelete = false)
    {
    }

    public function update($models): void
    {
        $groups = [];
        $empty = [];
        foreach ($models as $model) {
            $model = $this->searchable($model);
            $name = $model->indexableAs();
            $this->modelTable($model, $name);
            $key = $this->key($model);
            $searchable = $model->toSearchableArray();
            if ($searchable === []) {
                unset($groups[$name][$key]);
                $empty[$name][$key] = true;
                continue;
            }
            if ($this->softDelete && in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $model->pushSoftDeleteMetadata();
            }
            $parts = [];
            array_walk_recursive($searchable, static function ($value) use (&$parts): void {
                if (is_scalar($value) && !is_bool($value)) {
                    $parts[] = (string) $value;
                }
            });
            unset($empty[$name][$key]);
            $groups[$name][$key] = ['scout_key' => $key, 'content' => implode("\n", $parts), 'document' => json_encode((object) array_merge($searchable, $model->scoutMetadata()), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        }
        $names = array_unique(array_merge(array_keys($groups), array_keys($empty)));
        sort($names, SORT_STRING);
        foreach ($names as $name) {
            $rows = $groups[$name] ?? [];
            $keys = array_keys($empty[$name] ?? []);
            if ($rows === [] && $keys === []) {
                continue;
            }
            $this->store->ensure($name);
            $table = $this->store->table($name);
            if ($rows !== []) {
                $this->store->connection->table($table)->upsert(array_values($rows), ['scout_key'], ['content', 'document']);
            }
            if ($keys !== []) {
                $this->store->connection->table($table)->whereIn('scout_key', $keys)->delete();
            }
        }
    }

    public function delete($models): void
    {
        $groups = [];
        foreach ($models as $model) {
            $model = $this->searchable($model);
            $name = $model->indexableAs();
            $this->modelTable($model, $name);
            $groups[$name][] = $this->key($model);
        }
        ksort($groups, SORT_STRING);
        foreach ($groups as $name => $keys) {
            $this->store->ensure($name);
            $this->store->connection->table($this->store->table($name))->whereIn('scout_key', $keys)->delete();
        }
    }

    /** @return SearchResults */
    public function search(Builder $builder): array
    {
        return $this->performSearch($builder, $builder->limit);
    }

    /** @return SearchResults */
    public function paginate(Builder $builder, $perPage, $page): array
    {
        $perPage = (int) $perPage;
        $page = (int) $page;
        if ($perPage < 1 || $page < 1 || $page - 1 > intdiv(PHP_INT_MAX, $perPage)) {
            throw new \InvalidArgumentException('Scout pagination requires positive bounded page values.');
        }
        return $this->performSearch($builder, $perPage, ($page - 1) * $perPage);
    }

    /** @return SearchResults */
    private function performSearch(Builder $builder, ?int $limit, ?int $offset = null): array
    {
        $features = get_object_vars($builder);
        if (($features['semanticSearch'] ?? false) || isset($features['hybridSearch'])) {
            throw new \LogicException('The TinQL Scout driver supports lexical searches, not semantic or hybrid search.');
        }
        if ($limit !== null && $limit < 0) {
            throw new \InvalidArgumentException('Scout limit must be nonnegative.');
        }
        $model = $this->searchable($builder->model);
        $name = $builder->index ?? $model->searchableAs();
        $query = $this->store->connection->table($this->modelTable($model, $name));
        $tin = $this->query($builder);
        if ($tin !== null) {
            $query->whereRaw('"content" ==> ?', [$tin]);
        }
        $this->filters($query, $builder);
        if ($builder->callback !== null) {
            $result = ($builder->callback)($query, $builder, $builder->query);
            if ($result !== null && $result !== $query) {
                throw new \InvalidArgumentException('Scout callbacks must modify the supplied index query or return it.');
            }
        }
        if (!$this->store->available($name)) {
            return ['hits' => [], 'total' => 0];
        }
        $total = (clone $query)->count();
        $query->select(['scout_key', 'document']);
        $query->selectRaw($tin === null ? 'NULL::real AS _tinql_score' : 'tin.score("ctid") AS _tinql_score');
        foreach ($builder->orders as $order) {
            $direction = strtolower($order['direction']);
            if (!in_array($direction, ['asc', 'desc'], true)) {
                throw new \InvalidArgumentException('Scout order direction must be asc or desc.');
            }
            $query->orderByRaw('"document" -> CAST(? AS text) '.$direction, [(string) $order['column']]);
        }
        if ($builder->orders === [] && $tin !== null) {
            $query->orderByRaw('tin.score("ctid") DESC');
        }
        $query->orderBy('scout_key');
        if ($limit !== null) {
            $query->limit($limit);
        }
        if ($offset !== null) {
            $query->offset($offset);
        }
        $hits = $limit === 0 ? [] : $query->get()->map(static fn ($row): array => ['key' => (string) $row->scout_key, 'document' => json_decode($row->document, true, flags: JSON_THROW_ON_ERROR), 'score' => $row->_tinql_score === null ? null : (float) $row->_tinql_score])->all();
        return ['hits' => $hits, 'total' => $total];
    }

    private function query(Builder $builder): ?string
    {
        $explicit = $builder->options['tin_query'] ?? null;
        if ($explicit === null && $builder->model instanceof TinSearchable) {
            $explicit = $builder->model->toTinQuery((string) $builder->query, $builder);
        }
        if ($explicit !== null) {
            if (!is_string($explicit) && !$explicit instanceof Query && !$explicit instanceof TinQuery) {
                throw new \InvalidArgumentException('tin_query must be a TinQL string or query object.');
            }
            $expression = (string) $explicit;
            TinQL::parse($expression);
            return $expression;
        }
        $mode = $builder->options['tin'] ?? $this->compiler->defaultMode();
        $compiled = $this->compiler->compileString((string) $builder->query, $mode);
        return $mode !== TinQueryMode::Raw && $mode !== 'raw' && preg_match('/^\s*$/uD', (string) $builder->query) ? null : $compiled;
    }

    private function filters(QueryBuilder $query, Builder $builder): void
    {
        foreach ($builder->wheres as $key => $where) {
            $structured = is_int($key) && is_array($where) && isset($where['field'], $where['operator']) && array_key_exists('value', $where);
            $field = $structured ? (string) $where['field'] : (string) $key;
            $operator = $structured ? $where['operator'] : '=';
            $value = $structured ? $where['value'] : $where;
            if (!in_array($operator, ['=', '!=', '<>', '<', '<=', '>', '>='], true)) {
                throw new \InvalidArgumentException('Unsupported Scout metadata comparison.');
            }
            if ($value === null) {
                if (!in_array($operator, ['=', '!=', '<>'], true)) {
                    throw new \InvalidArgumentException('Null metadata only supports equality comparisons.');
                }
                $query->whereRaw('"document" ->> CAST(? AS text) IS '.($operator === '=' ? '' : 'NOT ').'NULL', [$field]);
            } else {
                $query->whereRaw('"document" -> CAST(? AS text) '.$operator.' CAST(? AS jsonb)', [$field, json_encode($value, JSON_THROW_ON_ERROR)]);
            }
        }
        foreach (['whereIns' => 'IN', 'whereNotIns' => 'NOT IN'] as $property => $operator) {
            foreach ($builder->$property as $field => $values) {
                if ($values === []) {
                    if ($operator === 'IN') {
                        $query->whereRaw('false');
                    }
                    continue;
                }
                $bindings = [(string) $field];
                foreach ($values as $value) {
                    $bindings[] = json_encode($value, JSON_THROW_ON_ERROR);
                }
                $query->whereRaw('"document" -> CAST(? AS text) '.$operator.' ('.implode(', ', array_fill(0, count($values), 'CAST(? AS jsonb)')).')', $bindings);
            }
        }
    }

    /** @param SearchResults $results */
    public function mapIds($results): Collection
    {
        return new Collection(array_column($results['hits'], 'key'));
    }

    /** @param SearchResults $results */
    public function map(Builder $builder, $results, $model)
    {
        return $model->newCollection($this->lazyMap($builder, $results, $model)->all());
    }

    /** @param SearchResults $results */
    public function lazyMap(Builder $builder, $results, $model): LazyCollection
    {
        $model = $this->searchable($model);
        return LazyCollection::make(function () use ($model, $builder, $results): \Generator {
            if ($results['hits'] === []) {
                return;
            }
            if ($this->globalHydration($model, $builder)) {
                $ids = array_column($results['hits'], 'key');
                $positions = array_flip($ids);
                $models = $model->getScoutModelsByIds($builder, $ids)
                    ->filter(fn ($item): bool => isset($positions[$this->key($this->searchable($item))]))
                    ->sortBy(fn ($item): int => $positions[$this->key($this->searchable($item))]);
                foreach ($models as $item) {
                    yield $item;
                }
                return;
            }
            for ($offset = 0, $count = count($results['hits']); $offset < $count; $offset += self::HYDRATION_BATCH_SIZE) {
                $chunk = array_column(array_slice($results['hits'], $offset, self::HYDRATION_BATCH_SIZE), 'key');
                $models = $model->getScoutModelsByIds($builder, $chunk)->keyBy(fn ($item): string => $this->key($this->searchable($item)));
                foreach ($chunk as $id) {
                    if (isset($models[$id])) {
                        yield $models[$id];
                    }
                }
            }
        });
    }

    private function globalHydration(Model $model, Builder $builder): bool
    {
        if ($builder->queryCallback !== null) {
            return true;
        }
        foreach ($model->getGlobalScopes() as $scope) {
            $standard = ($scope instanceof SoftDeletingScope && $scope::class === SoftDeletingScope::class)
                || ($scope instanceof SearchableScope && $scope::class === SearchableScope::class);
            if (!$standard) {
                return true;
            }
        }
        return false;
    }

    /** @param SearchResults $results */
    public function getTotalCount($results): int
    {
        return $results['total'];
    }

    public function flush($model): void
    {
        $model = $this->searchable($model);
        $name = $model->indexableAs();
        $this->modelTable($model, $name);
        $this->store->clear($name);
    }

    public function createIndex($name, array $options = []): void
    {
        if ($options !== []) {
            throw new \InvalidArgumentException('TIN Scout indexes use the fixed text/jsonb schema.');
        }
        $this->store->create($name);
    }

    public function deleteIndex($name): void
    {
        $this->store->drop($name);
    }

    /** @param ScoutModel $model */
    private function modelTable(Model $model, string $name): string
    {
        $table = $this->store->table($name);
        $modelParts = explode('.', $model->getTable());
        $indexParts = explode('.', $table);
        if (end($modelParts) === end($indexParts)) {
            throw new \LogicException('A Scout index table must have a different name from its Eloquent model table.');
        }
        return $table;
    }

    /** @return ScoutModel */
    private function searchable(Model $model): Model
    {
        if (!in_array(Searchable::class, class_uses_recursive($model), true)) {
            throw new \InvalidArgumentException('Scout models must use the Searchable trait.');
        }
        /** @var ScoutModel $model */
        return $model;
    }

    /** @param ScoutModel $model */
    private function key(Model $model): string
    {
        $key = $model->getScoutKey();
        if ((!is_int($key) && !is_string($key)) || (string) $key === '' || strlen((string) $key) > 255 || !mb_check_encoding((string) $key, 'UTF-8')) {
            throw new \InvalidArgumentException('Scout keys must be nonempty UTF-8 strings or integers of at most 255 bytes.');
        }
        return (string) $key;
    }
}
