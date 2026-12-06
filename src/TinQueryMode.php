<?php

declare(strict_types=1);

namespace TinQL;

/**
 * How a plain search string is translated into a tin query.
 */
enum TinQueryMode: string
{
    /** Each token is escaped to a literal term and joined by implicit AND. */
    case Terms = 'terms';

    /** The whole string becomes a single tin phrase. */
    case Phrase = 'phrase';

    /** The string is passed through untouched as literal tin syntax. */
    case Raw = 'raw';
}
