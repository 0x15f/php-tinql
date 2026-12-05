<?php

declare(strict_types=1);

namespace TinQL\Internal;

/** Literal entry points shared by the fluent builder and search-text compiler. */
final class TermEscaper
{
    public static function checkLength(string $text): void
    {
        if (strlen($text) > 65536) {
            throw new \TinQL\Exception\LimitException('Input exceeds query construction limits.');
        }
    }

    public static function term(string $text): string
    {
        self::checkLength($text);
        if ($text === '' || !mb_check_encoding($text, 'UTF-8')) {
            throw new \InvalidArgumentException('A literal term must be nonempty UTF-8.');
        }
        // Quoting also protects whitespace, keyword prefixes, and list separators.
        if (preg_match('/^[\p{L}\p{N}]+$/uD', $text) && !preg_match('/^(?:AND|OR|NOT|THEN|NEAR|ENCLOSES|ENCLOSED|OVERLAPPING|BEFORE|AFTER|TO|IN|WITHIN|CONTAINS|MATCHES|AT|ALL)$/D', $text)) {
            return $text;
        }
        return self::phrase($text);
    }

    public static function phrase(string $text): string
    {
        self::checkLength($text);
        if ($text === '' || !mb_check_encoding($text, 'UTF-8')) {
            throw new \InvalidArgumentException('A literal phrase must be nonempty UTF-8.');
        }
        return '"'.strtr($text, ['\\' => '\\\\', '"' => '\\"', '_' => '\\_', '[' => '\\[', ']' => '\\]']).'"';
    }
}
