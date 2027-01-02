<?php

namespace Tests\Feature\Brands;

use App\Models\Brand;
use App\Notifications\BrandInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BrandMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_email_about_a_brand_shows_its_name_and_site(): void
    {
        config(['app.name' => 'The Portal', 'mail.from.address' => 'hello@portal.example']);
        $brand = Brand::factory()->create(['name' => 'Fairies & Co']);
        $this->brandDomain('fairies.example', $brand);

        Notification::route('mail', 'ann@example.com')->notify(new BrandInvitationNotification($brand, 'https://portal.example/invitations/abc'));

        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame(['hello@portal.example', 'Fairies & Co'], [$email->getFrom()[0]->getAddress(), $email->getFrom()[0]->getName()]);
        $this->assertStringContainsString('Fairies &amp; Co', $email->getHtmlBody());
        $this->assertStringContainsString('http://fairies.example/', $email->getHtmlBody());
        $this->assertStringContainsString('https://portal.example/invitations/abc', $email->getTextBody());
        // Laravel's layout keeps the application name in the title, which mail programs do not show.
        $visible = preg_replace('~<title>.*?</title>~s', '', $email->getHtmlBody()).$email->getTextBody();
        $this->assertStringNotContainsString('The Portal', $visible);
    }
}
