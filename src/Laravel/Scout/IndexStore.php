<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/** Dedicated Scout tables. Index creation/deletion never targets model tables. */
final class IndexStore
{
    private const OWNER = '0x15f/php-tinql:scout:v1';
    public function __construct(public readonly Connection $connection, private readonly string $prefix = 'tinql_', private readonly bool $autoCreate = true)
    {
        if (!$connection->getQueryGrammar() instanceof PostgresGrammar) {
            throw new \LogicException('The TinQL Scout driver requires PostgreSQL with the tin extension.');
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,31}$/D', $prefix) || !str_ends_with($prefix, '_')) {
            throw new \InvalidArgumentException('Scout table prefix must be a nonempty PostgreSQL identifier ending in _.');
        }
    }

    public function table(string $name): string
    {
        $parts = explode('.', $name);
        if (count($parts) > 2) {
            throw new \InvalidArgumentException('Scout index names are table names, optionally schema-qualified.');
        }
        foreach ($parts as $part) {
            if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $part)) {
                throw new \InvalidArgumentException('Scout index names may contain letters, digits, and underscores.');
            }
        }
        $last = count($parts) - 1;
        $parts[$last] = $this->prefix.$parts[$last];
        foreach ($parts as $part) {
            if (strlen($part) > 63) {
                throw new \InvalidArgumentException('Scout identifiers must fit PostgreSQL’s 63-byte limit.');
            }
        }
        if (strlen($this->connection->getTablePrefix().$parts[$last]) > 63) {
            throw new \InvalidArgumentException('Scout table names, including the Laravel connection prefix, must fit 63 bytes.');
        }
        return implode('.', $parts);
    }

    public function ensure(string $name): void
    {
        if (!$this->owned($this->table($name), false)) {
            if (!$this->autoCreate) {
                throw new \LogicException('Create the Scout index before importing when auto_create is disabled.');
            }
            $this->create($name);
        }
    }

    public function available(string $name): bool
    {
        // Pretend mode compiles SQL without consulting the database catalog.
        if ($this->connection->pretending() || $this->owned($this->table($name), true)) {
            return true;
        }
        if (!$this->autoCreate) {
            throw new \LogicException('Create the Scout index before searching when auto_create is disabled.');
        }
        return false;
    }

    public function create(string $name): void
    {
        $table = $this->qualified($this->table($name));
        $this->connection->transaction(function () use ($table): void {
            $this->lock($table);
            $exists = $this->owned($table);
            $grammar = $this->connection->getQueryGrammar();
            $quoted = $grammar->wrapTable($table);
            if (!$exists) {
                $this->connection->statement('CREATE TABLE '.$quoted.' (scout_key varchar(255) PRIMARY KEY, content text NOT NULL, document jsonb NOT NULL)');
                $this->connection->statement("COMMENT ON TABLE ".$quoted." IS '".self::OWNER."'");
            }
            $index = 'tinql_'.substr(hash('sha256', $quoted), 0, 24).'_idx';
            $this->connection->statement('CREATE INDEX IF NOT EXISTS '.$grammar->wrap($index).' ON '.$quoted.' USING tin(content)');
        });
    }

    public function drop(string $name): void
    {
        $table = $this->qualified($this->table($name));
        $this->connection->transaction(function () use ($table): void {
            $this->lock($table);
            if ($this->owned($table)) {
                $this->connection->statement('DROP TABLE '.$this->connection->getQueryGrammar()->wrapTable($table));
            }
        });
    }

    public function clear(string $name): void
    {
        $table = $this->qualified($this->table($name));
        $this->connection->transaction(function () use ($table): void {
            $this->lock($table);
            if ($this->owned($table)) {
                $this->connection->table($table)->delete();
            }
        });
    }

    private function qualified(string $table): Expression
    {
        if (str_contains($table, '.')) {
            return new Expression($this->connection->getQueryGrammar()->wrapTable($table));
        }
        $quoted = $this->connection->getQueryGrammar()->wrapTable($table);
        $schema = $this->connection->selectOne('SELECT COALESCE((SELECT n.nspname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE c.oid = to_regclass(CAST(? AS text))), current_schema()) AS name', [$quoted], false)->name;
        if (!is_string($schema) || strlen($schema) > 63 || $schema === '') {
            throw new \LogicException('The Scout connection needs a writable PostgreSQL search_path.');
        }
        return new Expression('"'.str_replace('"', '""', $schema).'".'.$quoted);
    }

    private function owned(string|Expression $table, bool $useReadPdo = false): bool
    {
        $quoted = $this->connection->getQueryGrammar()->wrapTable($table);
        $row = $this->connection->selectOne("SELECT to_regclass(CAST(? AS text))::text AS relation, obj_description(to_regclass(CAST(? AS text)), 'pg_class') AS owner", [$quoted, $quoted], $useReadPdo);
        if ($row->relation === null) {
            return false;
        }
        if ($row->owner !== self::OWNER) {
            throw new \LogicException('Refusing to manage a table not created by the TinQL Scout driver: '.$quoted);
        }
        return true;
    }

    private function lock(string|Expression $table): void
    {
        $key = (int) hexdec(substr(hash('sha256', $this->connection->getQueryGrammar()->wrapTable($table)), 0, 8));
        if ($key > 2147483647) {
            $key -= 4294967296;
        }
        $this->connection->select('SELECT pg_advisory_xact_lock(1885957740, ?)', [$key]);
    }
}
