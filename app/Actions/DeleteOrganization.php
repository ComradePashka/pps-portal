<?php

namespace App\Actions;

use App\Models\MediaAsset;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Deletes an empty Organization and the original images only it managed.
 */
class DeleteOrganization
{
    public function handle(Organization $organization): void
    {
        $files = DB::transaction(function () use ($organization): array {
            $organization = Organization::query()->lockForUpdate()->findOrFail($organization->id);
            $assets = MediaAsset::query()->where('managed_by_organization_id', $organization->id)->get();

            if ($organization->brands()->exists()) {
                throw ValidationException::withMessages(['delete' => 'Delete its Brands first.']);
            }

            if (MediaAsset::query()->whereKey($assets->modelKeys())->whereHas('uses', fn ($uses) => $uses->published())->exists()) {
                throw ValidationException::withMessages(['delete' => 'Another Brand still shows images of this Organization.']);
            }

            foreach ($assets as $asset) {
                $asset->uses()->delete();
                $asset->delete();
            }

            $organization->delete();

            return $assets->map->only(['disk', 'path'])->all();
        });

        foreach ($files as ['disk' => $disk, 'path' => $path]) {
            Storage::disk($disk)->delete($path);
        }
    }
}
