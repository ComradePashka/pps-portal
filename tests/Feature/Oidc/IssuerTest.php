<?php

namespace Tests\Feature\Oidc;

use App\Models\BrandDomain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IssuerTest extends TestCase
{
    use RefreshDatabase;

    private BrandDomain $domain;

    private string $verifier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->domain = $this->brandDomain('jungle-fairies.localhost');
        $this->verifier = Str::random(64);
    }

    /**
     * @param  array<string, string|null>  $change
     */
    private function authorizeRequest(array $change = []): TestResponse
    {
        $query = array_filter([
            'client_id' => $this->domain->oidc_client_id,
            'redirect_uri' => $this->domain->callbackUrl(),
            'response_type' => 'code',
            'scope' => 'openid',
            'state' => 'state',
            'nonce' => 'nonce',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $this->verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            ...$change,
        ], fn (?string $value): bool => $value !== null);

        return $this->actingAsPortalUser()->get(self::PORTAL.'/oauth/authorize?'.http_build_query($query));
    }

    private function actingAsPortalUser(): static
    {
        $user = User::factory()->create();

        return $this->actingAs($user)->withSession(['site' => 'portal', 'auth.session_epoch' => $user->session_epoch]);
    }

    private function code(): string
    {
        parse_str((string) parse_url((string) $this->authorizeRequest()->assertRedirect()->headers->get('Location'), PHP_URL_QUERY), $query);

        return $query['code'];
    }

    /**
     * @param  array<string, string|null>  $change
     */
    private function exchange(string $code, array $change = []): TestResponse
    {
        return $this->post(self::PORTAL.'/oauth/token', array_filter([
            'grant_type' => 'authorization_code',
            'client_id' => $this->domain->oidc_client_id,
            'client_secret' => $this->domain->oidc_client_secret,
            'redirect_uri' => $this->domain->callbackUrl(),
            'code' => $code,
            'code_verifier' => $this->verifier,
            ...$change,
        ], fn (?string $value): bool => $value !== null));
    }

    public function test_discovery_describes_the_portal_as_issuer(): void
    {
        $this->getJson(self::PORTAL.'/.well-known/openid-configuration')
            ->assertOk()
            ->assertJsonPath('issuer', self::PORTAL)
            ->assertJsonPath('token_endpoint', self::PORTAL.'/oauth/token');

        $this->getJson(self::PORTAL.'/.well-known/jwks.json')->assertOk()->assertJsonMissingPath('keys.0.d');
    }

    /** @return array<string, array{string}> */
    public static function wrongRedirectUris(): array
    {
        return [
            'other host' => ['http://evil.example/auth/callback'],
            'subpath' => ['http://jungle-fairies.localhost/auth/callback/extra'],
            'added query' => ['http://jungle-fairies.localhost/auth/callback?x=1'],
            'other scheme' => ['https://jungle-fairies.localhost/auth/callback'],
            'other case' => ['http://jungle-fairies.localhost/auth/Callback'],
            'host prefix' => ['http://jungle-fairies.localhost.evil.example/auth/callback'],
        ];
    }

    #[DataProvider('wrongRedirectUris')]
    public function test_the_redirect_uri_must_match_exactly(string $uri): void
    {
        $response = $this->authorizeRequest(['redirect_uri' => $uri]);

        $response->assertUnauthorized();
        $this->assertNull($response->headers->get('Location'));
    }

    /** @return array<string, array{array<string, string|null>}> */
    public static function incompleteRequests(): array
    {
        return [
            'no PKCE' => [['code_challenge' => null, 'code_challenge_method' => null]],
            'plain PKCE' => [['code_challenge_method' => 'plain']],
            'no state' => [['state' => null]],
            'no nonce' => [['nonce' => null]],
            'implicit flow' => [['response_type' => 'token']],
        ];
    }

    /**
     * @param  array<string, string|null>  $change
     */
    #[DataProvider('incompleteRequests')]
    public function test_an_authorization_request_without_the_required_protection_is_refused(array $change): void
    {
        $this->authorizeRequest($change)->assertBadRequest();
    }

    public function test_a_code_is_exchanged_once_for_tokens(): void
    {
        $code = $this->code();

        $this->exchange($code)->assertOk()->assertJsonStructure(['id_token', 'access_token']);
        $this->exchange($code)->assertBadRequest();
    }

    public function test_a_code_needs_the_right_verifier_secret_and_client(): void
    {
        $this->exchange($this->code(), ['code_verifier' => Str::random(64)])->assertBadRequest();
        $this->exchange($this->code(), ['code_verifier' => null])->assertBadRequest();
        $this->exchange($this->code(), ['client_secret' => 'wrong'])->assertUnauthorized();

        $other = $this->brandDomain('super-ninja.localhost');
        $this->exchange($this->code(), [
            'client_id' => $other->oidc_client_id,
            'client_secret' => $other->oidc_client_secret,
        ])->assertBadRequest();
    }

    /** @return array<string, array{string, string}> */
    public static function portalOnlyRoutes(): array
    {
        return [
            'discovery' => ['GET', '/.well-known/openid-configuration'],
            'authorize' => ['GET', '/oauth/authorize'],
            'token' => ['POST', '/oauth/token'],
            'central logout' => ['POST', '/oauth/logout'],
            'login page' => ['GET', '/login'],
            'login' => ['POST', '/login'],
            'register' => ['POST', '/register'],
        ];
    }

    #[DataProvider('portalOnlyRoutes')]
    public function test_brand_domains_never_serve_the_issuer_or_credential_forms(string $method, string $path): void
    {
        // Pages written by owners answer GET on any free address, so a POST gets a 405 there.
        $this->assertContains($this->call($method, $this->domain->url($path))->status(), $method === 'GET' ? [404] : [404, 405]);
    }

    public function test_unknown_hosts_and_brand_routes_on_the_portal_are_not_found(): void
    {
        $this->get('http://unknown.localhost/')->assertNotFound();
        $this->get(self::PORTAL.'/auth/login')->assertNotFound();
    }
}
