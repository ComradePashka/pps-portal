<?php

namespace Tests\Feature\Admin;

use App\Enums\ContactStage;
use App\Enums\OrderStatus;
use App\Models\Contact;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Notifications\OrderNotification;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $values
     */
    private function product(string $name, array $values = []): Product
    {
        $this->as($this->owner)->post(self::ADMIN.'/products', ['name' => $name, 'price' => '25.50', 'stock' => 1, 'is_published' => '1', ...$values])->assertSessionHasNoErrors();

        return $this->brand->products()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<int, int>  $cart
     * @param  array<string, mixed>  $values
     */
    private function checkout(array $cart, int $total, array $values = []): Order
    {
        $this->shop($cart)->post(self::SITE.'/checkout', ['name' => 'Ann', 'email' => 'ann@example.com', 'total' => $total, ...$values])->assertSessionHasNoErrors()->assertRedirect();

        return Order::query()->latest('id')->firstOrFail();
    }

    /** @param array<int, int> $cart */
    private function shop(array $cart): static
    {
        return $this->withSession(['site' => 'brand-domain:'.$this->brand->primaryDomain()->id, 'cart' => $cart]);
    }

    private function move(Order $order, OrderStatus $status, array $values = [])
    {
        return $this->as($this->owner)->put(self::ADMIN."/orders/{$order->id}", ['status' => $status->value, ...$values]);
    }

    public function test_products_have_pictures_category_tags_and_search(): void
    {
        $images = [$this->image('Back')->id, $this->image('Front')->id];
        $pendant = $this->product('Moon pendant', ['images' => $images, 'category' => 'Pendants', 'tags' => 'glow, silver', 'sku' => 'MOON-1']);
        $this->product('Toy fairy', ['category' => 'pendants', 'is_published' => null]);
        $this->product('Forest toy');

        $this->assertSame(2550, $pendant->price_cents);
        $props = $this->props('/shop/moon-pendant');
        $this->assertSame(['Back', 'Front'], array_column($props['product']['images'], 'alt'));
        $this->assertStringContainsString('"price":"25.50"', $props['seo']['schema']);

        foreach (['q=silver+moon' => ['Moon pendant'], 'q=moon-1' => ['Moon pendant'], 'tag=glow' => ['Moon pendant'], 'category=pendants' => ['Moon pendant'], '' => ['Forest toy', 'Moon pendant']] as $query => $names) {
            $this->assertEqualsCanonicalizing($names, array_column($this->props("/shop?{$query}")['products'], 'name'), $query);
        }
        $this->get(self::SITE.'/shop/toy-fairy')->assertNotFound();
        $this->get('http://super-ninja.localhost/shop/moon-pendant')->assertNotFound();
        $this->as($this->owner)->post(self::ADMIN.'/products', ['name' => 'x', 'price' => '1.234', 'stock' => 1, 'sku' => 'MOON-1'])->assertSessionHasErrors(['price', 'sku']);
        $foreign = $this->image('Elsewhere', brand: $this->otherBrand);
        $this->as($this->owner)->post(self::ADMIN.'/products', ['name' => 'x', 'price' => '1', 'stock' => 1, 'images' => [$foreign->id]])->assertSessionHasErrors('images.0');
    }

    public function test_money_is_exact(): void
    {
        foreach (['0.29' => 29, '19.99' => 1999, '5' => 500, '5.5' => 550] as $text => $cents) {
            $this->assertSame($cents, Money::cents($text));
        }
        $this->assertSame('19.99', Money::decimal(1999));
    }

    public function test_a_guest_orders_and_the_owner_completes_the_order(): void
    {
        Notification::fake();
        $pendant = $this->product('Moon pendant');
        $this->as($this->owner)->put(self::ADMIN.'/shop-settings/shipping', ['options' => [['name' => 'Pickup', 'price' => '0'], ['name' => 'Post', 'price' => '4.50', 'needs_address' => true]]])->assertSessionHasNoErrors();
        $this->as($this->owner)->post(self::ADMIN.'/payment-methods', ['provider' => 'manual', 'label' => 'Bank', 'instructions' => 'Account 123', 'is_active' => '1'])->assertSessionHasNoErrors();
        $method = PaymentMethod::query()->sole();

        $this->shop([])->post(self::SITE.'/cart', ['product_id' => $pendant->id, 'quantity' => 5])->assertRedirect('/cart')->assertSessionHas('cart', [$pendant->id => 1]);
        $values = ['shipping' => 1, 'payment' => $method->id];
        $this->shop([$pendant->id => 1])->post(self::SITE.'/checkout', ['name' => 'Ann', 'email' => 'ann@example.com', 'total' => 3000, ...$values])->assertSessionHasErrors('address');
        $order = $this->checkout([$pendant->id => 1], 3000, [...$values, 'address' => 'Main street 1']);

        $this->assertSame([3000, 450, OrderStatus::Pending, 0], [$order->total_cents, $order->shipping_cents, $order->status, $pendant->fresh()->stock]);
        $this->assertSame('Account 123', $this->props("/orders/{$order->token}")['payment']['method']['instructions']);
        $this->get("http://super-ninja.localhost/orders/{$order->token}")->assertNotFound();
        $this->get(self::SITE."/orders/{$order->id}")->assertNotFound();
        $this->assertSame(ContactStage::Lead, Contact::query()->sole()->stage);

        $this->move($order, OrderStatus::Shipped)->assertSessionHasErrors('status');
        $this->as($this->artist)->put(self::ADMIN."/orders/{$order->id}", ['status' => 'paid'])->assertForbidden();
        $this->as($this->owner)->put(self::PORTAL."/workspace/super-ninja/orders/{$order->id}", ['status' => 'paid'])->assertNotFound();
        $this->move($order, OrderStatus::Paid)->assertSessionHasNoErrors();
        $this->move($order, OrderStatus::Processing)->assertSessionHasNoErrors();
        $this->move($order, OrderStatus::Shipped, ['tracking' => 'LA123'])->assertSessionHasNoErrors();
        $this->move($order, OrderStatus::Completed)->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame([OrderStatus::Completed, 'LA123'], [$order->status, $order->tracking]);
        $this->assertSame(['pending', 'paid', 'processing', 'shipped', 'completed'], $order->events->pluck('status.value')->all());
        $this->assertSame(ContactStage::Customer, Contact::query()->sole()->stage);
        // Two for the new order (customer and owner), then one per step.
        Notification::assertSentOnDemandTimes(OrderNotification::class, 6);

        $this->move($order, OrderStatus::Refunded, ['restock' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, $pendant->fresh()->stock);
    }

    public function test_a_unique_item_is_sold_once_and_a_changed_price_is_not_charged(): void
    {
        $pendant = $this->product('Moon pendant');
        $data = ['name' => 'Ben', 'email' => 'ben@example.com', 'total' => 2550];
        $this->shop([$pendant->id => 1])->post(self::SITE.'/checkout', [...$data, 'total' => 100])->assertSessionHasErrors('cart');
        $this->assertSame(1, $pendant->fresh()->stock);

        $this->checkout([$pendant->id => 1], 2550);
        $this->shop([$pendant->id => 1])->post(self::SITE.'/checkout', $data)->assertSessionHasErrors('cart');
        $this->assertSame([1, 0], [Order::query()->count(), $pendant->fresh()->stock]);
    }

    public function test_an_unpaid_order_expires_and_returns_its_goods(): void
    {
        $pendant = $this->product('Moon pendant');
        $order = $this->checkout([$pendant->id => 1], 2550);

        $this->artisan('orders:expire');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->travel(4)->days();
        $this->artisan('orders:expire');
        $this->assertSame([OrderStatus::Cancelled, 1], [$order->fresh()->status, $pendant->fresh()->stock]);
        $this->artisan('orders:expire');
        $this->assertSame(1, $pendant->fresh()->stock);
    }

    /** @return array{Product, PaymentMethod} */
    private function paypal(): array
    {
        $product = $this->product('Moon pendant');
        $this->as($this->owner)->post(self::ADMIN.'/payment-methods', ['provider' => 'paypal', 'label' => 'PayPal', 'is_active' => '1', 'credentials' => ['client_id' => 'id', 'client_secret' => 'top-secret', 'mode' => 'sandbox']])->assertSessionHasNoErrors();

        return [$product, PaymentMethod::query()->sole()];
    }

    /**
     * @param  array<string, mixed>  $capture
     */
    private function fakePayPal(string $status = 'APPROVED', array $capture = []): void
    {
        $paid = ['id' => 'PP-1', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP-1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '25.50'], ...$capture]]]]]];
        Http::preventStrayRequests();
        Http::fake([
            'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response(['access_token' => 'tok']),
            'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response(['id' => 'PP-1', 'links' => [['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/pay']]]),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PP-1' => Http::response($status === 'COMPLETED' ? $paid : ['id' => 'PP-1', 'status' => $status]),
            'api-m.sandbox.paypal.com/v2/checkout/orders/PP-1/capture' => Http::response($paid),
            'api-m.sandbox.paypal.com/v2/payments/captures/CAP-1/refund' => Http::response(['status' => 'COMPLETED']),
        ]);
    }

    public function test_paypal_collects_and_refunds_a_payment(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal();
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);
        Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/v2/checkout/orders') && $request['purchase_units'][0]['amount'] === ['currency_code' => 'USD', 'value' => '25.50']);

        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid")->assertRedirect("/orders/{$order->token}")->assertSessionHas('status');
        $this->assertSame([OrderStatus::Paid, 'CAP-1'], [$order->fresh()->status, $order->payment()->sole()->capture_reference]);

        // Opening the return address again must not collect twice.
        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid");
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/capture')));

        $this->move($order, OrderStatus::Refunded)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/refund') && $request->hasHeader('PayPal-Request-Id')));
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
    }

    public function test_a_paypal_payment_is_collected_when_the_customer_never_returns(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal();
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);

        $this->artisan('payments:check')->assertSuccessful();
        $this->artisan('payments:check')->assertSuccessful();

        $this->assertSame([OrderStatus::Paid, 'CAP-1'], [$order->fresh()->status, $order->payment()->sole()->capture_reference]);
        $this->assertCount(1, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/capture')));
    }

    public function test_the_payment_check_leaves_unapproved_and_manual_payments_alone(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal('CREATED');
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);

        $this->artisan('payments:check')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        $this->assertCount(0, Http::recorded(fn (Request $request): bool => str_ends_with($request->url(), '/capture')));

        $order->payment()->sole()->update(['provider' => 'manual']);
        $asked = count(Http::recorded());
        $this->artisan('payments:check')->assertSuccessful();
        $this->assertCount($asked, Http::recorded());
    }

    public function test_an_unfinished_wrong_or_delayed_paypal_payment_does_not_mark_the_order_paid(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal('CREATED');
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);
        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid")->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_wrong_amount_is_refused(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal(capture: ['amount' => ['currency_code' => 'USD', 'value' => '1.00']]);
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);
        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid")->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_a_payment_in_review_keeps_the_order_and_its_goods(): void
    {
        [$product, $method] = $this->paypal();
        $this->fakePayPal('COMPLETED', ['status' => 'PENDING']);
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);
        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid")->assertSessionHas('status');

        $this->travel(4)->days();
        $this->artisan('orders:expire');
        $this->assertSame([OrderStatus::Pending, 0], [$order->fresh()->status, $product->fresh()->stock]);
        $this->move($order, OrderStatus::Cancelled)->assertSessionHasErrors('status');
    }

    public function test_a_failed_refund_leaves_the_order_as_it_was(): void
    {
        [$product, $method] = $this->paypal();
        Http::fake(['*/refund' => Http::response(['name' => 'UNPROCESSABLE_ENTITY'], 422)]);
        $this->fakePayPal();
        $order = $this->checkout([$product->id => 1], 2550, ['payment' => $method->id]);
        $this->shop([])->get(self::SITE."/orders/{$order->token}/paid");

        $this->move($order, OrderStatus::Refunded, ['restock' => '1'])->assertSessionHas('error');
        $this->assertSame([OrderStatus::Paid, 0], [$order->fresh()->status, $product->fresh()->stock]);
    }

    public function test_payment_secrets_stay_on_the_server(): void
    {
        [, $method] = $this->paypal();
        $this->assertStringNotContainsString('top-secret', $this->as($this->owner)->get(self::ADMIN.'/shop-settings')->assertOk()->getContent());
        $this->assertStringNotContainsString('top-secret', $method->getRawOriginal('credentials'));

        $this->as($this->owner)->post(self::ADMIN."/payment-methods/{$method->id}", ['label' => 'PayPal 2', 'credentials' => ['client_id' => 'new', 'client_secret' => '', 'mode' => '']])->assertSessionHasNoErrors();
        $this->assertSame(['client_id' => 'new', 'client_secret' => 'top-secret', 'mode' => 'sandbox'], $method->fresh()->credentials);
    }
}
