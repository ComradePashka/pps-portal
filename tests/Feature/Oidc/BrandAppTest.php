<?php

namespace Tests\Feature\Oidc;

use App\Models\OAuthClient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

/**
 * A game for desktop, phones or the web that signs in without a secret.
 */
class BrandAppTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    private function register(string $redirects): TestResponse
    {
        return $this->as($this->owner)->post(self::PORTAL.'/organizations/'.$this->brand->organization->slug.'/brands/jungle-fairies/apps', ['name' => 'Vang Vieng Online', 'redirects' => $redirects]);
    }

    private function authorizeApp(OAuthClient $app, User $user, string $verifier, string $redirect): TestResponse
    {
        return $this->as($user)->get(self::PORTAL.'/oauth/authorize?'.http_build_query([
            'client_id' => $app->id, 'redirect_uri' => $redirect, 'response_type' => 'code', 'scope' => 'openid profile', 'state' => 's', 'nonce' => 'n',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='), 'code_challenge_method' => 'S256',
        ]));
    }

    /** Desktop on any local port, a phone, and a web build on the Brand's site. */
    #[TestWith(['http://127.0.0.1:53187/callback'])]
    #[TestWith(['com.example.game:/callback'])]
    #[TestWith([self::SITE.'/play/callback'])]
    public function test_an_app_signs_in_without_a_secret(string $redirect): void
    {
        $this->register("http://127.0.0.1/callback\ncom.example.game:/callback\n".self::SITE.'/play/callback')->assertSessionHasNoErrors();
        $app = $this->brand->apps()->firstOrFail();
        $this->assertNull($app->secret);
        $player = User::factory()->create();
        $verifier = Str::random(64);

        // The person decides, because another program could pretend to be this app.
        $page = $this->authorizeApp($app, $player, $verifier, $redirect)->assertOk()->viewData('page');
        $this->assertSame('portal/Authorize', $page['component']);
        $location = (string) $this->post(self::PORTAL.'/oauth/authorize', ['auth_token' => $page['props']['authToken']])->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith($redirect.'?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $exchange = fn (string $code, ?string $with) => $this->post(self::PORTAL.'/oauth/token', array_filter(['grant_type' => 'authorization_code', 'client_id' => $app->id, 'redirect_uri' => $redirect, 'code' => $code, 'code_verifier' => $with]));
        $exchange($query['code'], Str::random(64))->assertBadRequest();
        $tokens = $exchange($query['code'], $verifier)->assertOk()->json();
        $claims = json_decode(base64_decode(strtr(explode('.', $tokens['id_token'])[1], '-_', '+/')), true);
        $this->assertSame([self::PORTAL, $player->public_id, 'n'], [$claims['iss'], $claims['sub'], $claims['nonce']]);

        $this->post(self::PORTAL.'/oauth/token', ['grant_type' => 'refresh_token', 'client_id' => $app->id, 'refresh_token' => $tokens['refresh_token']])->assertOk();
    }

    public function test_a_web_build_may_call_the_portal_from_its_own_site_without_cookies(): void
    {
        $from = ['HTTP_ORIGIN' => self::SITE];

        foreach (['/.well-known/openid-configuration', '/.well-known/jwks.json'] as $path) {
            $this->call('GET', self::PORTAL.$path, server: $from)->assertOk()->assertHeader('Access-Control-Allow-Origin', '*');
        }

        $this->call('POST', self::PORTAL.'/oauth/token', server: $from)->assertHeader('Access-Control-Allow-Origin', '*');
        $this->call('OPTIONS', self::PORTAL.'/oauth/userinfo', server: [...$from, 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET', 'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization'])
            ->assertNoContent()->assertHeader('Access-Control-Allow-Origin', '*')->assertHeaderMissing('Access-Control-Allow-Credentials');

        foreach (['/', '/oauth/authorize', '/login'] as $path) {
            $this->call('GET', self::PORTAL.$path, server: $from)->assertHeaderMissing('Access-Control-Allow-Origin');
        }
    }

    public function test_unsafe_or_unregistered_return_addresses_are_refused(): void
    {
        foreach (['http://example.com/callback', 'javascript:alert(1)', 'http://localhost/callback', 'http://127.0.0.1.evil.com/x', 'game:/callback', self::SITE.'.evil.com/x', 'http://super-ninja.localhost/x'] as $redirect) {
            $this->register($redirect)->assertSessionHasErrors('redirects');
        }

        $this->register('http://127.0.0.1/callback')->assertSessionHasNoErrors();
        $app = $this->brand->apps()->firstOrFail();

        foreach (['http://127.0.0.1:5000/other', 'https://evil.example/callback'] as $redirect) {
            $this->authorizeApp($app, $this->artist, Str::random(64), $redirect)->assertUnauthorized();
        }
    }

    public function test_a_removed_app_cannot_sign_in(): void
    {
        $this->register('http://127.0.0.1/callback');
        $app = $this->brand->apps()->firstOrFail();
        $this->as($this->owner)->delete(self::PORTAL.'/organizations/'.$this->brand->organization->slug."/brands/super-ninja/apps/{$app->id}")->assertNotFound();
        $this->as($this->owner)->delete(self::PORTAL.'/organizations/'.$this->brand->organization->slug."/brands/jungle-fairies/apps/{$app->id}")->assertSessionHasNoErrors();
        $this->authorizeApp($app, $this->artist, Str::random(64), 'http://127.0.0.1/callback')->assertUnauthorized();
    }
}
