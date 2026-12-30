<?php

namespace Database\Seeders;

use App\Actions\RegisterBrandDomain;
use App\Enums\OrganizationRole;
use App\Models\Brand;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local development data. Safe to run more than once.
 */
class DatabaseSeeder extends Seeder
{
    public function run(RegisterBrandDomain $registerDomain): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The development seeder has a known password and must not run here.');
        }

        $owner = User::query()->firstWhere('email', 'owner@example.com')
            ?? User::factory()->create(['name' => 'Studio Owner', 'email' => 'owner@example.com']);

        $organization = Organization::query()->firstOrCreate(['slug' => 'studio'], ['name' => 'Studio']);
        $organization->members()->firstOrCreate(['user_id' => $owner->id], ['role' => OrganizationRole::Owner]);

        $this->brand($registerDomain, $organization, 'jungle-fairies', 'Jungle Fairies', 'UV body art transformation in Vang Vieng');
        $this->brand($registerDomain, $organization, 'super-ninja', 'Super-Ninja', null);
    }

    private function brand(RegisterBrandDomain $registerDomain, Organization $organization, string $slug, string $name, ?string $tagline): Brand
    {
        $brand = $organization->brands()->firstOrCreate(['slug' => $slug], ['name' => $name, 'tagline' => $tagline]);

        if ($brand->domains()->doesntExist()) {
            $registerDomain->handle($brand, "{$slug}.localhost", primary: true);
        }

        return $brand;
    }
}
