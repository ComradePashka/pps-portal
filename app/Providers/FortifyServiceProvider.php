<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Http\Responses\SignedInResponse;
use App\Support\SocialProviders;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, SignedInResponse::class);
        $this->app->singleton(RegisterResponse::class, SignedInResponse::class);
    }

    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);

        Fortify::loginView(fn () => Inertia::render('portal/Login', [
            'providers' => $this->providers(),
        ]));
        Fortify::registerView(fn () => Inertia::render('portal/Register', [
            'providers' => $this->providers(),
        ]));
        Fortify::requestPasswordResetLinkView(fn () => Inertia::render('portal/ForgotPassword'));
        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('portal/ResetPassword', [
            'email' => $request->query('email'),
            'token' => $request->route('token'),
        ]));
        Fortify::verifyEmailView(fn () => Inertia::render('portal/VerifyEmail'));
        Fortify::confirmPasswordView(fn () => Inertia::render('portal/ConfirmPassword'));

        RateLimiter::for('login', fn (Request $request): array => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
    }

    /** @return list<array{name: string, label: string}> */
    private function providers(): array
    {
        return collect(SocialProviders::enabled())
            ->map(fn (string $label, string $name): array => ['name' => $name, 'label' => $label])
            ->values()
            ->all();
    }
}
