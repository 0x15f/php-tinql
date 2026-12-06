<?php

declare(strict_types=1);

namespace TinQL;

use InvalidArgumentException;
use Stringable;

use function implode;

/** Immutable fluent expressions. String operands are raw TinQL; use term() for user input. */
final class TinQuery implements Stringable
{
    private readonly Query $query;

    private function __construct(private readonly string $expression)
    {
        $this->query = TinQL::parse($expression);
    }

    /** Return an executable, already parsed query. */
    public function toQuery(): Query
    {
        return $this->query;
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
        return new self('['.self::join($expressions, ' ').']');
    }

    /** AT LEAST N OF [ ... ] — a minimum count of alternatives must match. */
    public static function atLeast(int $count, iterable $expressions): self
    {
        return new self("AT LEAST {$count} OF [".self::join($expressions, ' ').']');
    }

    /** AT LEAST N% OF [ ... ] — a minimum percentage of alternatives. */
    public static function atLeastPercent(int $percent, iterable $expressions): self
    {
        return new self("AT LEAST {$percent}% OF [".self::join($expressions, ' ').']');
    }

    /** ALL OF [ ... ] — every alternative must match. */
    public static function allOf(iterable $expressions): self
    {
        return new self('ALL OF ['.self::join($expressions, ' ').']');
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
        return new self('('.$this->expression.") WITHIN {$width}");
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
        return new self('('.$this->expression.") IN FIRST {$words} WORDS");
    }

    public function inFirstPercent(int $percent): self
    {
        return new self('('.$this->expression.") IN FIRST {$percent}%");
    }

    public function inLastWords(int $words): self
    {
        return new self('('.$this->expression.") IN LAST {$words} WORDS");
    }

    public function inLastPercent(int $percent): self
    {
        return new self('('.$this->expression.") IN LAST {$percent}%");
    }

    public function inMiddlePercent(int $percent): self
    {
        return new self('('.$this->expression.") IN MIDDLE {$percent}%");
    }

    public function inWords(int $low, int $high): self
    {
        return new self('('.$this->expression.") IN WORDS {$low} TO {$high}");
    }

    /* ---------------------------------------------------------------------
     | Boost
     * ------------------------------------------------------------------- */

    public function boost(int|float $factor): self
    {
        if (!is_finite((float) $factor) || $factor < 0 || $factor > 10000) {
            throw new InvalidArgumentException('Boost factor must be finite and between 0 and 10000.');
        }

        return new self('('.$this->expression.')^'.self::number($factor));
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
        $node = $result->query->ast();
        if (!in_array($node->kind, $kinds, true) || ($text !== null && ($node->data['text'] ?? null) !== $text)) {
            throw new InvalidArgumentException('Expected a single pattern or fuzzy term. Use raw() for expressions.');
        }
        return $result;
    }

    private function binary(string $operator, string|self $other): self
    {
        return new self('('.$this->expression.") {$operator} (".self::wrap($other).')');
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
        $query = $expression instanceof self ? $expression->query : TinQL::parse(self::wrap($expression));
        $rewrite = function (\TinQL\Ast\Node $node) use (&$rewrite): \TinQL\Ast\Node {
            if ($node->kind === \TinQL\Ast\Kind::Term && preg_match('/(?<![0-9]),|,(?![0-9])/', $node->data['text'])) {
                return new \TinQL\Ast\Node(\TinQL\Ast\Kind::Phrase, ['slop' => 0], [new \TinQL\Ast\Node(\TinQL\Ast\Kind::Literal, ['text' => str_replace(['\\*', '\\?'], ['*', '?'], $node->data['text'])])]);
            }
            if (in_array($node->kind, [\TinQL\Ast\Kind::Fuzzy, \TinQL\Ast\Kind::Range], true)) {
                foreach (['text', 'lower', 'upper'] as $key) {
                    if (isset($node->data[$key]) && preg_match('/(?<![0-9]),|,(?![0-9])/', $node->data[$key])) {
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
