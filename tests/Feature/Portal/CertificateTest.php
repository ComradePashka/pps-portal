<?php

namespace Tests\Feature\Portal;

use App\Actions\RegisterBrandDomain;
use App\Models\Brand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_known_domains_may_get_a_certificate(): void
    {
        $domain = app(RegisterBrandDomain::class)->handle(Brand::factory()->create(), 'fairies.example');
        $ask = fn (string $host) => $this->get('http://127.0.0.1:8081/internal/certificate?domain='.$host);

        $ask('portal.localhost')->assertOk();
        $ask(strtoupper($domain->host))->assertOk();
        $ask('www.'.$domain->host)->assertNotFound();
        $ask('stranger.example')->assertNotFound();
        $ask('')->assertNotFound();
    }
}
