<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Internal\Regex\Unicode;

/** Unicode 16 extended grapheme boundaries (UAX #29, GB3–GB13). */
final class Graphemes
{
    /** @return list<string> */
    public static function split(string $text): array
    {
        return iterator_to_array(self::iterate($text), false);
    }

    /**
     * Iterate valid UTF-8 without retaining a scalar/class array for the text.
     * The look-behind rules reduce to the previous class and three run states.
     * @return \Generator<int, string>
     */
    public static function iterate(string $text): \Generator
    {
        $previous = '';
        $regional = 0;
        $indicConsonant = false;
        $indicLinker = false;
        $pictographicRun = false;
        $zwjAfterPictographic = false;
        $byte = 0;
        $start = 0;
        $properties = [];
        foreach (self::characters($text) as $character) {
            $point = mb_ord($character, 'UTF-8');
            if (isset($properties[$point])) {
                [$class, $indic, $pictographic] = $properties[$point];
            } else {
                $class = Unicode::graphemeBreak($point);
                $indic = Unicode::indicConjunctBreak($point);
                $pictographic = $point >= 128 && Unicode::isPictographic($point);
                if (count($properties) < 256) {
                    $properties[$point] = [$class, $indic, $pictographic];
                }
            }
            $break = $byte > 0;
            if ($byte > 0) {
                if ($previous === 'CR' && $class === 'LF') {
                    $break = false;
                } elseif (in_array($previous, ['CR', 'LF', 'CN'], true) || in_array($class, ['CR', 'LF', 'CN'], true)) {
                    $break = true;
                } elseif ($previous === 'L' && in_array($class, ['L', 'V', 'LV', 'LVT'], true)) {
                    $break = false;
                } elseif (in_array($previous, ['LV', 'V'], true) && in_array($class, ['V', 'T'], true)) {
                    $break = false;
                } elseif (in_array($previous, ['LVT', 'T'], true) && $class === 'T') {
                    $break = false;
                } elseif (in_array($class, ['EX', 'ZWJ', 'SM'], true) || $previous === 'PP') {
                    $break = false;
                } elseif ($indic === 'Consonant' && $indicConsonant && $indicLinker) {
                    $break = false;
                }
                if ($break && $pictographic && $previous === 'ZWJ' && $zwjAfterPictographic) {
                    $break = false;
                }
                if ($break && $previous === 'RI' && $class === 'RI' && $regional % 2 === 1) {
                    $break = false;
                }
            }
            if ($break) {
                yield substr($text, $start, $byte - $start);
                $start = $byte;
            }
            if ($indic === 'Consonant') {
                $indicConsonant = true;
                $indicLinker = false;
            } elseif ($indicConsonant && in_array($indic, ['Extend', 'Linker'], true)) {
                $indicLinker = $indicLinker || $indic === 'Linker';
            } else {
                $indicConsonant = false;
                $indicLinker = false;
            }
            $zwjAfterPictographic = $class === 'ZWJ' && $pictographicRun;
            if ($class !== 'EX') {
                $pictographicRun = $pictographic;
            }
            $regional = $class === 'RI' ? $regional + 1 : 0;
            $previous = $class;
            $byte += strlen($character);
        }
        if ($byte > $start) {
            yield substr($text, $start, $byte - $start);
        }
    }

    /** @return \Generator<int, string> UTF-8 scalars from bounded byte blocks. */
    public static function characters(string $text): \Generator
    {
        $length = strlen($text);
        for ($start = 0; $start < $length;) {
            $end = min($length, $start + 65536);
            // Back up at most three bytes to avoid cutting a UTF-8 scalar.
            while ($end < $length && (ord($text[$end]) & 0xC0) === 0x80) {
                --$end;
            }
            foreach (mb_str_split(substr($text, $start, $end - $start), 1, 'UTF-8') as $character) {
                yield $character;
            }
            $start = $end;
        }
    }
}
