<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Actions\PublishMedia;
use App\Actions\StoreMediaAsset;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\Gallery;
use App\Models\MediaAsset;
use App\Models\Tag;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Inertia\Response;

/**
 * A Brand's images: upload, describe, sort into galleries and remove.
 */
class MediaController extends AdminController
{
    public function __construct(private readonly PublishMedia $media) {}

    public function index(Request $request, Brand $brand): Response
    {
        $user = $request->user();
        $manages = $user->can('manage', $brand);
        $images = $this->find($request, $brand)->with(['galleries', 'brand.organization'])->paginate(24)->withQueryString();

        return $this->render('Media', $brand, [
            'creditName' => $user->artistProfile->name ?? $user->name,
            'images' => $images->map(fn (BrandMedia $use): array => [
                ...$use->toPublicArray(),
                'tagText' => $use->tags->pluck('name')->implode(', '),
                'galleryIds' => $use->galleries->pluck('id'),
                'inGallery' => $use->in_gallery,
                'editable' => $user->can('update', $use),
                'removable' => $user->can('remove', $use),
            ])->values(),
            'pages' => $this->pages($images),
            'filter' => ['q' => (string) $request->string('q'), 'gallery' => (string) $request->string('gallery')],
            'galleries' => $brand->galleries->map(fn (Gallery $gallery): array => $gallery->only(['id', 'title'])),
            'tags' => $brand->tags->map(fn (Tag $tag): array => $tag->only(['id', 'name', 'is_default'])),
            'reusable' => MediaAsset::query()
                ->where(function (Builder $query) use ($user, $brand, $manages): void {
                    $query->where('managed_by_user_id', $user->id)
                        ->when($manages, fn (Builder $query) => $query->orWhere('managed_by_organization_id', $brand->organization_id));
                })
                ->whereDoesntHave('uses', fn (Builder $query) => $query->where('brand_id', $brand->id)->whereNull('removed_at'))
                ->latest()->limit(50)->get(['id', 'alt_text', 'original_name']),
        ]);
    }

    /** Images for the picker used by pages, products and services. */
    public function picker(Request $request, Brand $brand): JsonResponse
    {
        $images = $this->find($request, $brand)->paginate(24)->withQueryString();

        return response()->json([
            'images' => $images->map(fn (BrandMedia $use): ?array => $this->picked($use))->values(),
            'next' => $images->hasMorePages() ? $images->currentPage() + 1 : null,
        ]);
    }

    /** One image per request, so many large files never exceed a time limit. */
    public function upload(Request $request, Brand $brand, StoreMediaAsset $store): RedirectResponse
    {
        $details = $request->validate([
            'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:20480', 'dimensions:min_width=200,min_height=200,max_width=12000,max_height=12000'],
            'title' => ['nullable', 'string', 'max:255'],
            'alt_text' => ['required', 'string', 'max:500'],
            'credit_name' => ['required', 'string', 'max:255'],
            'credit_role' => ['required', 'string', 'max:64'],
            'gallery_id' => ['nullable', 'integer', $this->ownGallery($brand)],
            'hidden' => ['boolean'],
        ]);

        $asset = $store->handle($request->user(), $brand, $request->file('image'), $details);
        $use = $this->media->publish($request->user(), $brand, $asset, [
            'title' => $details['title'] ?? null,
            'in_gallery' => ! ($details['hidden'] ?? false),
        ]);

        if (isset($details['gallery_id'])) {
            $use->galleries()->attach($details['gallery_id']);
        }

        return back()->with('status', 'Published.');
    }

    public function update(Request $request, Brand $brand, BrandMedia $use): RedirectResponse
    {
        abort_unless($use->brand_id === $brand->id && $use->removed_at === null, 404);
        Gate::authorize('update', $use);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'alt_text' => ['required', 'string', 'max:500'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'galleries' => ['array'],
            'galleries.*' => ['integer', $this->ownGallery($brand)],
        ]);

        $use->update([...Arr::only($data, ['title', 'description', 'alt_text']), 'in_gallery' => $request->boolean('in_gallery')]);
        $use->syncTags($brand, $data['tags'] ?? null);
        $use->galleries()->sync($data['galleries'] ?? []);

        return back()->with('status', 'Image saved.');
    }

    public function reuse(Request $request, Brand $brand, MediaAsset $asset): RedirectResponse
    {
        Gate::authorize('publish', $asset);
        $this->media->publish($request->user(), $brand, $asset);

        return back()->with('status', 'Published.');
    }

    public function remove(Request $request, BrandMedia $use): RedirectResponse
    {
        Gate::authorize('remove', $use);
        $this->media->remove($request->user(), $use);

        return back()->with('status', 'Removed from this Brand.');
    }

    /** The tags every new image starts with. */
    public function defaultTags(Request $request, Brand $brand): RedirectResponse
    {
        $tags = Tag::fromInput($brand, $request->validate(['tags' => ['nullable', 'string', 'max:1000']])['tags'] ?? null);
        $brand->tags()->update(['is_default' => false]);
        $brand->tags()->whereKey($tags->pluck('id'))->update(['is_default' => true]);

        return back()->with('status', 'Default tags saved. New images will start with them.');
    }

    /** @return Builder<BrandMedia> */
    private function find(Request $request, Brand $brand): Builder
    {
        return $brand->media()->published()->with(self::IMAGE_RELATIONS)
            ->search((string) $request->string('q'))
            ->when(ctype_digit((string) $request->string('gallery')), fn (Builder $query) => $query->whereHas('galleries', fn (Builder $galleries) => $galleries->whereKey($request->integer('gallery'))))
            ->latest('published_at')->orderByDesc('id')->getQuery();
    }

    private function ownGallery(Brand $brand): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($brand): void {
            if ($brand->galleries()->whereKey((int) $value)->doesntExist()) {
                $fail('Choose a gallery of this Brand.');
            }
        };
    }
}
