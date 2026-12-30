<?php

namespace App\Policies;

use App\Models\BrandMedia;
use App\Models\User;

class BrandMediaPolicy
{
    /**
     * Title, text, tags and galleries of one's own work, while working with the Brand.
     */
    public function update(User $user, BrandMedia $use): bool
    {
        return $user->can('manage', $use->brand)
            || (($use->asset->managed_by_user_id === $user->id || $use->published_by_user_id === $user->id) && $user->can('contribute', $use->brand));
    }

    /**
     * The artist may always remove their own work, also after leaving.
     */
    public function remove(User $user, BrandMedia $use): bool
    {
        return $use->asset->managed_by_user_id === $user->id
            || $use->published_by_user_id === $user->id
            || $use->brand->organization->isOwnedBy($user);
    }
}
