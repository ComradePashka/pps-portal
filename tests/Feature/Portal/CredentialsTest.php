<?php

namespace Tests\Feature\Portal;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_central_user_and_asks_to_verify_the_email(): void
    {
        Notification::fake();
        $browser = $this->browser();

        $browser->post(self::PORTAL.'/register', [
            'name' => 'Fah',
            'email' => 'Fah@Example.com',
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])->assertRedirect(self::PORTAL);

        $user = User::query()->sole();
        $this->assertSame('fah@example.com', $user->email);
        $this->assertTrue(Hash::check('a-long-passphrase', $user->password));
        $this->assertNotNull($user->public_id);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertSame('Fah', $browser->userOn(self::PORTAL));
    }

    public function test_login_is_rate_limited(): void
    {
        User::factory()->create(['email' => 'fah@example.com']);
        $browser = $this->browser();

        for ($i = 0; $i < 5; $i++) {
            $browser->post(self::PORTAL.'/login', ['email' => 'fah@example.com', 'password' => 'wrong']);
        }

        $browser->post(self::PORTAL.'/login', ['email' => 'fah@example.com', 'password' => 'password'])->assertTooManyRequests();
        $this->assertNull($browser->userOn(self::PORTAL));
    }

    public function test_changing_the_password_ends_other_sessions_but_not_this_one(): void
    {
        User::factory()->create(['name' => 'Fah', 'email' => 'fah@example.com']);
        [$here, $elsewhere] = [$this->browser(), $this->browser()];

        foreach ([$here, $elsewhere] as $browser) {
            $browser->post(self::PORTAL.'/login', ['email' => 'fah@example.com', 'password' => 'password', 'remember' => 'on']);
            $this->assertSame('Fah', $browser->userOn(self::PORTAL));
        }

        $here->request('PUT', self::PORTAL.'/user/password', [
            'current_password' => 'password',
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Fah', $here->userOn(self::PORTAL));
        $this->assertNull($elsewhere->userOn(self::PORTAL));
    }

    public function test_resetting_the_password_of_an_unverified_account_removes_attached_sign_in_methods(): void
    {
        $user = User::factory()->unverified()->create();
        $user->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => 'attacker']);

        $this->browser()->post(self::PORTAL.'/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'a-long-passphrase',
            'password_confirmation' => 'a-long-passphrase',
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame(0, $user->socialAccounts()->count());
        $this->assertSame(1, $user->session_epoch);
    }

    public function test_reset_links_point_to_the_portal(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->browser()->post(self::PORTAL.'/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $mail): bool => str_starts_with($mail->toMail($user)->actionUrl, self::PORTAL.'/reset-password/'));
    }
}
