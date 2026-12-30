<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\PaymentFailed;
use App\Services\Payments\PaymentGateways;
use Illuminate\Support\Facades\DB;

/**
 * Brings an unpaid order in line with what the payment provider says.
 */
class CheckPayment
{
    public function __construct(private readonly PaymentGateways $gateways, private readonly ChangeOrderStatus $change) {}

    /**
     * @throws PaymentFailed
     */
    public function handle(Order $order, bool $capture): Order
    {
        // The lock stops an order from being cancelled while its money is collected.
        return DB::transaction(function () use ($order, $capture): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment;

            if ($order->status !== OrderStatus::Pending || $payment === null) {
                return $order;
            }

            $result = $this->gateways->for($payment)->check($payment, $capture);
            $payment->update(['status' => $result->status, 'capture_reference' => $result->captureReference]);

            return $result->status === PaymentStatus::Paid
                ? $this->change->handle($order, OrderStatus::Paid)
                : $order;
        });
    }
}
