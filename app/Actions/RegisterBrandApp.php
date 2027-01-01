<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\OAuthClient;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\ClientRepository;

/**
 * Registers an installed application, such as a Unity game. Anyone can unpack it,
 * so it gets no secret: PKCE protects the sign-in and the user is asked once.
 */
class RegisterBrandApp
{
    /** https, a loopback address for desktop, or a private scheme such as com.example.game:/callback. */
    public const REDIRECT = '~^(https://[^\s#]+|http://(127\.0\.0\.1|\[::1\])(:\d+)?/[^\s#]*|[a-z][a-z0-9-]*(\.[a-z0-9-]+)+:/[^\s#]*)$~';

    public function __construct(private readonly ClientRepository $clients) {}

    /**
     * @param  list<string>  $redirectUris
     */
    public function handle(Brand $brand, string $name, array $redirectUris): OAuthClient
    {
        Validator::make(['name' => $name, 'redirects' => $redirectUris], [
            'name' => ['required', 'string', 'max:255'],
            'redirects' => ['required', 'array', 'max:10'],
            'redirects.*' => ['required', 'string', 'max:500', 'regex:'.self::REDIRECT],
        ], ['redirects.*.regex' => 'Use https://…, http://127.0.0.1/callback or a private scheme such as com.example.game:/callback.'])->validate();

        /** @var OAuthClient $client */
        $client = $this->clients->createAuthorizationCodeGrantClient($name, $redirectUris, confidential: false);
        $client->forceFill(['brand_id' => $brand->id, 'first_party' => false])->save();

        return $client;
    }
}
