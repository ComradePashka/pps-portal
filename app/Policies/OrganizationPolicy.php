<?php

namespace App\Policies;

use App\Models\Organization;
use App\Models\User;

/**
 * A superadmin manages every Organization and its list of Brands, but sees a
 * Brand's customers and content only as one of its owners.
 */
class OrganizationPolicy
{
    public function create(User $user): bool
    {
        return $user->is_superadmin;
    }

    public function manage(User $user, Organization $organization): bool
    {
        return $user->is_superadmin || $organization->isOwnedBy($user);
    }

    public function delete(User $user, Organization $organization): bool
    {
        return $user->is_superadmin;
    }
}
