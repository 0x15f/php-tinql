<?php

declare(strict_types=1);

namespace TinQL;
/** Token endpoints are inclusive; character and byte endpoints are half-open. */
final readonly class Span implements \JsonSerializable
{
    public function __construct(
        public int $startPos,
        public int $endPos,
        public int $startOffset,
        public int $endOffset,
        public int $startByte,
        public int $endByte,
    ) {}
    public function width(): int { return $this->endPos - $this->startPos + 1; }
    public static function token(Token $t): self { return new self($t->position, $t->position, $t->startOffset, $t->endOffset, $t->startByte, $t->endByte); }
    public static function cover(self $a, self $b): self
    {
        return new self(min($a->startPos, $b->startPos), max($a->endPos, $b->endPos), min($a->startOffset, $b->startOffset), max($a->endOffset, $b->endOffset), min($a->startByte, $b->startByte), max($a->endByte, $b->endByte));
    }
    public function jsonSerialize(): array { return get_object_vars($this); }
}
