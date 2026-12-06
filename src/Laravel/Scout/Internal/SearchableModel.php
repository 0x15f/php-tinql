<?php

declare(strict_types=1);

namespace TinQL\Laravel\Scout\Internal;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Builder;

/** @internal Structural method view of Scout’s Searchable trait for static analysis. */
interface SearchableModel
{
    /** @return mixed */
    public function getScoutKey();

    public function searchableAs(): string;

    public function indexableAs(): string;

    /** @return array<string, mixed> */
    public function toSearchableArray(): array;

    /** @return array<string, mixed> */
    public function scoutMetadata(): array;

    public function pushSoftDeleteMetadata(): void;

    /** @return Collection<int, Model&SearchableModel> */
    public function getScoutModelsByIds(Builder $builder, array $ids): Collection;

}
