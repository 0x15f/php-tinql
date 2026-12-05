<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\{ErrorKind, LimitException, ParseException};

/** Rust-dialect syntax validation and bounded PCRE execution. */
final class Regex
{
    private static array $cache = [];
    private static int $cacheBytes = 0;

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

    public static function matches(string $compiled, string $term): bool
    {
        $result = preg_match($compiled, $term);
        if ($result === false) {
            throw new LimitException('Regex execution failed: ' . preg_last_error_msg());
        }
        return $result === 1;
    }
}
