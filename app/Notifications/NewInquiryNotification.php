<?php

namespace App\Notifications;

use App\Models\Inquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewInquiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly Inquiry $inquiry)
    {
        $this->afterCommit();
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $sender = $this->inquiry->sender;

        return (new BrandMailMessage($this->inquiry->brand))
            ->subject("{$this->inquiry->brand->name}: new request for {$this->inquiry->subject}")
            ->line("From {$sender['name']}, ".implode(', ', array_filter([$sender['email'], $sender['phone']])))
            ->action('Open the request', route('admin.inquiries.show', [$this->inquiry->brand, $this->inquiry]));
    }
}
