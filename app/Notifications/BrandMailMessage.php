<?php

namespace App\Notifications;

use App\Models\Brand;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * An email in the name of a Brand. The address stays the portal's, because only
 * that domain is set up for sending.
 */
class BrandMailMessage extends MailMessage
{
    public function __construct(Brand $brand)
    {
        $this->from(config('mail.from.address'), $brand->name);
        $this->markdown('mail.brand', [
            'brandName' => $brand->name,
            'brandUrl' => $brand->primaryDomain()?->url() ?? config('app.url'),
        ]);
    }
}
