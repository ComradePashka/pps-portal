<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\RichText;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Response;

class ProductController extends AdminController
{
    public function __construct(private readonly RichText $text) {}

    public function index(Request $request, Brand $brand): Response
    {
        $search = (string) $request->string('q');
        $products = $brand->products()->search($search)->with(['category', 'images.asset'])->latest()->orderByDesc('id')->paginate(30)->withQueryString();

        return $this->render('Products', $brand, [
            'products' => $products->map(fn (Product $product): array => [
                ...$product->only(['id', 'name', 'sku', 'price_cents', 'stock', 'is_published']),
                'category' => $product->category?->name,
                'image' => $this->picked($product->images->first()),
            ])->values(),
            'pages' => $this->pages($products),
            'filter' => ['q' => $search],
        ]);
    }

    public function create(Brand $brand): Response
    {
        return $this->editor($brand, null);
    }

    public function edit(Brand $brand, Product $product): Response
    {
        return $this->editor($brand, $product);
    }

    public function store(Request $request, Brand $brand): RedirectResponse
    {
        $product = $this->save($request, $brand, null);

        return redirect()->route('admin.products.edit', [$brand, $product])->with('status', 'Product created.');
    }

    public function update(Request $request, Brand $brand, Product $product): RedirectResponse
    {
        $this->save($request, $brand, $product);

        return back()->with('status', 'Product saved.');
    }

    public function destroy(Brand $brand, Product $product): RedirectResponse
    {
        $product->tags()->detach();
        $product->delete();

        return redirect()->route('admin.products.index', $brand)->with('status', 'Product deleted. Orders that include it are kept.');
    }

    private function editor(Brand $brand, ?Product $product): Response
    {
        return $this->render('ProductEditor', $brand, [
            'product' => $product === null ? null : [
                ...$product->only(['id', 'name', 'slug', 'sku', 'description', 'stock', 'seo_title', 'seo_description', 'is_published']),
                'price' => Money::decimal($product->price_cents),
                'category' => $product->category?->name,
                'tags' => $product->tags->pluck('name')->implode(', '),
                'path' => $product->path(),
                'images' => $product->images()->with('asset')->get()->map(fn (BrandMedia $image): ?array => $this->picked($image)),
            ],
            'categories' => $brand->categories->pluck('name'),
        ]);
    }

    private function save(Request $request, Brand $brand, ?Product $product): Product
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => $this->slugRule(),
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products')->where('brand_id', $brand->id)->ignore($product)],
            'description' => ['nullable', 'string', 'max:400000'],
            'price' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'category' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'images' => ['array', 'max:20'],
            'images.*' => ['integer', 'distinct', $this->ownImage($brand)],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:320'],
        ], ['price.regex' => 'Write the price like 25 or 25.50.']);

        return DB::transaction(function () use ($request, $brand, $product, $data): Product {
            $saved = $product ?? $brand->products()->make();
            $saved->fill([
                ...Arr::only($data, ['name', 'stock', 'seo_title', 'seo_description']),
                'slug' => Product::freeSlug($brand, $data['slug'] ?? $product->slug ?? $data['name'], 'product', $product?->id),
                'sku' => $data['sku'] ?? $product->sku ?? Str::upper(Str::random(8)),
                'description' => $this->text->clean($data['description'] ?? null),
                'price_cents' => Money::cents($data['price']),
                'category_id' => $this->category($brand, $data['category'] ?? null)?->id,
                'is_published' => $request->boolean('is_published'),
            ])->save();
            $saved->images()->sync(collect($data['images'] ?? [])->values()->mapWithKeys(fn (int|string $id, int $position): array => [(int) $id => ['position' => $position]]));
            $saved->syncTags($brand, $data['tags'] ?? null);

            return $saved;
        });
    }

    /** Typing a new name creates the category. */
    private function category(Brand $brand, ?string $name): ?ProductCategory
    {
        $name = Str::squish((string) $name);

        return $name === '' ? null : $brand->categories()->firstOrCreate(['name' => $name], ['slug' => ProductCategory::freeSlug($brand, $name, 'category')]);
    }
}
