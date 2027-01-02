<?php

namespace App\Services\Payments;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Support\Money;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * PayPal Orders v2. Money is collected once the customer has approved it: when
 * they return to the site, or else by `payments:check`.
 */
class PayPalGateway implements PaymentGateway
{
    public function label(): string
    {
        return 'PayPal';
    }

    public function credentialFields(): array
    {
        return ['client_id' => 'Client ID', 'client_secret' => 'Secret', 'mode' => 'Mode: "sandbox" for tests or "live"'];
    }

    public function start(Payment $payment, string $returnUrl, string $cancelUrl): ?string
    {
        $order = $this->send($payment, 'post', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'custom_id' => (string) $payment->id,
                'description' => $payment->description(),
                'amount' => ['currency_code' => $payment->currency, 'value' => Money::decimal($payment->amount_cents)],
            ]],
            'payment_source' => ['paypal' => ['experience_context' => [
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'user_action' => 'PAY_NOW',
                'shipping_preference' => 'NO_SHIPPING',
            ]]],
        ]);
        $link = collect($order['links'] ?? [])->first(fn (array $link): bool => in_array($link['rel'], ['payer-action', 'approve'], true));

        if (! is_string($order['id'] ?? null) || $link === null) {
            throw new PaymentFailed('PayPal did not start the payment. Please try again.');
        }

        $payment->update(['reference' => $order['id']]);

        return $link['href'];
    }

    public function checksItself(): bool
    {
        return true;
    }

    public function check(Payment $payment, bool $capture): PaymentResult
    {
        if ($payment->reference === null) {
            return new PaymentResult(PaymentStatus::Pending);
        }

        $path = '/v2/checkout/orders/'.rawurlencode($payment->reference);
        $order = $this->send($payment, 'get', $path);

        if ($capture && ($order['status'] ?? null) === 'APPROVED') {
            $order = $this->send($payment, 'post', "{$path}/capture", [], "capture-{$payment->id}-{$payment->reference}");
        }

        $received = $order['purchase_units'][0]['payments']['captures'][0] ?? null;

        if ($received === null) {
            return new PaymentResult(PaymentStatus::Pending);
        }

        if (($received['amount']['currency_code'] ?? null) !== $payment->currency || ($received['amount']['value'] ?? null) !== Money::decimal($payment->amount_cents)) {
            throw new PaymentFailed('PayPal reports a different amount. Please contact us.');
        }

        return new PaymentResult(match ($received['status'] ?? null) {
            'COMPLETED' => PaymentStatus::Paid,
            'PENDING' => PaymentStatus::Review,
            'REFUNDED' => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        }, $received['id'] ?? null);
    }

    public function refund(Payment $payment): void
    {
        if ($payment->capture_reference === null) {
            // The owner confirmed this payment by hand, so PayPal has nothing to return.
            throw new PaymentFailed('This payment was not collected through PayPal here, so it cannot be refunded automatically.');
        }

        $refund = $this->send($payment, 'post', '/v2/payments/captures/'.rawurlencode($payment->capture_reference).'/refund', [], "refund-{$payment->id}");

        if (! in_array($refund['status'] ?? null, ['COMPLETED', 'PENDING'], true)) {
            throw new PaymentFailed('PayPal did not accept the refund.');
        }
    }

    /**
     * @param  'get'|'post'  $method
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function send(Payment $payment, string $method, string $path, array $data = [], ?string $requestId = null): array
    {
        $credentials = $payment->method->credentials ?? [];
        $client = fn (): PendingRequest => Http::baseUrl(($credentials['mode'] ?? '') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com')
            ->connectTimeout(5)->timeout(20)->acceptJson();

        try {
            $token = $client()->asForm()
                ->withBasicAuth($credentials['client_id'] ?? '', $credentials['client_secret'] ?? '')
                ->post('/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            if (! is_string($token->json('access_token'))) {
                throw new PaymentFailed('PayPal refused the shop\'s account details.');
            }

            $request = $client()->withToken($token->json('access_token'))
                // Repeating a request with the same ID never charges or refunds twice.
                ->withHeaders($requestId === null ? [] : ['PayPal-Request-Id' => $requestId]);

            /** @var Response $response */
            $response = $method === 'get'
                ? $request->get($path)
                : $request->withBody((string) json_encode((object) $data), 'application/json')->post($path);
        } catch (ConnectionException) {
            throw new PaymentFailed('PayPal did not answer. Please try again in a minute.');
        }

        if ($response->failed()) {
            throw new PaymentFailed('PayPal refused the request'.(is_string($response->json('name')) ? " ({$response->json('name')})" : '').'.');
        }

        return $response->json() ?? [];
    }
}
