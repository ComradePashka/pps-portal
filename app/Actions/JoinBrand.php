<?php

namespace App\Actions;

use App\Models\BrandInvitation;
use App\Models\BrandMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class JoinBrand
{
    /**
     * Accept an invitation together with the current collaboration agreement.
     */
    public function handle(User $user, BrandInvitation $invitation): BrandMember
    {
        return DB::transaction(function () use ($user, $invitation): BrandMember {
            $invitation->update(['accepted_at' => now()]);

            if ($user->artistProfile()->doesntExist()) {
                $user->artistProfile()->create(['name' => $user->name]);
            }

            return $invitation->brand->members()->updateOrCreate(['user_id' => $user->id], [
                'role' => $invitation->role,
                'agreement_version' => config('portal.collaboration_agreement.version'),
                'agreement_accepted_at' => now(),
                'left_at' => null,
            ]);
        });
    }
}
