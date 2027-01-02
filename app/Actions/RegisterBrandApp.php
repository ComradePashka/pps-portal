<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\OAuthClient;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;

/**
 * Registers a game or app for desktop, phones or the web. Anyone can unpack it,
 * so it gets no secret: PKCE protects the sign-in and the user is asked once.
 */
class RegisterBrandApp
{
    /** https, a loopback address for desktop, or a private scheme such as com.example.game:/callback. */
    public const REDIRECT = '~^(https://[^\s#]+|http://(127\.0\.0\.1|\[::1\])(:\d+)?/[^\s#]*|[a-z][a-z0-9-]*(\.[a-z0-9-]+)+:/[^\s#]*)$~';

    public function __construct(private readonly ClientRepository $clients) {}

    /** The Brand's own sites are also allowed, which use plain http in development. */
    private function isAllowed(Brand $brand, string $uri): bool
    {
        return preg_match(self::REDIRECT, $uri) === 1
            || (Str::startsWith($uri, $brand->domains->map(fn (BrandDomain $domain): string => $domain->url())->all()) && preg_match('~[\s#]~', $uri) === 0);
    }

    /**
     * @param  list<string>  $redirectUris
     */
    public function handle(Brand $brand, string $name, array $redirectUris): OAuthClient
    {
        Validator::make(['name' => $name, 'redirects' => $redirectUris], [
            'name' => ['required', 'string', 'max:255'],
            'redirects' => ['required', 'array', 'max:10'],
            'redirects.*' => ['required', 'string', 'max:500', fn (string $attribute, string $uri, Closure $fail) => $this->isAllowed($brand, $uri) ?: $fail('Use https://…, http://127.0.0.1/callback or a private scheme such as com.example.game:/callback.')],
        ])->validate();

        /** @var OAuthClient $client */
        $client = $this->clients->createAuthorizationCodeGrantClient($name, $redirectUris, confidential: false);
        $client->forceFill(['brand_id' => $brand->id, 'first_party' => false])->save();

        return $client;
    }
}
