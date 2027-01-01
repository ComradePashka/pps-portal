<?php

namespace App\Http\Controllers\Brand;

use App\Models\ArtistProfile;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\FundingGoal;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Services\RichText;
use App\Support\BrandStyle;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Inertia\Response;

/**
 * The public pages of a Brand.
 */
class SiteController extends BrandController
{
    private const PER_PAGE = 24;

    public function __construct(private readonly RichText $text) {}

    public function home(): Response
    {
        $brand = $this->brand();
        $photos = $this->photos()->where('in_gallery', true)->limit(6)->get();

        return $this->page('brand/Home', Seo::for($brand, '/', description: $brand->description, image: $photos->first(), schema: [
            '@type' => 'Organization',
            'name' => $brand->name,
            'url' => $brand->primaryDomain()?->url(),
            'description' => $brand->description,
            'sameAs' => array_column($brand->links ?? [], 'url'),
        ]), [
            'description' => $brand->description,
            'body' => $this->text->render($brand->home_body, $brand),
            'services' => $brand->services()->published()->get()->map(fn (Service $service): array => [...$service->only(['name', 'description']), 'path' => $service->path()]),
            'gallery' => $photos->map->toPublicArray(),
            'products' => $brand->products()->published()->where('stock', '>', 0)->with(['images.asset.credits.artistProfile', 'images.tags', 'category'])->latest()->limit(3)->get()->map->toPublicArray(),
            'artists' => $this->artists($brand)->map->only(['name', 'slug'])->values(),
        ]);
    }

