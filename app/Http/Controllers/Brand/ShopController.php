<?php

namespace App\Http\Controllers\Brand;

use App\Actions\CheckPayment;
use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Services\Cart;
use App\Services\Payments\PaymentFailed;
use App\Services\Payments\PaymentGateways;
use App\Services\RichText;
use App\Support\Money;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * Catalogue, cart, checkout and the customer's order page.
 */
class ShopController extends BrandController
{
    private const RELATIONS = ['images.asset.credits.artistProfile', 'images.tags', 'category', 'tags'];

    public function index(Request $request): Response
    {
        $brand = $this->brand();
        $filter = array_map(fn (mixed $value): string => is_string($value) ? Str::limit(trim($value), 200, '') : '', [
            'q' => $request->query('q'), 'tag' => $request->query('tag'), 'category' => $request->query('category'),
        ]);

        $products = $brand->products()->published()->with(self::RELATIONS)
            ->search($filter['q'])
            ->when($filter['tag'] !== '', fn (Builder $query) => $query->whereHas('tags', fn (Builder $tags) => $tags->where('slug', $filter['tag'])))
            ->when($filter['category'] !== '', fn (Builder $query) => $query->whereHas('category', fn (Builder $category) => $category->where('slug', $filter['category'])))
            ->orderByRaw('stock > 0 desc')->latest()->orderByDesc('id')
            ->paginate(24)->withQueryString();

        return $this->page('brand/Shop', Seo::for(
            $brand,
            '/shop'.($products->currentPage() > 1 ? "?page={$products->currentPage()}" : ''),
            'Shop',
            "Handmade and original items by {$brand->name}.",
            $products->first()?->images->first(),
            noindex: implode('', $filter) !== '',
        ), [
            'products' => $products->getCollection()->map->toPublicArray(),
            'pages' => $this->pages($products),
            'filter' => $filter,
            'categories' => $brand->categories()->whereHas('products', fn (Builder $query) => $query->published())->get(['name', 'slug']),
            'tags' => $brand->tags()->whereHas('products', fn (Builder $query) => $query->published())->limit(40)->get(['name', 'slug']),
        ]);
    }

    public function product(string $slug, RichText $text): Response
    {
        $brand = $this->brand();
        $product = $brand->products()->published()->where('slug', $slug)->with(self::RELATIONS)->firstOrFail();
        $domain = $brand->primaryDomain();

        return $this->page('brand/Product', Seo::for(
            $brand, $product->path(), $product->seo_title ?? $product->name, $product->seo_description ?? $product->description ?? $product->name, $product->images->first(), 'product', array_filter([
                '@type' => 'Product',
                'name' => $product->name,
                'sku' => $product->sku,
                'description' => Str::squish(strip_tags((string) $product->description)),
                'category' => $product->category?->name,
                'image' => $product->images->map(fn ($image): string => Seo::absolute($domain, $image->asset->webUrl(config('portal.media.widths.full'))))->all(),
                'offers' => [
                    '@type' => 'Offer',
                    'price' => Money::decimal($product->price_cents),
                    'priceCurrency' => Money::CURRENCY,
                    'availability' => 'https://schema.org/'.($product->stock > 0 ? 'InStock' : 'SoldOut'),
                    'url' => $domain?->url($product->path()),
                ],
            ]),
        ), [
            'product' => [
                ...$product->toPublicArray(),
                'sku' => $product->sku,
                'description' => $text->render($product->description, $brand),
                'images' => $product->images->map->toPublicArray(),
                'tags' => $product->tagList(),
            ],
        ]);
    }

    public function cart(Cart $cart): Response
    {
        $brand = $this->brand();

        return $this->page('brand/Cart', Seo::for($brand, '/cart', 'Cart', noindex: true), [
            'lines' => $cart->lines($brand)->map(fn (array $line): array => ['product' => $line['product']->toPublicArray(), 'quantity' => $line['quantity']]),
            'shipping' => $brand->shipping_options ?? [],
            'payment' => $brand->paymentMethods()->where('is_active', true)->get(['id', 'label']),
        ]);
    }

