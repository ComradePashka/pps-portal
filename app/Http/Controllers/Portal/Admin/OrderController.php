<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Actions\ChangeOrderStatus;
use App\Actions\CheckPayment;
use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Services\Payments\PaymentFailed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

class OrderController extends AdminController
{
    public function index(Request $request, Brand $brand): Response
    {
        $status = OrderStatus::tryFrom((string) $request->string('status'));
        $orders = $brand->orders()->when($status, fn (Builder $query) => $query->where('status', $status))->latest()->orderByDesc('id')->paginate(30)->withQueryString();

        return $this->render('Orders', $brand, [
            'orders' => $orders->map(fn (Order $order): array => [
                ...$order->only(['id', 'name', 'total_cents']),
                'status' => $order->status->label(),
                'date' => $order->created_at->toIso8601String(),
            ])->values(),
            'pages' => $this->pages($orders),
            'status' => $status->value ?? '',
            'statuses' => $this->options(OrderStatus::cases()),
        ]);
    }

    public function show(Brand $brand, Order $order): Response
    {
        return $this->render('Order', $brand, [
            'order' => [
                ...$order->only(['id', 'name', 'email', 'phone', 'address', 'note', 'shipping_name', 'shipping_cents', 'total_cents', 'tracking', 'contact_id']),
                'status' => $order->status->label(),
                'url' => $order->url(),
                'items' => $order->items->map(fn (OrderItem $item): array => $item->only(['name', 'sku', 'price_cents', 'quantity'])),
                'events' => $order->events->map(fn (OrderEvent $event): array => ['label' => $event->status->label(), 'note' => $event->note, 'date' => $event->created_at->toIso8601String()]),
                'payment' => $order->payment === null ? null : [...$order->payment->only(['provider', 'status', 'reference']), 'label' => $order->paymentMethod?->label],
                'until' => $order->expires_at?->toIso8601String(),
            ],
            'next' => $this->options($order->status->next()),
        ]);
    }

    public function update(Request $request, Brand $brand, Order $order, ChangeOrderStatus $change): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
            'tracking' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $change->handle($order, OrderStatus::from($data['status']), $request->user(), $data['note'] ?? null, $data['tracking'] ?? null, $request->boolean('restock'));
        } catch (PaymentFailed $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Order updated. The customer gets an email.');
    }

    public function checkPayment(Brand $brand, Order $order, CheckPayment $check): RedirectResponse
    {
        try {
            $order = $check->handle($order, capture: true);
        } catch (PaymentFailed $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', $order->status === OrderStatus::Pending ? 'The provider has no finished payment yet.' : 'The payment is confirmed.');
    }

    /**
     * @param  list<OrderStatus>  $statuses
     * @return list<array{value: string, label: string}>
     */
    private function options(array $statuses): array
    {
        return array_map(fn (OrderStatus $status): array => ['value' => $status->value, 'label' => $status->label()], $statuses);
    }
}
