<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandMedia;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pages of a Brand's admin panel. Routes decide who may open each one.
 */
abstract class AdminController extends Controller
{
    protected const IMAGE_RELATIONS = ['asset.credits.artistProfile', 'tags'];

    /**
     * @param  array<string, mixed>  $props
     */
    protected function render(string $component, Brand $brand, array $props = []): Response
    {
        return Inertia::render("portal/admin/{$component}", [
            'workspace' => [
                ...$brand->only(['name', 'slug']),
                'url' => $brand->primaryDomain()?->url(),
                'manages' => request()->user()->can('manage', $brand),
            ],
            ...$props,
        ]);
    }

    /**
     * @param  LengthAwarePaginator<int, mixed>  $page
     * @return array{current: int, last: int, total: int, previous: string|null, next: string|null}
     */
    protected function pages(LengthAwarePaginator $page): array
    {
        return [
            'current' => $page->currentPage(),
            'last' => $page->lastPage(),
            'total' => $page->total(),
            'previous' => $page->previousPageUrl(),
            'next' => $page->nextPageUrl(),
        ];
    }

    /**
     * Rule: the image is one that this Brand currently uses.
     */
    protected function ownImage(Brand $brand): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($brand): void {
            if (! is_numeric($value) || $brand->media()->published()->whereKey((int) $value)->doesntExist()) {
                $fail('Choose an image from this Brand.');
            }
        };
    }

    /**
     * @return array{id: int, alt: string, thumbnail: string}|null
     */
    protected function picked(?BrandMedia $image): ?array
    {
        return $image === null ? null : [
            'id' => $image->id,
            'assetId' => $image->media_asset_id,
            'alt' => $image->alt(),
            'thumbnail' => $image->asset->webUrl(config('portal.media.widths.small')),
        ];
    }

    /**
     * @return list<mixed>
     */
    protected function slugRule(): array
    {
        return ['nullable', 'string', 'max:90', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/'];
    }

    /** @return list<array{id: int, name: string}> */
    protected function formOptions(Brand $brand): array
    {
        return $brand->forms()->get(['id', 'name'])->map->only(['id', 'name'])->all();
    }

    protected function adminPath(Brand $brand, string $section): string
    {
        return "/workspace/{$brand->slug}/{$section}";
    }
}
