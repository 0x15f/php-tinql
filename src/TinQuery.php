<?php

declare(strict_types=1);

namespace TinQL;

use InvalidArgumentException;
use Stringable;
use TinQL\Ast\{Kind, Node};
use TinQL\Exception\{LimitException, ParseException};

use function implode;

/** Immutable fluent expressions. String operands are raw TinQL; use term() for user input. */
final class TinQuery implements Stringable
{
    private ?Query $query = null;
    private readonly Node $root;
    /** @var array{nodes:int, parserNodes:int, astDepth:int, parserDepth:?int, hasMatchAll:bool} */
    private readonly array $stats;
    /** @var list<array{Node, array, int}> Source-relative child layouts, without retaining intermediate builders. */
    private readonly array $placements;

    /** @param ?array{nodes:int, parserNodes:int, astDepth:int, parserDepth:?int, hasMatchAll:bool} $stats */
    private function __construct(private readonly string $expression, ?Node $root = null, ?array $stats = null, array $placements = [], bool $list = false)
    {
        if ($root === null) {
            $this->query = TinQL::parse($expression);
            $root = $this->query->ast();
            $stats = self::describe($root);
            $stats['parserDepth'] = self::parserDepth($expression, $root, $list);
        }
        $this->root = $root;
        $this->stats = $stats;
        $this->placements = $placements;
    }

    /** @return array{expression:string} */
    public function __serialize(): array
    {
        return ['expression' => $this->expression];
    }

    /** @param array<string,mixed> $data */
    public function __unserialize(array $data): void
    {
        $expression = $data['expression'] ?? $data["\0".self::class."\0expression"] ?? null;
        if (!is_string($expression)) {
            throw new InvalidArgumentException('Serialized builder must contain a string expression.');
        }
        $this->__construct($expression);
    }

    /** Return an executable, already parsed query. */
    public function toQuery(): Query
    {
        return $this->query ??= new Query(self::materialize($this->root, $this->placements, 0), source: $this->expression);
    }

    /* ---------------------------------------------------------------------
     | Leaves
     * ------------------------------------------------------------------- */

    /** A single literal term (escaped so syntax characters are literal). */
    public static function term(string $term): self
    {
        return new self(\TinQL\Internal\TermEscaper::term($term));
    }

    /** A literal phrase: consecutive words in order. */
    public static function phrase(string $phrase): self
    {
        return new self(\TinQL\Internal\TermEscaper::phrase($phrase));
    }

    /** A raw, already-valid tin fragment. No escaping is applied. */
    public static function raw(string $expression): self
    {
        \TinQL\Internal\TermEscaper::checkLength($expression);
        if (preg_match('/^\s*$/uD', $expression)) {
            throw new InvalidArgumentException('A raw expression fragment must be nonempty.');
        }
        return new self($expression);
    }

    /** Match every document in the index. */
    public static function all(): self
    {
        return new self('*');
    }

    /** A wildcard pattern (`*` = any run, `?` = one char). Not escaped. */
    public static function wildcard(string $pattern): self
    {
        return self::leaf($pattern, [\TinQL\Ast\Kind::Term, \TinQL\Ast\Kind::Wildcard, \TinQL\Ast\Kind::MatchAll]);
    }

    /** A full-term regular-expression match: MATCHES <pattern>. */
    public static function matches(string $pattern): self
    {
        \TinQL\Internal\TermEscaper::checkLength($pattern);
        return self::leaf('MATCHES '.$pattern, [\TinQL\Ast\Kind::Regex]);
    }

    /** Fuzzy match within an edit distance, optional fixed prefix length. */
    public static function fuzzy(string $term, int $distance = 2, ?int $prefix = null): self
    {
        \TinQL\Internal\TermEscaper::checkLength($term);
        if ($distance < 0 || ($prefix !== null && $prefix < 0)) {
            throw new InvalidArgumentException('Fuzzy distance and prefix must be nonnegative.');
        }
        $suffix = $prefix === null ? (string) $distance : "{$prefix}:{$distance}";

        return self::leaf($term.'~'.$suffix, [\TinQL\Ast\Kind::Fuzzy], $term);
    }

    /**
     * Alternatives: a document matches if any of the expressions match.
     * Rendered as [a b c].
     */
    public static function anyOf(iterable $expressions): self
    {
        return new self('['.self::join($expressions, ' ').']', list: true);
    }

    /** AT LEAST N OF [ ... ] — a minimum count of alternatives must match. */
    public static function atLeast(int $count, iterable $expressions): self
    {
        return new self("AT LEAST {$count} OF [".self::join($expressions, ' ').']', list: true);
    }

