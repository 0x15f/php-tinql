<?php

declare(strict_types=1);

namespace TinQL\Internal\Regex;

use TinQL\Exception\{ErrorKind, LimitException, ParseException};

/** Parse the documented Rust regex dialect; emit only generated PCRE syntax. */
final class Parser
{
    private int $i = 0;
    private int $depth = 0;
    private int $expandedBytes = 0;
    private const MAX_EXPANDED_BYTES = 200000;
    private array $names = [];
    private const FLAGS = ['i' => false, 'm' => false, 's' => false, 'R' => false, 'U' => false, 'u' => true, 'x' => false];

    public function __construct(private readonly string $source, private readonly int $offset = 0)
    {
    }

    public function parse(): string
    {
        $flags = self::FLAGS;
        return $this->expression($flags, false);
    }

    private function expression(array &$flags, bool $group): string
    {
        if (++$this->depth > 64) {
            throw new LimitException('Regex nesting limit exceeded.');
        }
        $branches = [];
        $atoms = [];
        $canRepeat = false;
        while (true) {
            $this->skip($flags);
            $c = $this->peek();
            if ($c === '') {
                if ($group) {
                    $this->fail('closing regex parenthesis');
                }
                break;
            }
            if ($c === ')') {
                if (!$group) {
                    $this->fail('unmatched closing regex parenthesis');
                }
                ++$this->i;
                break;
            }
            if ($c === '|') {
                ++$this->i;
                $this->reserve($branches === [] ? 5 : 1);
                $branches[] = implode('', $atoms);
                $atoms = [];
                $canRepeat = false;
                continue;
            }
            if (str_contains('*+?{', $c)) {
                if (!$canRepeat) {
                    $this->fail('an expression before a repetition');
                }
                $repeat = $this->repeat($flags);
                $this->reserve(4 + strlen($repeat));
                $last = array_pop($atoms);
                $atoms[] = '(?:' . $last . ')' . $repeat;
                continue;
            }
            $before = $this->expandedBytes;
            $atom = $this->atom($flags);
            $canRepeat = $atom !== null;
            if ($atom !== null) {
                // Nested groups have already admitted their emitted body.
                $this->reserve(strlen($atom) - ($this->expandedBytes - $before));
                $atoms[] = $atom;
            }
        }
        $branches[] = implode('', $atoms);
        --$this->depth;
        $out = count($branches) === 1 ? $branches[0] : '(?:' . implode('|', $branches) . ')';
        if (strlen($out) > self::MAX_EXPANDED_BYTES) {
            throw new LimitException('Expanded regex byte limit exceeded.');
        }
        return $out;
    }

    private function reserve(int $bytes): void
    {
        if ($bytes < 0 || $bytes > self::MAX_EXPANDED_BYTES - $this->expandedBytes) {
            throw new LimitException('Expanded regex byte limit exceeded.');
        }
        $this->expandedBytes += $bytes;
    }

    private function groupBody(array &$flags): string
    {
        $this->reserve(4);
        return '(?:' . $this->expression($flags, true) . ')';
    }

    private function atom(array &$flags): ?string
    {
        $c = $this->peek();
        if ($c === '(') {
            return $this->group($flags);
        }
        if ($c === '[') {
            return $this->checked($this->characterClass($flags), $flags)->pattern();
        }
        if ($c === '\\') {
            [$set, $point, $assertion] = $this->escape($flags, false);
            return $assertion ?? $this->checked($set, $flags)->pattern();
        }
        if ($c === '.') {
            ++$this->i;
            $set = CharSet::all($flags['u']);
            if (!$flags['s']) {
                $set = $set->subtract(CharSet::range(10));
                if ($flags['R']) {
                    $set = $set->subtract(CharSet::range(13));
                }
            }
            return $this->checked($set, $flags)->pattern();
        }
        if ($c === '^' || $c === '$') {
            ++$this->i;
            if (!$flags['m']) {
                return $c === '^' ? '\\A' : '\\z';
            }
            if (!$flags['R']) {
                return $c === '^' ? '(?:\\A|(?<=\\n))' : '(?:\\z|(?=\\n))';
            }
            return $c === '^' ? '(?:\\A|(?<=\\n)|(?<=\\r)(?!\\n))' : '(?:\\z|(?=\\r)|(?<!\\r)(?=\\n))';
        }
        $point = $this->point();
        return $this->checked($this->fold(CharSet::range($point), $flags), $flags)->pattern();
    }

