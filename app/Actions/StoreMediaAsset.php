<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\MediaAsset;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Keeps the original file unchanged and records who manages and who made it.
 */
class StoreMediaAsset
{
    /**
     * @param  array{alt_text: string, title?: string|null, credit_name: string, credit_role: string}  $details
     */
    public function handle(User $user, Brand $brand, UploadedFile $file, array $details): MediaAsset
    {
        [$width, $height] = getimagesize($file->getRealPath());
        $id = (string) Str::uuid7();
        $disk = config('portal.media.original_disk');
        $path = $file->storeAs('originals', $id.'.'.$file->extension(), $disk);

        // The owner uploads for the workspace; an artist keeps control of their own work.
        $forOrganization = $brand->organization->isOwnedBy($user);

        return DB::transaction(function () use ($user, $brand, $file, $details, $width, $height, $id, $disk, $path, $forOrganization): MediaAsset {
            $asset = new MediaAsset([
                'managed_by_user_id' => $forOrganization ? null : $user->id,
                'managed_by_organization_id' => $forOrganization ? $brand->organization_id : null,
                'uploaded_by_user_id' => $user->id,
                'disk' => $disk,
                'path' => $path,
                'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'width' => $width,
                'height' => $height,
                'sha256' => hash_file('sha256', $file->getRealPath()),
                'alt_text' => $details['alt_text'],
                'file_slug' => rtrim(Str::limit(Str::slug($details['title'] ?? $details['alt_text']), 70, ''), '-') ?: null,
            ]);
            $asset->id = $id;
            $asset->save();

            $profile = $user->artistProfile;
            $asset->credits()->create([
                'artist_profile_id' => $profile?->name === $details['credit_name'] ? $profile->id : null,
                'name' => $details['credit_name'],
                'role' => $details['credit_role'],
            ]);

            return $asset;
        });
    }
}