    /** AT LEAST N% OF [ ... ] — a minimum percentage of alternatives. */
    public static function atLeastPercent(int $percent, iterable $expressions): self
    {
        return new self("AT LEAST {$percent}% OF [".self::join($expressions, ' ').']', list: true);
    }

    /** ALL OF [ ... ] — every alternative must match. */
    public static function allOf(iterable $expressions): self
    {
        return new self('ALL OF ['.self::join($expressions, ' ').']', list: true);
    }

    /* ---------------------------------------------------------------------
     | Boolean
     * ------------------------------------------------------------------- */

    public function and(string|self $other): self
    {
        return $this->binary('AND', $other);
    }

    public function or(string|self $other): self
    {
        return $this->binary('OR', $other);
    }

    public function andNot(string|self $other): self
    {
        return $this->binary('AND NOT', $other);
    }

    /* ---------------------------------------------------------------------
     | Proximity
     * ------------------------------------------------------------------- */

    /** THEN/N — ordered proximity: this before $other, within $gap extra positions. */
    public function then(int $gap, string|self $other): self
    {
        return $this->binary("THEN/{$gap}", $other);
    }

    /** NEAR/N — unordered proximity within $gap extra positions. */
    public function near(int $gap, string|self $other): self
    {
        return $this->binary("NEAR/{$gap}", $other);
    }

    /** WITHIN N — constrain the total width of the matched span. */
    public function within(int $width): self
    {
        return $this->unary(Kind::Within, ['width' => $width], " WITHIN {$width}");
    }

    /* ---------------------------------------------------------------------
     | Span relations
     * ------------------------------------------------------------------- */

    public function encloses(string|self $other): self
    {
        return $this->binary('ENCLOSES', $other);
    }

    public function notEncloses(string|self $other): self
    {
        return $this->binary('NOT ENCLOSES', $other);
    }

    public function enclosedBy(string|self $other): self
    {
        return $this->binary('ENCLOSED BY', $other);
    }

    public function notEnclosedBy(string|self $other): self
    {
        return $this->binary('NOT ENCLOSED BY', $other);
    }

    public function overlapping(string|self $other): self
    {
        return $this->binary('OVERLAPPING', $other);
    }

    public function notOverlapping(string|self $other): self
    {
        return $this->binary('NOT OVERLAPPING', $other);
    }

    public function before(string|self $other): self
    {
        return $this->binary('BEFORE', $other);
    }

    public function after(string|self $other): self
    {
        return $this->binary('AFTER', $other);
    }

    /* ---------------------------------------------------------------------
     | Positional filters
     * ------------------------------------------------------------------- */

    public function inFirstWords(int $words): self
    {
        return $this->unary(Kind::Position, ['mode' => 'FIRST', 'value' => $words, 'percent' => false], " IN FIRST {$words} WORDS");
    }

    public function inFirstPercent(int $percent): self
    {
        return $this->unary(Kind::Position, ['mode' => 'FIRST', 'value' => $percent, 'percent' => true], " IN FIRST {$percent}%");
    }

    public function inLastWords(int $words): self
    {
        return $this->unary(Kind::Position, ['mode' => 'LAST', 'value' => $words, 'percent' => false], " IN LAST {$words} WORDS");
    }

    public function inLastPercent(int $percent): self
    {
        return $this->unary(Kind::Position, ['mode' => 'LAST', 'value' => $percent, 'percent' => true], " IN LAST {$percent}%");
    }

    public function inMiddlePercent(int $percent): self
    {
        return $this->unary(Kind::Position, ['mode' => 'MIDDLE', 'value' => $percent, 'percent' => true], " IN MIDDLE {$percent}%");
    }

    public function inWords(int $low, int $high): self
    {
        return $this->unary(Kind::Position, ['mode' => 'WORDS', 'start' => $low, 'end' => $high], " IN WORDS {$low} TO {$high}");
    }

    /* ---------------------------------------------------------------------
     | Boost
     * ------------------------------------------------------------------- */

    public function boost(int|float $factor): self
    {
        if (!is_finite((float) $factor) || $factor < 0 || $factor > 10000) {
            throw new InvalidArgumentException('Boost factor must be finite and between 0 and 10000.');
        }

        return $this->unary(Kind::Boost, ['factor' => (float) self::number($factor)], '^'.self::number($factor));
    }

    /* ---------------------------------------------------------------------
     | Output
     * ------------------------------------------------------------------- */

    public function toTin(): string
    {
        return $this->expression;
    }

    public function __toString(): string
    {
        return $this->expression;
    }

