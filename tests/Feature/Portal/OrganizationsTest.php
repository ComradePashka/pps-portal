<?php

namespace Tests\Feature\Portal;

use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class OrganizationsTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    private function base(): string
    {
        return self::PORTAL.'/organizations/'.$this->brand->organization->slug;
    }

    private function superadmin(): User
    {
        $user = User::factory()->create(['email' => 'boss@example.com']);
        $this->artisan('user:superadmin boss@example.com')->assertSuccessful();

        return $user->fresh();
    }

    public function test_only_a_superadmin_creates_and_deletes_organizations(): void
    {
        $new = ['name' => 'New Studio', 'owner' => $this->artist->email];
        $this->as($this->owner)->post(self::PORTAL.'/organizations', $new)->assertForbidden();
        $this->as($this->owner)->delete($this->base(), ['confirm' => $this->brand->organization->name])->assertForbidden();

        $boss = $this->superadmin();
        $this->as($boss)->post(self::PORTAL.'/organizations', ['name' => 'X', 'owner' => 'nobody@example.com'])->assertSessionHasErrors('owner');
        $this->as($boss)->post(self::PORTAL.'/organizations', $new)->assertRedirect(self::PORTAL.'/organizations/new-studio');
        $organization = Organization::query()->firstWhere('slug', 'new-studio');
        $this->assertTrue($organization->isOwnedBy($this->artist));

        $this->as($boss)->delete($this->base(), ['confirm' => $this->brand->organization->name])->assertSessionHasErrors('delete');
        $this->as($boss)->delete(self::PORTAL.'/organizations/new-studio', ['confirm' => 'wrong'])->assertSessionHasErrors('confirm');
        $this->as($boss)->delete(self::PORTAL.'/organizations/new-studio', ['confirm' => 'New Studio'])->assertSessionHasNoErrors();
        $this->assertModelMissing($organization);
    }

    public function test_a_superadmin_does_not_see_customers_of_a_brand(): void
    {
        $boss = $this->superadmin();
        $this->as($boss)->get($this->base())->assertOk();
        $this->as($boss)->get(self::ADMIN.'/contacts')->assertForbidden();
    }

    public function test_the_superadmin_right_cannot_be_given_by_a_form(): void
    {
        $this->assertFalse(User::query()->make(['is_superadmin' => true, 'name' => 'x'])->is_superadmin);
    }

    public function test_outsiders_and_contributors_cannot_open_an_organization(): void
    {
        $this->as($this->artist)->get($this->base())->assertForbidden();
        $this->as($this->artist)->post($this->base().'/brands', ['name' => 'X', 'host' => 'x.example.com'])->assertForbidden();
        $this->as($this->artist)->get(self::PORTAL.'/organizations')->assertOk()->assertDontSee($this->brand->organization->slug);

        $other = Organization::factory()->ownedBy($this->artist)->create();
        $this->as($this->artist)->delete(self::PORTAL."/organizations/{$other->slug}/brands/jungle-fairies", ['confirm' => 'Jungle Fairies'])->assertNotFound();
    }

    public function test_an_owner_manages_brands_and_domains(): void
    {
        $this->as($this->owner)->post($this->base().'/brands', ['name' => 'Vang Vieng Online', 'host' => 'VVO.example.com'])->assertSessionHasNoErrors();
        $brand = Brand::query()->firstWhere('slug', 'vang-vieng-online');
        $this->get('http://vvo.example.com/')->assertOk();
        $base = $this->base().'/brands/vang-vieng-online';

        foreach (['portal.localhost', 'x.portal.localhost', 'jungle-fairies.localhost', 'https://a.com', 'nodots'] as $host) {
            $this->as($this->owner)->post("{$base}/domains", ['host' => $host])->assertSessionHasErrors('host');
        }

        $this->as($this->owner)->post("{$base}/domains", ['host' => 'play.example.com'])->assertSessionHasNoErrors();
        [$first, $second] = [$brand->domains()->firstWhere('host', 'vvo.example.com'), $brand->domains()->firstWhere('host', 'play.example.com')];
        $this->as($this->owner)->delete("{$base}/domains/{$first->id}")->assertSessionHasErrors('page');
        $this->as($this->owner)->put("{$base}/domains/{$second->id}/primary")->assertSessionHasNoErrors();
        $this->as($this->owner)->delete("{$base}/domains/{$first->id}")->assertSessionHasNoErrors();

        $this->assertSame('play.example.com', $brand->fresh()->primaryDomain()->host);
        $this->assertNull(OAuthClient::query()->find($first->oidc_client_id));
        $this->get('http://vvo.example.com/')->assertNotFound();
    }

    public function test_an_organization_keeps_at_least_one_owner(): void
    {
        $member = $this->brand->organization->members()->firstOrFail();
        $this->as($this->owner)->delete($this->base()."/owners/{$member->id}")->assertSessionHasErrors('page');
        $this->as($this->owner)->post($this->base().'/owners', ['email' => $this->artist->email])->assertSessionHasNoErrors();
        $this->as($this->owner)->delete($this->base()."/owners/{$member->id}")->assertSessionHasNoErrors();
        $this->as($this->owner)->get($this->base())->assertForbidden();
    }

    public function test_deleting_a_brand_removes_its_data_but_keeps_shared_images(): void
    {
        $own = $this->image('Only here');
        $shared = $this->image('Shared');
        $this->as($this->owner)->post(self::PORTAL."/workspace/super-ninja/media/{$shared->media_asset_id}")->assertSessionHasNoErrors();
        $contact = $this->brand->contacts()->create(['name' => 'Ann', 'email' => 'ann@example.com', 'stage' => 'lead']);
        $order = $this->brand->orders()->create(['token' => (string) Str::uuid(), 'status' => OrderStatus::Paid, 'name' => 'Ann', 'email' => 'ann@example.com', 'currency' => 'USD', 'total_cents' => 100]);
        $client = $this->brand->primaryDomain()->oidc_client_id;

        $delete = fn (string $name) => $this->as($this->owner)->delete($this->base().'/brands/jungle-fairies', ['confirm' => $name]);
        $delete('jungle')->assertSessionHasErrors('confirm');
        $delete('Jungle Fairies')->assertSessionHasErrors('delete');
        $order->update(['status' => OrderStatus::Completed]);
        $delete('Jungle Fairies')->assertSessionHasNoErrors();

        $this->assertModelMissing($this->brand);
        $this->assertModelMissing($contact);
        $this->assertModelMissing($order);
        $this->assertNull(OAuthClient::query()->find($client));
        $this->assertModelExists($own->asset);
        Storage::disk('public')->assertMissing($own->asset->webPath(640));
        Storage::disk('public')->assertExists($shared->asset->webPath(640));
        $this->get(self::SITE.'/')->assertNotFound();
        $this->get('http://super-ninja.localhost/')->assertOk();
    }

    public function test_a_setup_file_can_be_run_again_and_fails_as_a_whole(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'setup');
        $write = fn (array $organizations) => file_put_contents($file, json_encode(['organizations' => $organizations]));
        $studio = ['name' => 'Second Studio', 'owners' => ['owner@example.com'], 'brands' => [['name' => 'Murals', 'domains' => ['murals.example.com', 'www.murals.example.com']]]];

        $write([$studio]);
        $this->artisan("portal:import {$file} --check")->assertSuccessful();
        $this->assertNull(Brand::query()->firstWhere('slug', 'murals'));
        $this->artisan("portal:import {$file}")->assertSuccessful();
        $this->artisan("portal:import {$file}")->expectsOutputToContain('already exists')->assertSuccessful();
        $this->assertSame(['murals.example.com'], Brand::query()->firstWhere('slug', 'murals')->domains()->where('is_primary', true)->pluck('host')->all());
        $this->assertSame(2, Brand::query()->firstWhere('slug', 'murals')->domains()->count());

        $write([['name' => 'Third', 'owners' => ['owner@example.com'], 'brands' => [['name' => 'Thief', 'domains' => ['murals.example.com']]]]]);
        $this->artisan("portal:import {$file}")->assertFailed();
        $this->assertNull(Organization::query()->firstWhere('slug', 'third'));
        unlink($file);
    }

    public function test_the_development_seed_has_one_demo_brand(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertTrue($this->owner->fresh()->is_superadmin);
        $this->get('http://demo.localhost/')->assertOk();
        $this->assertSame(3, Brand::query()->count());
    }
}
