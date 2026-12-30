<?php

namespace App\Services\Oidc;

use Facile\OpenIDClient\Token\TokenSet;
use Facile\OpenIDClient\Token\TokenSetFactoryInterface;
use Facile\OpenIDClient\Token\TokenSetInterface;

/**
 * Brand sites only sign users in, so access and refresh tokens are dropped at once.
 *
 * This also skips the library's `at_hash` check, which protects an access token
 * we do not use and which is optional in the code flow (OIDC Core 3.1.3.8).
 */
class IdentityOnlyTokenSetFactory implements TokenSetFactoryInterface
{
    public function fromArray(array $array): TokenSetInterface
    {
        unset($array['access_token'], $array['refresh_token']);

        return TokenSet::fromParams($array);
    }
}
