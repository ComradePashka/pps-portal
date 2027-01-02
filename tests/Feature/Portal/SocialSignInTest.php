<?php

namespace Tests\Feature\Portal;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Browser;
use Tests\TestCase;

class SocialSignInTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = self::PORTAL.'/auth/social/%s/callback?code=code&state=state';

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['facebook', 'apple', 'microsoft', 'github'] as $provider) {
            config(["services.{$provider}.client_id" => 'client', "services.{$provider}.client_secret" => 'secret']);
        }
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    private function providerReturns(string $provider, string $id, ?string $email, array $raw = []): void
    {
        Socialite::fake($provider, (new SocialUser)->setRaw($raw)->map(['id' => $id, 'name' => 'Robyn', 'email' => $email]));
    }

    private function signedIn(User $user): Browser
    {
        $browser = $this->browser();
        $browser->post(self::PORTAL.'/login', ['email' => $user->email, 'password' => 'password']);

        return $browser;
    }

    /** @return array<string, array{string, array<string, mixed>, bool}> */
    public static function providers(): array
    {
        return [
            'GitHub verified address' => ['github', [], true],
            'Apple verified address' => ['apple', ['email_verified' => 'true'], true],
            'Apple unverified address' => ['apple', ['email_verified' => 'false'], false],
            'Microsoft gives no proof' => ['microsoft', ['email_verified' => true], false],
            'Facebook gives no proof' => ['facebook', [], false],
        ];
    }

    /**
     * @param  array<string, mixed>  $raw
     */
    #[DataProvider('providers')]
    public function test_a_new_person_gets_one_central_user(string $provider, array $raw, bool $verified): void
    {
        $this->providerReturns($provider, '42', 'robyn@example.com', $raw);

        foreach ([1, 2] as $visit) {
            $browser = $this->browser();
            $browser->get(sprintf(self::CALLBACK, $provider));
            $this->assertSame('Robyn', $browser->userOn(self::PORTAL));
        }

        $this->assertSame($verified, User::query()->sole()->hasVerifiedEmail());
    }

    public function test_a_matching_email_is_never_linked_automatically(): void
    {
        User::factory()->create(['email' => 'robyn@example.com']);
        $this->providerReturns('github', '42', 'Robyn@Example.com');

        $browser = $this->browser();
        $browser->get(sprintf(self::CALLBACK, 'github'))->assertRedirect(self::PORTAL.'/login')->assertSessionHasErrors('social');

        $this->assertNull($browser->userOn(self::PORTAL));
        $this->assertSame(0, SocialAccount::query()->count());
    }

    public function test_a_provider_without_an_email_cannot_create_a_user(): void
    {
        $this->providerReturns('facebook', '42', null);

        $this->browser()->get(sprintf(self::CALLBACK, 'facebook'))->assertSessionHasErrors('social');

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_signed_in_user_connects_a_provider_after_confirming_the_password(): void
    {
        $user = User::factory()->create();
        $this->providerReturns('github', '42', 'other@example.com');
        $browser = $this->signedIn($user);

        $browser->post(self::PORTAL.'/auth/social/github/link')->assertRedirect(self::PORTAL.'/user/confirm-password');
        $browser->post(self::PORTAL.'/user/confirm-password', ['password' => 'password']);
        $browser->post(self::PORTAL.'/auth/social/github/link')->assertRedirect();
        $browser->get(sprintf(self::CALLBACK, 'github'));

        $this->assertTrue($user->socialAccounts()->where('provider_user_id', '42')->exists());
    }

    public function test_a_callback_the_user_did_not_start_connects_nothing(): void
    {
        $user = User::factory()->create();
        $this->providerReturns('github', 'attacker', 'attacker@example.com');

        $this->signedIn($user)->get(sprintf(self::CALLBACK, 'github'));

        $this->assertSame(0, SocialAccount::query()->count());
    }

    public function test_a_provider_account_cannot_be_moved_to_another_user(): void
    {
        $owner = User::factory()->create();
        $owner->socialAccounts()->create(['provider' => 'github', 'provider_user_id' => '42']);
        $this->providerReturns('github', '42', 'x@example.com');

        $browser = $this->signedIn(User::factory()->create());
        $browser->post(self::PORTAL.'/user/confirm-password', ['password' => 'password']);
        $browser->post(self::PORTAL.'/auth/social/github/link');
        $browser->get(sprintf(self::CALLBACK, 'github'))->assertSessionHasErrors('social');

        $this->assertTrue(SocialAccount::query()->sole()->user->is($owner));
    }

    public function test_the_only_sign_in_method_cannot_be_disconnected(): void
    {
        $this->providerReturns('github', '42', 'robyn@example.com');
        $browser = $this->browser();
        $browser->get(sprintf(self::CALLBACK, 'github'));

        $browser->request('DELETE', self::PORTAL.'/auth/social/github/link')->assertSessionHasErrors('social');

        $this->assertSame(1, SocialAccount::query()->count());
    }

    public function test_the_apple_post_is_repeated_as_a_get(): void
    {
        $this->browser()
            ->post(self::PORTAL.'/auth/social/apple/callback', ['code' => 'c', 'state' => 's', 'user' => '{"name":"private"}'])
            ->assertStatus(303)
            ->assertRedirect(self::PORTAL.'/auth/social/apple/callback?code=c&state=s');
    }

    public function test_facebooks_local_answer_is_passed_to_the_portal_only_in_development(): void
    {
        $answer = 'http://localhost/auth/social/facebook/callback?code=c&state=s&next=https://evil.example';

        $this->browser()->get($answer)->assertRedirect(self::PORTAL.'/auth/social/facebook/callback?code=c&state=s');
        $this->browser()->get('http://localhost/auth/social/github/callback?code=c&state=s')->assertNotFound();

        $this->app['env'] = 'production';
        $this->browser()->get($answer)->assertNotFound();
    }

    public function test_an_unconfigured_provider_is_not_offered(): void
    {
        config(['services.github.client_id' => null]);

        $this->browser()->get(self::PORTAL.'/auth/social/github/redirect')->assertNotFound();
    }
}
