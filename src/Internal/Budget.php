<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Exception\LimitException;

/** Shared by Boolean evaluation and any span evaluation it delegates to. */
final class Budget
{
    public function __construct(private int $remaining)
    {
    }

    public function charge(int $operations = 1): void
    {
        if ($operations > $this->remaining) {
            throw new LimitException('Evaluation operation limit exceeded.');
        }
        $this->remaining -= $operations;
    }
}
