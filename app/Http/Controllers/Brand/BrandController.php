<?php

namespace App\Http\Controllers\Brand;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\Form;
use App\Models\Page;
use App\Services\Cart;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What every public Brand page needs.
 */
abstract class BrandController extends Controller
{
    protected const IMAGE_RELATIONS = ['asset.credits.artistProfile', 'tags'];

    protected function brand(): Brand
    {
        return Site::current()->brandModel();
    }

    /**
     * @param  array<string, mixed>  $seo  from Seo::for()
     * @param  array<string, mixed>  $props
     */
    protected function page(string $component, array $seo, array $props = []): Response
    {
        $brand = $this->brand();

        return Inertia::render($component, [
            ...$props,
            'links' => $brand->links ?? [],
            'logo' => $brand->logo_path === null ? null : Storage::disk(config('portal.media.public_disk'))->url($brand->logo_path),
            'menu' => $this->menu($brand),
            'cartCount' => app(Cart::class)->count(),
            'seo' => $seo,
        ]);
    }

    /**
     * Sections appear when they have something to show.
     *
     * @return list<array{label: string, path: string}>
     */
    private function menu(Brand $brand): array
    {
        return [
            ...$brand->pages()->published()->whereNull('parent_id')->where('in_menu', true)->get()
                ->map(fn (Page $page): array => ['label' => $page->title, 'path' => $page->path()]),
            ...($brand->services()->published()->exists() ? [['label' => 'Services', 'path' => '/services']] : []),
            ['label' => 'Gallery', 'path' => '/gallery'],
            ...($brand->products()->published()->exists() ? [['label' => 'Shop', 'path' => '/shop']] : []),
            ...($brand->goals()->open()->exists() || $brand->donations()->listed()->exists() ? [['label' => 'Support us', 'path' => '/support']] : []),
        ];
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

    /** @return Builder<BrandMedia> */
    protected function photos(): Builder
    {
        return $this->brand()->media()->published()->with(self::IMAGE_RELATIONS)->latest('published_at')->orderByDesc('id')->getQuery();
    }

    /** @return array<string, mixed>|null */
    protected function form(?Form $form): ?array
    {
        return $form === null ? null : $form->toPublicArray();
    }
}
