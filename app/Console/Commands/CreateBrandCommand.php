<?php

namespace App\Console\Commands;

use App\Actions\RegisterBrandDomain;
use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('brand:create {name} {host : Independent hostname} {--owner= : Email of a verified user} {--organization= : Workspace name}')]
#[Description('Create a Brand in an owner\'s workspace, creating the workspace if needed')]
class CreateBrandCommand extends Command
{
    public function handle(RegisterBrandDomain $registerDomain): int
    {
        $owner = User::query()->whereNotNull('email_verified_at')->firstWhere('email', Str::lower((string) $this->option('owner')));

        if ($owner === null || ! $this->option('organization')) {
            $this->components->error('Pass --organization and the --owner email of a verified user.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($owner, $registerDomain): void {
            $organization = Organization::query()->firstOrCreate(
                ['slug' => Str::slug($this->option('organization'))],
                ['name' => $this->option('organization')],
            );

            if ($organization->wasRecentlyCreated) {
                $organization->members()->create(['user_id' => $owner->id, 'role' => OrganizationRole::Owner]);
            }

            abort_unless($organization->isOwnedBy($owner), 403, 'This user does not own that workspace.');

            $brand = $organization->brands()->create(['name' => $this->argument('name'), 'slug' => Str::slug($this->argument('name'))]);
            $registerDomain->handle($brand, $this->argument('host'), primary: true);
        });

        $this->components->info('Brand created.');

        return self::SUCCESS;
    }
}
