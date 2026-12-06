<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Ast\{Kind, Node};

final class Printer
{
    public function print(Node $n, int $parent = 0, bool $inList = false): string
    {
        $d = $n->data;
        $c = $n->children;
        $p = $this->precedence($n);
        $childInList = $inList && $p >= $parent;
        $s = match ($n->kind) {
            Kind::Term, Kind::Wildcard => $d['text'],
            Kind::Literal => $this->literal($d['text']),
            Kind::Gap => '_',
            Kind::MatchAll => '*',
            Kind::Regex => 'MATCHES ' . $d['pattern'],
            Kind::Fuzzy => $d['text'] . '~' . ($d['prefix'] === 1 ? '' : $d['prefix'] . ':') . $d['distance'],
            Kind::Range => $d['lower'] . ' TO ' . $d['upper'],
            Kind::Alternatives => $c === [] ? '' : '[' . implode(' ', array_map(fn (Node $x): string => $this->print($x, 0, true), $c)) . ']',
            Kind::Minimum => ($d['mode'] === 'ALL' ? 'ALL OF ' : 'AT LEAST ' . $d['value'] . ($d['mode'] === 'PERCENT' ? '%' : '') . ' OF ') . '[' . implode(' ', array_map(fn (Node $x): string => $this->print($x, 0, true), $c)) . ']',
            Kind::Phrase => '"' . implode(' ', array_map(fn (Node $x): string => $this->print($x), $c)) . '"' . ($d['slop'] ? '~' . $d['slop'] : ''),
            Kind::Boost => ($c[0]->kind === Kind::Regex ? '(' . $this->print($c[0]) . ')' : $this->print($c[0], $p + 1, $childInList)) . '^' . $this->float($d['factor']),
            Kind::Within => $this->print($c[0], $p + 1, $childInList) . ' WITHIN ' . $d['width'],
            Kind::Position => $this->print($c[0], $p + 1, $childInList) . ' IN ' . $d['mode'] . ' ' . ($d['mode'] === 'WORDS' ? $d['start'] . ' TO ' . $d['end'] : $d['value'] . ($d['percent'] ? '%' : ' WORDS')),
            Kind::Binary => $this->print($c[0], $p, $childInList) . ' ' . $d['operator'] . (isset($d['distance']) ? '/' . $d['distance'] : '') . ' ' . $this->print($c[1], $p + 1, $childInList),
        };
        if ($inList && in_array($n->kind, [Kind::Term, Kind::Wildcard, Kind::Fuzzy, Kind::Range], true)) {
            foreach (['text', 'lower', 'upper'] as $key) {
                $value = $d[$key] ?? null;
                if (is_string($value) && preg_match('/(?<![0-9]),|,(?![0-9])/', $value)) {
                    $s = '('.$s.')';
                    break;
                }
            }
        }
        if ($inList && $n->kind === Kind::Term && Lexer::startsWithKeyword($d['text'])) {
            $s = '(,'.$d['text'].')';
        }
        return $p < $parent ? '(' . $s . ')' : $s;
    }
    private function precedence(Node $n): int
    {
        return match ($n->kind) {
            Kind::Binary => match ($n->data['operator']) {
                'OR' => 1, 'AND' => 2, 'AND NOT' => 3, 'THEN', 'NEAR' => 6, default => 5
            },
            Kind::Position => 4, Kind::Within => 7, Kind::Boost => 8, default => 9,
        };
    }
    private function literal(string $text): string
    {
        $escaped = strtr($text, ['\\' => '\\\\', '"' => '\\"', '_' => '\\_', '[' => '\\[', ']' => '\\]']);
        return preg_replace_callback('/\s/u', static fn (array $m): string => '\\' . $m[0], $escaped);
    }
    private function float(float $v): string
    {
        return FloatLiteral::format($v);
    }
}
