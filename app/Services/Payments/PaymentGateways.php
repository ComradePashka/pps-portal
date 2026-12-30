<?php

namespace App\Services\Payments;

use App\Models\Payment;

class PaymentGateways
{
    /** @var array<string, class-string<PaymentGateway>> */
    public const ALL = [
        'manual' => ManualGateway::class,
        'paypal' => PayPalGateway::class,
    ];

    public function get(string $provider): PaymentGateway
    {
        return app(self::ALL[$provider]);
    }

    public function for(Payment $payment): PaymentGateway
    {
        return $this->get($payment->provider);
    }
}
