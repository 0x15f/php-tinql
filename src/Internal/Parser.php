<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\{Node, Kind};
use TinQL\{ParserOptions};
use TinQL\Exception\{ParseException, ErrorKind, LimitException};

final class Parser
{
    private Lexer $lexer;
    private Lexeme $current;
    private int $lastEnd = 0;
    private int $nodes = 0;
    private int $depth = 0;
    private int $postfixCeiling = 9;
    public function __construct(string $input, private readonly ParserOptions $options = new ParserOptions(), private readonly int $base = 0)
    {
        if (strlen($input) > $options->maxQueryBytes) {
            throw new LimitException('Query byte limit exceeded.');
        }
        if (!mb_check_encoding($input, 'UTF-8')) {
            throw new ParseException(ErrorKind::Expected, $base, 'valid UTF-8');
        }
        $this->lexer = new Lexer($input, $base);
        $this->current = $this->lexer->next();
    }
    public function parse(): Node
    {
        $node = $this->current->type === 'EOF' ? $this->node(Kind::Alternatives, offset: $this->current->start) : $this->expression();
        $this->expect('EOF');
        $this->validate($node);
        return $node;
    }
    private function expression(int $min = 1, bool $implicit = true): Node
    {
        if (++$this->depth > $this->options->maxDepth) {
            throw new LimitException('Parser depth limit exceeded.');
        }
        $left = $this->primary();
        while (true) {
            $type = $this->current->type;
            if ($type === '^' && $min <= 8) {
                if ($this->postfixCeiling <= 8) {
                    $this->fail('parentheses before another boost');
                }
                $this->postfixCeiling = 8;
                if ($this->current->start !== $this->lastEnd) {
                    $this->fail('boost attached to expression');
                }
                $caret = $this->advance();
                $at = $this->current->start;
                if ($at !== $caret->end) {
                    $this->fail('number attached to ^');
                }
                $raw = $this->expect('TERM')->value;
                if (!preg_match('/^(?:\d+(?:\.\d*)?|\.\d+)(?:[eE][+-]?\d+)?$/D', $raw) || !is_finite((float) $raw) || (float) $raw > 10000) {
                    throw new ParseException(ErrorKind::BoostOutOfRange, $at, 'finite boost in [0, 10000]');
                }
                $left = $this->node(Kind::Boost, ['factor' => (float) $raw], [$left]);
                continue;
            }
            if ($type === 'WITHIN' && $min <= 7) {
                if ($this->postfixCeiling <= 7) {
                    $this->fail('parentheses before WITHIN');
                }
                $this->postfixCeiling = 7;
                $this->advance();
                $left = $this->node(Kind::Within, ['width' => $this->number()], [$left]);
                continue;
            }
            if ($type === 'IN' && $min <= 4) {
                if ($this->postfixCeiling <= 4) {
                    $this->fail('parentheses before another positional filter');
                }
                $this->postfixCeiling = 4;
                $this->advance();
                $mode = $this->expect('TERM')->value;
                if ($mode === 'WORDS') {
                    $a = $this->number();
                    $this->expect('TO');
                    $b = $this->number();
                    $data = ['mode' => 'WORDS', 'start' => $a, 'end' => $b];
                } else {
                    if (!in_array($mode, ['FIRST', 'LAST', 'MIDDLE'], true)) {
                        $this->fail('FIRST, LAST, MIDDLE or WORDS');
                    }
                    $raw = $this->expect('TERM');
                    $percent = str_ends_with($raw->value, '%');
                    $value = $this->uint($percent ? substr($raw->value, 0, -1) : $raw->value, $raw->start);
                    if (!$percent) {
                        if ($mode === 'MIDDLE') {
                            $this->fail('percentage for MIDDLE');
                        }
                        $this->word('WORDS');
                    }
                    $data = ['mode' => $mode, 'value' => $value, 'percent' => $percent];
                }
                $left = $this->node(Kind::Position, $data, [$left]);
                continue;
            }
            $prec = match ($type) {
                'OR' => 1, 'AND' => 2, 'NOT', 'ENCLOSES', 'ENCLOSED', 'OVERLAPPING', 'BEFORE', 'AFTER' => 5, 'THEN', 'NEAR' => 6, default => 0
            };
            $isImplicit = false;
            if ($type === 'AND' && (clone $this->lexer)->next()->type === 'NOT') {
                $prec = 3;
            }
            if ($prec === 0 && $implicit && $this->startsPrimary()) {
                if (str_starts_with($this->current->value, ':')) {
                    $this->fail('explicit operator before colon-prefixed term');
                }
                $type = $this->options->implicitOperator;
                $prec = $type === 'OR' ? 1 : 2;
                $isImplicit = true;
            }
            if ($prec > 0 && $prec >= $this->postfixCeiling) {
                $this->fail('parentheses around a postfix expression used by this operator');
            }
            // AND NOT has its own precedence. Consume AND only once its actual precedence is known.
            if ($type === 'AND' && !$isImplicit && $prec >= $min) {
                $this->advance();
                if ($this->current->type === 'NOT') {
                    $type = 'AND NOT';
                    $prec = 3;
                    $this->advance();
                }
                $right = $this->expression($prec + 1, $implicit);
                $left = $this->node(Kind::Binary, ['operator' => $type], [$left, $right]);
                continue;
            }
            if ($prec < $min || $prec === 0) {
                break;
            }
            $distance = null;
            if (!$isImplicit) {
                $this->advance();
                if ($type === 'NOT') {
                    $type = 'NOT ' . $this->current->type;
                    if (!in_array($this->current->type, ['ENCLOSES', 'ENCLOSED', 'OVERLAPPING'], true)) {
                        $this->fail('span relation after NOT');
                    }
                    $this->advance();
                }
                if (str_ends_with($type, 'ENCLOSED')) {
                    $this->word('BY');
                    $type .= ' BY';
                }
                if (in_array($type, ['THEN', 'NEAR'], true)) {
                    $raw = $this->expect('TERM');
                    if (!str_starts_with($raw->value, '/')) {
                        throw new ParseException(ErrorKind::Expected, $raw->start, '/distance');
                    }
                    $distance = $this->uint(substr($raw->value, 1), $raw->start + 1);
                }
            }
            $right = $this->expression($prec + 1, $implicit);
            $data = ['operator' => $type];
            if ($distance !== null) {
                $data['distance'] = $distance;
            }
            $left = $this->node(Kind::Binary, $data, [$left, $right]);
        }
        --$this->depth;
        return $left;
    }
    private function primary(): Node
    {
        $this->postfixCeiling = 9;
        $t = $this->current;
        if ($t->type === '(') {
            $this->advance();
            $n = $this->expression();
            $this->expect(')');
            $this->postfixCeiling = 9;
            return $n;
        }
        if ($t->type === '[') {
            return $this->alternatives();
        }
        if (in_array($t->type, ['ALL', 'AT'], true)) {
            $this->advance();
            $data = ['mode' => 'ALL'];
            if ($t->type === 'AT') {
                $this->word('LEAST');
                $v = $this->expect('TERM');
                $percent = str_ends_with($v->value, '%');
                $data = ['mode' => $percent ? 'PERCENT' : 'COUNT', 'value' => $this->uint($percent ? substr($v->value, 0, -1) : $v->value, $v->start)];
            }
            $this->word('OF');
            $list = $this->alternatives();
            return $this->node(Kind::Minimum, $data, $list->children, $t->start);
        }
        if ($t->type === 'MATCHES') {
            $regex = $this->lexer->regex();
            if ($regex->value === '') {
                $this->fail('regex pattern');
            }
            Regex::compile($regex->value, $regex->start);
            $this->lastEnd = $regex->end;
            $this->current = $this->lexer->next();
            return $this->node(Kind::Regex, ['pattern' => $regex->value], offset: $regex->start);
        }
        if ($t->type === 'PHRASE') {
            $this->advance();
            $elements = $this->phrase($t);
            $slop = 0;
            if ($this->current->type === '~' && $this->current->start === $this->lastEnd) {
                $this->advance();
                $slop = $this->number();
            }
            return $this->node(Kind::Phrase, ['slop' => $slop], $elements, $t->start);
        }
        if ($t->type === 'CONTAINS') {
            $this->advance();
            $t = $this->current;
        }
        if ($t->type !== 'TERM') {
            $this->fail('term, phrase or group');
        }
        $this->advance();
        $value = $t->value;
        if ($this->current->type === 'TO') {
            $this->advance();
            $end = $this->expect('TERM');
            foreach ([$t, $end] as $bound) {
                if ($bound->value !== '*' && preg_match('/(?<!\\\\)[*?]/', $bound->value)) {
                    throw new ParseException(ErrorKind::WildcardInRangeBound, $bound->start, 'plain range bound or *');
                }
            }
            return $this->node(Kind::Range, ['lower' => $value, 'upper' => $end->value], offset: $t->start);
        }
        if ($this->current->type === '~' && $this->current->start === $this->lastEnd) {
            $this->advance();
            $arg = $this->expect('TERM');
            $parts = explode(':', $arg->value);
            if (count($parts) > 2) {
                throw new ParseException(ErrorKind::Expected, $arg->start, 'distance or prefix:distance');
            }
            $prefix = count($parts) === 2 ? $this->uint($parts[0], $arg->start) : 1;
            $distance = $this->uint($parts[count($parts) - 1], $arg->start);
            return $this->node(Kind::Fuzzy, ['text' => $value, 'prefix' => $prefix, 'distance' => $distance], offset: $t->start);
        }
        if ($value === '*') {
            return $this->node(Kind::MatchAll, offset: $t->start);
        }
        return $this->node(preg_match('/(?<!\\\\)[*?]/', $value) ? Kind::Wildcard : Kind::Term, ['text' => $value], offset: $t->start);
    }
    private function alternatives(): Node
    {
        $at = $this->expect('[')->start;
        $items = [];
        while ($this->current->type !== ']') {
            if ($this->current->type === 'EOF') {
                $this->fail('closing ]');
            }
            $item = $this->expression(1, false);
            if ($item->kind === Kind::Term && Lexer::hasListComma($item->data['text'])) {
                $parts = Lexer::splitListTerm($item->data['text']);
                if ($parts !== []) {
                    --$this->nodes;
                    foreach ($parts as [$text, $offset]) {
                        $items[] = $this->node(Kind::Term, ['text' => $text], offset: $item->offset() + $offset);
                    }
                } else {
                    $items[] = $item;
                }
            } else {
                $items[] = $item;
            }
            if ($this->current->type === ',') {
                $this->advance();
            }
        }
        $this->expect(']');
        $this->postfixCeiling = 9;
        if (!$items) {
            throw new ParseException(ErrorKind::EmptyAlternatives, $at, 'nonempty alternatives');
        }
        return $this->node(Kind::Alternatives, [], $items, $at);
    }
    private function flushPhrase(string &$literal, array &$items, int $offset): void
    {
        if ($literal !== '') {
            $items[] = $this->node(Kind::Literal, ['text' => $literal], offset: $offset);
            $literal = '';
        }
    }
    private function phrase(Lexeme $t): array
    {
        $s = $t->value;
        $n = strlen($s);
        $items = [];
        $literal = '';
        $literalStart = 0;
        $flush = function () use (&$literal, &$items, &$literalStart, $t): void {
            $this->flushPhrase($literal, $items, $t->start + 1 + $literalStart);
        };
        for ($i = 0; $i < $n;) {
            $c = $s[$i];
            if ($c === '\\') {
                if ($literal === '') {
                    $literalStart = $i;
                }
                ++$i;
                if ($i >= $n) {
                    $this->fail('escaped phrase character');
                }
                $literal .= $s[$i++];
                continue;
            }
            if (preg_match('/\G\s+/u', $s, $m, 0, $i)) {
                $flush();
                $i += strlen($m[0]);
                continue;
            }
            if ($c === '_') {
                $flush();
                $items[] = $this->node(Kind::Gap, offset: $t->start + 1 + $i);
                ++$i;
                continue;
            }
            if ($c === '[') {
                $flush();
                $begin = $i;
                $depth = 1;
                ++$i;
                while ($i < $n && $depth > 0) {
                    if ($s[$i] === '[') {
                        ++$depth;
                    }
                    if ($s[$i] === ']') {
                        --$depth;
                    }
                    if ($s[$i] === '"' || ($s[$i] === '\\' && ($s[$i + 1] ?? '') === '"')) {
                        throw new ParseException(ErrorKind::Expected, $t->start + 1 + $i, 'no quoted phrase inside phrase alternatives');
                    }
                    ++$i;
                }
                if ($depth) {
                    throw new ParseException(ErrorKind::Expected, $t->start + 1 + $i, 'closing ]');
                }
                $sub = new self(substr($s, $begin, $i - $begin), $this->options, $t->start + 1 + $begin);
                $items[] = $sub->parse();
                continue;
            }
            if ($c === ']') {
                throw new ParseException(ErrorKind::Expected, $t->start + 1 + $i, 'escaped ]');
            }
            if ($literal === '') {
                $literalStart = $i;
            }
            $literal .= $c;
            ++$i;
        }
        $flush();
        if (!$items) {
            throw new ParseException(ErrorKind::EmptyPhrase, $t->start, 'nonempty phrase');
        }
        return $items;
    }
    private function node(Kind $kind, array $data = [], array $children = [], ?int $offset = null): Node
    {
        if (++$this->nodes > $this->options->maxNodes) {
            throw new LimitException('AST node limit exceeded.');
        }
        return new Node($kind, $data, $children, $offset ?? (isset($children[0]) ? $children[0]->offset() : $this->current->start));
    }
    private function validate(Node $root): void
    {
        $count = 0;
        $walk = function (Node $n, int $depth, bool $span) use (&$walk, &$count): void {
            if (++$count > $this->options->maxNodes || $depth > $this->options->maxDepth) {
                throw new LimitException('AST size or depth limit exceeded.');
            }
            if ($span && $n->kind === Kind::MatchAll) {
                throw new ParseException(ErrorKind::Expected, $n->offset(), 'match-all is invalid in a span context');
            }
            $op = $n->data['operator'] ?? '';
            $context = $span || in_array($n->kind, [Kind::Position, Kind::Within, Kind::Phrase], true) || ($n->kind === Kind::Binary && !in_array($op, ['AND', 'OR', 'AND NOT'], true));
            foreach ($n->children as $child) {
                $walk($child, $depth + 1, $context);
            }
        };
        $walk($root, 1, false);
    }
    private function startsPrimary(): bool
    {
        return in_array($this->current->type, ['TERM', 'PHRASE', '(', '[', 'MATCHES', 'CONTAINS', 'AT', 'ALL'], true);
    }
    private function advance(): Lexeme
    {
        $old = $this->current;
        $this->lastEnd = $old->end;
        $this->current = $this->lexer->next();
        return $old;
    }
    private function expect(string $type): Lexeme
    {
        if ($this->current->type !== $type) {
            $this->fail($type);
        }
        return $this->advance();
    }
    private function word(string $word): void
    {
        if ($this->current->value !== $word) {
            $this->fail($word);
        }
        $this->advance();
    }
    private function number(): int
    {
        $t = $this->expect('TERM');
        return $this->uint($t->value, $t->start);
    }
    private function uint(string $v, int $offset): int
    {
        if (!preg_match('/^\d+$/D', $v)) {
            throw new ParseException(ErrorKind::Expected, $offset, 'unsigned integer');
        }
        $digits = ltrim($v, '0');
        if (strlen($digits) > 10 || (strlen($digits) === 10 && strcmp($digits, '4294967295') > 0)) {
            throw new ParseException(ErrorKind::NumberOutOfRange, $offset, 'u32 integer');
        }
        return (int) $v;
    }
    private function fail(string $expected): never
    {
        throw new ParseException(ErrorKind::Expected, $this->current->start, $expected);
    }
}
