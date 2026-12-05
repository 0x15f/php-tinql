<?php

declare(strict_types=1);

namespace TinQL\Internal;

final readonly class Lexeme
{
    public function __construct(public string $type, public string $value, public int $start, public int $end)
    {
    }
}
