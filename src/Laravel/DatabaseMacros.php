<?php

declare(strict_types=1);

namespace TinQL\Laravel;

use Illuminate\Container\Container;
use Illuminate\Database\Query\Builder;
use TinQL\{Query, TinQuery, TinQueryCompiler};

/** Bound TIN predicates and score expressions for Query Builder and Eloquent. */
final class DatabaseMacros
{
    public static function register(): void
    {
        if (!Builder::hasMacro('whereTin')) {
            Builder::macro('whereTin', function (string $column, string|TinQuery|Query $query, string $boolean = 'and'): Builder {
                /** @var Builder $this */
                return DatabaseMacros::apply($this, $column, $query, $boolean);
            });
        }
        if (!Builder::hasMacro('orWhereTin')) {
            Builder::macro('orWhereTin', function (string $column, string|TinQuery|Query $query): Builder {
                /** @var Builder $this */
                return DatabaseMacros::apply($this, $column, $query, 'or');
            });
        }
        if (!Builder::hasMacro('selectTinScore')) {
            Builder::macro('selectTinScore', function (string $as = 'score', string $ctid = 'ctid'): Builder {
                /** @var Builder $this */
                DatabaseMacros::postgres($this);
                if ($this->columns === null) {
                    if (!is_string($this->from) || $this->from === '') {
                        throw new \LogicException('Select columns explicitly before scoring a subquery source.');
                    }
                    $source = preg_split('/\s+as\s+/i', $this->from);
                    $this->select($source[count($source) - 1].'.*');
                }
                return $this->selectRaw('tin.score('.$this->getGrammar()->wrap($ctid).') as '.$this->getGrammar()->wrap($as));
            });
        }
        if (!Builder::hasMacro('orderByTinScore')) {
            Builder::macro('orderByTinScore', function (string $direction = 'desc', string $ctid = 'ctid'): Builder {
                /** @var Builder $this */
                DatabaseMacros::postgres($this);
                $direction = strtolower($direction);
                if (!in_array($direction, ['asc', 'desc'], true)) {
                    throw new \InvalidArgumentException('Score direction must be asc or desc.');
                }
                return $this->orderByRaw('tin.score('.$this->getGrammar()->wrap($ctid).') '.$direction);
            });
        }
    }

    /** @internal Shared application for Laravel's rebound macro closures. */
    public static function apply(Builder $builder, string $column, string|TinQuery|Query $query, string $boolean): Builder
    {
        self::postgres($builder);
        if (!in_array($boolean, ['and', 'or'], true)) {
            throw new \InvalidArgumentException('Boolean must be "and" or "or".');
        }
        $tin = is_string($query) ? Container::getInstance()->make(TinQueryCompiler::class)->compileString($query) : (string) $query;
        return $builder->whereRaw($builder->getGrammar()->wrap($column).' ==> ?', [$tin], $boolean);
    }

    public static function postgres(Builder $builder): void
    {
        if (!($builder->getGrammar() instanceof \Illuminate\Database\Query\Grammars\PostgresGrammar)) {
            throw new \LogicException('TIN database queries require a PostgreSQL connection with the tin extension.');
        }
    }
}
