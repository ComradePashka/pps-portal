<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BrandInvitationNotification extends Notification
{
    public function __construct(
        private readonly string $brandName,
        private readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Join {$this->brandName} as an artist")
            ->line("You are invited to publish your work with {$this->brandName}.")
            ->action('See the invitation', $this->url)
            ->line('The link works for 14 days and only for this email address.');
    }
}