    private function group(array &$flags): ?string
    {
        ++$this->i;
        $inside = $flags;
        if ($this->peek() !== '?') {
            return $this->groupBody($inside);
        }
        ++$this->i;
        if ($this->peek() === ':') {
            ++$this->i;
            return $this->groupBody($inside);
        }
        if ($this->starts('P<') || $this->peek() === '<') {
            $this->i += $this->starts('P<') ? 2 : 1;
            $end = strpos($this->source, '>', $this->i);
            if ($end === false) {
                $this->fail('closing capture name delimiter');
            }
            $name = substr($this->source, $this->i, $end - $this->i);
            $chars = mb_str_split($name, 1, 'UTF-8');
            if (!$chars) {
                $this->fail('a capture name');
            }
            $alpha = Unicode::property('Alphabetic');
            $number = Unicode::property('N');
            foreach ($chars as $j => $char) {
                $point = mb_ord($char, 'UTF-8');
                if (!$alpha->contains($point) && $char !== '_' && !($j > 0 && ($number->contains($point) || str_contains('.[]', $char)))) {
                    $this->fail('a valid capture name');
                }
            }
            if (isset($this->names[$name])) {
                $this->fail('unique capture names');
            }
            $this->names[$name] = true;
            $this->i = $end + 1;
            return $this->groupBody($inside);
        }
        $seen = [];
        $enable = true;
        $changed = false;
        while (($c = $this->peek()) !== '' && $c !== ':' && $c !== ')') {
            if ($c === '-') {
                if (!$enable) {
                    $this->fail('one flag-negation marker');
                }
                $enable = false;
                ++$this->i;
                continue;
            }
            if (!array_key_exists($c, self::FLAGS) || isset($seen[$c])) {
                $this->fail('documented, nonduplicate regex flags');
            }
            $inside[$c] = $enable;
            $seen[$c] = true;
            $changed = true;
            ++$this->i;
        }
        if (!$changed || (!$enable && ($this->source[$this->i - 1] ?? '') === '-')) {
            $this->fail('regex flags');
        }
        if ($this->peek() === ')') {
            ++$this->i;
            $flags = $inside;
            return null;
        }
        if ($this->peek() !== ':') {
            $this->fail('closing flag group');
        }
        ++$this->i;
        return $this->groupBody($inside);
    }

    private function repeat(array $flags): string
    {
        $c = $this->peek();
        ++$this->i;
        if ($c === '{') {
            $this->skip($flags);
            $lo = $this->decimal($flags);
            $hi = $lo;
            if ($this->peek() === ',') {
                ++$this->i;
                $this->skip($flags);
                $hi = $this->peek() === '}' ? null : $this->decimal($flags);
            }
            if ($this->peek() !== '}') {
                $this->fail('closing repetition brace');
            }
            ++$this->i;
            if ($hi !== null && $lo > $hi) {
                $this->fail('an ordered repetition range');
            }
            if ($lo > 65535 || ($hi !== null && $hi > 65535)) {
                throw new LimitException('Regex repetition limit is 65535.');
            }
            $c = '{' . $lo . ($hi === $lo ? '' : ',' . ($hi ?? '')) . '}';
        }
        $this->skip($flags);
        $lazy = $this->peek() === '?';
        if ($lazy) {
            ++$this->i;
        }
        // Repeated quantifiers in Rust are nested repetitions, never PCRE possessives.
        return $c . (($lazy !== $flags['U']) ? '?' : '');
    }

