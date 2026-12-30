<?php

namespace App\Policies;

use App\Models\Brand;
use App\Models\User;

class BrandPolicy
{
    /**
     * Invitations, members and other administrative data.
     */
    public function manage(User $user, Brand $brand): bool
    {
        return $brand->organization->isOwnedBy($user);
    }

    /**
     * Contributors publish directly; there is no approval step.
     */
    public function contribute(User $user, Brand $brand): bool
    {
        return $brand->members()->active()->where('user_id', $user->id)->exists()
            || $this->manage($user, $brand);
    }
}
