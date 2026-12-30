<?php

namespace App\Actions;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as SocialUser;

/**
 * Maps a social identity to the one central user.
 *
 * Accounts are matched only by the provider's own user ID. A matching email is
 * never linked automatically, because not every provider proves that the person
 * controls the address.
 */
class ResolveSocialLogin
{
    public function signIn(string $provider, SocialUser $social): User
    {
        $account = $this->find($provider, $social);

        if ($account !== null) {
            return $account->user;
        }

        $email = Str::lower((string) $social->getEmail());

        if ($email === '') {
            $this->fail('This provider did not share an email address. Register with your email, then connect the provider from your account.');
        }

        if (User::query()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $this->fail('An account with this email already exists. Sign in the way you did before, then connect this provider from your account.');
        }

        return DB::transaction(function () use ($provider, $social, $email): User {
            $user = new User([
                'name' => $social->getName() ?: ($social->getNickname() ?: Str::before($email, '@')),
                'email' => $email,
            ]);

            if ($this->provesEmail($provider, $social)) {
                $user->email_verified_at = now();
            }

            $user->save();
            $this->attach($user, $provider, $social);

            return $user;
        });
    }

    public function link(User $user, string $provider, SocialUser $social): void
    {
        $account = $this->find($provider, $social);

        if ($account !== null && ! $account->user->is($user)) {
            $this->fail('This provider account is already connected to another user.');
        }

        if ($account === null && $user->socialAccounts()->where('provider', $provider)->exists()) {
            $this->fail('A different account from this provider is already connected. Disconnect it first.');
        }

        if ($account === null) {
            $this->attach($user, $provider, $social);
        }
    }

    private function find(string $provider, SocialUser $social): ?SocialAccount
    {
        return SocialAccount::query()
            ->with('user')
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $social->getId())
            ->first();
    }

    private function attach(User $user, string $provider, SocialUser $social): void
    {
        $user->socialAccounts()->create([
            'provider' => $provider,
            'provider_user_id' => (string) $social->getId(),
            'email' => $social->getEmail(),
        ]);
    }

    /**
     * Socialite requests only GitHub's verified primary address, and Apple states
     * verification in its signed token. Microsoft and Facebook give no such proof.
     */
    private function provesEmail(string $provider, SocialUser $social): bool
    {
        return match ($provider) {
            'github' => true,
            'apple' => filter_var($social->getRaw()['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN),
            default => false,
        };
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['social' => $message]);
    }
}
