<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout;

use Laravel\Scout\Builder;
use TinQL\{Query, TinQuery};

/** Optional model hook for application-specific query syntax. */
interface TinSearchable
{
    public function toTinQuery(string $query, Builder $builder): string|Query|TinQuery;
}
