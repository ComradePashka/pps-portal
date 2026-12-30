<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passport only demands PKCE from public clients. Our policy requires S256 PKCE,
 * state and nonce from every client.
 */
class EnforceAuthorizationRequestPolicy
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('passport.authorizations.authorize')) {
            $valid = $request->query('response_type') === 'code'
                && $request->query('code_challenge_method') === 'S256'
                && $request->filled(['code_challenge', 'state', 'nonce']);

            abort_unless($valid, 400, 'The authorization request must use the code flow with S256 PKCE, state and nonce.');
        }

        return $next($request);
    }
}
