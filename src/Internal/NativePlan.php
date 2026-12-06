<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\{Kind, Node};
use TinQL\{Document, Span};

/** Compiled, bounded plans for common rules. Other shapes retain the reference evaluator. */
final readonly class NativePlan
{
    private const ATOM = 0;
    private const ANY = 1;
    private const PHRASE = 2;
    private const THEN = 3;
    private const NEAR = 4;
    private const TERM = 0;
    private const REGEX = 1;
    private string $nativeMatch;
    private array $nativeSpans;
    private function __construct(array $native, private string $stream)
    {
        $this->nativeMatch = '~(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)(?:'.implode('|', $native).')~uD';
        $this->nativeSpans = array_map(static fn (string $body): string => '~(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)(?=('.$body.'))~uD', $native);
    }

    public static function compile(Node $root): ?self
    {
        $node = $root;
        $windows = [];
        $width = PHP_INT_MAX;
        while (in_array($node->kind, [Kind::Boost, Kind::Within, Kind::Position], true)) {
            if ($node->kind === Kind::Position) {
                $windows[] = $node->data;
            } elseif ($node->kind === Kind::Within) {
                $width = min($width, $node->data['width']);
            }
            $node = $node->children[0];
        }
        $operation = match ($node->kind) {
            Kind::Term, Kind::Regex => self::ATOM,
            Kind::Alternatives => self::ANY,
            Kind::Phrase => $node->data['slop'] === 0 ? self::PHRASE : -1,
            Kind::Binary => match ($node->data['operator']) {
                'THEN' => self::THEN, 'NEAR' => self::NEAR, default => -1
            },
            default => -1,
        };
        if ($operation < 0) {
            return null;
        }
        $children = $operation === self::ATOM ? [$node] : $node->children;
        if ($children === [] || count($children) > 32) {
            return null;
        }
        $atoms = [];
        $work = 0;
        foreach ($children as $child) {
            while ($child->kind === Kind::Boost) {
                $child = $child->children[0];
            }
            if ($child->kind === Kind::Term) {
                $atoms[] = [self::TERM, $child->data['text']];
            } elseif ($child->kind === Kind::Regex && self::linear($child->data['pattern'])) {
                $work += Regex::workUnits($child->data['pattern']);
                $atoms[] = [self::REGEX, $child->data['pattern']];
            } else {
                return null;
            }
        }
        $native = self::native($operation, $atoms, $windows, $width, $node->data['distance'] ?? 0);
        return $work <= 64 && $native !== [] ? self::create($native, $root->streamIdentity()) : null;
    }

    private static function create(array $bodies, string $stream): ?self
    {
        $plan = new self($bodies, $stream);
        // A valid TinQL tree can exceed native PCRE's program-size limits.
        // Compilation is optional: those trees keep the general evaluator.
        if (strlen($plan->nativeMatch) > 16384 || @preg_match($plan->nativeMatch, '') === false) {
            return null;
        }
        foreach ($plan->nativeSpans as $pattern) {
            if (@preg_match($pattern, '') === false) {
                return null;
            }
        }
        return $plan;
    }

    public static function membership(Node $root): ?self
    {
        $nodes = $work = 0;
        if (!self::bounded($root, $nodes, $work)) {
            return null;
        }
        $body = self::boolean($root);
        return $body === null ? null : self::create(['\\A(?=\x00\x00[\\x01-\\x40]\x00)'.$body], $root->streamIdentity());
    }

    private static function bounded(Node $node, int &$nodes, int &$work): bool
    {
        if (++$nodes > 32) {
            return false;
        }
        if ($node->kind === Kind::Regex) {
            if (!self::linear($node->data['pattern'])) {
                return false;
            }
            $work += Regex::workUnits($node->data['pattern']);
            if ($work > 64) {
                return false;
            }
        }
        foreach ($node->children as $child) {
            if (!self::bounded($child, $nodes, $work)) {
                return false;
            }
        }
        return true;
    }

    /** Zero-width document predicates; span boolean operators are kept separate. */
    private static function boolean(Node $node): ?string
    {
        if ($node->kind === Kind::Boost) {
            return self::boolean($node->children[0]);
        }
        if ($node->kind === Kind::MatchAll) {
            return '(?:)';
        }
        if ($node->kind === Kind::Binary && in_array($node->data['operator'], ['AND', 'OR', 'AND NOT'], true)) {
            $a = self::boolean($node->children[0]);
            $b = self::boolean($node->children[1]);
            if ($a === null || $b === null) {
                return null;
            }
            return match ($node->data['operator']) {
                'AND' => '(?:'.$a.$b.')',
                'OR' => '(?:'.$a.'|'.$b.')',
                'AND NOT' => '(?:'.$a.'(?!'.$b.'))',
            };
        }
        if ($node->kind === Kind::Alternatives || $node->kind === Kind::Minimum) {
            $count = count($node->children);
            $needed = $node->kind === Kind::Alternatives ? 1 : match ($node->data['mode']) {
                'ALL' => $count,
                'PERCENT' => (int) ceil($count * $node->data['value'] / 100),
                default => $node->data['value'],
            };
            if ($needed === 0) {
                return '(?:)';
            }
            if ($needed > $count) {
                return '(?!)';
            }
            if ($needed !== 1 && $needed !== $count) {
                return null;
            }
            $parts = [];
            foreach ($node->children as $child) {
                $part = self::boolean($child);
                if ($part === null) {
                    return null;
                }
                $parts[] = $part;
            }
            return '(?:'.implode($needed === 1 ? '|' : '', $parts).')';
        }
        $plan = self::compile($node);
        return $plan === null ? null : '(?=[\\s\\S]*?'.substr($plan->nativeMatch, strlen('~(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)'), -3).')';
    }

    /** Exactly generated syntax, with at most one unbounded repetition and no alternatives. */
    private static function linear(string $pattern): bool
    {
        if (strlen($pattern) > 2048) {
            return false;
        }
        $body = substr($pattern, strlen('#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)'), -3);
        $body = preg_replace('/\[(?:\\\\x\{[0-9a-f]+\}(?:-\\\\x\{[0-9a-f]+\})?)+\]/i', 'A', $body);
        if ($body === null) {
            return false;
        }
        $body = str_replace(['(?:', ')', '\\A', '\\z'], '', $body);
        return $body !== '' && strspn($body, 'A+*?') === strlen($body) && substr_count($body, '+') + substr_count($body, '*') + substr_count($body, '?') <= 1;
    }

    private static function native(int $operation, array $atoms, array $windows, int $width, int $distance): array
    {
        $lo = 0;
        $hi = 63;
        foreach ($windows as $data) {
            if ($data['mode'] === 'WORDS') {
                $lo = max($lo, $data['start'] - 1);
                $hi = min($hi, $data['end'] - 1);
            } elseif ($data['mode'] === 'FIRST' && !$data['percent']) {
                $hi = min($hi, $data['value'] - 1);
            } else {
                return [];
            }
        }
        if ($width < 1 || $hi < $lo || ($operation === self::PHRASE && count($atoms) > $width) || ($operation >= self::THEN && $width < 2)) {
            return ['(?!)'];
        }
        $header = '\x00\x00[\x{'.dechex($lo + 1).'}-\x{'.dechex($hi + 1).'}]\x00';
        $parts = [];
        foreach ($atoms as [$type, $value]) {
            if ($type === self::TERM) {
                if (str_contains($value, "\0")) {
                    return [];
                }
                $body = preg_quote($value, '~');
            } else {
                // A native atom must never consume a token separator. The
                // accepted generated grammar contains only positive hex sets.
                if (str_contains($value, '\x{0}')) {
                    return [];
                }
                $body = substr($value, strlen('#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)'), -3);
                $body = str_replace(['\A', '\z', '~'], ['(?<=\x00\x00[\x01-\x40]\x00)', '(?=\x00)', '\\~'], $body);
            }
            $parts[] = $header.'(?:'.$body.')(?=\x00)';
        }
        return match ($operation) {
            self::ATOM => [$parts[0]],
            self::ANY => ['(?:'.implode('|', $parts).')'],
            self::PHRASE => [implode('', $parts)],
            default => self::nativePairs($parts, min(64, $distance, $width - 2), $operation === self::NEAR),
        };
    }

    private static function nativePairs(array $parts, int $gap, bool $reverse): array
    {
        $middle = '(?:\x00\x00[\x01-\x40]\x00[^\x00]+){0,'.$gap.'}?';
        $patterns = [$parts[0].$middle.$parts[1]];
        if ($reverse) {
            $patterns[] = $parts[1].$middle.$parts[0];
        }
        return $patterns;
    }

    public function nativePattern(): string
    {
        return $this->nativeMatch;
    }

    public function accepts(Document $document): bool
    {
        // Subject admission proves the plan fits the default operation/span
        // budgets: <=64 dense tokens, <=1024 term bytes, <=32 atoms and <=64
        // logical regex units. Explicit limits retain the metered evaluator.
        return $document->searchStream !== null && Regex::nativeAvailable();
    }

    public function matches(Document $document): ?bool
    {
        $result = preg_match($this->nativeMatch, (string) $document->searchStream);
        if ($result === false) {
            return null;
        }
        return $result === 1;
    }

    /** @return list<Span> */
    public function spans(Document $document): ?array
    {
        $intervals = [];
        foreach ($this->nativeSpans as $pattern) {
            $count = preg_match_all($pattern, (string) $document->searchStream, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            if ($count === false) {
                return null;
            }
            foreach ($matches as $match) {
                [$text, $offset] = $match[1];
                $intervals[] = [$document->tokens[$document->streamStarts[$offset]], $document->tokens[$document->streamEnds[$offset + strlen($text)]]];
            }
        }
        usort($intervals, static fn (array $a, array $b): int => $b[0]->position <=> $a[0]->position ?: $a[1]->position <=> $b[1]->position);
        $out = [];
        $end = PHP_INT_MAX;
        foreach ($intervals as [$a, $b]) {
            if ($b->position < $end) {
                $out[] = new Span($a->position, $b->position, min($a->startOffset, $b->startOffset), max($a->endOffset, $b->endOffset), min($a->startByte, $b->startByte), max($a->endByte, $b->endByte), [$this->stream.':'.$a->position.':'.$b->position => true]);
                $end = $b->position;
            }
        }
        return array_reverse($out);
    }
}
