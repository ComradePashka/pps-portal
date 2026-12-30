<?php

namespace Tests\Feature\Oidc;

use App\Models\BrandDomain;
use App\Models\User;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Lcobucci\JWT\Encoding\ChainedFormatter;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use Lcobucci\JWT\Token\Builder;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\Support\Browser;
use Tests\TestCase;

class BrandSignInTest extends TestCase
{
    use RefreshDatabase;

    private const FAIRIES = 'http://jungle-fairies.localhost';

    private const NINJA = 'http://super-ninja.localhost';

    private BrandDomain $fairies;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fairies = $this->brandDomain('jungle-fairies.localhost');
        $this->user = User::factory()->create(['name' => 'Robyn', 'email' => 'robyn@example.com']);
    }

    private function signInOnPortal(Browser $browser): TestResponse
    {
        return $browser->post(self::PORTAL.'/login', ['email' => 'robyn@example.com', 'password' => 'password']);
    }

    /**
     * Go through the portal and stop at the redirect back to the Brand.
     */
    private function callbackUrl(Browser $browser): string
    {
        $this->signInOnPortal($browser);
        $authorize = $browser->get(self::FAIRIES.'/auth/login')->headers->get('Location');

        $callback = (string) $browser->get($authorize)->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith($this->fairies->callbackUrl().'?code=', $callback);

        return $callback;
    }

    public function test_a_guest_signs_in_on_the_portal_and_returns_to_the_brand(): void
    {
        $browser = $this->browser();

        $page = $browser->follow($browser->get(self::FAIRIES.'/auth/login?return_to='.urlencode('/?from=login')));
        $this->assertSame(self::PORTAL.'/login', $browser->url);
        $page->assertOk();

        $browser->follow($this->signInOnPortal($browser))->assertOk();

        $this->assertSame(self::FAIRIES.'?from=login', $browser->url);
        $this->assertSame('Robyn', $browser->userOn(self::FAIRIES));
        $this->assertSame('Robyn', $browser->userOn(self::PORTAL));
    }

    public function test_one_portal_login_serves_every_brand_with_separate_sessions(): void
    {
        $this->brandDomain('super-ninja.localhost');
        $browser = $this->browser();
        $this->signInOnPortal($browser);

        $browser->follow($browser->get(self::FAIRIES.'/auth/login'));
        $this->assertNull($browser->userOn(self::NINJA));

        $browser->follow($browser->get(self::NINJA.'/auth/login'));
        $this->assertSame('Robyn', $browser->userOn(self::NINJA));

        $cookie = config('session.cookie');
        $this->assertNotSame($browser->cookies['jungle-fairies.localhost'][$cookie], $browser->cookies['super-ninja.localhost'][$cookie]);
    }

    public function test_the_subject_is_an_opaque_id_and_no_tokens_are_kept_in_plain_text(): void
    {
        $idToken = null;
        $this->http->tamper = function (RequestInterface $request, ResponseInterface $response) use (&$idToken): ResponseInterface {
            $idToken = json_decode((string) $response->getBody(), true)['id_token'] ?? $idToken;
            $response->getBody()->rewind();

            return $response;
        };

        $browser = $this->browser();
        $browser->follow($browser->get($this->callbackUrl($browser)));

        $claims = json_decode(base64_decode(strtr(explode('.', $idToken)[1], '-_', '+/')), true);
        $this->assertSame($this->user->public_id, $claims['sub']);

        $payloads = DB::table('sessions')->pluck('payload')->map(fn (string $payload): string => base64_decode($payload))->implode("\n");
        $this->assertStringNotContainsString($idToken, $payloads);
        $this->assertStringNotContainsString('access_token', $payloads);
    }

    public function test_the_callback_rejects_an_unknown_state(): void
    {
        $browser = $this->browser();
        $callback = $this->callbackUrl($browser);

        $browser->get(preg_replace('/state=[^&]+/', 'state=forged', $callback));

        $this->assertNull($browser->userOn(self::FAIRIES));
    }

    public function test_a_callback_from_another_browser_is_rejected(): void
    {
        $callback = $this->callbackUrl($this->browser());
        $victim = $this->browser();

        $victim->get($callback)->assertRedirect('/');

        $this->assertNull($victim->userOn(self::FAIRIES));
    }

    public function test_a_callback_works_only_once(): void
    {
        $browser = $this->browser();
        $callback = $this->callbackUrl($browser);
        $browser->get($callback);
        $browser->post(self::FAIRIES.'/auth/logout');

        $browser->get($callback);

        $this->assertNull($browser->userOn(self::FAIRIES));
    }

    public function test_an_expired_login_attempt_is_rejected(): void
    {
        $browser = $this->browser();
        $callback = $this->callbackUrl($browser);

        $this->travel(11)->minutes();
        $browser->get($callback);

        $this->assertNull($browser->userOn(self::FAIRIES));
    }

    public function test_a_code_from_a_session_that_was_signed_out_is_rejected(): void
    {
        $browser = $this->browser();
        $callback = $this->callbackUrl($browser);
        $browser->post(self::PORTAL.'/oauth/logout');

        $browser->get($callback);

        $this->assertNull($browser->userOn(self::FAIRIES));
    }

    /** @return array<string, array{array<string, mixed>, bool}> */
    public static function forgedTokens(): array
    {
        return [
            'control: a correct token' => [[], true],
            'wrong nonce' => [['nonce' => 'other'], false],
            'missing nonce' => [['nonce' => null], false],
            'wrong issuer' => [['iss' => 'http://evil.example'], false],
            'wrong audience' => [['aud' => 'another-client'], false],
            'expired' => [['exp' => '-1 minute'], false],
            'signed with another key' => [['key' => 'other'], false],
        ];
    }

    /**
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('forgedTokens')]
    public function test_only_a_fully_valid_id_token_signs_the_user_in(array $change, bool $accepted): void
    {
        $browser = $this->browser();
        $callback = $this->callbackUrl($browser);

        $this->http->tamper = function (RequestInterface $request, ResponseInterface $response) use ($change): ResponseInterface {
            if (! str_ends_with($request->getUri()->getPath(), '/oauth/token')) {
                return $response;
            }

            $tokens = json_decode((string) $response->getBody(), true);
            $tokens['id_token'] = $this->reissue($tokens['id_token'], $change);

            return new Response(200, ['Content-Type' => 'application/json'], json_encode($tokens));
        };

        $browser->get($callback);

        $this->assertSame($accepted ? 'Robyn' : null, $browser->userOn(self::FAIRIES));
    }

    /**
     * Re-sign the real token with one property changed.
     *
     * @param  array<string, mixed>  $change
     */
    private function reissue(string $token, array $change): string
    {
        [$header, $payload] = array_map(fn (string $part): array => json_decode(base64_decode(strtr($part, '-_', '+/')), true), array_slice(explode('.', $token), 0, 2));
        $private = isset($change['key']) ? self::generateKeys()['private'] : config('passport.private_key');
        $nonce = array_key_exists('nonce', $change) ? $change['nonce'] : $payload['nonce'];

        $builder = Builder::new(new JoseEncoder, ChainedFormatter::default())
            ->withHeader('kid', $header['kid'])
            ->issuedBy($change['iss'] ?? $payload['iss'])
            ->permittedFor($change['aud'] ?? $payload['aud'])
            ->relatedTo($payload['sub'])
            ->issuedAt(now()->subMinutes(5)->toDateTimeImmutable())
            ->expiresAt(now()->modify($change['exp'] ?? '+5 minutes')->toDateTimeImmutable())
            ->withClaim('sid', $payload['sid']);

        if ($nonce !== null) {
            $builder = $builder->withClaim('nonce', $nonce);
        }

        return $builder->getToken(new Sha256, InMemory::plainText($private))->toString();
    }

    public function test_a_session_cookie_from_one_site_does_not_work_on_another(): void
    {
        $this->brandDomain('super-ninja.localhost');
        $browser = $this->browser();
        $browser->follow($browser->get($this->callbackUrl($browser)));

        foreach (['portal.localhost', 'jungle-fairies.localhost'] as $source) {
            $thief = $this->browser();
            $thief->cookies['super-ninja.localhost'] = $browser->cookies[$source];

            $this->assertNull($thief->userOn(self::NINJA));
        }
    }

    public function test_signing_out_of_a_brand_leaves_the_other_sessions(): void
    {
        $browser = $this->browser();
        $browser->get($this->callbackUrl($browser));

        $browser->post(self::FAIRIES.'/auth/logout')->assertRedirect('/');

        $this->assertNull($browser->userOn(self::FAIRIES));
        $this->assertSame('Robyn', $browser->userOn(self::PORTAL));
    }

    public function test_signing_out_everywhere_from_a_brand_ends_every_session(): void
    {
        $this->brandDomain('super-ninja.localhost');
        $phone = $this->browser();
        $phone->get($this->callbackUrl($phone));

        $laptop = $this->browser();
        $laptop->get($this->callbackUrl($laptop));
        $laptop->follow($laptop->get(self::NINJA.'/auth/login'));

        $laptop->follow($laptop->post(self::FAIRIES.'/auth/logout-everywhere'))->assertOk();
        $this->assertSame(self::FAIRIES.'/', $laptop->url, 'No confirmation is needed for the browser\'s own session.');

        foreach ([$laptop, $phone] as $browser) {
            foreach ([self::PORTAL, self::FAIRIES, self::NINJA] as $site) {
                $this->assertNull($browser->userOn($site));
            }
        }

        $this->assertSame(0, DB::table('oauth_refresh_tokens')->where('revoked', false)->count());
    }

    public function test_signing_out_everywhere_from_the_portal_ends_brand_sessions(): void
    {
        $browser = $this->browser();
        $browser->get($this->callbackUrl($browser));

        $browser->post(self::PORTAL.'/oauth/logout');

        $this->assertNull($browser->userOn(self::PORTAL));
        $this->assertNull($browser->userOn(self::FAIRIES));
    }

    public function test_visiting_the_logout_url_does_not_sign_anyone_out(): void
    {
        $browser = $this->browser();
        $this->signInOnPortal($browser);

        $browser->get(self::PORTAL.'/oauth/logout')->assertOk();

        $this->assertSame('Robyn', $browser->userOn(self::PORTAL));
    }

    public function test_return_to_cannot_leave_the_brand(): void
    {
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', 'javascript:alert(1)'] as $target) {
            $browser = $this->browser();
            $this->signInOnPortal($browser);
            $browser->follow($browser->get(self::FAIRIES.'/auth/login?return_to='.urlencode($target)));

            $this->assertSame(self::FAIRIES, rtrim($browser->url, '/'));
        }
    }
}
