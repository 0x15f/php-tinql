<?php

declare(strict_types=1);

namespace TinQL\Ast;

/** Immutable syntax tree; data contains scalar values only, children contain Nodes. */
final readonly class Node implements \JsonSerializable
{
    private string $streamIdentity;

    /** @param array<string, int|float|string|bool|null> $data @param list<Node> $children */
    public function __construct(public Kind $kind, public array $data = [], public array $children = [], private int $sourceOffset = 0)
    {
        foreach ($data as $v) {
            if (!is_scalar($v) && $v !== null) {
                throw new \InvalidArgumentException('AST attributes must be scalar.');
            }
        }
        foreach ($children as $child) {
            if (!$child instanceof self) {
                throw new \InvalidArgumentException('AST children must be nodes.');
            }
        }
        $arity = match ($kind) {
            Kind::Boost, Kind::Within, Kind::Position => 1,
            Kind::Binary => 2,
            default => null,
        };
        if ($arity !== null && count($children) !== $arity) {
            throw new \InvalidArgumentException('Invalid AST child count for '.$kind->value);
        }
        $this->streamIdentity = $kind === Kind::Boost ? $children[0]->streamIdentity() : hash('xxh128', json_encode([$kind->value, $data, array_map(static fn (self $child): string => $child->streamIdentity(), $children)], JSON_THROW_ON_ERROR));
    }
    public function streamIdentity(): string
    {
        return $this->streamIdentity;
    }
    public function jsonSerialize(): array
    {
        return ['kind' => $this->kind->value, 'data' => $this->data, 'children' => $this->children];
    }
    public function offset(): int
    {
        return $this->sourceOffset;
    }
    public function equals(self $other): bool
    {
        if ($this->kind !== $other->kind || $this->data !== $other->data || count($this->children) !== count($other->children)) {
            return false;
        }
        foreach ($this->children as $i => $child) {
            if (!$child->equals($other->children[$i])) {
                return false;
            }
        }
        return true;
    }
    public function toString(): string
    {
        return (new \TinQL\Internal\Printer())->print($this);
    }
    public function __toString(): string
    {
        return $this->toString();
    }
}
