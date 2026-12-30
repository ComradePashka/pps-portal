<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\BrandDomain;
use App\Models\BrandMedia;
use Illuminate\Support\Str;

/**
 * Search and link-preview data for one public page.
 */
class Seo
{
    /**
     * @param  array<string, mixed>|null  $schema  schema.org data without @context
     * @return array{title: string, description: string, canonical: string, type: string, noindex: bool, image: array{url: string, width: int, height: int, alt: string}|null, schema: string|null}
     */
    public static function for(
        Brand $brand,
        string $path,
        ?string $title = null,
        ?string $description = null,
        ?BrandMedia $image = null,
        string $type = 'website',
        ?array $schema = null,
        bool $noindex = false,
    ): array {
        $domain = $brand->primaryDomain();
        $text = Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', (string) $description)), ENT_QUOTES | ENT_HTML5));

        return [
            'title' => $title === null
                ? implode(': ', array_filter([$brand->name, $brand->tagline]))
                : "{$title} | {$brand->name}",
            'description' => Str::limit($text !== '' ? $text : ($brand->tagline ?? $brand->name), 160),
            'canonical' => $domain?->url($path) ?? $path,
            'type' => $type,
            'noindex' => $noindex,
            'image' => $image === null ? null : [
                'url' => self::absolute($domain, $image->asset->shareUrl('preview')),
                'width' => 1200,
                'height' => 630,
                'alt' => $image->alt(),
            ],
            // Safe inside a script element, because "<" is encoded.
            'schema' => $schema === null ? null : json_encode(['@context' => 'https://schema.org', ...$schema], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ];
    }

    /**
     * Media addresses are relative unless they come from object storage.
     */
    public static function absolute(?BrandDomain $domain, string $url): string
    {
        return str_starts_with($url, '/') && $domain !== null ? $domain->url($url) : $url;
    }

    /** @return array<string, mixed> */
    public static function imageSchema(BrandMedia $image): array
    {
        $domain = $image->brand->primaryDomain();

        return array_filter([
            '@type' => 'ImageObject',
            'name' => $image->title ?? $image->alt(),
            'description' => $image->description,
            'contentUrl' => self::absolute($domain, $image->asset->webUrl(config('portal.media.widths.full'))),
            'thumbnailUrl' => self::absolute($domain, $image->asset->webUrl(config('portal.media.widths.thumbnail'))),
            'url' => $domain?->url($image->path()),
            'keywords' => implode(', ', array_column($image->tagList(), 'name')),
            'creditText' => $image->brand->name,
            'creator' => $image->asset->credits->map(fn ($credit): array => ['@type' => 'Person', 'name' => $credit->name])->all(),
        ]);
    }
}
