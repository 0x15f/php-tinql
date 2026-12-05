<?php

declare(strict_types=1);

namespace TinQL\Exception;

enum ErrorKind: string
{
    case Expected = 'Expected';
    case EmptyAlternatives = 'EmptyAlternatives';
    case EmptyPhrase = 'EmptyPhrase';
    case NumberOutOfRange = 'NumberOutOfRange';
    case WildcardInRangeBound = 'WildcardInRangeBound';
    case BoostOutOfRange = 'BoostOutOfRange';
}
