<?php

namespace App\Console\Commands;

use App\Actions\CheckPayment;
use App\Actions\UpdateDonation;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Services\Payments\PaymentFailed;
use App\Services\Payments\PaymentGateways;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Finishes payments whose customer did not come back to the site, for orders and
 * donations alike. Customers approve a payment at the provider, so collecting it
 * here charges nobody who has not agreed.
 */
#[Signature('payments:check')]
#[Description('Ask payment providers about unfinished payments')]
class CheckPaymentsCommand extends Command
{
    public function handle(PaymentGateways $gateways, CheckPayment $order, UpdateDonation $donation): int
    {
        $payments = Payment::query()
            ->whereIn('provider', $gateways->automatic())
            ->whereNotNull('reference')
            // An approval lasts hours, while a provider may review a payment for weeks.
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $new) => $new->where('status', PaymentStatus::Pending)->where('updated_at', '>', now()->subDays(3)))
                ->orWhere(fn (Builder $review) => $review->where('status', PaymentStatus::Review)->where('updated_at', '>', now()->subDays(60))));

        foreach ($payments->lazyById(100) as $payment) {
            try {
                $payment->order !== null
                    ? $order->handle($payment->order, capture: true)
                    : $donation->check($payment->donation);
            } catch (PaymentFailed|ValidationException $e) {
                $this->components->warn("Payment {$payment->id}: {$e->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}
