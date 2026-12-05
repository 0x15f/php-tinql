<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\{Kind, Node};
use TinQL\Exception\{ErrorKind, ParseException};

/** Lowers literals to token-aligned immutable runtime nodes once per analyzer configuration. */
final class Compiler
{
    private readonly Analyzer $patterns;
    public function __construct(private readonly Analyzer $analyzer)
    {
        $this->patterns = $analyzer->options->stemmer === null ? $analyzer : new Analyzer($analyzer->options->withoutStemming());
    }
    public function compile(Node $n): Node
    {
        $d = $n->data;
        if ($n->kind === Kind::Regex) {
            return new Node(Kind::Regex, ['pattern' => Regex::compile($d['pattern'])]);
        }
        if ($n->kind === Kind::Range) {
            $data = [];
            foreach (['lower', 'upper'] as $side) {
                $raw = $d[$side];
                if ($raw === '*') {
                    $data[$side] = null;
                    continue;
                }
                $result = $this->patterns->analyze(str_replace(['\\*', '\\?'], ['*', '?'], $raw));
                if ($result['altered'] || count($result['tokens']) !== 1) {
                    throw new ParseException(ErrorKind::Expected, $n->offset(), 'range bound must analyze to one unaltered token');
                }
                $data[$side] = $result['tokens'][0]->term;
            }
            return new Node(Kind::Range, $data);
        }
        if (in_array($n->kind, [Kind::Term, Kind::Literal, Kind::Fuzzy], true)) {
            $raw = $n->kind === Kind::Literal ? $d['text'] : str_replace(['\\*', '\\?'], ['*', '?'], $d['text']);
            $result = ($n->kind === Kind::Fuzzy ? $this->patterns : $this->analyzer)->analyze($raw);
            $tokens = $result['tokens'];
            $children = [];
            $last = null;
            if ($n->kind === Kind::Fuzzy && $result['altered']) {
                throw new ParseException(ErrorKind::Expected, $n->offset(), 'unaltered fuzzy term');
            }
            foreach ($tokens as $i => $token) {
                if ($last !== null) {
                    for ($g = $last + 1; $g < $token->position; ++$g) {
                        $children[] = new Node(Kind::Gap);
                    }
                }
                $last = $token->position;
                $children[] = $n->kind === Kind::Fuzzy && $i === count($tokens) - 1 ? new Node(Kind::Fuzzy, ['text' => $token->term, 'prefix' => min($d['prefix'], mb_strlen($token->term, 'UTF-8')), 'distance' => $d['distance']]) : new Node(Kind::Term, ['text' => $token->term]);
            }
            return count($children) === 1 ? $children[0] : new Node(Kind::Phrase, ['slop' => 0], $children);
        }
        if ($n->kind === Kind::Wildcard) {
            return $this->wildcard($d['text']);
        }
        $children = array_map($this->compile(...), $n->children);
        if ($n->kind === Kind::Phrase) {
            // Split literals may occupy multiple positions within their phrase slot.
            $flat = [];
            foreach ($children as $child) {
                if ($child->kind === Kind::Phrase && $child->data['slop'] === 0) {
                    array_push($flat, ...$child->children);
                } else {
                    $flat[] = $child;
                }
            }
            while ($flat && $flat[0]->kind === Kind::Gap) {
                array_shift($flat);
            }
            while ($flat && $flat[count($flat) - 1]->kind === Kind::Gap) {
                array_pop($flat);
            }
            return count($flat) === 1 ? $flat[0] : new Node($n->kind, $d, $flat);
        }
        if (count($children) === 1 && ($n->kind === Kind::Alternatives || ($n->kind === Kind::Minimum && ($d['mode'] === 'ALL' || ($d['mode'] === 'COUNT' && $d['value'] === 1) || ($d['mode'] === 'PERCENT' && $d['value'] > 0 && $d['value'] <= 100))))) {
            return $children[0];
        }
        return new Node($n->kind, $d, $children);
    }
    private function wildcard(string $raw): Node
    {
        $fragments = [];
        $literal = '';
        $hasLiteral = false;
        for ($i = 0, $length = strlen($raw); $i < $length; ++$i) {
            $char = $raw[$i];
            if ($char === '\\' && isset($raw[$i + 1]) && str_contains('*?', $raw[$i + 1])) {
                $literal .= $raw[++$i];
                continue;
            }
            if ($char === '*' || $char === '?') {
                $fragments[] = ['literal', $literal];
                $literal = '';
                $fragments[] = ['wildcard', $char === '*' ? '.*' : '.'];
            } else {
                $literal .= $char;
            }
        }
        $fragments[] = ['literal', $literal];
        $slots = [];
        $literals = [];
        $pending = '';
        foreach ($fragments as [$type, $value]) {
            if ($type === 'wildcard') {
                $pending .= $value;
                continue;
            }
            $analysis = $this->patterns->analyze($value);
            if ($analysis['altered']) {
                throw new ParseException(ErrorKind::Expected, 0, 'unaltered wildcard literal');
            }
            $tokens = $analysis['tokens'];
            if (!$tokens) {
                continue;
            }
            $hasLiteral = true;
            $first = array_shift($tokens);
            if ($slots && $pending !== '') {
                $last = count($slots) - 1;
                $slots[$last] .= $pending . preg_quote($first->term, '#');
                $literals[$last] = null;
            } else {
                $slots[] = $pending . preg_quote($first->term, '#');
                $literals[] = $pending === '' ? $first->term : null;
            }
            $pending = '';
            $position = $first->position;
            foreach ($tokens as $token) {
                for ($gap = $position + 1; $gap < $token->position; ++$gap) {
                    $slots[] = null;
                    $literals[] = null;
                }
                $slots[] = preg_quote($token->term, '#');
                $literals[] = $token->term;
                $position = $token->position;
            }
        }
        if (!$hasLiteral) {
            return new Node(Kind::Phrase, ['slop' => 0]);
        }
        $slots[count($slots) - 1] .= $pending;
        if ($pending !== '') {
            $literals[count($slots) - 1] = null;
        }
        $children = [];
        foreach ($slots as $index => $pattern) {
            if ($pattern === null) {
                $children[] = new Node(Kind::Gap);
                continue;
            }
            if ($literals[$index] !== null) {
                $children[] = new Node(Kind::Term, ['text' => $literals[$index]]);
                continue;
            }
            $children[] = new Node(Kind::Regex, ['pattern' => '#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)\A(?:' . $pattern . ')\z#uD']);
        }
        return count($children) === 1 ? $children[0] : new Node(Kind::Phrase, ['slop' => 0], $children);
    }
}
