<?php

namespace App\Models;

use App\Models\Concerns\HasBrandSlug;
use App\Models\Concerns\HasTags;
use App\Models\Concerns\SearchesText;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Something for sale. A unique handmade item simply has a stock of one.
 */
#[Fillable(['category_id', 'name', 'slug', 'sku', 'description', 'price_cents', 'stock', 'seo_title', 'seo_description', 'is_published'])]
class Product extends Model
{
    use HasBrandSlug, HasTags, SearchesText;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'price_cents' => 'integer', 'stock' => 'integer'];
    }

    /** @return list<string> */
    protected function searchable(): array
    {
        return ['name', 'description', 'sku', 'category.name', 'tags.name'];
    }

    /** @param Builder<Product> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return BelongsTo<ProductCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class);
    }

    /** @return BelongsToMany<BrandMedia, $this> */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(BrandMedia::class, 'product_image')
            ->whereNull('brand_media.removed_at')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    public function path(): string
    {
        return "/shop/{$this->slug}";
    }

    /** @return array<string, mixed> */
    public function toPublicArray(): array
    {
        $image = $this->images->first();

        return [
            ...$this->only(['id', 'name', 'price_cents', 'stock']),
            'path' => $this->path(),
            'category' => $this->category?->name,
            'image' => $image?->toPublicArray(),
        ];
    }
}