    /** @param list<\TinQL\Ast\Kind> $kinds */
    private static function leaf(string $expression, array $kinds, ?string $text = null): self
    {
        $result = new self($expression);
        $node = $result->root;
        if (!in_array($node->kind, $kinds, true) || ($text !== null && ($node->data['text'] ?? null) !== $text)) {
            throw new InvalidArgumentException('Expected a single pattern or fuzzy term. Use raw() for expressions.');
        }
        return $result;
    }

    private function binary(string $operator, string|self $other): self
    {
        $expression = '('.$this->expression.") {$operator} (".self::wrap($other).')';
        $data = ['operator' => $operator];
        if (str_contains($operator, '/')) {
            [$name, $distance] = explode('/', $operator, 2);
            $data = ['operator' => $name, 'distance' => (int) $distance];
        }
        if (strlen($expression) > 65536 || !self::validNumbers($data)) {
            return new self($expression);
        }
        try {
            $right = $other instanceof self ? $other : new self($other);
        } catch (ParseException|LimitException) {
            // Preserve the full expression's error precedence and byte offsets.
            return new self($expression);
        }
        return self::compose($expression, Kind::Binary, $data, [$this, $right], [1, strlen($this->expression) + strlen($operator) + 5], max(($this->stats['parserDepth'] ?? 64) + 1, ($right->stats['parserDepth'] ?? 64) + 2));
    }

    /** @param array<string,int|float|string|bool> $data */
    private function unary(Kind $kind, array $data, string $suffix): self
    {
        $expression = '('.$this->expression.')'.$suffix;
        return self::compose($expression, $kind, $data, [$this], [1], ($this->stats['parserDepth'] ?? 64) + 1);
    }

    /** @param array<string,int|float|string|bool> $data @param list<self> $children @param list<int> $offsets */
    private static function compose(string $expression, Kind $kind, array $data, array $children, array $offsets, int $parserDepth): self
    {
        $stats = ['nodes' => 1, 'parserNodes' => 1, 'astDepth' => 1, 'parserDepth' => $parserDepth, 'hasMatchAll' => false];
        foreach ($children as $child) {
            $stats['nodes'] += $child->stats['nodes'];
            $stats['parserNodes'] += $child->stats['parserNodes'];
            $stats['astDepth'] = max($stats['astDepth'], $child->stats['astDepth'] + 1);
            $stats['hasMatchAll'] = $stats['hasMatchAll'] || $child->stats['hasMatchAll'];
        }
        $span = in_array($kind, [Kind::Position, Kind::Within], true) || ($kind === Kind::Binary && !in_array($data['operator'], ['AND', 'OR', 'AND NOT'], true));
        if (strlen($expression) > 65536 || $parserDepth > 64 || $stats['astDepth'] > 64 || $stats['nodes'] > 4096 || $stats['parserNodes'] > 4096 || !self::validNumbers($data) || ($span && $stats['hasMatchAll'])) {
            return new self($expression);
        }
        $placements = [];
        foreach ($children as $i => $child) {
            $placements[] = [$child->root, $child->placements, $offsets[$i]];
        }
        $root = new Node($kind, $data, array_map(static fn (self $child): Node => $child->root, $children), $children[0]->root->offset() + $offsets[0]);
        return new self($expression, $root, $stats, $placements);
    }

    private static function validNumbers(array $data): bool
    {
        foreach ($data as $value) {
            if (is_int($value) && ($value < 0 || $value > 4294967295)) {
                return false;
            }
        }
        return true;
    }

    /** Materialize source offsets once, rather than copying each growing tree. */
    private static function materialize(Node $node, array $placements, int $offset): Node
    {
        $children = [];
        if ($placements !== []) {
            foreach ($placements as [$child, $nested, $shift]) {
                $children[] = self::materialize($child, $nested, $offset + $shift);
            }
        } else {
            foreach ($node->children as $child) {
                $children[] = self::materialize($child, [], $offset);
            }
        }
        return new Node($node->kind, $node->data, $children, $node->offset() + $offset);
    }

    /** @return array{nodes:int, parserNodes:int, astDepth:int, parserDepth:?int, hasMatchAll:bool} */
    private static function describe(Node $root): array
    {
        if ($root->children === []) {
            return ['nodes' => 1, 'parserNodes' => 1, 'astDepth' => 1, 'parserDepth' => null, 'hasMatchAll' => $root->kind === Kind::MatchAll];
        }
        $stats = ['nodes' => 0, 'parserNodes' => 0, 'astDepth' => 0, 'parserDepth' => null, 'hasMatchAll' => false];
        $walk = static function (Node $node, int $depth) use (&$walk, &$stats): void {
            ++$stats['nodes'];
            $stats['parserNodes'] += $node->kind === Kind::Minimum ? 2 : 1;
            $stats['astDepth'] = max($stats['astDepth'], $depth);
            $stats['hasMatchAll'] = $stats['hasMatchAll'] || $node->kind === Kind::MatchAll;
            foreach ($node->children as $child) {
                $walk($child, $depth + 1);
            }
        };
        $walk($root, 1);
        return $stats;
    }

