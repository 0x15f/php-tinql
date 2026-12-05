<?php

declare(strict_types=1);

namespace TinQL\Internal\Regex;

/** Sorted, disjoint inclusive Unicode scalar intervals. */
final readonly class CharSet
{
    /** @param list<array{int,int}> $ranges */
    public function __construct(public array $ranges)
    {
    }

    public static function all(bool $unicode = true): self
    {
        return new self($unicode ? [[0, 0xD7FF], [0xE000, 0x10FFFF]] : [[0, 255]]);
    }

    public static function range(int $lo, ?int $hi = null): self
    {
        return new self([[$lo, $hi ?? $lo]]);
    }

    public function contains(int $point): bool
    {
        $lo = 0;
        $hi = count($this->ranges) - 1;
        while ($lo <= $hi) {
            $mid = ($lo + $hi) >> 1;
            [$a, $b] = $this->ranges[$mid];
            if ($point < $a) {
                $hi = $mid - 1;
            } elseif ($point > $b) {
                $lo = $mid + 1;
            } else {
                return true;
            }
        }
        return false;
    }

    public function union(self $other): self
    {
        if (!$this->ranges) {
            return $other;
        }
        if (!$other->ranges) {
            return $this;
        }
        $ranges = array_merge($this->ranges, $other->ranges);
        usort($ranges, static fn (array $a, array $b): int => $a[0] <=> $b[0]);
        $out = [];
        foreach ($ranges as [$lo, $hi]) {
            $last = count($out) - 1;
            if ($last >= 0 && $lo <= $out[$last][1] + 1) {
                $out[$last][1] = max($hi, $out[$last][1]);
            } else {
                $out[] = [$lo, $hi];
            }
        }
        return new self($out);
    }

    public function intersect(self $other): self
    {
        $out = [];
        $i = 0;
        $j = 0;
        while (isset($this->ranges[$i], $other->ranges[$j])) {
            [$a, $b] = $this->ranges[$i];
            [$c, $d] = $other->ranges[$j];
            if (max($a, $c) <= min($b, $d)) {
                $out[] = [max($a, $c), min($b, $d)];
            }
            if ($b < $d) {
                ++$i;
            } else {
                ++$j;
            }
        }
        return new self($out);
    }

    public function subtract(self $other): self
    {
        $out = [];
        $j = 0;
        foreach ($this->ranges as [$lo, $hi]) {
            while (isset($other->ranges[$j]) && $other->ranges[$j][1] < $lo) {
                ++$j;
            }
            $k = $j;
            while (isset($other->ranges[$k]) && $other->ranges[$k][0] <= $hi) {
                [$a, $b] = $other->ranges[$k];
                if ($a > $lo) {
                    $out[] = [$lo, $a - 1];
                }
                $lo = max($lo, $b + 1);
                if ($lo > $hi) {
                    break;
                }
                ++$k;
            }
            if ($lo <= $hi) {
                $out[] = [$lo, $hi];
            }
        }
        return new self($out);
    }

    public function symmetricDifference(self $other): self
    {
        return $this->subtract($other)->union($other->subtract($this));
    }

    public function fold(bool $unicode): self
    {
        $extra = [];
        $groups = $unicode ? Unicode::caseFolds() : array_map(static fn (int $c): array => [$c, $c + 32], range(65, 90));
        foreach ($groups as $group) {
            foreach ($group as $point) {
                if ($this->contains($point)) {
                    foreach ($group as $member) {
                        $extra[] = [$member, $member];
                    }
                    break;
                }
            }
        }
        return $extra ? $this->union(new self($extra)) : $this;
    }

    public function pattern(): string
    {
        if (!$this->ranges) {
            return '(?!)';
        }
        $out = '[';
        foreach ($this->ranges as [$a, $b]) {
            $out .= '\\x{' . dechex($a) . '}';
            if ($a !== $b) {
                $out .= '-\\x{' . dechex($b) . '}';
            }
        }
        return $out . ']';
    }
}
