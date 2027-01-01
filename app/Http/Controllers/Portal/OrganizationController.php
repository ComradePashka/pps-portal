<?php

namespace App\Http\Controllers\Portal;

use App\Actions\CreateBrand;
use App\Actions\DeleteBrand;
use App\Actions\DeleteOAuthClient;
use App\Actions\DeleteOrganization;
use App\Actions\RegisterBrandApp;
use App\Actions\RegisterBrandDomain;
use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\OAuthClient;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Organizations with their owners, Brands, domains and applications.
 */
class OrganizationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('portal/Organizations', [
            'organizations' => Organization::query()
                ->when(! $user->is_superadmin, fn (Builder $query) => $query->whereHas('members', fn (Builder $members) => $members->where('user_id', $user->id)->where('role', OrganizationRole::Owner)))
                ->with(['brands:id,organization_id,name', 'members' => fn ($members) => $members->where('role', OrganizationRole::Owner)->with('user')])
                ->orderBy('name')->get()
                ->map(fn (Organization $organization): array => [
                    ...$organization->only(['name', 'slug']),
                    'brands' => $organization->brands->pluck('name'),
                    'owners' => $organization->members->pluck('user.name'),
                ]),
            'canCreate' => $user->can('create', Organization::class),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Organization::class);
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'owner' => ['required', 'email']]);
        $slug = Str::slug($data['name']);

        if ($slug === '' || Organization::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['name' => 'This name is already used. Choose another one.']);
        }

        $owner = $this->verifiedUser($data['owner'], 'owner');
        $organization = DB::transaction(function () use ($data, $slug, $owner): Organization {
            $organization = Organization::query()->create(['name' => $data['name'], 'slug' => $slug]);
            $organization->members()->create(['user_id' => $owner->id, 'role' => OrganizationRole::Owner]);

            return $organization;
        });

        return redirect()->route('organizations.show', $organization)->with('status', 'Organization created.');
    }

    public function show(Request $request, Organization $organization): Response
    {
        return Inertia::render('portal/Organization', [
            'organization' => $organization->only(['name', 'slug']),
            'owners' => $organization->members()->where('role', OrganizationRole::Owner)->with('user')->get()
                ->map(fn (OrganizationMember $member): array => ['id' => $member->id, ...$member->user->only(['name', 'email'])]),
            'brands' => $organization->brands()->with(['domains' => fn ($domains) => $domains->orderByDesc('is_primary')->orderBy('host'), 'apps'])->withCount(['orders', 'contacts', 'donations'])->orderBy('name')->get()
                ->map(fn (Brand $brand): array => [
                    ...$brand->only(['name', 'slug', 'orders_count', 'contacts_count', 'donations_count']),
                    'canOpen' => $request->user()->can('manage', $brand),
                    'domains' => $brand->domains->map(fn (BrandDomain $domain): array => [...$domain->only(['id', 'host', 'is_primary']), 'url' => $domain->url()]),
                    'apps' => $brand->apps->map(fn (OAuthClient $app): array => [...$app->only(['id', 'name']), 'redirects' => $app->redirect_uris]),
                ]),
            'issuer' => config('identity.issuer') ?? config('app.url'),
            'canDelete' => $request->user()->can('delete', $organization),
        ]);
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $organization->update($request->validate(['name' => ['required', 'string', 'max:255']]));

        return back()->with('status', 'Name saved.');
    }

    public function destroy(Request $request, Organization $organization, DeleteOrganization $delete): RedirectResponse
    {
        Gate::authorize('delete', $organization);
        $this->confirmName($request, $organization->name);
        $delete->handle($organization);

        return redirect()->route('organizations.index')->with('status', "{$organization->name} is deleted.");
    }

    public function storeOwner(Request $request, Organization $organization): RedirectResponse
    {
        $user = $this->verifiedUser($request->validate(['email' => ['required', 'email']])['email'], 'email');
        $organization->members()->updateOrCreate(['user_id' => $user->id], ['role' => OrganizationRole::Owner]);

        return back()->with('status', "{$user->name} is now an owner.");
    }

    public function destroyOwner(Organization $organization, OrganizationMember $member): RedirectResponse
    {
        DB::transaction(function () use ($organization, $member): void {
            // The lock stops two owners from removing each other at the same moment.
            Organization::query()->lockForUpdate()->findOrFail($organization->id);

            if ($organization->members()->where('role', OrganizationRole::Owner)->whereKeyNot($member->id)->doesntExist()) {
                throw ValidationException::withMessages(['page' => 'An Organization needs at least one owner.']);
            }

            $member->delete();
        });

        return redirect()->route('organizations.index')->with('status', 'Owner removed.');
    }

    public function storeBrand(Request $request, Organization $organization, CreateBrand $create): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'host' => ['required', 'string']]);
        $create->handle($organization, ['name' => $data['name']], $data['host']);

        return back()->with('status', "{$data['name']} is created.");
    }

    public function destroyBrand(Request $request, Organization $organization, Brand $brand, DeleteBrand $delete): RedirectResponse
    {
        $this->confirmName($request, $brand->name);
        $delete->handle($brand);

        return back()->with('status', "{$brand->name} is deleted.");
    }

    public function storeDomain(Request $request, Organization $organization, Brand $brand, RegisterBrandDomain $register): RedirectResponse
    {
        $domain = $register->handle($brand, $request->validate(['host' => ['required', 'string']])['host']);

        return back()->with('status', "{$domain->host} is added. Point its DNS record to this server.");
    }

    public function makePrimary(Organization $organization, Brand $brand, BrandDomain $domain): RedirectResponse
    {
        DB::transaction(function () use ($brand, $domain): void {
            $brand->domains()->update(['is_primary' => false]);
            $domain->update(['is_primary' => true]);
        });

        return back()->with('status', "{$domain->host} is now the main address.");
    }

    public function destroyDomain(Organization $organization, Brand $brand, BrandDomain $domain, DeleteOAuthClient $deleteClient): RedirectResponse
    {
        if ($domain->is_primary) {
            throw ValidationException::withMessages(['page' => 'This is the main address. Choose another main address first.']);
        }

        DB::transaction(function () use ($domain, $deleteClient): void {
            $domain->delete();
            $deleteClient->handle($domain->oidc_client_id);
        });

        return back()->with('status', "{$domain->host} is removed.");
    }

    public function storeApp(Request $request, Organization $organization, Brand $brand, RegisterBrandApp $register): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'redirects' => ['required', 'string', 'max:5000']]);

        try {
            $register->handle($brand, $data['name'], array_values(array_filter(array_map('trim', explode("\n", $data['redirects'])))));
        } catch (ValidationException $e) {
            throw ValidationException::withMessages(['redirects' => $e->validator->errors()->first()]);
        }

        return back()->with('status', "{$data['name']} can now sign people in.");
    }

    public function destroyApp(Organization $organization, Brand $brand, OAuthClient $app, DeleteOAuthClient $delete): RedirectResponse
    {
        $delete->handle($app->getKey());

        return back()->with('status', "{$app->name} can no longer sign people in.");
    }

    private function verifiedUser(string $email, string $field): User
    {
        return User::query()->whereNotNull('email_verified_at')->firstWhere('email', Str::lower($email))
            ?? throw ValidationException::withMessages([$field => 'No verified account has this email. The person must register on the portal first.']);
    }

    private function confirmName(Request $request, string $name): void
    {
        if (trim((string) $request->string('confirm')) !== $name) {
            throw ValidationException::withMessages(['confirm' => "Type “{$name}” to confirm."]);
        }
    }
}