    public function gallery(Request $request, ?string $slug = null): Response
    {
        $brand = $this->brand();
        $gallery = $slug === null ? null : $brand->galleries()->published()->where('slug', $slug)->firstOrFail();
        $search = $request->string('q')->limit(200, '')->trim()->toString();
        $tag = $request->string('tag')->limit(80, '')->toString();

        $photos = $this->photos()
            // A gallery shows everything put in it; the overview only what is meant for it.
            ->when($gallery !== null,
                fn (Builder $query) => $query->whereHas('galleries', fn (Builder $galleries) => $galleries->whereKey($gallery->id)),
                fn (Builder $query) => $query->where('in_gallery', true))
            ->search($search)
            ->when($tag !== '', fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $tag)))
            ->paginate(self::PER_PAGE)->withQueryString();

        $filtered = $search !== '' || $tag !== '';
        $path = ($gallery?->path() ?? '/gallery').($photos->currentPage() > 1 ? "?page={$photos->currentPage()}" : '');

        return $this->page('brand/Gallery', Seo::for(
            $brand,
            $path,
            $gallery === null ? 'Gallery' : ($gallery->seo_title ?? $gallery->title),
            $gallery === null ? "Photos and artwork by {$brand->name}." : ($gallery->seo_description ?? $gallery->description ?? "{$gallery->title} by {$brand->name}."),
            $gallery?->coverImage() ?? $photos->first(),
            schema: [
                '@type' => 'ImageGallery',
                'name' => $gallery->title ?? 'Gallery',
                'image' => $photos->map(fn (BrandMedia $photo): array => Seo::imageSchema($photo->setRelation('brand', $brand)))->all(),
            ],
            noindex: $filtered,
        ), [
            'title' => $gallery->title ?? 'Gallery',
            'description' => $gallery?->description,
            'path' => $gallery?->path() ?? '/gallery',
            'gallery' => $photos->getCollection()->map->toPublicArray(),
            'pages' => $this->pages($photos),
            'filter' => ['q' => $search, 'tag' => $tag],
            'tags' => $brand->tags()->whereHas('images', fn (Builder $images) => $images->published()->where('in_gallery', true))->limit(40)->get(['name', 'slug']),
            'folders' => $gallery !== null || $filtered || $photos->currentPage() > 1 ? [] : $brand->galleries()->published()->whereHas('images')->with('cover.asset')->get()
                ->map(fn (Gallery $folder): array => ['title' => $folder->title, 'path' => $folder->path(), 'cover' => $folder->coverImage()?->asset->webUrl(config('portal.media.widths.thumbnail'))]),
        ]);
    }

    public function photo(string $slug): Response
    {
        $brand = $this->brand();
        $photo = $this->photos()->where('slug', $slug)->firstOrFail()->setRelation('brand', $brand);

        return $this->page('brand/Photo', Seo::for(
            $brand, $photo->path(), $photo->title ?? $photo->alt(), $photo->description ?? $photo->alt(), $photo, 'article', Seo::imageSchema($photo),
        ), [
            'photo' => $photo->toPublicArray(),
            'galleries' => $photo->galleries()->published()->get()->map(fn (Gallery $gallery): array => ['title' => $gallery->title, 'path' => $gallery->path()]),
        ]);
    }

    public function artist(string $slug): Response
    {
        $brand = $this->brand();
        $artist = $this->artists($brand)->firstWhere('slug', $slug) ?? abort(404);
        $photos = $this->photos()->whereHas('asset.credits', fn (Builder $credits) => $credits->where('artist_profile_id', $artist->id))->limit(60)->get();

        return $this->page('brand/Artist', Seo::for($brand, "/artists/{$slug}", $artist->name, $artist->bio ?? "{$artist->name} at {$brand->name}.", $photos->first(), 'profile', [
            '@type' => 'Person',
            'name' => $artist->name,
            'description' => $artist->bio,
            'sameAs' => array_column($artist->links ?? [], 'url'),
        ]), [
            'artist' => [...$artist->only(['name', 'bio']), 'links' => $artist->links ?? []],
            'gallery' => $photos->map->toPublicArray(),
        ]);
    }

    /**
     * Pages written by the owner. This is the last route, so it never hides another.
     */
    public function show(Request $request): Response
    {
        $brand = $this->brand();
        $segments = $request->segments();
        abort_if($segments === [] || count($segments) > 2, 404);

        $parent = count($segments) === 2 ? $brand->pages()->published()->whereNull('parent_id')->where('slug', $segments[0])->firstOrFail() : null;
        $page = $brand->pages()->published()->where('parent_id', $parent?->id)->where('slug', end($segments))->with(['cover.asset', 'form'])->firstOrFail();
        $page->setRelation('parent', $parent);
        $children = $page->children()->published()->with('cover.asset')->get();

        return $this->page('brand/Page', Seo::for(
            $brand, $page->path(), $page->seo_title ?? $page->title, $page->seo_description ?? $page->summary ?? $page->body, $page->cover ?? $children->pluck('cover')->filter()->first(), 'article',
        ), [
            'title' => $page->title,
            'summary' => $page->summary,
            'body' => $this->text->render($page->body, $brand),
            'parent' => $parent === null ? null : ['title' => $parent->title, 'path' => $parent->path()],
            'subpages' => $children->map(fn (Page $child): array => [
                'title' => $child->title,
                'summary' => $child->summary,
                'path' => $child->setRelation('parent', $page)->path(),
                'cover' => $child->cover?->asset->webUrl(config('portal.media.widths.thumbnail')),
            ]),
            'form' => $this->form($page->form),
        ]);
    }

    public function services(): Response
    {
        $brand = $this->brand();
        $services = $brand->services()->published()->with('cover.asset')->get();
        abort_if($services->isEmpty(), 404);

        return $this->page('brand/Services', Seo::for($brand, '/services', 'Services', $services->pluck('name')->implode(', '), $services->pluck('cover')->filter()->first()), [
            'services' => $services->map(fn (Service $service): array => [
                ...$service->only(['name', 'description', 'price_note']),
                'path' => $service->path(),
                'cover' => $service->cover?->asset->webUrl(config('portal.media.widths.thumbnail')),
            ]),
        ]);
    }

    public function service(string $slug): Response
    {
        $brand = $this->brand();
        $service = $brand->services()->published()->where('slug', $slug)->with(['cover.asset', 'form'])->firstOrFail();

        return $this->page('brand/Service', Seo::for($brand, $service->path(), $service->name, $service->description ?? $service->body, $service->cover, schema: [
            '@type' => 'Service',
            'name' => $service->name,
            'description' => $service->description,
            'provider' => ['@type' => 'Organization', 'name' => $brand->name, 'url' => $brand->primaryDomain()?->url()],
        ]), [
            'service' => [...$service->only(['id', 'name', 'description', 'price_note', 'contacts']), 'body' => $this->text->render($service->body, $brand)],
            'form' => $this->form($service->form),
        ]);
    }

    public function style(): HttpResponse
    {
        return response(BrandStyle::css($this->brand()), 200, [
            'Content-Type' => 'text/css; charset=UTF-8',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    public function robots(): HttpResponse
    {
        return response("User-agent: *\nDisallow: /auth/\nDisallow: /cart\nDisallow: /orders/\nDisallow: /donations/\nSitemap: {$this->brand()->primaryDomain()?->url('/sitemap.xml')}\n", 200, ['Content-Type' => 'text/plain']);
    }

    public function sitemap(): HttpResponse
    {
        $brand = $this->brand();
        $pages = $brand->pages()->published()->with('parent')->get()->filter(fn (Page $page): bool => $page->isVisible());
        $services = $brand->services()->published()->get();
        $products = $brand->products()->published()->with('images.asset')->get();
        $goals = $brand->goals()->open()->with('cover.asset')->get();
        $entries = [
            '/' => null,
            '/gallery' => null,
            ...$brand->galleries()->published()->get()->mapWithKeys(fn (Gallery $gallery): array => [$gallery->path() => null]),
            ...$this->photos()->where('in_gallery', true)->limit(20000)->get()->mapWithKeys(fn (BrandMedia $photo): array => [$photo->path() => $photo]),
            ...$this->artists($brand)->mapWithKeys(fn (ArtistProfile $artist): array => ["/artists/{$artist->slug}" => null]),
            ...$pages->mapWithKeys(fn (Page $page): array => [$page->path() => $page->cover]),
            ...($services->isEmpty() ? [] : ['/services' => null]),
            ...$services->mapWithKeys(fn (Service $service): array => [$service->path() => $service->cover]),
            ...($products->isEmpty() ? [] : ['/shop' => null]),
            ...$products->mapWithKeys(fn (Product $product): array => [$product->path() => $product->images->first()]),
            ...($goals->isEmpty() ? [] : ['/support' => null]),
            ...$goals->mapWithKeys(fn (FundingGoal $goal): array => [$goal->path() => $goal->cover]),
            ...($brand->donations()->listed()->exists() ? ['/supporters' => null] : []),
        ];

        $domain = $brand->primaryDomain();
        $urls = '';

        foreach ($entries as $path => $image) {
            $urls .= '<url><loc>'.e($domain?->url($path)).'</loc>'
                .($image === null ? '' : '<image:image><image:loc>'.e(Seo::absolute($domain, $image->asset->webUrl(config('portal.media.widths.full')))).'</image:loc></image:image>')
                .'</url>';
        }

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    /**
     * Artists credited on something this Brand currently shows.
     *
     * @return Collection<int, ArtistProfile>
     */
    private function artists(Brand $brand): Collection
    {
        return ArtistProfile::query()
            ->whereIn('id', $brand->media()->published()
                ->join('media_credits', 'media_credits.media_asset_id', '=', 'brand_media.media_asset_id')
                ->whereNotNull('artist_profile_id')
                ->select('artist_profile_id'))
            ->orderBy('name')
            ->get();
    }
}