    private static function every(array $items, callable $test): bool
    {
        foreach ($items as $item) {
            if (!$test($item)) {
                return false;
            }
        }
        return true;
    }

    private static function flatLeaf(Node $node): bool
    {
        return in_array($node->kind, [Kind::Term, Kind::Wildcard, Kind::Fuzzy, Kind::Range, Kind::Regex, Kind::MatchAll], true)
            || ($node->kind === Kind::Phrase && self::every($node->children, static fn (Node $child): bool => in_array($child->kind, [Kind::Literal, Kind::Gap], true)));
    }

    /** Unknown raw layouts keep the original parser path rather than guessing. */
    private static function parserDepth(string $expression, Node $root, bool $list): ?int
    {
        $text = trim($expression);
        if (in_array($root->kind, [Kind::Term, Kind::Wildcard], true) && $text === $root->data['text']) {
            return 1;
        }
        if (($root->kind === Kind::MatchAll && $text === '*') || ($root->kind === Kind::Regex && self::groupStableRegex($text, $root)) || ($root->kind === Kind::Phrase && str_starts_with($text, '"') && self::flatLeaf($root))) {
            return 1;
        }
        if ($root->kind === Kind::Fuzzy && !str_contains($text, '(')) {
            return 1;
        }
        if ($list && self::every($root->children, self::flatLeaf(...))) {
            return 3;
        }
        return null;
    }

    /** Regex scanning must leave the enclosing builder parenthesis as a separate token. */
    private static function groupStableRegex(string $expression, Node $root): bool
    {
        $lexer = new \TinQL\Internal\Lexer('('.$expression.')');
        try {
            $open = $lexer->next();
            $keyword = $lexer->next();
            $pattern = $lexer->regex();
            $close = $lexer->next();
            $end = $lexer->next();
            return $open->type === '(' && $keyword->type === 'MATCHES'
                && $pattern->value === $root->data['pattern']
                && $close->type === ')' && $end->type === 'EOF';
        } catch (\TinQL\Exception\ParseException) {
            return false;
        }
    }

    private static function wrap(string|self $expression): string
    {
        if (is_string($expression)) {
            \TinQL\Internal\TermEscaper::checkLength($expression);
        }
        return $expression instanceof self ? $expression->expression : $expression;
    }

    private static function listOperand(string|self $expression): string
    {
        $query = $expression instanceof self ? $expression->toQuery() : TinQL::parse(self::wrap($expression));
        $rewrite = function (\TinQL\Ast\Node $node) use (&$rewrite): \TinQL\Ast\Node {
            if ($node->kind === \TinQL\Ast\Kind::Term && \TinQL\Internal\Lexer::hasListComma($node->data['text'])) {
                return new \TinQL\Ast\Node(\TinQL\Ast\Kind::Phrase, ['slop' => 0], [new \TinQL\Ast\Node(\TinQL\Ast\Kind::Literal, ['text' => str_replace(['\\*', '\\?'], ['*', '?'], $node->data['text'])])]);
            }
            if (in_array($node->kind, [\TinQL\Ast\Kind::Fuzzy, \TinQL\Ast\Kind::Range], true)) {
                foreach (['text', 'lower', 'upper'] as $key) {
                    if (isset($node->data[$key]) && \TinQL\Internal\Lexer::hasListComma($node->data[$key])) {
                        throw new InvalidArgumentException('Comma-bearing fuzzy terms and range bounds cannot be embedded in alternatives.');
                    }
                }
            }
            return new \TinQL\Ast\Node($node->kind, $node->data, array_map($rewrite, $node->children));
        };
        return $rewrite($query->ast())->toString();
    }

    private static function join(iterable $expressions, string $glue): string
    {
        $parts = [];
        $bytes = 0;

        foreach ($expressions as $expression) {
            $parts[] = '('.self::listOperand($expression).')';
            $bytes += strlen($parts[array_key_last($parts)]) + strlen($glue);
            if (count($parts) > 4096 || $bytes > 65536) {
                throw new \TinQL\Exception\LimitException('Alternatives exceed query construction limits.');
            }
        }

        if ($parts === []) {
            throw new InvalidArgumentException('An alternatives list must contain at least one expression.');
        }

        return implode($glue, $parts);
    }

    private static function number(int|float $factor): string
    {
        return \TinQL\Internal\FloatLiteral::format((float) $factor);
    }
}
