<?php

namespace App\Services\Oidc;

use App\Models\User;
use Laravel\Passport\Client;
use Laravel\Passport\Contracts\OAuthenticatable;
use LogicException;
use Mindtwo\LaravelIdentity\Contracts\SubjectIdentifierResolver;

/**
 * Uses the opaque public UUID as `sub` instead of the database key.
 */
class PublicIdSubjectResolver implements SubjectIdentifierResolver
{
    public function resolve(OAuthenticatable $user, Client $client): string
    {
        if (! $user instanceof User) {
            throw new LogicException('Only central users can be OIDC subjects.');
        }

        return $user->public_id;
    }
}
