<?php

namespace App\Http\Middleware;

use App\Models\BrandDomain;
use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves the hostname to the portal or a registered Brand; other hosts get a 404.
 */
class ResolveSite
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up', 'internal/certificate')) {
            return $next($request);
        }

        $host = strtolower($request->getHost());

        if ($host === config('portal.host')) {
            $site = Site::portal();
        } else {
            $domain = BrandDomain::query()->with('brand')->where('host', $host)->first();
            abort_if($domain === null, 404);
            $site = Site::brand($domain);
        }

        app()->instance(Site::class, $site);

        return $next($request);
    }
}
