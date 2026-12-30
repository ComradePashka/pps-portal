<?php

namespace App\Services\Oidc;

use App\Models\BrandDomain;
use Facile\JoseVerifier\JWK\JwksProviderBuilder;
use Facile\OpenIDClient\Client\ClientBuilder;
use Facile\OpenIDClient\Client\ClientInterface as OidcClient;
use Facile\OpenIDClient\Client\Metadata\ClientMetadata;
use Facile\OpenIDClient\Issuer\IssuerBuilder;
use Facile\OpenIDClient\Issuer\Metadata\Provider\MetadataProviderBuilder;
use Facile\OpenIDClient\Service\AuthorizationService;
use Facile\OpenIDClient\Service\Builder\AuthorizationServiceBuilder;
use Facile\OpenIDClient\Session\AuthSession;
use Facile\OpenIDClient\Token\IdTokenVerifierBuilder;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;
use Psr\Http\Client\ClientInterface as HttpClient;
use Throwable;

/**
 * The relying-party side of a Brand domain. Protocol checks (signature, issuer,
 * audience, expiry, nonce) are done by facile-it/php-openid-client; this class
 * keeps the per-login secrets in the Brand's own session.
 */
class BrandOidcClient
{
    private const ATTEMPTS = 'oidc.attempts';

    private const ATTEMPT_LIFETIME = 600;

    private const MAX_ATTEMPTS = 5;

    /**
     * The issuer writes `iat` with microseconds and the verifier compares whole
     * seconds, so a token used at once would otherwise look issued in the future.
     */
    private const CLOCK_TOLERANCE = 10;

    public function __construct(
        private readonly HttpClient $http,
        private readonly Cache $cache,
    ) {}

    /**
     * Start a login and return the authorization URL.
     */
    public function begin(BrandDomain $domain, Session $session, string $returnTo): string
    {
        $state = Str::random(40);
        $nonce = Str::random(40);
        $verifier = Str::random(96);

        $attempts = array_slice($session->get(self::ATTEMPTS, []), -(self::MAX_ATTEMPTS - 1), null, true);
        $attempts[$state] = [
            'nonce' => $nonce,
            'verifier' => $verifier,
            'return_to' => $returnTo,
            'started_at' => now()->getTimestamp(),
        ];
        $session->put(self::ATTEMPTS, $attempts);

        return $this->service()->getAuthorizationUri($this->client($domain), [
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * Exchange the code and verify the ID token. Each attempt works only once.
     *
     * @throws OidcLoginFailed
     */
    public function complete(BrandDomain $domain, Session $session, string $state, string $code): VerifiedLogin
    {
        $attempts = $session->get(self::ATTEMPTS, []);
        $attempt = $attempts[$state] ?? null;
        unset($attempts[$state]);
        $session->put(self::ATTEMPTS, $attempts);

        if ($attempt === null || now()->getTimestamp() - $attempt['started_at'] > self::ATTEMPT_LIFETIME) {
            throw new OidcLoginFailed('Unknown or expired state.');
        }

        $authSession = new AuthSession;
        $authSession->setState($state);
        $authSession->setNonce($attempt['nonce']);
        $authSession->setCodeVerifier($attempt['verifier']);

        try {
            $tokens = $this->service()->callback(
                $this->client($domain),
                ['code' => $code, 'state' => $state],
                $domain->callbackUrl(),
                $authSession,
            );
        } catch (Throwable $e) {
            throw new OidcLoginFailed('The token response was rejected: '.$e->getMessage(), previous: $e);
        }

        $claims = $tokens->claims();
        $idToken = $tokens->getIdToken();

        if ($idToken === null || ! is_string($claims['sub'] ?? null) || ! is_string($claims['sid'] ?? null)) {
            throw new OidcLoginFailed('The token response has no usable ID token.');
        }

        // The library rejects a wrong nonce but accepts a token without one.
        if (! is_string($claims['nonce'] ?? null) || ! hash_equals($attempt['nonce'], $claims['nonce'])) {
            throw new OidcLoginFailed('The ID token does not carry this login\'s nonce.');
        }

        return new VerifiedLogin($claims['sub'], $claims['sid'], $idToken, $attempt['return_to']);
    }

    private function service(): AuthorizationService
    {
        return (new AuthorizationServiceBuilder)
            ->setTokenSetFactory(new IdentityOnlyTokenSetFactory)
            ->setIdTokenVerifierBuilder((new IdTokenVerifierBuilder)->setClockTolerance(self::CLOCK_TOLERANCE))
            ->setHttpClient($this->http)
            ->build();
    }

    private function client(BrandDomain $domain): OidcClient
    {
        $issuer = (new IssuerBuilder)
            ->setMetadataProviderBuilder((new MetadataProviderBuilder)->setHttpClient($this->http)->setCache($this->cache)->setCacheTtl(3600))
            ->setJwksProviderBuilder((new JwksProviderBuilder)->withHttpClient($this->http)->withCache($this->cache)->withCacheTtl(3600))
            ->build(rtrim((string) config('app.url'), '/').'/.well-known/openid-configuration');

        return (new ClientBuilder)
            ->setIssuer($issuer)
            ->setClientMetadata(ClientMetadata::fromArray([
                'client_id' => $domain->oidc_client_id,
                'client_secret' => $domain->oidc_client_secret,
                'token_endpoint_auth_method' => 'client_secret_basic',
                'id_token_signed_response_alg' => 'RS256',
                'redirect_uris' => [$domain->callbackUrl()],
            ]))
            ->setHttpClient($this->http)
            ->build();
    }
}
