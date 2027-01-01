<?php

namespace App\Models;

use App\Models\Concerns\HasBrandSlug;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug'])]
class ProductCategory extends Model
{
    use HasBrandSlug;

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }

    /** Using a new name creates the category. */
    public static function named(Brand $brand, ?string $name): ?self
    {
        $name = Str::squish((string) $name);

        return $name === '' ? null : $brand->categories()->firstOrCreate(['name' => $name], ['slug' => self::freeSlug($brand, $name, 'category')]);
    }
}
