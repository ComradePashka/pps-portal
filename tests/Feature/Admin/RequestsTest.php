<?php

namespace Tests\Feature\Admin;

use App\Enums\ContactStage;
use App\Models\Contact;
use App\Models\Form;
use App\Models\Inquiry;
use App\Models\Service;
use App\Notifications\NewInquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class RequestsTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    /** @var array<string, string> question label => key */
    private array $keys;

    private function tattooService(): Service
    {
        Notification::fake();
        $this->as($this->owner)->post(self::ADMIN.'/forms', [
            'name' => 'Session request',
            'fields' => [
                ['label' => 'When', 'type' => 'date', 'required' => true],
                ['label' => 'Place on the body', 'type' => 'select', 'options' => ['Arm', 'Back, lower', ''], 'required' => true],
                ['label' => 'Sample', 'type' => 'files', 'required' => false],
                ['label' => 'I am over 18', 'type' => 'checkbox', 'required' => true],
            ],
        ])->assertSessionHasNoErrors();
        $form = Form::query()->sole();
        $this->keys = array_column($form->fields, 'key', 'label');
        $this->as($this->owner)->post(self::ADMIN.'/services', ['name' => 'Tattoo', 'form_id' => $form->id, 'is_published' => '1'])->assertSessionHasNoErrors();

        return Service::query()->sole();
    }

    /** @return array<string, mixed> */
    private function request(Service $service, array $values = []): array
    {
        return [
            'service_id' => $service->id, 'name' => 'Ann', 'email' => 'Ann@example.com',
            'answers' => [$this->keys['When'] => '2027-01-15', $this->keys['Place on the body'] => 'Back, lower', $this->keys['I am over 18'] => 'on'],
            ...$values,
        ];
    }

    public function test_a_visitor_sends_a_request_and_becomes_a_contact(): void
    {
        $service = $this->tattooService();
        $this->assertSame('Tattoo', $this->props('/services/tattoo')['service']['name']);
        $data = $this->request($service);
        $data['answers'][$this->keys['Sample']] = [UploadedFile::fake()->image('idea.jpg', 300, 300)];

        $this->post(self::SITE."/forms/{$service->form_id}", $data)->assertSessionHasNoErrors()->assertSessionHas('status');

        $inquiry = Inquiry::query()->sole();
        $this->assertSame('Tattoo', $inquiry->subject);
        $this->assertSame(['When', 'Place on the body', 'Sample', 'I am over 18'], array_column($inquiry->answers, 'label'));
        $this->assertSame(['2027-01-15', 'Back, lower', true], [$inquiry->answers[0]['value'], $inquiry->answers[1]['value'], $inquiry->answers[3]['value']]);
        $this->assertSame(['ann@example.com', ContactStage::Lead], [$inquiry->contact->email, $inquiry->contact->stage]);
        Notification::assertSentOnDemand(NewInquiryNotification::class, fn ($mail, $channels, $to): bool => $to->routes['mail'] === ['owner@example.com'] && str_contains($mail->toMail($to)->actionUrl, "/inquiries/{$inquiry->id}"));

        $file = self::ADMIN."/inquiries/{$inquiry->id}/files/2/0";
        $this->as($this->owner)->get(self::ADMIN."/inquiries/{$inquiry->id}")->assertInertia(fn ($page) => $page->where('inquiry.answers.2.value', ['idea.jpg']));
        $this->as($this->owner)->get($file)->assertOk()->assertDownload('idea.jpg');
        $this->as($this->owner)->get(str_replace('jungle-fairies', 'super-ninja', $file))->assertNotFound();
        $this->as($this->owner)->get(self::PORTAL."/workspace/super-ninja/inquiries/{$inquiry->id}")->assertNotFound();
        $this->as($this->artist)->get($file)->assertForbidden();

        $path = $inquiry->answers[2]['value'][0]['path'];
        Storage::disk('local')->assertExists($path);
        $this->as($this->owner)->delete(self::ADMIN."/inquiries/{$inquiry->id}")->assertRedirect();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_answers_are_checked(): void
    {
        $service = $this->tattooService();
        $url = self::SITE."/forms/{$service->form_id}";
        $wrong = fn (string $label, mixed $value): array => $this->request($service, ['answers' => [...$this->request($service)['answers'], $this->keys[$label] => $value]]);

        $this->post($url, $wrong('When', 'soon'))->assertSessionHasErrors("answers.{$this->keys['When']}");
        $this->post($url, $wrong('Place on the body', 'Moon'))->assertSessionHasErrors("answers.{$this->keys['Place on the body']}");
        $this->post($url, $wrong('I am over 18', null))->assertSessionHasErrors("answers.{$this->keys['I am over 18']}");
        // Not a fake upload, because those report the type that their name suggests.
        $script = (string) tempnam(sys_get_temp_dir(), 'upload');
        file_put_contents($script, '<?php echo 1;');
        $this->post($url, $wrong('Sample', [new UploadedFile($script, 'x.jpg', 'image/jpeg', null, true)]))->assertSessionHasErrors("answers.{$this->keys['Sample']}.0");
        $this->post($url, $this->request($service, ['email' => null]))->assertSessionHasErrors(['email', 'phone']);
        $this->assertSame(0, Inquiry::query()->count());
    }

    public function test_robots_hidden_forms_and_other_sites_are_refused(): void
    {
        $service = $this->tattooService();
        $url = self::SITE."/forms/{$service->form_id}";

        $this->post($url, $this->request($service, ['website' => 'spam']))->assertSessionHas('status');
        $this->post($url, $this->request($service, ['service_id' => null]))->assertNotFound();
        $this->post(str_replace('jungle-fairies', 'super-ninja', $url), $this->request($service))->assertNotFound();
        $service->update(['is_published' => false]);
        $this->post($url, $this->request($service))->assertNotFound();
        $this->get(self::SITE.'/services')->assertNotFound();
        $this->assertSame(0, Inquiry::query()->count());
    }

    public function test_repeated_requests_belong_to_one_contact_whose_details_visitors_cannot_change(): void
    {
        $service = $this->tattooService();
        $url = self::SITE."/forms/{$service->form_id}";
        $this->post($url, $this->request($service));
        $this->post($url, $this->request($service, ['name' => 'Mallory', 'phone' => '+856 20 999', 'email' => 'ANN@example.com']));

        $contact = Contact::query()->sole();
        $this->assertSame(['Ann', null], [$contact->name, $contact->phone]);
        $this->assertSame(['Mallory', 'Ann'], $contact->inquiries()->reorder('id', 'desc')->get()->pluck('sender.name')->all());

        $this->as($this->owner)->put(self::ADMIN."/contacts/{$contact->id}", ['name' => 'Ann', 'email' => 'ann@example.com', 'phone' => '+856 20 111', 'stage' => 'customer'])->assertSessionHasNoErrors();
        $this->as($this->owner)->get(self::ADMIN.'/contacts?q=111')->assertInertia(fn ($page) => $page->count('contacts', 1));
        $this->as($this->owner)->put(self::PORTAL."/workspace/super-ninja/contacts/{$contact->id}", ['name' => 'x', 'stage' => 'lead'])->assertNotFound();
    }

    public function test_editing_a_form_keeps_keys_and_earlier_answers(): void
    {
        $service = $this->tattooService();
        $this->post(self::SITE."/forms/{$service->form_id}", $this->request($service));
        $form = $service->form;
        $fields = $form->fields;
        $fields[0]['label'] = 'Preferred day';

        $this->as($this->owner)->put(self::ADMIN."/forms/{$form->id}", ['name' => 'X', 'fields' => [$fields[0]]])->assertSessionHasNoErrors();
        $this->assertSame($fields[0]['key'], $form->fresh()->fields[0]['key']);
        $this->assertSame('When', Inquiry::query()->sole()->answers[0]['label']);

        $this->as($this->owner)->put(self::ADMIN."/forms/{$form->id}", ['name' => 'X', 'fields' => [['label' => 'Pick', 'type' => 'select', 'options' => ['']]]])->assertSessionHasErrors('fields');
    }
}
