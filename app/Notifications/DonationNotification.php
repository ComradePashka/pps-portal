<?php

namespace App\Notifications;

use App\Enums\PaymentStatus;
use App\Models\Donation;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * News about a donation, for the supporter or for the Brand's owner.
 */
class DonationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private readonly bool $received;

    public function __construct(private readonly Donation $donation, private readonly bool $forOwner = false)
    {
        // The payment may move on before the queue sends this.
        $this->received = $donation->payment->status === PaymentStatus::Paid;
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        ['brand' => $brand, 'goal' => $goal] = $this->donation->only(['brand', 'goal']);
        $amount = Money::format($this->donation->payment->amount_cents);

        if ($this->forOwner) {
            return (new BrandMailMessage($brand))
                ->subject("{$brand->name}: {$amount} for {$goal->title}, ".($this->received ? 'received' : 'announced'))
                ->line("{$this->donation->name}, {$this->donation->email}")
                ->line($this->donation->message ?? 'No message.')
                ->action('See donations', route('admin.donations.index', $brand));
        }

        return (new BrandMailMessage($brand))
            ->subject($this->received ? "Thank you for supporting {$brand->name}" : "{$brand->name}: how to send your support")
            ->line($this->received ? "We have received {$amount} for “{$goal->title}”. Thank you!" : "You want to give {$amount} for “{$goal->title}”. The payment details are on your page.")
            ->action('Open your page', $this->donation->url());
    }
}
