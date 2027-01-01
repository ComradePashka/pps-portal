<?php

namespace App\Actions;

use App\Models\Brand;
use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Creates a Brand together with its first domain.
 */
class CreateBrand
{
    public function __construct(private readonly RegisterBrandDomain $registerDomain) {}

    /**
     * @param  array{name: string, slug?: string|null, tagline?: string|null, description?: string|null, theme?: array<string, string>|null}  $details
     */
    public function handle(Organization $organization, array $details, string $host): Brand
    {
        $details['slug'] = ($details['slug'] ?? null) ?: Str::slug($details['name']);

        Validator::make($details, [
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:90', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', 'unique:brands,slug'],
        ])->validate();

        return DB::transaction(function () use ($organization, $details, $host): Brand {
            $brand = $organization->brands()->create($details);
            $this->registerDomain->handle($brand, $host, primary: true);

            return $brand;
        });
    }
}
