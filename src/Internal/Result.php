<?php

declare(strict_types=1);

namespace TinQL\Internal;

use TinQL\Span;

final readonly class Result
{
    /** @param list<Span> $spans */
    public function __construct(public bool $matched, public array $spans = [])
    {
    }
}