    private function decimal(array $flags): int
    {
        $digits = '';
        while (true) {
            $this->skip($flags);
            $c = $this->peek();
            if ($c === '' || !str_contains('0123456789', $c)) {
                break;
            }
            $digits .= $c;
            ++$this->i;
        }
        $trimmed = ltrim($digits, '0');
        if ($digits === '' || strlen($trimmed) > 10 || (strlen($trimmed) === 10 && strcmp($trimmed, '4294967295') > 0)) {
            $this->fail('a u32 repetition count');
        }
        return (int) $digits;
    }

    private function characterClass(array $flags): CharSet
    {
        if (++$this->depth > 64) {
            throw new LimitException('Regex nesting limit exceeded.');
        }
        ++$this->i;
        $negated = false;
        $this->skip($flags);
        if ($this->peek() === '^') {
            $negated = true;
            ++$this->i;
        }
        $result = null;
        $operator = null;
        $union = new CharSet([]);
        $first = true;
        while (true) {
            $this->skip($flags);
            $c = $this->peek();
            if ($c === '') {
                $this->fail('closing character class');
            }
            if ($c === ']' && !$first) {
                ++$this->i;
                break;
            }
            $op = substr($this->source, $this->i, 2);
            if (in_array($op, ['&&', '--', '~~'], true) && !($first && $op === '--')) {
                $result = $this->setOperation($result, $operator, $union);
                $operator = $op;
                $union = new CharSet([]);
                $this->i += 2;
                $first = false;
                continue;
            }
            [$set, $point] = $this->classAtom($flags);
            $this->skip($flags);
            if ($point === null && $this->peek() === '-' && !$this->starts('--') && ($this->source[$this->i + 1] ?? '') !== ']') {
                $this->fail('literal range endpoints');
            }
            if ($point !== null && !($first && $point === 45) && $this->peek() === '-' && !$this->starts('--')) {
                $saved = $this->i;
                ++$this->i;
                $this->skip($flags);
                if ($this->peek() !== ']') {
                    [$endSet, $end] = $this->classAtom($flags);
                    if ($end === null || $point > $end) {
                        $this->fail('literal endpoints in an ordered character range');
                    }
                    $set = $this->fold(CharSet::range($point, $end), $flags);
                } else {
                    $this->i = $saved;
                }
            }
            $union = $union->union($set);
            $first = false;
        }
        $set = $this->setOperation($result, $operator, $union);
        --$this->depth;
        return $negated ? CharSet::all($flags['u'])->subtract($set) : $set;
    }

    private function setOperation(?CharSet $left, ?string $operator, CharSet $right): CharSet
    {
        return match ($operator) {
            '&&' => $left->intersect($right), '--' => $left->subtract($right), '~~' => $left->symmetricDifference($right), default => $right,
        };
    }

    /** @return array{CharSet,?int} */
    private function classAtom(array $flags): array
    {
        if ($this->starts('[:')) {
            $end = strpos($this->source, ':]', $this->i + 2);
            if ($end !== false) {
                $name = substr($this->source, $this->i + 2, $end - $this->i - 2);
                $negative = str_starts_with($name, '^');
                $plain = $negative ? substr($name, 1) : $name;
                if (in_array($plain, ['alnum','alpha','ascii','blank','cntrl','digit','graph','lower','print','punct','space','upper','word','xdigit'], true)) {
                    $this->i = $end + 2;
                    $set = $this->fold($this->ascii($plain), $flags);
                    return [$negative ? CharSet::all($flags['u'])->subtract($set) : $set, null];
                }
            }
        }
        if ($this->peek() === '[') {
            return [$this->characterClass($flags), null];
        }
        if ($this->peek() === '\\') {
            [$set, $point] = $this->escape($flags, true);
            return [$set, $point];
        }
        $point = $this->point();
        return [$this->fold(CharSet::range($point), $flags), $point];
    }

