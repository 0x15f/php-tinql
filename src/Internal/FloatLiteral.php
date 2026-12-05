<?php

declare(strict_types=1);

namespace TinQL\Internal;

/** Locale-independent float syntax with enough significant digits to roundtrip. */
final class FloatLiteral
{
    public static function format(float $value): string
    {
        return $value == 0 ? '0' : sprintf('%.17H', $value);
    }
}
