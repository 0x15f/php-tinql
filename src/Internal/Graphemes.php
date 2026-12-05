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
        $characters = mb_str_split($text, 1, 'UTF-8');
        $classes = [];
        $indic = [];
        $pictographic = [];
        $segments = [];
        $current = '';
        $regional = 0;
        foreach ($characters as $i => $character) {
            $point = mb_ord($character, 'UTF-8');
            $class = Unicode::graphemeBreak($point);
            $classes[] = $class;
            $indic[] = Unicode::indicConjunctBreak($point);
            $pictographic[] = $point >= 128 && Unicode::isPictographic($point);
            $break = $i > 0;
            if ($i > 0) {
                $previous = $classes[$i - 1];
                if ($previous === 'CR' && $class === 'LF') {
                    $break = false;
                } elseif (in_array($previous, ['CR','LF','CN'], true) || in_array($class, ['CR','LF','CN'], true)) {
                    $break = true;
                } elseif ($previous === 'L' && in_array($class, ['L','V','LV','LVT'], true)) {
                    $break = false;
                } elseif (in_array($previous, ['LV','V'], true) && in_array($class, ['V','T'], true)) {
                    $break = false;
                } elseif (in_array($previous, ['LVT','T'], true) && $class === 'T') {
                    $break = false;
                } elseif (in_array($class, ['EX','ZWJ','SM'], true) || $previous === 'PP') {
                    $break = false;
                } elseif ($indic[$i] === 'Consonant') {
                    $linker = false;
                    $j = $i - 1;
                    while ($j >= 0 && in_array($indic[$j], ['Extend','Linker'], true)) {
                        $linker = $linker || $indic[$j] === 'Linker';
                        --$j;
                    }
                    if ($linker && $j >= 0 && $indic[$j] === 'Consonant') {
                        $break = false;
                    }
                }
                if ($break && $pictographic[$i] && $previous === 'ZWJ') {
                    $j = $i - 2;
                    while ($j >= 0 && $classes[$j] === 'EX') {
                        --$j;
                    }
                    if ($j >= 0 && $pictographic[$j]) {
                        $break = false;
                    }
                }
                if ($break && $previous === 'RI' && $class === 'RI' && $regional % 2 === 1) {
                    $break = false;
                }
            }
            if ($break) {
                $segments[] = $current;
                $current = '';
            }
            $current .= $character;
            $regional = $class === 'RI' ? $regional + 1 : 0;
        }
        if ($current !== '') {
            $segments[] = $current;
        }
        return $segments;
    }
}
