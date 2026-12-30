<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * One original file. It is managed by a person or an Organization, never by a
 * Brand; Brands use it through BrandMedia.
 */
#[Fillable(['managed_by_user_id', 'managed_by_organization_id', 'uploaded_by_user_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'width', 'height', 'sha256', 'alt_text', 'file_slug'])]
class MediaAsset extends Model
{
    use HasUuids;

    /** @return BelongsTo<Organization, $this> */
    public function managingOrganization(): BelongsTo
    {
        return $this->belongsTo(Organization::class, 'managed_by_organization_id');
    }

    /** @return HasMany<MediaCredit, $this> */
    public function credits(): HasMany
    {
        return $this->hasMany(MediaCredit::class);
    }

    /** @return HasMany<BrandMedia, $this> */
    public function uses(): HasMany
    {
        return $this->hasMany(BrandMedia::class);
    }

    /**
     * Path of a public web copy. These never contain the original's metadata.
     */
    public function webPath(int $width): string
    {
        return $this->copyPath("{$width}.webp");
    }

    /**
     * JPEG for link previews (1200 x 630), or in proportions Instagram accepts.
     *
     * @param  'preview'|'social'  $kind
     */
    public function sharePath(string $kind): string
    {
        return $this->copyPath("{$kind}.jpg");
    }

    private function copyPath(string $name): string
    {
        return "media/{$this->id}/".($this->file_slug === null ? '' : "{$this->file_slug}-").$name;
    }

    /**
     * @param  'preview'|'social'  $kind
     */
    public function shareUrl(string $kind): string
    {
        return Storage::disk(config('portal.media.public_disk'))->url($this->sharePath($kind));
    }

    public function webUrl(int $width): string
    {
        return Storage::disk(config('portal.media.public_disk'))->url($this->webPath($width));
    }

    /**
     * What a public page may know about this asset.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id' => $this->id,
            'alt' => $this->alt_text,
            'small' => $this->webUrl(config('portal.media.widths.small')),
            'thumbnail' => $this->webUrl(config('portal.media.widths.thumbnail')),
            'full' => $this->webUrl(config('portal.media.widths.full')),
            'width' => $this->width,
            'height' => $this->height,
            'credits' => $this->credits->map(fn (MediaCredit $credit): array => [
                'name' => $credit->name,
                'role' => $credit->role,
                'slug' => $credit->artistProfile?->slug,
            ])->all(),
        ];
    }
}
