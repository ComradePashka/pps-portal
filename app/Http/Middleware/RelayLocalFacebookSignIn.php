<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Facebook accepts plain HTTP only for "localhost", while the portal needs its
 * own name. In development this passes Facebook's answer on to the portal,
 * which holds the session and checks the state as usual.
 */
class RelayLocalFacebookSignIn
{
    private const PATH = 'auth/social/facebook/callback';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! app()->environment('local', 'testing') || $request->getHost() !== 'localhost'
            || ! $request->isMethod('GET') || ! $request->is(self::PATH)) {
            return $next($request);
        }

        $answer = array_filter($request->query(), is_string(...));
        $query = http_build_query(array_intersect_key($answer, array_flip(['code', 'state', 'error'])));

        return redirect()->away(rtrim((string) config('app.url'), '/').'/'.self::PATH.'?'.$query);
    }
}
