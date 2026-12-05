<?php

declare(strict_types=1);

namespace TinQL\Exception;

final class ParseException extends \InvalidArgumentException
{
    public function __construct(public readonly ErrorKind $kind, public readonly int $offset, public readonly string $detail)
    {
        parent::__construct("{$kind->value} at byte {$offset}: {$detail}");
    }
}