    public function updateCart(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'min:0', 'max:1000']]);
        $cart->set($this->brand()->products()->published()->findOrFail($data['product_id']), (int) $data['quantity']);

        return $request->boolean('stay') ? back() : redirect('/cart');
    }

    public function checkout(Request $request, Cart $cart, PlaceOrder $place, PaymentGateways $gateways): SymfonyResponse
    {
        $brand = $this->brand();
        $shipping = $brand->shipping_options ?? [];
        $methods = $brand->paymentMethods()->where('is_active', true)->get();
        $choice = is_numeric($request->input('shipping')) ? $shipping[(int) $request->input('shipping')] ?? null : null;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => [($choice['needs_address'] ?? false) ? 'required' : 'nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
            'shipping' => $shipping === [] ? ['nullable'] : ['required', 'integer', 'min:0', 'max:'.(count($shipping) - 1)],
            'payment' => $methods->isEmpty() ? ['nullable'] : ['required', 'in:'.$methods->pluck('id')->implode(',')],
            'total' => ['required', 'integer'],
        ]);

        $quantities = $cart->lines($brand)->mapWithKeys(fn (array $line): array => [$line['product']->id => $line['quantity']])->all();
        $order = $place->handle($brand, $quantities, Arr::only($data, ['name', 'email', 'phone', 'address', 'note']), $choice, $methods->firstWhere('id', $data['payment'] ?? null), (int) $data['total']);
        $cart->clear();

        return $this->startPayment($order, $gateways);
    }

    public function order(string $token): Response
    {
        $order = $this->find($token);
        $awaiting = $order->status === OrderStatus::Pending;

        return $this->page('brand/Order', Seo::for($this->brand(), "/orders/{$token}", "Order {$order->id}", noindex: true), [
            'order' => [
                ...$order->only(['id', 'token', 'shipping_name', 'shipping_cents', 'total_cents', 'tracking']),
                'status' => $order->status->label(),
                'items' => $order->items->map(fn (OrderItem $item): array => $item->only(['name', 'price_cents', 'quantity'])),
                'events' => $order->events->map(fn (OrderEvent $event): array => ['label' => $event->status->label(), 'date' => $event->created_at->toIso8601String()]),
            ],
            'payment' => ! $awaiting ? null : [
                'label' => $order->paymentMethod?->label,
                'instructions' => $order->paymentMethod?->instructions,
                'online' => $order->paymentMethod !== null && $order->paymentMethod->provider !== 'manual',
                'inReview' => $order->payment?->status === PaymentStatus::Review,
                'until' => $order->expires_at?->toIso8601String(),
            ],
        ]);
    }

    /** Try an online payment again. */
    public function pay(string $token, PaymentGateways $gateways): SymfonyResponse
    {
        $order = $this->find($token);
        abort_unless($order->status === OrderStatus::Pending && $order->payment?->status === PaymentStatus::Pending, 409);

        return $this->startPayment($order, $gateways);
    }

    /** Where the payment provider sends the customer back to. */
    public function returned(string $token, CheckPayment $check): RedirectResponse
    {
        $order = $this->find($token);

        try {
            $order = $check->handle($order, capture: true);
        } catch (PaymentFailed $e) {
            return redirect("/orders/{$token}")->with('error', $e->getMessage());
        }

        return redirect("/orders/{$token}")->with(...match (true) {
            $order->status !== OrderStatus::Pending => ['status', 'Thank you! We have received your payment.'],
            $order->payment?->refresh()->status === PaymentStatus::Review => ['status', 'Your payment is being checked. We will email you when it is confirmed.'],
            default => ['error', 'The payment is not finished yet. You can try again below.'],
        });
    }

    private function startPayment(Order $order, PaymentGateways $gateways): SymfonyResponse
    {
        $domain = $this->brand()->primaryDomain();
        $page = "/orders/{$order->token}";
        $payment = $order->payment;

        try {
            $url = $gateways->for($payment)->start($payment, $domain->url("{$page}/paid"), $domain->url($page));
        } catch (PaymentFailed $e) {
            return redirect($page)->with('error', $e->getMessage());
        }

        return $url === null ? redirect($page) : Inertia::location($url);
    }

    private function find(string $token): Order
    {
        abort_unless(Str::isUuid($token), 404);

        return $this->brand()->orders()->where('token', $token)->firstOrFail();
    }
}
