<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\{Kind, Node};
use TinQL\Document;

/** Compile cheap document membership to dictionary lookups, not regex scans. */
final readonly class LiteralPredicate
{
    private const TERM = 0;
    private const ALL = 1;
    private const ANY = 2;
    private const EXCLUDE = 3;
    private const MINIMUM = 4;
    private function __construct(private int $operator, private string $term = '', private array $children = [], private int $needed = 0)
    {
    }

    public static function compile(Node $root): ?self
    {
        $nodes = 0;
        return self::build($root, $nodes);
    }

    private static function build(Node $node, int &$nodes): ?self
    {
        if (++$nodes > 32) {
            return null;
        }
        if ($node->kind === Kind::Term) {
            return new self(self::TERM, $node->data['text']);
        }
        if ($node->kind === Kind::Boost) {
            return self::build($node->children[0], $nodes);
        }
        if ($node->kind === Kind::Binary) {
            $operator = match ($node->data['operator']) {
                'AND' => self::ALL, 'OR' => self::ANY, 'AND NOT' => self::EXCLUDE, default => -1
            };
            $needed = 0;
        } elseif ($node->kind === Kind::Alternatives || $node->kind === Kind::Minimum) {
            $operator = self::MINIMUM;
            $needed = $node->kind === Kind::Alternatives ? 1 : match ($node->data['mode']) {
                'ALL' => count($node->children),
                'PERCENT' => (int) ceil(count($node->children) * $node->data['value'] / 100),
                default => $node->data['value'],
            };
        } else {
            return null;
        }
        if ($operator < 0) {
            return null;
        }
        $children = [];
        foreach ($node->children as $child) {
            $compiled = self::build($child, $nodes);
            if ($compiled === null) {
                return null;
            }
            $children[] = $compiled;
        }
        return new self($operator, children: $children, needed: $needed);
    }

    public function matches(Document $document): bool
    {
        switch ($this->operator) {
            case self::TERM: return $document->occurrences($this->term) !== [];
            case self::ALL: return $this->children[0]->matches($document) && $this->children[1]->matches($document);
            case self::ANY: return $this->children[0]->matches($document) || $this->children[1]->matches($document);
            case self::EXCLUDE: return $this->children[0]->matches($document) && !$this->children[1]->matches($document);
        }
        $needed = $this->needed;
        $remaining = count($this->children);
        if ($needed === 0) {
            return true;
        }
        foreach ($this->children as $child) {
            if ($child->matches($document) && --$needed === 0) {
                return true;
            }
            if (--$remaining < $needed) {
                return false;
            }
        }
        return false;
    }
}
