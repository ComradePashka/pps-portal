<?php

namespace App\Http\Controllers\Portal;

use App\Actions\ResolveSocialLogin;
use App\Http\Controllers\Controller;
use App\Support\SocialProviders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class SocialAuthController extends Controller
{
    private const LINKING = 'social.linking';

    public function __construct(private readonly ResolveSocialLogin $social) {}

    public function redirect(Request $request, string $provider): SymfonyRedirect
    {
        $this->ensureEnabled($provider);
        $request->session()->forget(self::LINKING);

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Connect a provider to the signed-in user.
     */
    public function link(Request $request, string $provider): SymfonyRedirect
    {
        $this->ensureEnabled($provider);

        if ($this->needsPasswordConfirmation($request)) {
            return $this->confirmPassword();
        }

        $request->session()->put(self::LINKING, ['provider' => $provider, 'user' => $request->user()->id]);

        return Socialite::driver($provider)->redirect();
    }

    public function unlink(Request $request, string $provider): RedirectResponse
    {
        if ($this->needsPasswordConfirmation($request)) {
            return $this->confirmPassword();
        }

        $user = $request->user();
        $others = $user->socialAccounts()->where('provider', '!=', $provider)->exists();

        if ($user->password === null && ! $others) {
            throw ValidationException::withMessages(['social' => 'Set a password first, or you could not sign in again.']);
        }

        $user->socialAccounts()->where('provider', $provider)->delete();

        return back();
    }

    /**
     * Apple answers with a cross-site POST, which carries no Lax session cookie.
     * Repeating it as a GET lets the normal state check run.
     */
    public function relayPost(Request $request, string $provider): RedirectResponse
    {
        return redirect()->route('social.callback', [
            'provider' => $provider,
            ...array_filter($request->only(['code', 'state', 'error']), is_string(...)),
        ], 303);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $this->ensureEnabled($provider);
        $linking = $request->session()->pull(self::LINKING);

        try {
            $identity = Socialite::driver($provider)->user();
        } catch (Throwable $e) {
            Log::warning('Social sign-in failed.', ['provider' => $provider, 'reason' => $e::class]);

            return $this->failed($request, 'Sign-in with this provider did not complete. Please try again.');
        }

        try {
            if ($request->user() !== null) {
                if ($linking !== ['provider' => $provider, 'user' => $request->user()->id]) {
                    return redirect()->route('portal.home');
                }

                $this->social->link($request->user(), $provider, $identity);

                return redirect()->route('portal.home')->with('status', 'Provider connected.');
            }

            $user = $this->social->signIn($provider, $identity);
        } catch (ValidationException $e) {
            return $this->failed($request, $e->getMessage());
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        if ($user->wasRecentlyCreated && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return redirect()->intended(route('portal.home'));
    }

    /**
     * Changing sign-in methods needs a recent password, so that a session left
     * open cannot be turned into permanent access.
     */
    private function needsPasswordConfirmation(Request $request): bool
    {
        $confirmedAt = (int) $request->session()->get('auth.password_confirmed_at', 0);

        return $request->user()->password !== null
            && now()->getTimestamp() - $confirmedAt > (int) config('auth.password_timeout');
    }

    private function confirmPassword(): RedirectResponse
    {
        redirect()->setIntendedUrl(route('portal.home'));

        return redirect()->route('password.confirm');
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect()
            ->route($request->user() === null ? 'login' : 'portal.home')
            ->withErrors(['social' => $message]);
    }

    private function ensureEnabled(string $provider): void
    {
        abort_unless(array_key_exists($provider, SocialProviders::enabled()), 404);
    }
}
