<?php

namespace App\Http\Controllers\Brand;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Oidc\BrandOidcClient;
use App\Services\Oidc\OidcLoginFailed;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Mindtwo\LaravelIdentity\Session\OidcSession;

/**
 * Signs users in to a Brand domain through the central OIDC issuer.
 */
class AuthController extends Controller
{
    private const ID_TOKEN = 'oidc.id_token';

    public function __construct(private readonly BrandOidcClient $oidc) {}

    public function login(Request $request): RedirectResponse
    {
        $returnTo = $this->localPath($request->query('return_to'));

        if ($request->user() !== null) {
            return redirect($returnTo);
        }

        return redirect()->away($this->oidc->begin(Site::current()->domain, $request->session(), $returnTo));
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_string($state) || ! is_string($code)) {
            return $this->failed('The authorization response has no code or state.');
        }

        try {
            $login = $this->oidc->complete(Site::current()->domain, $request->session(), $state, $code);
        } catch (OidcLoginFailed $e) {
            return $this->failed($e->getMessage());
        }

        $user = User::query()->where('public_id', $login->subject)->first();

        $stillActive = OidcSession::query()->whereKey($login->sessionId)->whereNull('revoked_at')->exists();

        if ($user === null || ! $stillActive) {
            return $this->failed('The central session is no longer active.');
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(self::ID_TOKEN, Crypt::encryptString($login->idToken));

        return redirect($login->returnTo);
    }

    /**
     * Sign out of this Brand only.
     */
    public function logout(Request $request): RedirectResponse
    {
        $this->endLocalSession($request);

        return redirect('/');
    }

    /**
     * Sign out here, then at the issuer, which ends every other session.
     */
    public function logoutEverywhere(Request $request): RedirectResponse
    {
        $domain = Site::current()->domain;
        $idToken = $request->session()->get(self::ID_TOKEN);
        $this->endLocalSession($request);

        return redirect()->away(rtrim((string) config('app.url'), '/').'/oauth/logout?'.http_build_query(array_filter([
            'client_id' => $domain->oidc_client_id,
            'id_token_hint' => $idToken === null ? null : Crypt::decryptString($idToken),
            'post_logout_redirect_uri' => $domain->url(),
        ])));
    }

    private function endLocalSession(Request $request): void
    {
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function failed(string $reason): RedirectResponse
    {
        Log::warning('Brand sign-in failed.', ['host' => Site::current()->domain->host, 'reason' => $reason]);

        return redirect('/')->with('error', 'Sign-in did not complete. Please try again.');
    }

    /**
     * Only same-site paths are allowed, so a link cannot redirect elsewhere.
     */
    private function localPath(mixed $path): string
    {
        return is_string($path) && preg_match('#^/(?![/\\\\])[^\\\\\x00-\x1f]*$#', $path) === 1 ? $path : '/';
    }
}
