<?php

namespace App\Actions;

use App\Enums\ContactStage;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\OrderNotification;
use App\Services\Payments\PaymentGateways;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * The only place where an order moves to another status.
 */
class ChangeOrderStatus
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    public function handle(Order $order, OrderStatus $status, ?User $user = null, ?string $note = null, ?string $tracking = null, bool $restock = false): Order
    {
        $order = DB::transaction(function () use ($order, $status, $user, $note, $tracking, $restock): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($status, $order->status->next(), true)) {
                throw ValidationException::withMessages(['status' => "An order that is “{$order->status->label()}” cannot become “{$status->label()}”."]);
            }

            $payment = $order->payment;

            if ($status === OrderStatus::Cancelled && $payment?->status === PaymentStatus::Review) {
                throw ValidationException::withMessages(['status' => 'The payment is being reviewed by the provider. Wait for the result first.']);
            }

            if ($status === OrderStatus::Paid) {
                // Without a provider's receipt, the owner confirmed the money and also returns it by hand.
                $payment?->update(['status' => PaymentStatus::Paid, ...($payment->capture_reference === null ? ['provider' => 'manual'] : [])]);
                $order->contact_id === null ?: Contact::query()->whereKey($order->contact_id)->update(['stage' => ContactStage::Customer]);
            }

            if ($status === OrderStatus::Refunded && $payment?->status === PaymentStatus::Paid) {
                // An exception here leaves the order as it was.
                $this->gateways->for($payment)->refund($payment);
                $payment->update(['status' => PaymentStatus::Refunded]);
            }

            if ($status === OrderStatus::Cancelled || ($status === OrderStatus::Refunded && $restock)) {
                foreach ($order->items as $item) {
                    Product::query()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => $status, 'expires_at' => null, ...($tracking === null ? [] : ['tracking' => $tracking])]);
            $order->events()->create(['status' => $status, 'user_id' => $user?->id, 'note' => $note]);

            return $order;
        });

        Notification::route('mail', $order->email)->notify(new OrderNotification($order));

        return $order;
    }
}
