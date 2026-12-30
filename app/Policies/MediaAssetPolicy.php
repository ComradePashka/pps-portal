<?php

namespace App\Policies;

use App\Models\MediaAsset;
use App\Models\User;

class MediaAssetPolicy
{
    /**
     * Whoever manages an asset decides which Brands may use it. A Brand owner
     * cannot reuse, or put back, an artist's own work.
     */
    public function publish(User $user, MediaAsset $asset): bool
    {
        return $asset->managed_by_user_id === $user->id
            || $asset->managingOrganization?->isOwnedBy($user) === true;
    }
}