    /** @return array{CharSet,?int,?string} */
    private function escape(array $flags, bool $class): array
    {
        ++$this->i;
        $c = $this->peek();
        if ($c === '') {
            $this->fail('complete regex escape');
        }
        ++$this->i;
        if (str_contains('pP', $c)) {
            if (!$flags['u']) {
                $this->fail('Unicode mode for Unicode properties');
            }
            if ($this->peek() === '{') {
                ++$this->i;
                $end = strpos($this->source, '}', $this->i);
                if ($end === false) {
                    $this->fail('closing Unicode property brace');
                }
                $name = str_replace('\\ ', ' ', substr($this->source, $this->i, $end - $this->i));
                $this->i = $end + 1;
            } else {
                $name = $this->peek();
                if ($name === '') {
                    $this->fail('Unicode property name');
                }
                ++$this->i;
            }
            try {
                $set = $this->fold(Unicode::property($name), $flags);
            } catch (\InvalidArgumentException $e) {
                $this->fail($e->getMessage());
            }
            return [$c === 'P' ? CharSet::all()->subtract($set) : $set, null, null];
        }
        if (str_contains('dDsSwW', $c)) {
            $name = strtolower($c);
            if ($flags['u']) {
                $set = match ($name) {
                    'd' => Unicode::property('Nd'),
                    's' => Unicode::property('White_Space'),
                    'w' => $this->word(),
                    default => throw new \LogicException('Invalid shorthand class'),
                };
            } else {
                $set = $this->ascii(match ($name) {
                    'd' => 'digit', 's' => 'space', 'w' => 'word', default => throw new \LogicException('Invalid shorthand class')
                });
            }
            $set = $this->fold($set, $flags);
            return [$c === $name ? $set : CharSet::all($flags['u'])->subtract($set), null, null];
        }
        if (str_contains('bB<>Az', $c)) {
            if ($class) {
                $this->fail('assertions outside character classes');
            }
            if ($c === 'A' || $c === 'z') {
                return [new CharSet([]), null, '\\' . $c];
            }
            $variant = match ($c) {
                '<' => 'start', '>' => 'end', default => ''
            };
            if ($c === 'b' && $this->peek() === '{') {
                $end = strpos($this->source, '}', $this->i + 1);
                if ($end === false) {
                    $this->fail('closing word-boundary variant');
                }
                $variant = substr($this->source, $this->i + 1, $end - $this->i - 1);
                $this->i = $end + 1;
                if (!in_array($variant, ['start','end','start-half','end-half'], true)) {
                    $this->fail('documented word-boundary variant');
                }
            }
            $w = ($flags['u'] ? $this->word() : $this->ascii('word'))->pattern();
            $beforeWord = '(?<=' . $w . ')';
            $notBefore = '(?<!' . $w . ')';
            $afterWord = '(?=' . $w . ')';
            $notAfter = '(?!' . $w . ')';
            $assertion = match ($variant) {
                'start' => $notBefore . $afterWord, 'end' => $beforeWord . $notAfter,
                'start-half' => $notBefore, 'end-half' => $notAfter,
                default => $c === 'B' ? '(?:' . $notBefore . $notAfter . '|' . $beforeWord . $afterWord . ')' : '(?:' . $notBefore . $afterWord . '|' . $beforeWord . $notAfter . ')',
            };
            return [new CharSet([]), null, $assertion];
        }
        if (str_contains('xuU', $c)) {
            if ($this->peek() === '{') {
                ++$this->i;
                $end = strpos($this->source, '}', $this->i);
                if ($end === false) {
                    $this->fail('closing hexadecimal escape');
                }
                $hex = substr($this->source, $this->i, $end - $this->i);
                $this->i = $end + 1;
            } else {
                $width = match ($c) {
                    'x' => 2, 'u' => 4, 'U' => 8, default => throw new \LogicException('Invalid hex escape')
                };
                $hex = substr($this->source, $this->i, $width);
                $this->i += strlen($hex);
                if (strlen($hex) !== $width) {
                    $this->fail('complete hexadecimal escape');
                }
            }
            $trimmed = ltrim($hex, '0');
            if ($hex === '' || strspn($hex, '0123456789abcdefABCDEF') !== strlen($hex) || strlen($trimmed) > 6) {
                $this->fail('Unicode hexadecimal scalar');
            }
            $point = (int) hexdec($hex);
            if ($point > 0x10FFFF || ($point >= 0xD800 && $point <= 0xDFFF) || (!$flags['u'] && $point > 127)) {
                $this->fail('a valid UTF-8 scalar');
            }
            return [$this->fold(CharSet::range($point), $flags), $point, null];
        }
        $controls = ['a' => 7, 'f' => 12, 't' => 9, 'n' => 10, 'r' => 13, 'v' => 11];
        if (isset($controls[$c])) {
            $point = $controls[$c];
        } elseif (ord($c) < 128 && !str_contains('0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ', $c)) {
            $point = ord($c);
        } else {
            $this->fail('documented regex escape (backreferences and octal are disabled)');
        }
        return [$this->fold(CharSet::range($point), $flags), $point, null];
    }

