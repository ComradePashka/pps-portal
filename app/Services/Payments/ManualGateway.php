<?php

namespace App\Services\Payments;

use App\Models\Payment;

/**
 * Bank transfer, cash and similar. The owner confirms that the money arrived,
 * and returns it outside the site.
 */
class ManualGateway implements PaymentGateway
{
    public function label(): string
    {
        return 'Bank transfer, cash or other instructions';
    }

    public function credentialFields(): array
    {
        return [];
    }

    public function start(Payment $payment, string $returnUrl, string $cancelUrl): ?string
    {
        return null;
    }

    public function checksItself(): bool
    {
        return false;
    }

    public function check(Payment $payment, bool $capture): PaymentResult
    {
        return new PaymentResult($payment->status);
    }

    public function refund(Payment $payment): void {}
}
