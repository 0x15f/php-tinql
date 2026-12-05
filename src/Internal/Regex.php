<?php

declare(strict_types=1);

namespace TinQL\Internal;
use TinQL\Exception\{ParseException, ErrorKind, LimitException};
/** A conservative portable subset, never a general-purpose PCRE entry point. */
final class Regex
{
    public static function compile(string $pattern, int $offset = 0): string
    {
        $out = ''; $class = false; $n = strlen($pattern);
        $reject = static function (string $why) use ($offset): never { throw new ParseException(ErrorKind::Expected, $offset, $why); };
        for ($i = 0; $i < $n; ++$i) {
            $c = $pattern[$i];
            if ($c === '\\') {
                if (++$i === $n) { $reject('complete regex escape'); }
                $e = $pattern[$i];
                if ($e === ' ') { $out .= ' '; continue; }
                if ($e === 'w' || $e === 'W' || $e === 'b' || $e === 'B') {
                    $body = '\p{Alphabetic}\p{M}\p{Nd}\p{Pc}\p{Join_Control}'; $word = '[' . $body . ']';
                    if ($e === 'w') { $out .= $class ? $body : $word; }
                    elseif ($e === 'W') { if ($class) { $reject('complement word class outside brackets'); } $out .= '[^' . $body . ']'; }
                    else {
                        if ($class) { $reject('word boundary outside brackets'); }
                        $out .= $e === 'b' ? '(?:(?<!' . $word . ')(?=' . $word . ')|(?<=' . $word . ')(?!' . $word . '))' : '(?:(?<!' . $word . ')(?!' . $word . ')|(?<=' . $word . ')(?=' . $word . '))';
                    }
                    continue;
                }
                if ($e === 'p' || $e === 'P') {
                    if (!preg_match('/^\{([A-Za-z_]+)\}/', substr($pattern, $i + 1), $m) || !in_array($m[1], ['L','Ll','Lu','Lt','Lm','Lo','M','Mc','Me','Mn','N','Nd','Nl','No','P','Pc','Pd','Pe','Pf','Pi','Po','Ps','S','Sc','Sk','Sm','So','Z','Zl','Zp','Zs','C','Cc','Cf','Cn','Co','Alphabetic','Join_Control'], true)) { $reject('supported Unicode property'); }
                    $out .= '\\' . $e . $m[0]; $i += strlen($m[0]); continue;
                }
                if ($e === 'd' || $e === 'D') { $out .= $e === 'd' ? '\p{Nd}' : '\P{Nd}'; continue; }
                if ($e === 's' || $e === 'S') {
                    if ($class) { $reject('portable whitespace escape outside a class'); }
                    $out .= '[' . ($e === 'S' ? '^' : '') . '\x{0009}-\x{000D}\x{0020}\x{0085}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]'; continue;
                }
                if (str_contains('nrtfa', $e) || (!$class && str_contains('Az', $e))) { $out .= '\\' . $e; continue; }
                if ($e === 'x') {
                    $rest = substr($pattern, $i + 1);
                    if (!preg_match('/^(?:[0-9a-fA-F]{2}|\{[0-9a-fA-F]{1,6}\})/', $rest, $m)) { $reject('portable hexadecimal escape'); }
                    $out .= '\\x' . $m[0]; $i += strlen($m[0]); continue;
                }
                if (ctype_alnum($e) || ord($e) >= 128) { $reject('unsupported or nonportable regex escape \\' . $e); }
                $out .= preg_quote($e, '#'); continue;
            }
            if ($c === '[' && $class) { $reject('no nested character classes in portable regexes'); }
            if (!$class && $c === '{') {
                if (!preg_match('/^\{\d+(?:,\d*)?\}/', substr($pattern, $i), $m)) { $reject('valid bounded repetition'); }
                $out .= $m[0]; $i += strlen($m[0]) - 1;
                if (($pattern[$i + 1] ?? '') === '+') { $reject('no possessive regex quantifiers'); }
                continue;
            }
            if (!$class && $c === '}') { $reject('escaped literal closing brace'); }
            if ($c === '(' && !$class && ($pattern[$i + 1] ?? '') === '*') { $reject('no PCRE verbs or directives'); }
            if ($c === '[' && !$class) { $class = true; }
            elseif ($c === ']' && $class) { $class = false; }
            if ($class && (str_contains(substr($pattern, $i, 2), '&&') || in_array(substr($pattern, $i, 2), ['--', '~~', '[:', '[.'], true))) { $reject('portable character class without set operations'); }
            if ($c === '(' && !$class && ($pattern[$i + 1] ?? '') === '?' && substr($pattern, $i, 3) !== '(?:') { $reject('only ordinary and noncapturing regex groups'); }
            if (!$class && str_contains('*+?}', $c) && ($pattern[$i + 1] ?? '') === '+') { $reject('no possessive regex quantifiers'); }
            if ($c === '#' ) { $out .= '\\#'; } else { $out .= $c; }
        }
        $compiled = '#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)\A(?:' . $out . ')\z#uD';
        if (@preg_match($compiled, '') === false) { $reject('valid portable regex: ' . preg_last_error_msg()); }
        return $compiled;
    }
    public static function matches(string $compiled, string $term): bool
    {
        $result = preg_match($compiled, $term);
        if ($result === false) { throw new LimitException('Regex execution failed: ' . preg_last_error_msg()); }
        return $result === 1;
    }
}
