<?php

namespace App\Actions;

use App\Enums\ContactStage;
use App\Enums\PaymentStatus;
use App\Models\Contact;
use App\Models\Donation;
use App\Models\Payment;
use App\Notifications\DonationNotification;
use App\Services\Payments\PaymentFailed;
use App\Services\Payments\PaymentGateways;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * The only place where the money of a donation changes its state.
 */
class UpdateDonation
{
    public function __construct(private readonly PaymentGateways $gateways) {}

    /**
     * Ask the payment provider, and collect an approved payment.
     *
     * @throws PaymentFailed
     */
    public function check(Donation $donation): PaymentStatus
    {
        return $this->locked($donation, function (Payment $payment) use ($donation): void {
            if (! in_array($payment->status, [PaymentStatus::Pending, PaymentStatus::Review], true)) {
                return;
            }

            $result = $this->gateways->for($payment)->check($payment, capture: true);
            $payment->update(['status' => $result->status, 'capture_reference' => $result->captureReference]);

            if ($result->status === PaymentStatus::Paid) {
                $this->received($donation, $payment);
            }
        });
    }

    /** The owner saw the money arrive, which may differ from what was announced. */
    public function confirm(Donation $donation, int $amountCents): PaymentStatus
    {
        return $this->locked($donation, function (Payment $payment) use ($donation, $amountCents): void {
            if ($payment->status !== PaymentStatus::Pending) {
                throw ValidationException::withMessages(['donation' => 'This donation is no longer waiting for money.']);
            }

            // Money confirmed by hand is also returned by hand.
            $payment->update(['status' => PaymentStatus::Paid, 'provider' => 'manual', 'amount_cents' => $amountCents]);
            $this->received($donation, $payment);
        });
    }

    /**
     * @throws PaymentFailed
     */
    public function refund(Donation $donation): PaymentStatus
    {
        return $this->locked($donation, function (Payment $payment): void {
            if ($payment->status !== PaymentStatus::Paid) {
                throw ValidationException::withMessages(['donation' => 'Only received money can be returned.']);
            }

            $this->gateways->for($payment)->refund($payment);
            $payment->update(['status' => PaymentStatus::Refunded]);
        });
    }

    /**
     * @param  Closure(Payment): void  $change
     */
    private function locked(Donation $donation, Closure $change): PaymentStatus
    {
        return DB::transaction(function () use ($donation, $change): PaymentStatus {
            $payment = $donation->payment()->lockForUpdate()->firstOrFail();
            $change($payment);

            return $payment->status;
        });
    }

    private function received(Donation $donation, Payment $payment): void
    {
        $payment->update(['paid_at' => now()]);
        Contact::query()->whereKey($donation->contact_id)->update(['stage' => ContactStage::Customer]);
        $donation->setRelation('payment', $payment);
        Notification::route('mail', $donation->email)->notify(new DonationNotification($donation));
        Notification::route('mail', $donation->brand->notificationEmails())->notify(new DonationNotification($donation, forOwner: true));
    }
}
