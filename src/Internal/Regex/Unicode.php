<?php

declare(strict_types=1);

namespace TinQL\Internal\Regex;

/** Unicode 16.0 data, independent of the host's PCRE property version. */
final class Unicode
{
    private static ?array $data = null;
    private static ?array $folds = null;
    private static ?array $analysis = null;
    private static ?array $normalization = null;

    private static function load(string $name): array
    {
        $path = dirname(__DIR__, 3) . '/resources/unicode/' . $name;
        // PHP literals can remain immutable in OPcache shared memory. Only use
        // them once actually cached: disabled/restricted/blacklisted caches must
        // retain the cheaper JSON path instead of parsing large PHP arrays.
        if (function_exists('opcache_is_script_cached')) {
            $cached = @opcache_is_script_cached($path . '.php');
            if (!$cached && function_exists('opcache_get_status') && function_exists('opcache_get_configuration') && function_exists('opcache_compile_file')) {
                $status = @opcache_get_status(false);
                $configuration = @opcache_get_configuration();
                // compile_file() can parse a file even when OPcache ultimately
                // refuses to store it. Be conservative with blacklists instead
                // of duplicating OPcache's platform-specific pattern matching.
                $directives = $configuration === false ? [] : $configuration['directives'];
                $size = @filesize($path . '.php');
                $modified = @filemtime($path . '.php');
                $maximum = (int) ($directives['opcache.max_file_size'] ?? 0);
                $protection = (int) ($directives['opcache.file_update_protection'] ?? 0);
                if ($status !== false && $configuration !== false && $configuration['blacklist'] === []
                    && !$status['cache_full'] && !$status['restart_pending'] && !$status['restart_in_progress']
                    // Literal-array metadata can be much larger than source;
                    // avoid repeatedly compiling a table that cannot fit.
                    && $size !== false && $status['memory_usage']['free_memory'] >= max(1048576, $size * 16)
                    && ($maximum === 0 || $size <= $maximum)
                    && $modified !== false && ($protection === 0 || $modified <= time() - $protection)) {
                    @opcache_compile_file($path . '.php');
                    $cached = @opcache_is_script_cached($path . '.php');
                }
            }
            if ($cached) {
                return require $path . '.php';
            }
        }
        return json_decode(file_get_contents($path . '.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function data(): array
    {
        return self::$data ??= self::load('properties');
    }

    public static function caseFolds(): array
    {
        return self::$folds ??= self::load('case-folding');
    }

    private static function analysis(): array
    {
        return self::$analysis ??= self::load('analysis');
    }

    private static function normalization(): array
    {
        return self::$normalization ??= self::load('normalization');
    }

    public static function lower(string $text): string
    {
        if (!preg_match('/[\x80-\xff]/', $text)) {
            return strtolower($text);
        }
        $map = self::normalization()['lowercase'];
        $out = '';
        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $out .= $map[mb_ord($char, 'UTF-8')] ?? $char;
        }
        return $out;
    }

    public static function foldAccents(string $text): string
    {
        if (!preg_match('/[\x80-\xff]/', $text)) {
            return $text;
        }
        $decomposition = self::normalization()['decomposition'];
        static $marks;
        $marks ??= new CharSet(self::analysis()['marks']);
        $out = '';
        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $expanded = $decomposition[mb_ord($char, 'UTF-8')] ?? $char;
            foreach (mb_str_split($expanded, 1, 'UTF-8') as $part) {
                if (!$marks->contains(mb_ord($part, 'UTF-8'))) {
                    $out .= $part;
                }
            }
        }
        // Remaining canonical compositions are stable (including Hangul Jamo).
        return \Normalizer::normalize($out, \Normalizer::FORM_C);
    }

    /** @return array{bool,bool,bool} Word, emoji, retained symbol/mark. */
    public static function classify(string $text): array
    {
        if (!preg_match('/[\x80-\xff]/', $text)) {
            return [preg_match('/[A-Za-z0-9]/', $text) === 1, false, strpbrk($text, '+$<=>^`|~') !== false];
        }
        static $word, $emoji, $symbols;
        $data = self::analysis();
        $word ??= new CharSet($data['lettersNumbers']);
        $emoji ??= (new CharSet($data['extendedPictographic']))->union(new CharSet($data['regionalIndicator']));
        $symbols ??= new CharSet($data['symbolsMarks']);
        $isWord = false;
        $isEmoji = false;
        $isSymbol = false;
        foreach (mb_str_split($text, 1, 'UTF-8') as $char) {
            $point = mb_ord($char, 'UTF-8');
            $isWord = $isWord || $word->contains($point);
            $isEmoji = $isEmoji || $emoji->contains($point);
            $isSymbol = $isSymbol || $symbols->contains($point);
        }
        $isEmoji = $isEmoji || preg_match('/[#*0-9]\x{FE0F}?\x{20E3}/u', $text) === 1;
        return [$isWord, $isEmoji, $isSymbol];
    }

    public static function graphemeBreak(int $point): string
    {
        if ($point < 128) {
            return $point === 13 ? 'CR' : ($point === 10 ? 'LF' : ($point < 32 || $point === 127 ? 'CN' : 'XX'));
        }
        $ranges = self::analysis()['graphemeBreak'];
        $lo = 0;
        $hi = count($ranges) - 1;
        while ($lo <= $hi) {
            $mid = ($lo + $hi) >> 1;
            [$a, $b, $value] = $ranges[$mid];
            if ($point < $a) {
                $hi = $mid - 1;
            } elseif ($point > $b) {
                $lo = $mid + 1;
            } else {
                return $value;
            }
        }
        return 'XX';
    }

    public static function indicConjunctBreak(int $point): string
    {
        static $sets;
        if ($point < 128) {
            return '';
        }
        $sets ??= array_map(static fn (array $ranges): CharSet => new CharSet($ranges), self::analysis()['indicConjunctBreak']);
        foreach ($sets as $name => $set) {
            if ($set->contains($point)) {
                return $name;
            }
        }
        return '';
    }

    public static function isPictographic(int $point): bool
    {
        static $set;
        $set ??= new CharSet(self::analysis()['extendedPictographic']);
        return $set->contains($point);
    }

    public static function icuWordBreak(string $value): string
    {
        $data = self::analysis();
        $canonical = $data['wordBreakAliases'][self::normalize($value)];
        return self::icuRanges($data['wordBreak'][$canonical] ?? []);
    }

    public static function icuPictographic(): string
    {
        return self::icuRanges(self::analysis()['extendedPictographic']);
    }

    private static function icuRanges(array $ranges): string
    {
        $out = '';
        foreach ($ranges as [$a, $b]) {
            $out .= sprintf('\\U%08X', $a);
            if ($a !== $b) {
                $out .= '-' . sprintf('\\U%08X', $b);
            }
        }
        return $out;
    }

    public static function normalize(string $name): string
    {
        return strtolower(preg_replace('/[\s_-]+/', '', $name));
    }

    public static function property(string $name): CharSet
    {
        $data = self::data();
        $parts = preg_split('/(!=|=|:)/', $name, 2, PREG_SPLIT_DELIM_CAPTURE);
        $negated = false;
        if (count($parts) === 3) {
            $property = $data['properties'][self::normalize($parts[0])] ?? '';
            $value = $data['values'][$property][self::normalize($parts[2])] ?? '';
            $negated = $parts[1] === '!=';
            $prefix = match ($property) {
                'gc' => 'gc', 'sc' => 'sc', 'scx' => 'scx', 'age' => 'age', 'WB' => 'WB', 'SB' => 'SB', 'GCB' => 'GCB', default => ''
            };
            if ($property === 'scx') {
                $value = $data['values']['sc'][self::normalize($parts[2])] ?? '';
            }
            $key = $prefix . ':' . $value;
        } else {
            $normalized = self::normalize($name);
            if (str_starts_with($normalized, 'is')) {
                $normalized = substr($normalized, 2);
            }
            $special = ['any' => 'Any', 'ascii' => 'ASCII', 'assigned' => 'Assigned'];
            if (isset($special[$normalized])) {
                $key = 'special:' . $special[$normalized];
            } elseif (isset($data['values']['gc'][$normalized])) {
                $key = 'gc:' . $data['values']['gc'][$normalized];
            } elseif (isset($data['values']['sc'][$normalized])) {
                $key = 'sc:' . $data['values']['sc'][$normalized];
            } else {
                $key = 'binary:' . ($data['properties'][$normalized] ?? '');
            }
        }
        if (!isset($data['sets'][$key])) {
            throw new \InvalidArgumentException('Unknown Unicode property: ' . $name);
        }
        $set = new CharSet($data['sets'][$key]);
        return $negated ? CharSet::all()->subtract($set) : $set;
    }
}
