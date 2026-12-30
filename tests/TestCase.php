<?php

namespace Tests;

use App\Actions\RegisterBrandDomain;
use App\Models\Brand;
use App\Models\BrandDomain;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Psr\Http\Client\ClientInterface;
use Tests\Support\Browser;
use Tests\Support\InProcessHttpClient;

abstract class TestCase extends BaseTestCase
{
    protected const PORTAL = 'http://portal.localhost';

    /** @var array{private: string, public: string}|null */
    private static ?array $keys = null;

    protected InProcessHttpClient $http;

    protected function setUp(): void
    {
        self::$keys ??= self::generateKeys();
        $_ENV['PASSPORT_PRIVATE_KEY'] = self::$keys['private'];
        $_ENV['PASSPORT_PUBLIC_KEY'] = self::$keys['public'];

        parent::setUp();

        $this->withoutVite();
        $this->http = new InProcessHttpClient($this->app);
        $this->app->instance(ClientInterface::class, $this->http);
    }

    /** @return array{private: string, public: string} */
    protected static function generateKeys(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $private);

        return ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
    }

    protected function browser(): Browser
    {
        return new Browser($this);
    }

    protected function brandDomain(string $host, ?Brand $brand = null): BrandDomain
    {
        return app(RegisterBrandDomain::class)->handle($brand ?? Brand::factory()->create(), $host, primary: true);
    }
}
