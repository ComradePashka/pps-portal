<?php

namespace App\Http\Middleware;

use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Symfony\Component\HttpFoundation\Response;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Only public Brand pages are rendered on the server.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Site::current()->isPortal()) {
            config(['inertia.ssr.enabled' => false]);
        }

        return parent::handle($request, $next);
    }

    /**
     * Shared props are visible in the browser, so they hold public data only.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $brand = Site::current()->brandModel();

        return [
            ...parent::share($request),
            'user' => fn (): ?array => $request->user()?->only(['name']),
            'brand' => $brand?->only(['name', 'slug', 'tagline']),
            'csrf' => fn (): string => csrf_token(),
            'status' => fn (): ?string => $request->session()->get('status'),
            'error' => fn (): ?string => $request->session()->get('error'),
        ];
    }
}
