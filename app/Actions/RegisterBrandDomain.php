<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\BrandDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Passport\ClientRepository;

/**
 * Adds an independent domain to a Brand and registers it as an OIDC client.
 */
class RegisterBrandDomain
{
    public function __construct(private readonly ClientRepository $clients) {}

    public function handle(Brand $brand, string $host, bool $primary = false): BrandDomain
    {
        $host = strtolower(trim($host));

        Validator::make(['host' => $host], [
            'host' => [
                'required',
                'max:253',
                'regex:/^([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::notIn([config('portal.host')]),
                'doesnt_end_with:.'.config('portal.host'),
                Rule::unique('brand_domains', 'host'),
            ],
        ], [
            'host.regex' => 'Write only the name, like www.example.com.',
            'host.doesnt_end_with' => 'Brands do not use subdomains of the portal.',
        ])->validate();

        return DB::transaction(function () use ($brand, $host, $primary): BrandDomain {
            if ($primary) {
                $brand->domains()->update(['is_primary' => false]);
            }

            $domain = $brand->domains()->make(['host' => $host, 'is_primary' => $primary]);

            $client = $this->clients->createAuthorizationCodeGrantClient("{$brand->name} ({$host})", [$domain->callbackUrl()]);
            $client->forceFill([
                'first_party' => true,
                'post_logout_redirect_uris' => [$domain->url()],
            ])->save();

            $domain->fill([
                'oidc_client_id' => $client->getKey(),
                'oidc_client_secret' => $client->plainSecret,
            ])->save();

            return $domain;
        });
    }
}