    private function word(): CharSet
    {
        static $word;
        return $word ??= Unicode::property('Alphabetic')->union(Unicode::property('M'))->union(Unicode::property('Nd'))->union(Unicode::property('Pc'))->union(Unicode::property('Join_Control'));
    }

    private function ascii(string $name): CharSet
    {
        $ranges = match ($name) {
            'alnum' => [[48,57],[65,90],[97,122]], 'alpha' => [[65,90],[97,122]],
            'ascii' => [[0,127]], 'blank' => [[9,9],[32,32]], 'cntrl' => [[0,31],[127,127]],
            'digit' => [[48,57]], 'graph' => [[33,126]], 'lower' => [[97,122]], 'print' => [[32,126]],
            'punct' => [[33,47],[58,64],[91,96],[123,126]], 'space' => [[9,13],[32,32]],
            'upper' => [[65,90]], 'word' => [[48,57],[65,90],[95,95],[97,122]], 'xdigit' => [[48,57],[65,70],[97,102]],
            default => $this->fail('a documented ASCII class'),
        };
        return new CharSet($ranges);
    }

    private function checked(CharSet $set, array $flags): CharSet
    {
        if (!$flags['u'] && $set->subtract(CharSet::range(0, 127))->ranges) {
            $this->fail('a regex that cannot match invalid UTF-8');
        }
        return $set;
    }

    private function fold(CharSet $set, array $flags): CharSet
    {
        return $flags['i'] ? $set->fold($flags['u']) : $set;
    }
    private function peek(): string
    {
        return $this->source[$this->i] ?? '';
    }
    private function starts(string $s): bool
    {
        return substr_compare($this->source, $s, $this->i, strlen($s)) === 0;
    }

    private function point(): int
    {
        $byte = ord($this->source[$this->i]);
        $width = $byte < 128 ? 1 : ($byte < 224 ? 2 : ($byte < 240 ? 3 : 4));
        $char = substr($this->source, $this->i, $width);
        $this->i += $width;
        return mb_ord($char, 'UTF-8');
    }

    private function skip(array $flags): void
    {
        if (!$flags['x']) {
            return;
        }
        while ($this->i < strlen($this->source)) {
            if (preg_match('/\G\s/u', $this->source, $m, 0, $this->i)) {
                $this->i += strlen($m[0]);
                continue;
            }
            if ($this->peek() !== '#') {
                break;
            }
            $newline = strpos($this->source, "\n", $this->i);
            $this->i = $newline === false ? strlen($this->source) : $newline + 1;
        }
    }

    private function fail(string $detail): never
    {
        throw new ParseException(ErrorKind::Expected, $this->offset + $this->i, $detail);
    }
}
