<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Contact;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Notifications\OrderNotification;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns a cart into an order and takes the goods out of stock at once, so the
 * same unique item cannot be sold twice. Unpaid orders give them back.
 */
class PlaceOrder
{
    /**
     * @param  array<int, int>  $quantities  by product ID
     * @param  array{name: string, email: string, phone?: string|null, address?: string|null, note?: string|null}  $customer
     * @param  array{name: string, price_cents: int}|null  $shipping
     * @param  int  $expectedTotal  what the customer saw
     */
    public function handle(Brand $brand, array $quantities, array $customer, ?array $shipping, ?PaymentMethod $method, int $expectedTotal): Order
    {
        $order = DB::transaction(function () use ($brand, $quantities, $customer, $shipping, $method, $expectedTotal): Order {
            // A fixed order of locks prevents two checkouts from blocking each other.
            $products = $brand->products()->published()->whereIn('id', array_keys($quantities))->orderBy('id')->lockForUpdate()->get();

            if ($products->isEmpty() || $products->count() !== count($quantities)
                || $products->contains(fn (Product $product): bool => $product->stock < $quantities[$product->id])) {
                throw ValidationException::withMessages(['cart' => 'Something in your cart has just been sold. Please check the cart and try again.']);
            }

            $shippingCents = $shipping['price_cents'] ?? 0;
            $total = $shippingCents + $products->sum(fn (Product $product): int => $product->price_cents * $quantities[$product->id]);

            if ($total !== $expectedTotal) {
                throw ValidationException::withMessages(['cart' => 'A price has changed. Please check the new total and try again.']);
            }

            $order = $brand->orders()->create([
                'token' => (string) Str::uuid(),
                'contact_id' => Contact::match($brand, $customer['name'], $customer['email'], $customer['phone'] ?? null)->id,
                'payment_method_id' => $method?->id,
                'status' => OrderStatus::Pending,
                ...$customer,
                'shipping_name' => $shipping['name'] ?? null,
                'currency' => Money::CURRENCY,
                'shipping_cents' => $shippingCents,
                'total_cents' => $total,
                'expires_at' => now()->addHours(config('portal.shop.unpaid_order_hours')),
            ]);

            foreach ($products as $product) {
                $order->items()->create([
                    'product_id' => $product->id,
                    ...$product->only(['name', 'sku', 'price_cents']),
                    'quantity' => $quantities[$product->id],
                ]);
                $product->decrement('stock', $quantities[$product->id]);
            }

            $order->payments()->create([
                'payment_method_id' => $method?->id,
                'provider' => $method->provider ?? 'manual',
                'status' => PaymentStatus::Pending,
                'amount_cents' => $total,
                'currency' => Money::CURRENCY,
            ]);
            $order->events()->create(['status' => OrderStatus::Pending]);

            return $order;
        });

        Notification::route('mail', $order->email)->notify(new OrderNotification($order));
        Notification::route('mail', $brand->notificationEmails())->notify(new OrderNotification($order, forOwner: true));

        return $order;
    }
}
