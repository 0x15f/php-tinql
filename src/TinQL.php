<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Internal\Parser;

final class TinQL
{
    public static function parse(string $query, ParserOptions $options = new ParserOptions()): Query
    {
        return new Query((new Parser($query, $options))->parse());
    }
    /** Import the versioned JSON export, validating its AST against its canonical query. */
    public static function fromJson(string $json, ParserOptions $options = new ParserOptions()): Query
    {
        $data = json_decode($json, true, 128, JSON_THROW_ON_ERROR);
        if (!is_array($data) || ($data['version'] ?? null) !== 1 || !is_string($data['query'] ?? null) || !is_array($data['ast'] ?? null)) {
            throw new \InvalidArgumentException('Invalid query export.');
        }
        $query = self::parse($data['query'], $options);
        if (json_decode(json_encode($query->ast(), JSON_THROW_ON_ERROR), true) !== $data['ast']) {
            throw new \InvalidArgumentException('Exported AST differs from the canonical query.');
        }
        return $query;
    }
}
