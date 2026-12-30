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
 * One Brand's use of one asset, with that Brand's own title, text and tags.
 */
#[Fillable(['media_asset_id', 'published_by_user_id', 'published_at', 'removed_by_user_id', 'removed_at', 'slug', 'title', 'description', 'alt_text', 'in_gallery'])]
class BrandMedia extends Model
{
    use HasBrandSlug, HasTags, SearchesText;

    protected $table = 'brand_media';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'removed_at' => 'datetime', 'in_gallery' => 'boolean'];
    }

    /** @return list<string> */
    protected function searchable(): array
    {
        return ['title', 'description', 'alt_text', 'asset.alt_text', 'tags.name', 'asset.credits.name'];
    }

    /** @param Builder<BrandMedia> $query */
    public function scopePublished(Builder $query): void
    {
        $query->whereNull('brand_media.removed_at');
    }

    /** @return BelongsTo<MediaAsset, $this> */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(MediaAsset::class, 'media_asset_id');
    }

    /** @return BelongsToMany<Gallery, $this> */
    public function galleries(): BelongsToMany
    {
        return $this->belongsToMany(Gallery::class, 'gallery_image');
    }

    public function path(): string
    {
        return "/photos/{$this->slug}";
    }

    public function alt(): string
    {
        return $this->alt_text ?? $this->asset->alt_text;
    }

    /**
     * What a public page may know about this image.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            ...$this->asset->toPublicArray(),
            'useId' => $this->id,
            'alt' => $this->alt(),
            'title' => $this->title,
            'description' => $this->description,
            'path' => $this->path(),
            'tags' => $this->tagList(),
        ];
    }
}
