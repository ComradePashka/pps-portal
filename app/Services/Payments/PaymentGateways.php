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

    /** @return list<string> providers that can be asked without the owner */
    public function automatic(): array
    {
        return array_values(array_filter(array_keys(self::ALL), fn (string $provider): bool => $this->get($provider)->checksItself()));
    }

    public function for(Payment $payment): PaymentGateway
    {
        return $this->get($payment->provider);
    }
}
