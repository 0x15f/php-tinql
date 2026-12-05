<?php

declare(strict_types=1);

namespace TinQL\Ast;

enum Kind: string
{
    case Term = 'term';
    case Wildcard = 'wildcard';
    case Fuzzy = 'fuzzy';
    case Regex = 'regex';
    case Range = 'range';
    case MatchAll = 'match_all';
    case Phrase = 'phrase';
    case Gap = 'gap';
    case Literal = 'literal';
    case Alternatives = 'alternatives';
    case Minimum = 'minimum';
    case Binary = 'binary';
    case Boost = 'boost';
    case Within = 'within';
    case Position = 'position';
}
