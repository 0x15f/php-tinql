<?php

declare(strict_types=1);

namespace TinQL;

use TinQL\Internal\Parser;

final class TinQL
{
    public static function parse(string $query, ParserOptions $options = new ParserOptions()): Query
    {
        return new Query((new Parser($query, $options))->parse(), $options, $query);
    }
    /** Import the versioned JSON export, validating its AST against its encoded query. */
    public static function fromJson(string $json, ParserOptions $options = new ParserOptions()): Query
    {
        $jsonDepth = max(128, 2 * $options->maxDepth + 4);
        $data = json_decode($json, true, $jsonDepth, JSON_THROW_ON_ERROR);
        if (!is_array($data) || ($data['version'] ?? null) !== 1 || !is_string($data['query'] ?? null) || !is_array($data['ast'] ?? null)) {
            throw new \InvalidArgumentException('Invalid query export.');
        }
        $implicit = $data['implicitOperator'] ?? $options->implicitOperator;
        if (!is_string($implicit) || !in_array($implicit, ['AND', 'OR'], true)) {
            throw new \InvalidArgumentException('Invalid serialized implicit operator.');
        }
        $encodingOptions = new ParserOptions($implicit, $options->maxQueryBytes, $options->maxDepth, $options->maxNodes);
        $query = self::parse($data['query'], $encodingOptions);
        if (json_decode(json_encode($query->ast(), JSON_THROW_ON_ERROR), true) !== $data['ast']) {
            throw new \InvalidArgumentException('Exported AST differs from the encoded query.');
        }
        return $query;
    }
}
