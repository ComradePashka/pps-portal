<?php

namespace App\Models;

use App\Models\Concerns\HasBrandSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A virtual folder. Moving images between galleries never changes their addresses.
 */
#[Fillable(['title', 'slug', 'description', 'seo_title', 'seo_description', 'is_published', 'position', 'cover_id'])]
class Gallery extends Model
{
    use HasBrandSlug;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    /** @param Builder<Gallery> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** @return BelongsToMany<BrandMedia, $this> */
    public function images(): BelongsToMany
    {
        return $this->belongsToMany(BrandMedia::class, 'gallery_image')->whereNull('brand_media.removed_at');
    }

    /** @return BelongsTo<BrandMedia, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(BrandMedia::class, 'cover_id')->whereNull('removed_at');
    }

    public function coverImage(): ?BrandMedia
    {
        return $this->cover ?? $this->images()->with('asset')->latest('published_at')->first();
    }

    public function path(): string
    {
        return "/gallery/{$this->slug}";
    }
}
