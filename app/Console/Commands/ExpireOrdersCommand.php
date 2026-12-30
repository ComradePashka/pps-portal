<?php

namespace App\Console\Commands;

use App\Actions\ChangeOrderStatus;
use App\Actions\CheckPayment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Payments\PaymentFailed;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

#[Signature('orders:expire')]
#[Description('Cancel unpaid orders after their deadline and put the goods back in stock')]
class ExpireOrdersCommand extends Command
{
    public function handle(CheckPayment $check, ChangeOrderStatus $change): int
    {
        foreach (Order::query()->where('status', OrderStatus::Pending)->where('expires_at', '<', now())->lazyById() as $order) {
            try {
                $order = $check->handle($order, capture: false);

                if ($order->status === OrderStatus::Pending && $order->payment?->refresh()->status !== PaymentStatus::Review) {
                    $change->handle($order, OrderStatus::Cancelled, note: 'Not paid in time.');
                }
            } catch (PaymentFailed|ValidationException $e) {
                $this->components->warn("Order {$order->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
