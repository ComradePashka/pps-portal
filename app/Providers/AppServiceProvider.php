<?php

namespace App\Providers;

use App\Http\Middleware\EnsureSessionIsValidForSite;
use App\Listeners\EndAllSessions;
use App\Models\OAuthClient;
use App\Services\Distribution\ShareContent;
use App\Services\Oidc\PublicIdSubjectResolver;
use App\Services\Oidc\UserClaimProvider;
use App\Support\Site;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Passport\Passport;
use Mindtwo\LaravelIdentity\Contracts\SubjectIdentifierResolver;
use Mindtwo\LaravelIdentity\Identity;
use Mindtwo\LaravelIdentity\Logout\RevokeOidcTokensOnLogout;
use Psr\Http\Client\ClientInterface;
use SocialiteProviders\Apple\Provider as AppleProvider;
use SocialiteProviders\Manager\SocialiteWasCalled;
use SocialiteProviders\Microsoft\Provider as MicrosoftProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        Passport::$deviceCodeGrantEnabled = false;

        $this->app->singleton(SubjectIdentifierResolver::class, PublicIdSubjectResolver::class);
        $this->app->tag(UserClaimProvider::class, 'identity.claims');
        $this->app->tag([RevokeOidcTokensOnLogout::class, EndAllSessions::class], 'identity.logout_listeners');

        $this->app->bind(ClientInterface::class, fn (): GuzzleClient => new GuzzleClient([
            'connect_timeout' => 3,
            'timeout' => 10,
            'allow_redirects' => false,
        ]));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn (): Password => Password::min(12));

        Relation::morphMap(ShareContent::TYPES);
        $this->configureIssuer();
        $this->configureSessions();

        Event::listen(function (SocialiteWasCalled $event): void {
            $event->extendSocialite('apple', AppleProvider::class);
            $event->extendSocialite('microsoft', MicrosoftProvider::class);
        });
    }

    private function configureIssuer(): void
    {
        Passport::useClientModel(OAuthClient::class);
        Passport::tokensExpireIn(now()->addMinutes(15));
        Passport::refreshTokensExpireIn(now()->addHour());

        Passport::authorizationView(fn (array $parameters) => Inertia::render('portal/Authorize', [
            'client' => $parameters['client']->name,
            'scopes' => collect($parameters['scopes'])->pluck('description'),
            'authToken' => $parameters['authToken'],
        ]));

        Identity::endSessionView(fn (array $data) => Inertia::render('portal/ConfirmLogout', [
            'client' => $data['client']->name,
            'fields' => request()->only(['id_token_hint', 'client_id', 'post_logout_redirect_uri', 'state']),
        ]));

        // The issuer's package routes have no host, so keep them off Brand domains.
        Event::listen(function (RouteMatched $event): void {
            if (Str::startsWith((string) $event->route->getName(), ['passport.', 'identity.'])) {
                abort_unless(Site::current()->isPortal(), 404);
            }
        });
    }

    private function configureSessions(): void
    {
        Event::listen(function (Login $event): void {
            if ($event->guard === 'web' && request()->hasSession()) {
                request()->session()->put(EnsureSessionIsValidForSite::EPOCH, $event->user->session_epoch);
            }
        });
    }
}
