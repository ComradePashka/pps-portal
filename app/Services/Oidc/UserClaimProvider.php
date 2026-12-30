<?php

namespace App\Services\Oidc;

use App\Models\User;
use Laravel\Passport\Contracts\OAuthenticatable;
use Mindtwo\LaravelIdentity\Contracts\ClaimProvider;

class UserClaimProvider implements ClaimProvider
{
    /**
     * @param  list<string>  $scopes
     * @return array<string, mixed>
     */
    public function getClaims(OAuthenticatable $user, array $scopes): array
    {
        if (! $user instanceof User) {
            return [];
        }

        return [
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
        ];
    }

    /** @return list<string> */
    public function handles(): array
    {
        return ['profile', 'email'];
    }
}
