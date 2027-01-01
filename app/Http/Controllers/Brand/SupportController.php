<?php

namespace App\Http\Controllers\Brand;

use App\Actions\UpdateDonation;
use App\Enums\PaymentStatus;
use App\Models\Contact;
use App\Models\Donation;
use App\Models\FundingGoal;
use App\Notifications\DonationNotification;
use App\Services\Payments\PaymentFailed;
use App\Services\Payments\PaymentGateways;
use App\Services\RichText;
use App\Support\Money;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * What the Brand needs money for, and the people who helped.
 */
class SupportController extends BrandController
{
    private const MIN_CENTS = 100;

    private const MAX_CENTS = 1_000_000;

    public function __construct(private readonly PaymentGateways $gateways) {}

    public function index(): Response
    {
        $brand = $this->brand();
        $goals = $brand->goals()->open()->withCollected()->with('cover.asset')->get();

        return $this->page('brand/Support', Seo::for($brand, '/support', 'Support us', $goals->pluck('title')->implode(', ') ?: "Support {$brand->name}.", $goals->pluck('cover')->filter()->first()), [
            'goals' => $goals->map->toPublicArray(),
            'hasSupporters' => $brand->donations()->listed()->exists(),
        ]);
    }

    public function goal(string $slug, RichText $text): Response
    {
        $brand = $this->brand();
        $goal = $this->find($slug);

        return $this->page('brand/Goal', Seo::for($brand, $goal->path(), $goal->title, $goal->summary ?? $goal->body, $goal->cover, 'article'), [
            'goal' => [...$goal->toPublicArray(), 'body' => $text->render($goal->body, $brand), 'collected' => $goal->isCollected()],
            'methods' => $brand->paymentMethods()->where('is_active', true)->get(['id', 'label']),
            'supporters' => $this->listed($goal->donations()->listed()->limit(12)),
        ]);
    }

    public function donate(Request $request, string $slug): SymfonyResponse
    {
        $brand = $this->brand();
        $goal = $this->find($slug);
        $methods = $brand->paymentMethods()->where('is_active', true)->get();

        if ($goal->isCollected()) {
            throw ValidationException::withMessages(['amount' => 'This goal is already reached. Thank you! Please choose another one.']);
        }

        $data = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,5}(\.\d{1,2})?$/'],
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:1000'],
            'payment' => $methods->isEmpty() ? ['nullable'] : ['required', 'in:'.$methods->pluck('id')->implode(',')],
        ], ['amount.regex' => 'Write the amount like 5 or 5.50.']);
        $cents = Money::cents($data['amount']);

        if ($cents < self::MIN_CENTS || $cents > self::MAX_CENTS) {
            throw ValidationException::withMessages(['amount' => 'Give between '.Money::format(self::MIN_CENTS).' and '.Money::format(self::MAX_CENTS).'.']);
        }

        $method = $methods->firstWhere('id', $data['payment'] ?? null);
        $donation = DB::transaction(function () use ($request, $brand, $goal, $data, $method, $cents): Donation {
            $donation = $brand->donations()->create([
                'token' => (string) Str::uuid(),
                'funding_goal_id' => $goal->id,
                'contact_id' => Contact::match($brand, $data['name'], $data['email'], null)->id,
                'payment_method_id' => $method?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'message' => $data['message'] ?? null,
                'is_public' => $request->boolean('is_public'),
            ]);
            $donation->payment()->create([
                'payment_method_id' => $method?->id,
                'provider' => $method->provider ?? 'manual',
                'status' => PaymentStatus::Pending,
                'amount_cents' => $cents,
                'currency' => Money::CURRENCY,
            ]);

            return $donation;
        });

        Notification::route('mail', $donation->email)->notify(new DonationNotification($donation));

        // An online payment either arrives at once or never; the owner hears about it then.
        if ($donation->payment->provider === 'manual') {
            Notification::route('mail', $brand->notificationEmails())->notify(new DonationNotification($donation, forOwner: true));
        }

        return $this->startPayment($donation);
    }

    public function donation(string $token): Response
    {
        $donation = $this->findDonation($token);
        $payment = $donation->payment;

        return $this->page('brand/Donation', Seo::for($this->brand(), "/donations/{$token}", 'Your support', noindex: true), [
            'donation' => [
                ...$donation->only(['token', 'name', 'message']),
                'amount_cents' => $payment->amount_cents,
                'status' => $payment->status,
                'goal' => $donation->goal->title,
                'listed' => $donation->is_public && ! $donation->is_hidden && $payment->status === PaymentStatus::Paid,
            ],
            'method' => $payment->status === PaymentStatus::Pending ? $donation->paymentMethod?->toPublicArray() : null,
        ]);
    }

    /** Try an online payment again. */
    public function pay(string $token): SymfonyResponse
    {
        $donation = $this->findDonation($token);
        abort_unless($donation->payment->status === PaymentStatus::Pending, 409);

        return $this->startPayment($donation);
    }

    /** Where the payment provider sends the supporter back to. */
    public function returned(string $token, UpdateDonation $update): RedirectResponse
    {
        try {
            $status = $update->check($this->findDonation($token));
        } catch (PaymentFailed $e) {
            return redirect("/donations/{$token}")->with('error', $e->getMessage());
        }

        return $status === PaymentStatus::Pending
            ? redirect("/donations/{$token}")->with('error', 'The payment is not finished yet. You can try again below.')
            : redirect("/donations/{$token}");
    }

    public function supporters(): Response
    {
        $brand = $this->brand();

        return $this->page('brand/Supporters', Seo::for($brand, '/supporters', 'Hall of fame', "People who support {$brand->name}."), [
            'supporters' => $this->listed($brand->donations()->listed()->limit(500)),
        ]);
    }

    private function find(string $slug): FundingGoal
    {
        return $this->brand()->goals()->open()->withCollected()->where('slug', $slug)->with('cover.asset')->firstOrFail();
    }

    private function findDonation(string $token): Donation
    {
        abort_unless(Str::isUuid($token), 404);

        return $this->brand()->donations()->where('token', $token)->firstOrFail();
    }

    /**
     * Amounts and email addresses stay private.
     *
     * @return list<array{name: string, message: string|null, goal: string, date: string}>
     */
    private function listed(mixed $donations): array
    {
        return $donations->with(['goal', 'payment'])->latest()->orderByDesc('id')->get()->map(fn (Donation $donation): array => [
            ...$donation->only(['name', 'message']),
            'goal' => $donation->goal->title,
            'date' => ($donation->payment->paid_at ?? $donation->created_at)->toIso8601String(),
        ])->all();
    }

    private function startPayment(Donation $donation): SymfonyResponse
    {
        $domain = $this->brand()->primaryDomain();
        $page = "/donations/{$donation->token}";

        try {
            $url = $this->gateways->for($donation->payment)->start($donation->payment, $domain->url("{$page}/paid"), $domain->url($page));
        } catch (PaymentFailed $e) {
            return redirect($page)->with('error', $e->getMessage());
        }

        return $url === null ? redirect($page) : Inertia::location($url);
    }
}
