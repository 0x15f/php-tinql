<?php

declare(strict_types=1);

namespace TinQL;

/** Positions are zero-based; offsets are half-open Unicode code-point offsets. */
final readonly class Token implements \JsonSerializable
{
    public function __construct(
        public string $term,
        public int $position,
        public int $startOffset,
        public int $endOffset,
        public int $startByte,
        public int $endByte,
    ) {
        if ($term === '' || !mb_check_encoding($term, 'UTF-8') || $position < 0 || $position === PHP_INT_MAX || $startOffset < 0 || $endOffset < $startOffset || $startByte < 0 || $endByte < $startByte) {
            throw new \InvalidArgumentException('Invalid token.');
        }
    }
    public function jsonSerialize(): array
    {
        return get_object_vars($this);
    }
}
