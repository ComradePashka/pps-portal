<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Models\Brand;
use App\Models\PaymentMethod;
use App\Services\Payments\PaymentGateways;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Response;

/**
 * How a Brand's customers pay and receive their orders.
 */
class ShopSettingsController extends AdminController
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    public function show(Brand $brand): Response
    {
        return $this->render('ShopSettings', $brand, [
            'shipping' => array_map(fn (array $option): array => [...$option, 'price' => Money::decimal($option['price_cents'])], $brand->shipping_options ?? []),
            'methods' => $brand->paymentMethods->map(fn (PaymentMethod $method): array => $method->only(['id', 'provider', 'label', 'instructions', 'is_active'])),
            'providers' => array_map(fn (string $key): array => [
                'key' => $key,
                'label' => $this->gateways->get($key)->label(),
                'fields' => $this->gateways->get($key)->credentialFields(),
            ], array_keys(PaymentGateways::ALL)),
        ]);
    }

    public function updateShipping(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate([
            'options' => ['present', 'array', 'max:20'],
            'options.*.name' => ['required', 'string', 'max:255'],
            'options.*.price' => ['required', 'regex:/^\d{1,5}(\.\d{1,2})?$/'],
            'options.*.needs_address' => ['boolean'],
        ], ['options.*.price.regex' => 'Write the price like 5 or 5.50.']);

        $brand->update(['shipping_options' => array_map(fn (array $option): array => [
            'name' => $option['name'],
            'price_cents' => Money::cents($option['price']),
            'needs_address' => (bool) ($option['needs_address'] ?? false),
        ], array_values($data['options']))]);

        return back()->with('status', 'Delivery options saved.');
    }

    public function storeMethod(Request $request, Brand $brand): RedirectResponse
    {
        $provider = $request->validate(['provider' => ['required', Rule::in(array_keys(PaymentGateways::ALL))]])['provider'];
        $brand->paymentMethods()->create(['provider' => $provider, ...$this->validated($request, $provider, null)]);

        return back()->with('status', 'Payment method added.');
    }

    public function updateMethod(Request $request, Brand $brand, PaymentMethod $paymentMethod): RedirectResponse
    {
        $paymentMethod->update($this->validated($request, $paymentMethod->provider, $paymentMethod));

        return back()->with('status', 'Payment method saved.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, string $provider, ?PaymentMethod $method): array
    {
        $fields = array_keys($this->gateways->get($provider)->credentialFields());
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:3000'],
            // Saved secrets are never sent to the browser; an empty field keeps them.
            ...array_fill_keys(array_map(fn (string $field): string => "credentials.{$field}", $fields), [$method === null ? 'required' : 'nullable', 'string', 'max:500']),
            ...(in_array('mode', $fields, true) ? ['credentials.mode' => [$method === null ? 'required' : 'nullable', 'in:sandbox,live']] : []),
        ]);

        return [
            'label' => $data['label'],
            'instructions' => $data['instructions'] ?? null,
            'credentials' => $fields === [] ? null : [...($method->credentials ?? []), ...array_filter($data['credentials'] ?? [])],
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
