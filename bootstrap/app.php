<?php

use App\Http\Controllers\CertificateController;
use App\Http\Middleware\EnforceAuthorizationRequestPolicy;
use App\Http\Middleware\EnsureBrandSite;
use App\Http\Middleware\EnsureSessionIsValidForSite;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RelayLocalFacebookSignIn;
use App\Http\Middleware\ResolveSite;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: fn () => Route::get('internal/certificate', CertificateController::class),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([RelayLocalFacebookSignIn::class, ResolveSite::class]);

        $middleware->web(append: [
            EnsureSessionIsValidForSite::class,
            EnforceAuthorizationRequestPolicy::class,
            HandleInertiaRequests::class,
        ]);

        // The session must be checked before anything trusts its user.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, EnsureSessionIsValidForSite::class);

        // On a Brand domain, signing in starts the OIDC flow.
        $middleware->redirectGuestsTo(fn (Request $request): string => $request->getHost() === config('portal.host')
            ? route('login')
            : route('brand.auth.login', ['return_to' => $request->getRequestUri()]));

        $middleware->alias(['brand' => EnsureBrandSite::class]);
        $middleware->preventRequestForgery(except: ['auth/social/apple/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
