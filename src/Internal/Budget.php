<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\LimitException;

/** Shared by Boolean evaluation and any span evaluation it delegates to. */
final class Budget
{
    /** @var array<string, array{units: int, patterns: array<int, string>}> */
    private array $regex = [];
    private int $regexBytes = 0;
    private int $regexVariants = 0;
    private ?int $regexCeiling = null;

    public function __construct(private int $remaining)
    {
    }

    /** Snapshot host settings once for this evaluation, never across queries. */
    public function regexCeiling(): int
    {
        if ($this->regexCeiling === null) {
            $setting = ini_get('pcre.backtrack_limit');
            $this->regexCeiling = is_string($setting) ? max(1, min(100000, @ini_parse_quantity($setting))) : 100000;
        }
        return $this->regexCeiling;
    }

    public function charge(int $operations = 1): void
    {
        if ($operations > $this->remaining) {
            throw new LimitException('Evaluation operation limit exceeded.');
        }
        $this->remaining -= $operations;
    }

    /**
     * Reserve work before executing PCRE; its internal counter is not CPU time.
     * @return array{string, int}
     */
    public function regex(string $compiled, int $subjectBytes, int $minimum = 128, int $ceiling = 100000): array
    {
        $ceiling = max(1, min(100000, $ceiling));
        $bytes = strlen($compiled);
        if (isset($this->regex[$compiled])) {
            $units = $this->regex[$compiled]['units'];
        } else {
            // Pay before inspecting the potentially expanded Unicode program.
            $this->charge($bytes);
            $units = Regex::workUnits($compiled);
        }
        // UTF-8 validation and scans can consume input independently of PCRE's
        // backtracking counter, including huge caller-supplied single tokens.
        $this->charge($subjectBytes);
        $length = min(100000, $subjectBytes) + 1;
        $factor = min(100000, $units) * 2;
        $work = $length > intdiv(100000, $factor) ? 100000 : $length * $factor;
        $limit = min($ceiling, max(1, $minimum));
        while ($limit < $work && $limit < $ceiling) {
            $limit = min($ceiling, $limit * 2);
        }
        $this->charge($limit);
        if (isset($this->regex[$compiled]['patterns'][$limit])) {
            return [$this->regex[$compiled]['patterns'][$limit], $limit];
        }
        // Quantized variants avoid a native PCRE cache entry per subject length.
        // Cache misses/evictions pay for copying the representation every time.
        $this->charge($bytes);
        $required = $bytes + (isset($this->regex[$compiled]) ? 0 : $bytes);
        while ($this->regex && ($this->regexVariants >= 128 || $this->regexBytes + $required > 2000000)) {
            $first = array_key_first($this->regex);
            $entry = $this->regex[$first];
            $this->regexBytes -= strlen((string) $first) + array_sum(array_map(strlen(...), $entry['patterns']));
            $this->regexVariants -= count($entry['patterns']);
            unset($this->regex[$first]);
            $required = $bytes + (isset($this->regex[$compiled]) ? 0 : $bytes);
        }
        $pattern = Regex::withMatchLimit($compiled, $limit);
        if ($required <= 2000000) {
            if (!isset($this->regex[$compiled])) {
                $this->regex[$compiled] = ['units' => $units, 'patterns' => []];
                $this->regexBytes += $bytes;
            }
            $this->regex[$compiled]['patterns'][$limit] = $pattern;
            $this->regexBytes += strlen($pattern);
            ++$this->regexVariants;
        }
        return [$pattern, $limit];
    }
}
