<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/** Dedicated Scout tables. Index creation/deletion never targets model tables. */
final class IndexStore
{
    private const OWNER = '0x15f/php-tinql:scout:v1';
    /** @var array<string, true> */
    private array $verified = [];
    /** @var ?\WeakReference<\PDO> */
    private ?\WeakReference $verifiedConnection = null;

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
        $pdo = $this->connection->getPdo();
        if ($this->verifiedConnection?->get() !== $pdo) {
            $this->verified = [];
            $this->verifiedConnection = \WeakReference::create($pdo);
        }
        $table = $this->qualified($this->table($name));
        $cacheKey = $this->connection->getQueryGrammar()->wrapTable($table);
        if (!isset($this->verified[$cacheKey])) {
            if (!$this->owned($table)) {
                if (!$this->autoCreate) {
                    throw new \LogicException('Create the Scout index before importing when auto_create is disabled.');
                }
                $this->create($name);
            }
            if ($this->connection->transactionLevel() === 0) {
                if (count($this->verified) >= 128) {
                    array_shift($this->verified);
                }
                $this->verified[$cacheKey] = true;
            }
        }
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
        unset($this->verified[$this->connection->getQueryGrammar()->wrapTable($table)]);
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

    private function qualified(string $table): string
    {
        if (str_contains($table, '.')) {
            return $table;
        }
        $quoted = $this->connection->getQueryGrammar()->wrapTable($table);
        $schema = $this->connection->selectOne('SELECT COALESCE((SELECT n.nspname FROM pg_class c JOIN pg_namespace n ON n.oid = c.relnamespace WHERE c.oid = to_regclass(CAST(? AS text))), current_schema()) AS name', [$quoted])->name;
        if (!is_string($schema) || strlen($schema) > 63 || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $schema)) {
            throw new \LogicException('The Scout connection needs a writable PostgreSQL search_path.');
        }
        return $schema.'.'.$table;
    }

    private function owned(string $table): bool
    {
        $quoted = $this->connection->getQueryGrammar()->wrapTable($table);
        $row = $this->connection->selectOne("SELECT to_regclass(CAST(? AS text))::text AS relation, obj_description(to_regclass(CAST(? AS text)), 'pg_class') AS owner", [$quoted, $quoted]);
        if ($row->relation === null) {
            return false;
        }
        if ($row->owner !== self::OWNER) {
            throw new \LogicException('Refusing to manage a table not created by the TinQL Scout driver: '.$table);
        }
        return true;
    }

    private function lock(string $table): void
    {
        $key = (int) hexdec(substr(hash('sha256', $this->connection->getQueryGrammar()->wrapTable($table)), 0, 8));
        if ($key > 2147483647) {
            $key -= 4294967296;
        }
        $this->connection->select('SELECT pg_advisory_xact_lock(1885957740, ?)', [$key]);
    }
}
