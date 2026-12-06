<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\{ErrorKind, LimitException, ParseException};

/** Rust-dialect syntax validation and bounded PCRE execution. */
final class Regex
{
    private static array $cache = [];
    private static int $cacheBytes = 0;
    /** @var array<string, int> */
    private static array $workCache = [];
    private static int $workCacheBytes = 0;
    private static ?string $nativeBacktrack = null;
    private static ?string $nativeDepth = null;
    private static bool $nativeAllowed = false;

    public static function compile(string $pattern, int $offset = 0): string
    {
        if (isset(self::$cache[$pattern])) {
            return self::$cache[$pattern];
        }
        if (!mb_check_encoding($pattern, 'UTF-8')) {
            throw new ParseException(ErrorKind::Expected, $offset, 'UTF-8 regex');
        }
        try {
            $body = (new Regex\Parser('\\A(?:' . $pattern . ')\\z'))->parse();
        } catch (ParseException $error) {
            throw new ParseException($error->kind, $offset + max(0, min(strlen($pattern), $error->offset - 5)), $error->detail);
        }
        $compiled = '#(*LIMIT_MATCH=100000)(*LIMIT_DEPTH=1000)\\A(?:' . $body . ')\\z#uD';
        if (@preg_match($compiled, '') === false) {
            throw new LimitException('Regex exceeds PCRE compilation limits: ' . preg_last_error_msg());
        }
        $size = strlen($pattern) + strlen($compiled);
        while (self::$cache && (count(self::$cache) >= 128 || self::$cacheBytes + $size > 2000000)) {
            $first = array_key_first(self::$cache);
            self::$cacheBytes -= strlen((string) $first) + strlen(self::$cache[$first]);
            unset(self::$cache[$first]);
        }
        if ($size <= 2000000) {
            self::$cache[$pattern] = $compiled;
            self::$cacheBytes += $size;
        }
        return $compiled;
    }

    /** Generated syntax only: collapse expanded classes into logical atoms. */
    public static function workUnits(string $compiled): int
    {
        if (isset(self::$workCache[$compiled])) {
            return self::$workCache[$compiled];
        }
        $units = 0;
        $end = strrpos($compiled, '#');
        for ($i = 1; $i < $end; ++$i) {
            $char = $compiled[$i];
            if ($char === '[') {
                ++$units;
                // Generated sets encode literal brackets as hexadecimal
                // scalars, so their first closing bracket is unambiguous.
                $close = strpos($compiled, ']', $i + 1);
                if ($close === false || $close >= $end) {
                    throw new LimitException('Regex lacks a generated character-class boundary.');
                }
                $i = $close;
            } elseif ($char === '(' && ($compiled[$i + 1] ?? '') === '*') {
                // LIMIT_MATCH/LIMIT_DEPTH controls are not matching atoms.
                while (++$i < $end && $compiled[$i] !== ')') {
                }
            } elseif ($char === '(') {
                ++$units;
                if (($compiled[$i + 1] ?? '') === '?') {
                    $i += ($compiled[$i + 2] ?? '') === '<' ? 4 : 3;
                    --$i;
                }
            } elseif ($char === '\\') {
                ++$units;
                ++$i;
            } elseif ($char === '{') {
                ++$units;
                while (++$i < $end && $compiled[$i] !== '}') {
                }
            } elseif ($char !== ')') {
                ++$units;
            }
        }
        $units = max(1, $units);
        $bytes = strlen($compiled);
        while (self::$workCache && (count(self::$workCache) >= 128 || self::$workCacheBytes + $bytes > 2000000)) {
            $first = array_key_first(self::$workCache);
            self::$workCacheBytes -= strlen((string) $first);
            unset(self::$workCache[$first]);
        }
        if ($bytes <= 2000000) {
            self::$workCache[$compiled] = $units;
            self::$workCacheBytes += $bytes;
        }
        return $units;
    }

    public static function withMatchLimit(string $compiled, int $limit): string
    {
        $prefix = '#(*LIMIT_MATCH=100000)';
        if ($limit < 1 || $limit > 100000) {
            throw new LimitException('Regex execution allowance exceeds its limits.');
        }
        if (!str_starts_with($compiled, $prefix)) {
            throw new LimitException('Regex lacks the generated execution limit.');
        }
        return substr_replace($compiled, (string) $limit, strlen('#(*LIMIT_MATCH='), 6);
    }

    /** Honor PHP quantity syntax and runtime changes without reparsing per term. */
    public static function nativeAvailable(): bool
    {
        $backtrack = ini_get('pcre.backtrack_limit');
        $depth = ini_get('pcre.recursion_limit');
        if (!is_string($backtrack) || !is_string($depth)) {
            return false;
        }
        if ($backtrack !== self::$nativeBacktrack || $depth !== self::$nativeDepth) {
            self::$nativeBacktrack = $backtrack;
            self::$nativeDepth = $depth;
            self::$nativeAllowed = @ini_parse_quantity($backtrack) >= 100000 && @ini_parse_quantity($depth) >= 1000;
        }
        return self::$nativeAllowed;
    }

    public static function matches(string $compiled, string $term, ?Budget $budget = null): bool
    {
        $ceiling = $budget?->regexCeiling() ?? 100000;
        $minimum = 128;
        while (true) {
            [$pattern, $limit] = $budget === null ? [$compiled, 100000] : $budget->regex($compiled, strlen($term), $minimum, $ceiling);
            $result = @preg_match($pattern, $term);
            if ($result !== false) {
                return $result === 1;
            }
            if ($budget !== null && preg_last_error() === PREG_BACKTRACK_LIMIT_ERROR && $limit < $ceiling) {
                // PHP cannot report work consumed: reserve each retry in full,
                // rather than refunding failed attempts or granting free work.
                $minimum = min($ceiling, $limit * 2);
                continue;
            }
            throw new LimitException('Regex execution failed: ' . preg_last_error_msg());
        }
    }
}
