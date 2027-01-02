<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * News about an order, for the customer or for the Brand's owner.
 */
class OrderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly string $status;

    public function __construct(private readonly Order $order, private readonly bool $forOwner = false)
    {
        // The order may move on before the queue sends this.
        $this->status = $order->status->label();
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order;
        $mail = (new BrandMailMessage($order->brand))
            ->subject("{$order->brand->name}: order {$order->id}, {$this->status}")
            ->line("Status: {$this->status}.");

        foreach ($order->items as $item) {
            $mail->line("{$item->quantity} × {$item->name}, ".Money::format($item->price_cents * $item->quantity));
        }

        $mail->line('Total: '.Money::format($order->total_cents));

        if ($order->tracking !== null) {
            $mail->line("Tracking: {$order->tracking}");
        }

        return $mail->action('See the order', $this->forOwner ? route('admin.orders.show', [$order->brand, $order]) : $order->url());
    }
}
