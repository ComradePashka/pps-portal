<?php

namespace App\Http\Controllers\Portal\Admin;

use App\Actions\UpdateDonation;
use App\Enums\PaymentStatus;
use App\Models\Brand;
use App\Models\Donation;
use App\Services\Payments\PaymentFailed;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Response;

/**
 * Money that supporters announced or sent.
 */
class DonationController extends AdminController
{
    public function index(Brand $brand): Response
    {
        $donations = $brand->donations()->with(['goal', 'payment', 'paymentMethod'])->latest()->orderByDesc('id')->paginate(30);

        return $this->render('Donations', $brand, [
            'donations' => $donations->getCollection()->map(fn (Donation $donation): array => [
                ...$donation->only(['id', 'name', 'email', 'message', 'contact_id', 'is_public', 'is_hidden']),
                'goal' => $donation->goal->title,
                'method' => $donation->paymentMethod?->label,
                'online' => $donation->payment->provider !== 'manual',
                'amount_cents' => $donation->payment->amount_cents,
                'amount' => Money::decimal($donation->payment->amount_cents),
                'status' => $donation->payment->status,
                'date' => $donation->created_at->toIso8601String(),
            ]),
            'pages' => $this->pages($donations),
        ]);
    }

    /** Hide or show it in the hall of fame. */
    public function update(Request $request, Brand $brand, Donation $donation): RedirectResponse
    {
        $donation->update(['is_hidden' => $request->boolean('is_hidden')]);

        return back()->with('status', $donation->is_hidden ? 'Hidden from the site.' : 'Shown on the site again.');
    }

    public function act(Request $request, Brand $brand, Donation $donation, string $action, UpdateDonation $update): RedirectResponse
    {
        try {
            $status = match ($action) {
                'confirm' => $update->confirm($donation, $this->amount($request)),
                'check' => $update->check($donation),
                'refund' => $update->refund($donation),
            };
        } catch (PaymentFailed $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', match ($status) {
            PaymentStatus::Paid => 'The money is recorded. The supporter gets an email.',
            PaymentStatus::Refunded => 'Recorded as returned.',
            default => 'The provider has no finished payment yet.',
        });
    }

    public function destroy(Brand $brand, Donation $donation): RedirectResponse
    {
        if ($donation->payment->status !== PaymentStatus::Pending) {
            throw ValidationException::withMessages(['page' => 'A donation with a payment stays in the records. You can hide it.']);
        }

        $donation->delete();

        return back()->with('status', 'Donation deleted.');
    }

    private function amount(Request $request): int
    {
        $cents = Money::cents($request->validate(['amount' => ['required', 'regex:/^\d{1,7}(\.\d{1,2})?$/']])['amount']);

        return $cents > 0 ? $cents : throw ValidationException::withMessages(['amount' => 'Write the amount that arrived.']);
    }
}
