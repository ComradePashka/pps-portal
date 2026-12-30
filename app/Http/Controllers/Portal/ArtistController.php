<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\BrandMember;
use App\Rules\ContactLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * An artist's own profile and contributions, available also after they leave.
 */
class ArtistController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('portal/Artist', [
            'profile' => $user->artistProfile?->only(['name', 'bio', 'links']) ?? ['name' => $user->name, 'bio' => null, 'links' => null],
            'memberships' => $user->brandMemberships()->active()->with('brand')->get()
                ->map(fn (BrandMember $member): array => $member->brand->only(['name', 'slug'])),
            'contributions' => BrandMedia::query()->published()
                ->where(fn (Builder $query) => $query
                    ->where('published_by_user_id', $user->id)
                    ->orWhereHas('asset', fn (Builder $asset) => $asset->where('managed_by_user_id', $user->id)))
                ->with(['brand', 'tags', 'asset.credits.artistProfile'])->latest('published_at')->get()
                ->map(fn (BrandMedia $use): array => [
                    'useId' => $use->id,
                    'brandName' => $use->brand->name,
                    ...$use->toPublicArray(),
                ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->artistProfile()->updateOrCreate([], $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'links' => ['nullable', 'array', 'max:10'],
            'links.*.label' => ['required', 'string', 'max:60'],
            'links.*.url' => ['required', new ContactLink, 'max:500'],
        ]));

        return back()->with('status', 'Profile saved.');
    }

    /**
     * Leaving ends access. Published work stays until the artist removes it.
     */
    public function leave(Request $request, Brand $brand): RedirectResponse
    {
        $brand->members()->active()->where('user_id', $request->user()->id)->firstOrFail()->update(['left_at' => now()]);

        return back()->with('status', "You left {$brand->name}. Your published work stays online until you remove it.");
    }
}
