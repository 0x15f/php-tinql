<?php

declare(strict_types=1);

namespace TinQL;

final readonly class ParserOptions
{
    public function __construct(
        public string $implicitOperator = 'AND',
        public int $maxQueryBytes = 65536,
        public int $maxDepth = 64,
        public int $maxNodes = 4096,
    ) {
        if (!in_array($implicitOperator, ['AND', 'OR'], true) || $maxQueryBytes < 1 || $maxDepth < 1 || $maxDepth > 128 || $maxNodes < 1) {
            throw new \InvalidArgumentException('Invalid parser options (depth must be 1..128).');
        }
    }
}
