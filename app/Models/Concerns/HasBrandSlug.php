<?php

namespace App\Models\Concerns;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An address that is unique inside one Brand and stays the same after renaming.
 */
trait HasBrandSlug
{
    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public static function freeSlug(Brand $brand, ?string $text, string $fallback, ?int $except = null): string
    {
        $base = rtrim(Str::limit(Str::slug((string) $text) ?: $fallback, 90, ''), '-');
        $slug = $base;

        for ($i = 2; self::query()->where('brand_id', $brand->id)->where('slug', $slug)->whereKeyNot($except)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
