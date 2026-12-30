<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Every word must appear somewhere: in a column or in a related record.
 */
trait SearchesText
{
    /**
     * Columns to look in, as "column" or "relation.column".
     *
     * @return list<string>
     */
    abstract protected function searchable(): array;

    /** @param Builder<static> $query */
    public function scopeSearch(Builder $query, ?string $text): void
    {
        foreach (array_slice(explode(' ', Str::squish(Str::limit((string) $text, 200, ''))), 0, 8) as $word) {
            if ($word === '') {
                continue;
            }

            $pattern = '%'.addcslashes($word, '%_\\').'%';

            $query->where(function (Builder $any) use ($pattern): void {
                foreach ($this->searchable() as $column) {
                    str_contains($column, '.')
                        ? $any->orWhereHas(Str::beforeLast($column, '.'), fn (Builder $related) => $related->where(Str::afterLast($column, '.'), 'ilike', $pattern))
                        : $any->orWhere($this->qualifyColumn($column), 'ilike', $pattern);
                }
            });
        }
    }
}
