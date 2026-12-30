<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

class PagePolicy
{
    /**
     * An artist may edit the page they were given while they work with the Brand.
     */
    public function update(User $user, Page $page): bool
    {
        return $user->can('manage', $page->brand)
            || ($page->editor_user_id === $user->id && $user->can('contribute', $page->brand));
    }
}
