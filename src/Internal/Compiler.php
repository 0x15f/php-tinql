<?php

declare(strict_types=1);

namespace TinQL\Internal;
use TinQL\Ast\{Kind, Node};
use TinQL\Exception\{ErrorKind, ParseException};
/** Lowers literals to token-aligned immutable runtime nodes once per analyzer configuration. */
final class Compiler
{
    public function __construct(private readonly Analyzer $analyzer) {}
    public function compile(Node $n): Node
    {
        $d = $n->data;
        if ($n->kind === Kind::Regex) { return new Node(Kind::Regex, ['pattern' => Regex::compile($d['pattern'])]); }
        if ($n->kind === Kind::Range) {
            $data = [];
            foreach (['lower', 'upper'] as $side) {
                $raw = $d[$side];
                if ($raw === '*') { $data[$side] = null; continue; }
                $result = $this->analyzer->analyze(str_replace(['\\*', '\\?'], ['*', '?'], $raw));
                if ($result['altered'] || count($result['tokens']) !== 1) { throw new ParseException(ErrorKind::Expected, $n->offset(), 'range bound must analyze to one unaltered token'); }
                $data[$side] = $result['tokens'][0]->term;
            }
            return new Node(Kind::Range, $data);
        }
        if (in_array($n->kind, [Kind::Term, Kind::Literal, Kind::Fuzzy], true)) {
            $raw = $n->kind === Kind::Literal ? $d['text'] : str_replace(['\\*', '\\?'], ['*', '?'], $d['text']);
            $result = $this->analyzer->analyze($raw); $tokens = $result['tokens']; $children = []; $last = null;
            if ($n->kind === Kind::Fuzzy && $result['altered']) { throw new ParseException(ErrorKind::Expected, $n->offset(), 'unaltered fuzzy term'); }
            foreach ($tokens as $i => $token) {
                if ($last !== null) { for ($g = $last + 1; $g < $token->position; ++$g) { $children[] = new Node(Kind::Gap); } }
                $last = $token->position;
                $children[] = $n->kind === Kind::Fuzzy && $i === count($tokens) - 1 ? new Node(Kind::Fuzzy, ['text' => $token->term, 'prefix' => $d['prefix'], 'distance' => $d['distance']]) : new Node(Kind::Term, ['text' => $token->term]);
            }
            return count($children) === 1 ? $children[0] : new Node(Kind::Phrase, ['slop' => 0], $children);
        }
        if ($n->kind === Kind::Wildcard) { return $this->wildcard($d['text']); }
        $children = array_map($this->compile(...), $n->children);
        if ($n->kind === Kind::Phrase) {
            // Split literals may occupy multiple positions within their phrase slot.
            $flat = [];
            foreach ($children as $child) {
                if ($child->kind === Kind::Phrase && $child->data['slop'] === 0) { array_push($flat, ...$child->children); }
                else { $flat[] = $child; }
            }
            return new Node($n->kind, $d, $flat);
        }
        return new Node($n->kind, $d, $children);
    }
    private function wildcard(string $raw): Node
    {
        // Keep wildcard placeholders inside a lexical word; tokenization determines boundary slots.
        $stars = 'tinqlwildstarplaceholder'; $questions = 'tinqlwildquestionplaceholder';
        while (str_contains($raw, $stars) || str_contains($raw, $questions)) { $stars .= 'x'; $questions .= 'x'; }
        $masked = ''; $n = strlen($raw);
        for ($i = 0; $i < $n; ++$i) {
            if ($raw[$i] === '\\' && isset($raw[$i + 1]) && str_contains('*?', $raw[$i + 1])) { $masked .= $raw[++$i]; continue; }
            $masked .= match ($raw[$i]) { '*' => $stars, '?' => $questions, default => $raw[$i] };
        }
        // Wildcards are not meaningful with an empty analyzable literal.
        $literal = preg_replace('/(?<!\\\\)[*?]/', '', $raw);
        $literalAnalysis = $this->analyzer->analyze($literal);
        if ($literalAnalysis['altered']) { throw new ParseException(ErrorKind::Expected, 0, 'unaltered wildcard literal'); }
        if (!$literalAnalysis['tokens']) { return new Node(Kind::Phrase, ['slop' => 0]); }
        // Stemming a placeholder changes its spelling, so mask with a nonstemming analyzer.
        $o = $this->analyzer->options;
        $plain = new Analyzer(new \TinQL\TokenizerOptions($o->caseFold, $o->accentFold, max($o->maxTokenBytes, strlen($masked)), $o->longTokenPolicy, preservePositionGaps: $o->preservePositionGaps, emoji: $o->emoji));
        $result = $plain->analyze($masked); $children = []; $last = null;
        foreach ($result['tokens'] as $token) {
            $term = $token->term; $without = str_replace([$stars, $questions], '', $term);
            if (strlen($without) > $o->maxTokenBytes) { throw new ParseException(ErrorKind::Expected, 0, 'unaltered wildcard literal'); }
            if ($last !== null) { for ($g = $last + 1; $g < $token->position; ++$g) { $children[] = new Node(Kind::Gap); } }
            $last = $token->position;
            $pieces = preg_split('/(' . $stars . '|' . $questions . ')/', $term, -1, PREG_SPLIT_DELIM_CAPTURE);
            $pattern = '';
            foreach ($pieces as $piece) {
                $pattern .= $piece === $stars ? '.*' : ($piece === $questions ? '.' : preg_quote($this->analyzer->normalize($piece), '#'));
            }
            $children[] = new Node(Kind::Regex, ['pattern' => '#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)\A(?:' . $pattern . ')\z#uD']);
        }
        return count($children) === 1 ? $children[0] : new Node(Kind::Phrase, ['slop' => 0], $children);
    }
}
