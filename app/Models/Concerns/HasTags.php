<?php

namespace App\Models\Concerns;

use App\Models\Brand;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

trait HasTags
{
    /** @return MorphToMany<Tag, $this> */
    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable')->orderBy('name');
    }

    public function syncTags(Brand $brand, ?string $input): void
    {
        $this->tags()->sync(Tag::fromInput($brand, $input)->pluck('id'));
        $this->unsetRelation('tags');
    }

    /** @return list<array{name: string, slug: string}> */
    public function tagList(): array
    {
        return array_values($this->tags->map(fn (Tag $tag): array => $tag->only(['name', 'slug']))->all());
    }
}
