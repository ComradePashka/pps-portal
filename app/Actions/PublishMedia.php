<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\WebImages;
use Illuminate\Support\Facades\DB;

class PublishMedia
{
    public function __construct(private readonly WebImages $images) {}

    /**
     * @param  array{title?: string|null, description?: string|null, in_gallery?: bool}  $details
     */
    public function publish(User $user, Brand $brand, MediaAsset $asset, array $details = []): BrandMedia
    {
        return DB::transaction(function () use ($user, $brand, $asset, $details): BrandMedia {
            $this->lock($asset->id);
            $this->images->create($asset);

            $use = $brand->media()->firstOrNew(['media_asset_id' => $asset->id]);
            $isNew = ! $use->exists;

            if ($isNew) {
                $use->fill($details);
                $use->slug = BrandMedia::freeSlug($brand, $details['title'] ?? $asset->alt_text, 'photo');
            }

            $use->fill([
                'published_by_user_id' => $user->id,
                'published_at' => now(),
                'removed_by_user_id' => null,
                'removed_at' => null,
            ])->save();

            if ($isNew) {
                $use->tags()->sync($brand->tags()->where('is_default', true)->pluck('id'));
            }

            return $use;
        });
    }

    /**
     * End one Brand's use. The original, its credits and other uses remain; the
     * public copies go only when nobody uses them any more.
     */
    public function remove(User $user, BrandMedia $use): void
    {
        DB::transaction(function () use ($user, $use): void {
            $asset = $this->lock($use->media_asset_id);
            $use->update(['removed_by_user_id' => $user->id, 'removed_at' => now()]);

            if ($asset->uses()->published()->doesntExist()) {
                $this->images->delete($asset);
            }
        });
    }

    /**
     * Keeps a publish and a removal of the same asset from overlapping.
     */
    private function lock(string $assetId): MediaAsset
    {
        return MediaAsset::query()->lockForUpdate()->findOrFail($assetId);
    }
}
