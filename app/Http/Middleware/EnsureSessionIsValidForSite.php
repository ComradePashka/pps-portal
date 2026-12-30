<?php

namespace App\Http\Middleware;

use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * All sites share one session store, so a session is tied to the site that
 * created it, and ends when the user signs out everywhere.
 */
class EnsureSessionIsValidForSite
{
    public const EPOCH = 'auth.session_epoch';

    private const SITE = 'site';

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $session = $request->session();
        $site = Site::current()->key();

        if ($session->get(self::SITE, $site) !== $site) {
            $session->invalidate();
            $session->regenerateToken();
        }

        $session->put(self::SITE, $site);

        $user = $request->user();

        if ($user !== null && $session->get(self::EPOCH) !== $user->session_epoch) {
            Auth::guard('web')->logoutCurrentDevice();
            $session->invalidate();
            $session->regenerateToken();
            $session->put(self::SITE, $site);
        }

        return $next($request);
    }
}
