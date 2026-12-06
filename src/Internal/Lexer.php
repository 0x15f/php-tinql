<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\{ParseException, ErrorKind};

final class Lexer
{
    private const KEYWORD_PATTERN = '(?:AND|OR|NOT|THEN|NEAR|ENCLOSES|ENCLOSED|OVERLAPPING|BEFORE|AFTER|TO|IN|WITHIN|CONTAINS|MATCHES|AT|ALL)\b';
    private int $i = 0;
    private int $brackets = 0;
    private int $parens = 0;
    /** @var list<int> Parenthesis depth at each alternatives opening. */
    private array $listParens = [];
    public function __construct(private readonly string $input, private readonly int $base = 0)
    {
    }
    public static function startsWithKeyword(string $text): bool
    {
        return (bool) preg_match('/^'.self::KEYWORD_PATTERN.'/u', $text);
    }
    public static function isListCommaAt(string $text, int $offset): bool
    {
        if ($offset < 0 || ($text[$offset] ?? '') !== ',') {
            return false;
        }
        
        $next = $text[$offset + 1] ?? '';
        return $offset === 0 || $next === '' || !str_contains('0123456789', $text[$offset - 1]) || !str_contains('0123456789', $next);
    }
    public static function hasListComma(string $text): bool
    {
        $offset = 0;
        while (($comma = strpos($text, ',', $offset)) !== false) {
            if (self::isListCommaAt($text, $comma)) {
                return true;
            }
            $offset = $comma + 1;
        }
        return false;
    }
    /** @return list<array{string, int}> Nonempty pieces and their source byte offsets. */
    public static function splitListTerm(string $text): array
    {
        $parts = [];
        $start = 0;
        $offset = 0;
        while (($comma = strpos($text, ',', $offset)) !== false) {
            $offset = $comma + 1;
            if (!self::isListCommaAt($text, $comma)) {
                continue;
            }
            if ($comma > $start) {
                $parts[] = [substr($text, $start, $comma - $start), $start];
            }
            $start = $offset;
        }
        if ($start < strlen($text)) {
            $parts[] = [substr($text, $start), $start];
        }
        return $parts;
    }
    public function next(): Lexeme
    {
        $n = strlen($this->input);
        while ($this->i < $n && preg_match('/\s/u', $this->input[$this->i])) {
            ++$this->i;
        }
        // Consume Unicode whitespace without treating UTF-8 bytes as characters.
        if (preg_match('/\G\s+/u', $this->input, $ws, 0, $this->i)) {
            $this->i += strlen($ws[0]);
        }
        $start = $this->i;
        if ($start === $n) {
            return $this->token('EOF', '', $start);
        }
        $c = $this->input[$this->i];
        if (str_contains('()[]~^', $c)) {
            ++$this->i;
            if ($c === '[') {
                ++$this->brackets;
                $this->listParens[] = $this->parens;
            }
            if ($c === ']') {
                --$this->brackets;
                array_pop($this->listParens);
            }
            if ($c === '(') {
                ++$this->parens;
            }
            if ($c === ')') {
                --$this->parens;
            }
            return $this->token($c, $c, $start);
        }
        if (self::isListCommaAt($this->input, $this->i) && $this->brackets > 0 && $this->parens === $this->listParens[count($this->listParens) - 1]) {
            ++$this->i;
            return $this->token(',', ',', $start);
        }
        if ($c === '"') {
            ++$this->i;
            while ($this->i < $n) {
                $c = $this->input[$this->i++];
                if ($c === '\\' && $this->i < $n) {
                    ++$this->i;
                    continue;
                }
                if ($c === '"') {
                    return $this->token('PHRASE', substr($this->input, $start + 1, $this->i - $start - 2), $start);
                }
            }
            throw new ParseException(ErrorKind::Expected, $this->base + $n, 'closing quote');
        }
        if (preg_match('/\G'.self::KEYWORD_PATTERN.'/u', $this->input, $m, 0, $start)) {
            $this->i += strlen($m[0]);
            return $this->token($m[0], $m[0], $start);
        }
        while ($this->i < $n) {
            $c = $this->input[$this->i];
            if (str_contains('()[]"~^', $c) || preg_match('/\G\s/u', $this->input, $m, 0, $this->i)) {
                break;
            }
            if (self::isListCommaAt($this->input, $this->i) && $this->brackets > 0 && $this->parens === $this->listParens[count($this->listParens) - 1]) {
                break;
            }
            ++$this->i;
        }
        if ($this->i === $start) {
            throw new ParseException(ErrorKind::Expected, $this->base + $start, 'term');
        }
        return $this->token('TERM', substr($this->input, $start, $this->i - $start), $start);
    }
    /** Called immediately after consuming the MATCHES keyword, before lexing its pattern. */
    public function regex(): Lexeme
    {
        if (preg_match('/\G\s+/u', $this->input, $m, 0, $this->i)) {
            $this->i += strlen($m[0]);
        }
        $start = $this->i;
        $parens = 0;
        $classes = [];
        $captureName = false;
        $n = strlen($this->input);
        while ($this->i < $n) {
            $c = $this->input[$this->i];
            if ($c === '\\') {
                if ($classes) {
                    $classes[count($classes) - 1]['first'] = false;
                }
                $this->i += min(2, $n - $this->i);
                continue;
            }
            if (preg_match('/\G\s/u', $this->input, $m, 0, $this->i)) {
                break;
            }
            if ($captureName) {
                if ($c === '>') {
                    $captureName = false;
                }
                ++$this->i;
                continue;
            }
            if ($classes) {
                $top = count($classes) - 1;
                if ($c === '[') {
                    $classes[$top]['first'] = false;
                } elseif ($c === ']') {
                    array_pop($classes);
                } elseif ($c === '^' && $classes[$top]['first'] && !$classes[$top]['negated']) {
                    $classes[$top]['negated'] = true;
                } else {
                    $classes[$top]['first'] = false;
                }
            } elseif ($c === '[') {
                $classes[] = ['first' => true, 'negated' => false];
            } elseif ($c === ']') {
                break;
            } elseif ($c === '(') {
                ++$parens;
            } elseif ($c === '<' && !str_contains('=!', $this->input[$this->i + 1] ?? '') && (substr($this->input, max(0, $this->i - 2), 2) === '(?' || substr($this->input, max(0, $this->i - 3), 3) === '(?P')) {
                $captureName = true;
            } elseif ($c === ')') {
                if ($parens === 0 && $this->parens > 0) {
                    break;
                }
                --$parens;
            }
            ++$this->i;
        }
        return $this->token('REGEX', substr($this->input, $start, $this->i - $start), $start);
    }
    private function token(string $type, string $value, int $start): Lexeme
    {
        return new Lexeme($type, $value, $this->base + $start, $this->base + $this->i);
    }
}
