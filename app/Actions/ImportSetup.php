<?php

namespace App\Actions;

use App\Enums\OrganizationRole;
use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\Organization;
use App\Models\User;
use App\Support\BrandStyle;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Creates the Organizations, Brands and domains of a setup file that do not exist
 * yet. It never changes or deletes existing ones, so a file can be run again.
 */
class ImportSetup
{
    public function __construct(private readonly CreateBrand $createBrand, private readonly RegisterBrandDomain $registerDomain) {}

    /**
     * @param  array<string, mixed>  $setup
     * @return list<string> what was created
     */
    public function handle(array $setup, bool $dryRun = false): array
    {
        $slug = ['nullable', 'string', 'max:90', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'];
        $data = Validator::make($setup, [
            'organizations' => ['required', 'array', 'list'],
            'organizations.*.name' => ['required', 'string', 'max:255'],
            'organizations.*.slug' => $slug,
            'organizations.*.owners' => ['required', 'array', 'list'],
            'organizations.*.owners.*' => ['required', 'email'],
            'organizations.*.brands' => ['nullable', 'array', 'list'],
            'organizations.*.brands.*.name' => ['required', 'string', 'max:255'],
            'organizations.*.brands.*.slug' => $slug,
            'organizations.*.brands.*.tagline' => ['nullable', 'string', 'max:255'],
            'organizations.*.brands.*.description' => ['nullable', 'string', 'max:5000'],
            'organizations.*.brands.*.theme' => ['nullable', 'array:'.implode(',', array_keys(BrandStyle::COLOURS))],
            'organizations.*.brands.*.theme.*' => ['string', 'regex:/^#[0-9a-f]{6}$/i'],
            'organizations.*.brands.*.domains' => ['required', 'array', 'list', 'min:1'],
            'organizations.*.brands.*.domains.*' => ['required', 'string', 'distinct:ignore_case'],
        ])->validate();

        DB::beginTransaction();

        try {
            $created = [];

            foreach ($data['organizations'] as $entry) {
                array_push($created, ...$this->organization($entry));
            }

            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<string>
     */
    private function organization(array $entry): array
    {
        $slug = $entry['slug'] ?? Str::slug($entry['name']);
        $organization = Organization::query()->firstOrCreate(['slug' => $slug], ['name' => $entry['name']]);
        $created = $organization->wasRecentlyCreated ? ["Organization {$entry['name']}"] : [];

        foreach ($entry['owners'] as $email) {
            $owner = User::query()->whereNotNull('email_verified_at')->firstWhere('email', Str::lower($email))
                ?? throw ValidationException::withMessages(['owners' => "{$email} has no verified account. Register it on the portal first."]);

            if (! $organization->isOwnedBy($owner)) {
                $organization->members()->updateOrCreate(['user_id' => $owner->id], ['role' => OrganizationRole::Owner]);
                $created[] = "Owner {$email} of {$organization->name}";
            }
        }

        foreach ($entry['brands'] ?? [] as $brandEntry) {
            array_push($created, ...$this->brand($organization, $brandEntry));
        }

        return $created;
    }

    /**
     * @param  array<string, mixed>  $entry
     * @return list<string>
     */
    private function brand(Organization $organization, array $entry): array
    {
        $hosts = array_map(fn (string $host): string => Str::lower(trim($host)), $entry['domains']);
        $brand = Brand::query()->firstWhere('slug', $entry['slug'] ?? Str::slug($entry['name']));
        $created = [];

        if ($brand !== null && $brand->organization_id !== $organization->id) {
            throw ValidationException::withMessages(['brands' => "The Brand {$brand->slug} belongs to another Organization."]);
        }

        if ($brand === null) {
            $brand = $this->createBrand->handle($organization, collect($entry)->only(['name', 'slug', 'tagline', 'description', 'theme'])->all(), $hosts[0]);
            $created = ["Brand {$brand->name}", "Domain {$hosts[0]}"];
        }

        foreach ($hosts as $host) {
            $existing = BrandDomain::query()->firstWhere('host', $host);

            if ($existing !== null && $existing->brand_id !== $brand->id) {
                throw ValidationException::withMessages(['domains' => "{$host} belongs to another Brand."]);
            }

            if ($existing === null) {
                $this->registerDomain->handle($brand, $host, primary: $brand->domains()->doesntExist());
                $created[] = "Domain {$host}";
            }
        }

        return $created;
    }
}
