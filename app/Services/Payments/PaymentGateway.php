<?php

namespace App\Services\Payments;

use App\Models\Payment;

/**
 * One way of taking money. Add a provider by implementing this and listing it
 * in PaymentGateways.
 */
interface PaymentGateway
{
    public function label(): string;

    /**
     * Account details the owner enters, as key => label.
     *
     * @return array<string, string>
     */
    public function credentialFields(): array;

    /**
     * Start a payment and return where to send the customer, or null when they
     * pay outside the site.
     *
     * @throws PaymentFailed
     */
    public function start(Payment $payment, string $returnUrl, string $cancelUrl): ?string;

    /**
     * Whether check() can find out by itself that the money arrived. Otherwise
     * the owner confirms it.
     */
    public function checksItself(): bool;

    /**
     * Ask the provider about the payment, and collect it when $capture is set and
     * the customer has approved it.
     *
     * @throws PaymentFailed
     */
    public function check(Payment $payment, bool $capture): PaymentResult;

    /**
     * Return the whole amount.
     *
     * @throws PaymentFailed
     */
    public function refund(Payment $payment): void;
}
