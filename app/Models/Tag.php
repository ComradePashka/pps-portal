<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A label shared by one Brand's images and products.
 */
#[Fillable(['name', 'slug', 'is_default'])]
class Tag extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return MorphToMany<BrandMedia, $this> */
    public function images(): MorphToMany
    {
        return $this->morphedByMany(BrandMedia::class, 'taggable');
    }

    /** @return MorphToMany<Product, $this> */
    public function products(): MorphToMany
    {
        return $this->morphedByMany(Product::class, 'taggable');
    }

    /**
     * Turn "UV, neon" into tags, creating the ones that do not exist.
     *
     * @return Collection<int, Tag>
     */
    public static function fromInput(Brand $brand, ?string $input): Collection
    {
        return collect(explode(',', (string) $input))
            ->map(fn (string $name): string => Str::limit(Str::squish($name), 60, ''))
            // Names without Latin letters, such as Lao, still need a usable slug.
            ->mapWithKeys(fn (string $name): array => [Str::slug($name) ?: ($name === '' ? '' : 'tag-'.substr(sha1(Str::lower($name)), 0, 10)) => $name])
            ->reject(fn (string $name, string $slug): bool => $slug === '')
            ->map(fn (string $name, string $slug): Tag => $brand->tags()->firstOrCreate(['slug' => $slug], ['name' => $name]))
            ->values();
    }
}
