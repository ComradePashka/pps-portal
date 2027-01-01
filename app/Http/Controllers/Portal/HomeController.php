<?php

namespace App\Http\Controllers\Portal;

use App\Enums\OrganizationRole;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandDomain;
use App\Support\SocialProviders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('portal/Home', [
            'projects' => BrandDomain::query()
                ->with('brand')
                ->where('is_primary', true)
                ->get()
                ->map(fn (BrandDomain $domain): array => [
                    'name' => $domain->brand->name,
                    'tagline' => $domain->brand->tagline,
                    'url' => $domain->url(),
                ]),
            'workspaces' => $user === null ? [] : Brand::query()
                ->where(fn (Builder $query) => $query
                    ->whereHas('members', fn (Builder $members) => $members->active()->where('user_id', $user->id))
                    ->orWhereHas('organization.members', fn (Builder $members) => $members
                        ->where('user_id', $user->id)
                        ->where('role', OrganizationRole::Owner)))
                ->orderBy('name')
                ->get(['name', 'slug']),
            'managesOrganizations' => $user !== null && ($user->is_superadmin || $user->organizationMemberships()->where('role', OrganizationRole::Owner)->exists()),
            'account' => $user === null ? null : [
                'email' => $user->email,
                'verified' => $user->hasVerifiedEmail(),
                'hasPassword' => $user->password !== null,
                'providers' => collect(SocialProviders::enabled())->map(fn (string $label, string $name): array => [
                    'name' => $name,
                    'label' => $label,
                    'connected' => $user->socialAccounts->contains('provider', $name),
                ])->values(),
            ],
        ]);
    }
}
