<?php

declare(strict_types=1);

namespace TinQL;

final readonly class EvaluationOptions
{
    public function __construct(public int $maxOperations = 1000000, public int $maxSpans = 10000)
    {
        if ($maxOperations < 1 || $maxSpans < 1) {
            throw new \InvalidArgumentException('Evaluation limits must be positive.');
        }
    }
}
