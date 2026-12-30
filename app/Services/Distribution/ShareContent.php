<?php

namespace App\Services\Distribution;

use App\Models\BrandMedia;
use App\Models\Gallery;
use App\Models\Page;
use App\Models\Product;
use App\Models\Service;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Anything that can be shared, reduced to what social networks need.
 */
final readonly class ShareContent
{
    /** @var array<string, class-string> */
    public const TYPES = [
        'image' => BrandMedia::class,
        'gallery' => Gallery::class,
        'page' => Page::class,
        'product' => Product::class,
        'service' => Service::class,
    ];

    /**
     * @param  Collection<int, BrandMedia>  $images
     */
    private function __construct(public string $title, public string $url, public Collection $images, public ?string $text) {}

    public static function from(BrandMedia|Gallery|Page|Product|Service $item, ?string $text = null): self
    {
        $images = match (true) {
            $item instanceof BrandMedia => collect([$item]),
            $item instanceof Gallery => $item->images()->with('asset')->latest('published_at')->limit(20)->get(),
            $item instanceof Product => $item->images()->with('asset')->limit(20)->get(),
            default => collect([$item->cover]),
        };

        return new self(
            self::titleOf($item),
            (string) $item->brand->primaryDomain()?->url($item->path()),
            $images->filter()->values(),
            $text,
        );
    }

    public static function titleOf(BrandMedia|Gallery|Page|Product|Service $item): string
    {
        return match (true) {
            $item instanceof BrandMedia => $item->title ?? $item->alt(),
            $item instanceof Product, $item instanceof Service => $item->name,
            default => $item->title,
        };
    }

    public static function isPublic(BrandMedia|Gallery|Page|Product|Service $item): bool
    {
        return match (true) {
            $item instanceof BrandMedia => $item->removed_at === null,
            $item instanceof Page => $item->isVisible(),
            default => (bool) $item->is_published,
        };
    }

    public function message(int $limit, bool $withUrl): string
    {
        $url = $withUrl ? "\n\n{$this->url}" : '';

        return mb_strimwidth(filled($this->text) ? $this->text : $this->title, 0, $limit - mb_strlen($url), '…').$url;
    }

    /** @return list<array{url: string, alt: string}> */
    public function jpegs(): array
    {
        return array_values($this->images->map(fn (BrandMedia $image): array => [
            'url' => Seo::absolute($image->brand->primaryDomain(), $image->asset->shareUrl('social')),
            'alt' => $image->alt(),
        ])->all());
    }

    public function firstJpeg(): ?string
    {
        return $this->images->isEmpty() ? null
            : Storage::disk(config('portal.media.public_disk'))->get($this->images[0]->asset->sharePath('social'));
    }

    /**
     * Meta's servers download the page and its images, so they must reach them.
     *
     * @throws PublishingFailed
     */
    public function requirePublicAddress(): void
    {
        $host = (string) parse_url($this->url, PHP_URL_HOST);

        if (parse_url($this->url, PHP_URL_SCHEME) !== 'https' || str_ends_with($host, 'localhost')) {
            throw new PublishingFailed('This network needs a public HTTPS address, and this site does not have one yet.');
        }
    }
}
