<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Product;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;

/**
 * A visitor's cart on one Brand site. It holds product IDs and quantities only;
 * names, prices and stock always come from the database.
 */
class Cart
{
    private const KEY = 'cart';

    public function __construct(private readonly Session $session) {}

    /** @return array<int, int> */
    public function quantities(): array
    {
        return $this->session->get(self::KEY, []);
    }

    public function count(): int
    {
        return array_sum($this->quantities());
    }

    public function set(Product $product, int $quantity): void
    {
        $cart = $this->quantities();
        $cart[$product->id] = min($quantity, $product->stock);
        $this->session->put(self::KEY, array_filter($cart, fn (int $count): bool => $count > 0));
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }

    /**
     * What can still be bought. Sold or hidden products drop out.
     *
     * @return Collection<int, array{product: Product, quantity: int}>
     */
    public function lines(Brand $brand): Collection
    {
        $quantities = $this->quantities();

        return $brand->products()->published()->whereIn('id', array_keys($quantities))->with(['images.asset.credits.artistProfile', 'images.tags', 'category'])->orderBy('id')->get()
            ->map(fn (Product $product): array => ['product' => $product, 'quantity' => min($quantities[$product->id], $product->stock)])
            ->filter(fn (array $line): bool => $line['quantity'] > 0)
            ->values();
    }
}
