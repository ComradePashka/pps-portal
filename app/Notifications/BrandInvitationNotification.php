<?php

namespace App\Notifications;

use App\Models\Brand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BrandInvitationNotification extends Notification
{
    public function __construct(
        private readonly Brand $brand,
        private readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new BrandMailMessage($this->brand))
            ->subject("Join {$this->brand->name} as an artist")
            ->line("You are invited to publish your work with {$this->brand->name}.")
            ->action('See the invitation', $this->url)
            ->line('The link works for 14 days and only for this email address.');
    }
}
