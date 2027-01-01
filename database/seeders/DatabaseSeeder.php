<?php

namespace Database\Seeders;

use App\Actions\ImportSetup;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Local development only: a superadmin with a known password and one demo Brand.
 * Real Organizations and Brands come from the admin panel or `portal:import`.
 */
class DatabaseSeeder extends Seeder
{
    public function run(ImportSetup $import): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The development seeder has a known password and must not run here.');
        }

        $owner = User::query()->firstWhere('email', 'owner@example.com')
            ?? User::factory()->create(['name' => 'Studio Owner', 'email' => 'owner@example.com']);
        $owner->forceFill(['is_superadmin' => true])->save();

        $import->handle(json_decode((string) file_get_contents(database_path('setup/demo.json')), true, flags: JSON_THROW_ON_ERROR));
    }
}
