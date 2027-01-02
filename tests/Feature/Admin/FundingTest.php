<?php

namespace Tests\Feature\Admin;

use App\Enums\ContactStage;
use App\Enums\PaymentStatus;
use App\Models\Donation;
use App\Models\FundingGoal;
use App\Notifications\DonationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class FundingTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    private function goal(array $values = []): FundingGoal
    {
        $this->as($this->owner)->post(self::ADMIN.'/goals', ['title' => 'Real World Terrain', 'target' => '45', 'is_published' => '1', ...$values])->assertSessionHasNoErrors();

        return $this->brand->goals()->latest('id')->firstOrFail();
    }

    private function visitor(): static
    {
        return $this->withSession(['site' => 'brand-domain:'.$this->brand->primaryDomain()->id]);
    }

    private function give(array $values = []): TestResponse
    {
        return $this->visitor()->post(self::SITE.'/support/real-world-terrain', ['name' => 'Ann', 'email' => 'ann@example.com', 'amount' => '20', 'message' => 'Good luck!', 'is_public' => '1', ...$values]);
    }

    private function act(Donation $donation, string $action, array $values = []): TestResponse
    {
        return $this->as($this->owner)->post(self::ADMIN."/donations/{$donation->id}/{$action}", $values);
    }

    public function test_a_confirmed_donation_counts_and_appears_in_the_hall_of_fame(): void
    {
        Notification::fake();
        $goal = $this->goal(['body' => '<p>Maps</p><script>x</script>']);
        $this->assertSame('<p>Maps</p>', $goal->body);

        $this->give()->assertRedirect();
        $donation = Donation::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Pending, $this->props("/donations/{$donation->token}")['donation']['status']);
        $this->assertSame(0, $this->props('/support')['goals'][0]['collected_cents']);
        $this->assertSame([], $this->props('/supporters')['supporters']);

        // Another amount arrived than was announced.
        $this->act($donation, 'confirm', ['amount' => '19.50'])->assertSessionHasNoErrors();
        $this->act($donation, 'confirm', ['amount' => '19.50'])->assertSessionHasErrors('donation');
        $this->assertSame(1950, $this->props('/support')['goals'][0]['collected_cents']);
        $supporter = $this->props('/supporters')['supporters'][0];
        $this->assertSame(['name', 'message', 'goal', 'date'], array_keys($supporter));
        $this->assertSame(['Ann', 'Good luck!'], [$supporter['name'], $supporter['message']]);
        $this->assertSame(ContactStage::Customer, $donation->contact->stage);
        Notification::assertSentOnDemandTimes(DonationNotification::class, 4);

        $this->as($this->owner)->put(self::ADMIN."/donations/{$donation->id}", ['is_hidden' => '1']);
        $this->assertSame([], $this->props('/supporters')['supporters']);
    }

    public function test_a_supporter_can_stay_anonymous(): void
    {
        $this->goal();
        $this->give(['is_public' => null]);
        $this->act(Donation::query()->firstOrFail(), 'confirm', ['amount' => '20']);

        $this->assertSame([], $this->props('/supporters')['supporters']);
        $this->assertSame(2000, $this->props('/support')['goals'][0]['collected_cents']);
    }

    public function test_a_reached_goal_takes_no_more_money_and_leaves_the_site_when_done(): void
    {
        $goal = $this->goal();
        $this->give(['amount' => '45']);
        $this->act(Donation::query()->firstOrFail(), 'confirm', ['amount' => '45']);

        $this->give()->assertSessionHasErrors('amount');
        $this->as($this->owner)->put(self::ADMIN."/goals/{$goal->id}", ['title' => $goal->title, 'target' => '45', 'is_published' => '1', 'completed' => '1'])->assertSessionHasNoErrors();

        $this->assertSame([], $this->props('/support')['goals']);
        $this->get(self::SITE.'/support/real-world-terrain')->assertNotFound();
        $this->assertCount(1, $this->props('/supporters')['supporters']);
        $this->as($this->owner)->delete(self::ADMIN."/goals/{$goal->id}")->assertSessionHasErrors('page');
        $this->assertModelExists($goal);
    }

    public function test_wrong_amounts_are_refused(): void
    {
        $this->goal();

        foreach (['0.50', '-5', 'ten', '10000.01', '1.234'] as $amount) {
            $this->give(['amount' => $amount])->assertSessionHasErrors('amount');
        }
        $this->assertSame(0, Donation::query()->count());
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_paypal_donation_is_collected_and_can_be_returned(bool $customerReturns): void
    {
        Http::preventStrayRequests();
        $this->goal();
        $this->as($this->owner)->post(self::ADMIN.'/payment-methods', ['provider' => 'paypal', 'label' => 'PayPal', 'is_active' => '1', 'credentials' => ['client_id' => 'id', 'client_secret' => 'secret', 'mode' => 'sandbox']])->assertSessionHasNoErrors();
        $done = ['id' => 'PP1', 'status' => 'COMPLETED', 'purchase_units' => [['payments' => ['captures' => [['id' => 'CAP1', 'status' => 'COMPLETED', 'amount' => ['currency_code' => 'USD', 'value' => '20.00']]]]]]];
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 't']),
            '*/v2/checkout/orders' => Http::response(['id' => 'PP1', 'links' => [['rel' => 'payer-action', 'href' => 'https://paypal.test/pay']]]),
            '*/v2/checkout/orders/PP1' => Http::response(['id' => 'PP1', 'status' => 'APPROVED']),
            '*/v2/checkout/orders/PP1/capture' => Http::response($done),
            '*/v2/payments/captures/CAP1/refund' => Http::response(['status' => 'COMPLETED']),
        ]);

        $this->give(['payment' => $this->brand->paymentMethods()->firstOrFail()->id])->assertRedirect('https://paypal.test/pay');
        $donation = Donation::query()->firstOrFail();
        $customerReturns
            ? $this->visitor()->get(self::SITE."/donations/{$donation->token}/paid")->assertRedirect("/donations/{$donation->token}")
            : $this->artisan('payments:check')->assertSuccessful();
        $this->assertSame(PaymentStatus::Paid, $donation->payment()->first()->status);

        $this->act($donation, 'refund')->assertSessionHas('status');
        $this->assertSame(0, $this->props('/support')['goals'][0]['collected_cents']);
        $this->assertSame([], $this->props('/supporters')['supporters']);
    }

    public function test_payment_details_show_account_network_and_qr(): void
    {
        $this->goal();
        $this->as($this->owner)->post(self::ADMIN.'/payment-methods', ['provider' => 'manual', 'label' => 'Solana', 'account' => ' So1anaAddress ', 'network' => 'Solana, USDC', 'qr' => UploadedFile::fake()->image('qr.png', 400, 400), 'is_active' => '1'])->assertSessionHasNoErrors();
        $method = $this->brand->paymentMethods()->firstOrFail();
        Storage::disk('public')->assertExists($method->qr_path);

        $this->give(['payment' => $method->id]);
        $shown = $this->props('/donations/'.Donation::query()->firstOrFail()->token)['method'];
        $this->assertSame(['So1anaAddress', 'Solana, USDC', false], [$shown['account'], $shown['network'], $shown['online']]);
        $this->assertStringContainsString('/brands/', $shown['qr']);

        $old = $method->qr_path;
        $this->as($this->owner)->post(self::ADMIN."/payment-methods/{$method->id}", ['label' => 'Solana', 'remove_qr' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($method->fresh()->qr_path);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_money_matters_are_for_the_owner_of_this_brand(): void
    {
        $goal = $this->goal();
        $this->give();
        $donation = Donation::query()->firstOrFail();

        $this->as($this->artist)->get(self::ADMIN.'/donations')->assertForbidden();
        $this->as($this->owner)->post(self::PORTAL."/workspace/super-ninja/donations/{$donation->id}/confirm", ['amount' => '20'])->assertNotFound();
        $this->as($this->owner)->get(self::PORTAL."/workspace/super-ninja/goals/{$goal->id}/edit")->assertNotFound();
        $this->get("http://super-ninja.localhost/donations/{$donation->token}")->assertNotFound();
        $this->get('http://super-ninja.localhost/support/real-world-terrain')->assertNotFound();
        $this->as($this->owner)->get(self::ADMIN.'/donations')->assertOk();
    }
}
