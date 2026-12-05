<?php

declare(strict_types=1);

namespace TinQL\Internal;
use TinQL\Ast\{Kind, Node};
use TinQL\{Document, EvaluationOptions, Span};
use TinQL\Exception\LimitException;
final class Evaluator
{
    private int $operations = 0;
    public function __construct(private readonly Document $document, private readonly EvaluationOptions $options = new EvaluationOptions()) {}
    public function evaluate(Node $n, ?array $window = null): Result
    {
        $this->tick(); $d = $n->data; $c = $n->children;
        if ($n->kind === Kind::MatchAll) { return new Result(true); }
        if ($n->kind === Kind::Boost) { return $this->evaluate($c[0], $window); }
        if ($n->kind === Kind::Position) {
            $total = $this->document->positionCount;
            if ($d['mode'] === 'WORDS') { $lo = max(0, $d['start'] - 1); $hi = $d['end'] - 1; }
            else {
                $width = $d['percent'] ? (int) ceil($total * min(100, $d['value']) / 100) : $d['value'];
                [$lo, $hi] = match ($d['mode']) { 'FIRST' => [0, $width - 1], 'LAST' => [max(0, $total - $width), $total - 1], 'MIDDLE' => [(int) ceil($total * (100 - min(100, $d['value'])) / 200), (int) floor($total * (100 + min(100, $d['value'])) / 200) - 1] };
            }
            if ($window !== null) { $lo = max($lo, $window[0]); $hi = min($hi, $window[1]); }
            if ($hi < $lo) { return new Result(false); }
            return $this->evaluate($c[0], [$lo, $hi]);
        }
        if ($n->kind === Kind::Within) {
            $r = $this->evaluate($c[0], $window); return $this->result(array_filter($r->spans, fn (Span $s): bool => $s->width() <= $d['width']));
        }
        if ($n->kind === Kind::Phrase) { return $this->phrase($n, $window); }
        if ($n->kind === Kind::Alternatives || $n->kind === Kind::Minimum) {
            $count = 0; $spans = [];
            foreach ($c as $child) { $r = $this->evaluate($child, $window); if ($r->matched) { ++$count; $this->append($spans, $r->spans); } }
            $needed = $n->kind === Kind::Alternatives ? 1 : match ($d['mode']) { 'ALL' => count($c), 'PERCENT' => (int) ceil(count($c) * $d['value'] / 100), default => $d['value'] };
            if ($count < $needed) { return new Result(false); }
            if ($needed === 0) { return new Result(true); }
            if ($needed === 1) { return new Result(true, $this->unique($spans)); }
            return new Result(true, $this->minimumSpans($c, $needed, $window));
        }
        if ($n->kind === Kind::Binary) {
            $a = $this->evaluate($c[0], $window); $b = $this->evaluate($c[1], $window); $op = $d['operator'];
            if ($op === 'OR') { return new Result($a->matched || $b->matched, $this->unique(array_merge($a->spans, $b->spans))); }
            if ($op === 'AND') {
                if (!$a->matched || !$b->matched) { return new Result(false); }
                if (!$a->spans || !$b->spans) { return new Result(true, $a->spans ?: $b->spans); }
                return $this->result($this->combine($a->spans, $b->spans));
            }
            if ($op === 'AND NOT') { return $a->matched && !$b->matched ? $a : new Result(false); }
            $spans = [];
            if ($op === 'THEN' || $op === 'NEAR') {
                foreach ($a->spans as $left) {
                    foreach ($b->spans as $right) {
                        $this->tick();
                        $gap = $right->startPos - $left->endPos - 1;
                        $reverse = $left->startPos - $right->endPos - 1;
                        if (($gap >= 0 && $gap <= $d['distance']) || ($op === 'NEAR' && $reverse >= 0 && $reverse <= $d['distance'])) { $this->append($spans, [Span::cover($left, $right)]); }
                    }
                }
                return $this->result($spans);
            }
            $negated = str_starts_with($op, 'NOT '); $relation = $negated ? substr($op, 4) : $op;
            foreach ($a->spans as $left) {
                $found = false;
                foreach ($b->spans as $right) {
                    $this->tick();
                    $found = match ($relation) {
                        'ENCLOSES' => $left->startPos <= $right->startPos && $left->endPos >= $right->endPos,
                        'ENCLOSED BY' => $right->startPos <= $left->startPos && $right->endPos >= $left->endPos,
                        'OVERLAPPING' => $left->startPos <= $right->endPos && $right->startPos <= $left->endPos,
                        'BEFORE' => $left->startPos < $right->startPos,
                        'AFTER' => $left->startPos > $right->startPos,
                    };
                    if ($found) { break; }
                }
                if ($found !== $negated) { $this->append($spans, [$left]); }
            }
            return $this->result($spans);
        }
        $spans = [];
        if ($n->kind === Kind::Term) {
            foreach ($this->document->occurrences($d['text']) as $token) { $this->tick(); $this->append($spans, [Span::token($token)]); }
        } else {
            foreach ($this->document->dictionary() as $term => $tokens) {
                $this->tick(); $term = (string) $term;
                $match = match ($n->kind) {
                    Kind::Regex => Regex::matches($d['pattern'], $term),
                    Kind::Fuzzy => Fuzzy::matches($d['text'], $term, $d['prefix'], $d['distance']),
                    Kind::Range => ($d['lower'] === null || strcmp($term, $d['lower']) >= 0) && ($d['upper'] === null || strcmp($term, $d['upper']) <= 0),
                    default => throw new \LogicException('Unexpected compiled node ' . $n->kind->value),
                };
                if ($match) { foreach ($tokens as $token) { $this->tick(); $this->append($spans, [Span::token($token)]); } }
            }
        }
        if ($window !== null) { $spans = array_filter($spans, fn (Span $s): bool => $s->startPos >= $window[0] && $s->endPos <= $window[1]); }
        return $this->result($spans);
    }
    private function phrase(Node $n, ?array $window): Result
    {
        $stages = []; $gap = 0;
        foreach ($n->children as $child) {
            if ($child->kind === Kind::Gap) { ++$gap; continue; }
            $r = $this->evaluate($child, $window);
            if (!$r->spans) { return new Result(false); }
            $stages[] = [$r->spans, $gap]; $gap = 0;
        }
        if (!$stages) { return new Result(false); }
        $states = [];
        foreach ($stages[0][0] as $span) { $states[] = [$span, 0]; }
        for ($i = 1; $i < count($stages); ++$i) {
            $next = []; $seen = [];
            foreach ($states as [$left, $used]) {
                foreach ($stages[$i][0] as $right) {
                    $this->tick(); $extra = $right->startPos - $left->endPos - 1 - $stages[$i][1];
                    if ($extra < 0 || $used + $extra > $n->data['slop']) { continue; }
                    $span = Span::cover($left, $right); $key = $span->startPos . ':' . $span->endPos . ':' . ($used + $extra);
                    if (!isset($seen[$key])) { $seen[$key] = true; $next[] = [$span, $used + $extra]; }
                    if (count($next) > $this->options->maxSpans) { throw new LimitException('Phrase expansion limit exceeded.'); }
                }
            }
            $states = $next;
        }
        return $this->result(array_map(static fn (array $state): Span => $state[0], $states));
    }
    private function combine(array $left, array $right): array
    {
        $spans = [];
        foreach ($left as $a) {
            foreach ($right as $b) { $this->tick(); $this->append($spans, [Span::cover($a, $b)]); }
        }
        return $this->unique($spans);
    }
    private function minimumSpans(array $children, int $needed, ?array $window): array
    {
        $states = [0 => [null]];
        foreach ($children as $child) {
            $r = $this->evaluate($child, $window);
            if (!$r->matched) { continue; }
            for ($k = min($needed, count($states)); $k >= 1; --$k) {
                if (!isset($states[$k - 1])) { continue; }
                $next = $states[$k] ?? [];
                foreach ($states[$k - 1] as $a) {
                    foreach ($r->spans ?: [null] as $b) {
                        $this->tick();
                        $next[] = $a === null ? $b : ($b === null ? $a : Span::cover($a, $b));
                        if (count($next) > $this->options->maxSpans) { throw new LimitException('Minimum-match expansion limit exceeded.'); }
                    }
                }
                $unique = [];
                foreach ($next as $span) { $unique[$span === null ? 'null' : $span->startPos . ':' . $span->endPos] = $span; }
                $states[$k] = array_values($unique);
            }
        }
        return $this->unique(array_values(array_filter($states[$needed] ?? [], static fn (?Span $s): bool => $s !== null)));
    }
    private function tick(): void { if (++$this->operations > $this->options->maxOperations) { throw new LimitException('Evaluation operation limit exceeded.'); } }
    private function append(array &$target, array $spans): void
    {
        if (count($target) + count($spans) > $this->options->maxSpans) { throw new LimitException('Span expansion limit exceeded.'); }
        array_push($target, ...$spans);
    }
    private function result(array $spans): Result { $spans = $this->unique($spans); return new Result((bool) $spans, $spans); }
    private function unique(array $spans): array
    {
        $result = [];
        foreach ($spans as $s) { $result[$s->startPos . ':' . $s->endPos] = $s; }
        if (count($result) > $this->options->maxSpans) { throw new LimitException('Span expansion limit exceeded.'); }
        $result = array_values($result); usort($result, static fn (Span $a, Span $b): int => [$a->startPos, $a->endPos] <=> [$b->startPos, $b->endPos]); return $result;
    }
}
