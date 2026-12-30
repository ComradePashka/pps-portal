<?php

namespace Tests\Feature\Brands;

use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\BrandMember;
use App\Models\MediaAsset;
use App\Models\MediaCredit;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\BrandInvitationNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Imagick;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $artist;

    private Brand $fairies;

    private Brand $ninja;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $this->owner = User::factory()->create();
        $organization = Organization::factory()->ownedBy($this->owner)->create();
        $this->fairies = Brand::factory()->for($organization)->create(['name' => 'Jungle Fairies', 'slug' => 'jungle-fairies']);
        $this->ninja = Brand::factory()->for($organization)->create(['name' => 'Super-Ninja', 'slug' => 'super-ninja']);
        $this->brandDomain('jungle-fairies.localhost', $this->fairies);
        $this->brandDomain('super-ninja.localhost', $this->ninja);

        $this->artist = User::factory()->create(['name' => 'Robyn', 'email' => 'robyn@example.com']);
    }

    private function as(User $user): static
    {
        return $this->actingAs($user)->withSession(['site' => 'portal', 'auth.session_epoch' => $user->session_epoch]);
    }

    private function join(User $user, Brand $brand): BrandMember
    {
        $user->artistProfile()->firstOrCreate([], ['name' => $user->name]);

        return $brand->members()->create([
            'user_id' => $user->id,
            'role' => BrandRole::Contributor,
            'agreement_version' => 'test',
            'agreement_accepted_at' => now(),
        ]);
    }

    private function upload(User $user, Brand $brand): MediaAsset
    {
        $this->as($user)->post(self::PORTAL."/workspace/{$brand->slug}/media", [
            'image' => UploadedFile::fake()->image('fairy.jpg', 1000, 800),
            'alt_text' => 'A glowing fairy',
            'credit_name' => $user->name,
            'credit_role' => 'Body painter',
        ])->assertSessionHasNoErrors()->assertRedirect();

        return MediaAsset::query()->latest('id')->firstOrFail();
    }

    private function use(MediaAsset $asset, Brand $brand): BrandMedia
    {
        return $asset->uses()->where('brand_id', $brand->id)->sole();
    }

    /** @return list<string> */
    private function publicGallery(string $host): array
    {
        return array_column($this->get("http://{$host}.localhost/gallery")->assertOk()->viewData('page')['props']['gallery'], 'id');
    }

    public function test_an_invited_artist_joins_by_accepting_the_agreement(): void
    {
        Notification::fake();
        $this->as($this->owner)->post(self::PORTAL.'/workspace/jungle-fairies/invitations', ['email' => 'Robyn@example.com']);

        $url = null;
        Notification::assertSentTo(new AnonymousNotifiable, BrandInvitationNotification::class, function (BrandInvitationNotification $mail, array $channels, AnonymousNotifiable $to) use (&$url): bool {
            $url = $mail->toMail($to)->actionUrl;

            return $to->routes['mail'] === 'robyn@example.com';
        });

        $version = config('portal.collaboration_agreement.version');
        $this->as($this->artist)->post($url, ['version' => $version])->assertSessionHasErrors('agree');
        $this->as($this->artist)->post($url, ['version' => 'old', 'agree' => 'on'])->assertSessionHasErrors('version');
        $this->as($this->artist)->post($url, ['version' => $version, 'agree' => 'on'])->assertRedirect(self::PORTAL.'/workspace/jungle-fairies');

        $member = $this->fairies->members()->sole();
        $this->assertSame($version, $member->agreement_version);
        $this->assertNotNull($member->agreement_accepted_at);
        $this->assertSame('Robyn', $this->artist->artistProfile()->sole()->name);
        $this->as($this->artist)->get($url)->assertNotFound();
    }

    public function test_an_invitation_works_only_for_its_verified_address_and_until_it_expires(): void
    {
        $token = str_repeat('a', 64);
        $this->fairies->invitations()->create([
            'email' => 'robyn@example.com', 'role' => BrandRole::Contributor, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay(),
        ]);
        $data = ['version' => config('portal.collaboration_agreement.version'), 'agree' => 'on'];
        $url = self::PORTAL."/invitations/{$token}";

        $this->as(User::factory()->create())->post($url, $data)->assertForbidden();

        $this->artist->forceFill(['email_verified_at' => null])->save();
        $this->as($this->artist)->post($url, $data)->assertForbidden();

        $this->artist->forceFill(['email_verified_at' => now()])->save();
        $this->travel(2)->days();
        $this->as($this->artist)->post($url, $data)->assertNotFound();
        $this->assertSame(0, $this->fairies->members()->count());
    }

    public function test_a_contributor_publishes_directly_and_keeps_control_of_the_work(): void
    {
        $this->join($this->artist, $this->fairies);

        $asset = $this->upload($this->artist, $this->fairies);

        $this->assertSame([$asset->id], $this->publicGallery('jungle-fairies'));
        $this->assertSame([], $this->publicGallery('super-ninja'));
        $this->assertSame($this->artist->id, $asset->managed_by_user_id);
        $this->assertNull($asset->managed_by_organization_id);
        $this->assertTrue($asset->credits()->sole()->artistProfile->is($this->artist->artistProfile));

        $this->get('http://jungle-fairies.localhost/artists/robyn')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('brand/Artist')->where('artist.name', 'Robyn')->has('gallery', 1));
    }

    public function test_a_contributor_sees_no_administrative_data_and_no_other_brand(): void
    {
        $this->join($this->artist, $this->fairies);

        $this->as($this->artist)->get(self::PORTAL.'/workspace/jungle-fairies')
            ->assertInertia(fn (AssertableInertia $page) => $page->component('portal/admin/Overview')->where('attention', null)->where('workspace.manages', false));

        foreach (['team', 'galleries', 'services', 'forms', 'inquiries', 'contacts', 'products', 'orders', 'shop-settings', 'channels', 'posts', 'settings', 'pages/create'] as $section) {
            $this->as($this->artist)->get(self::PORTAL."/workspace/jungle-fairies/{$section}")->assertForbidden();
            $this->as($this->owner)->get(self::PORTAL."/workspace/jungle-fairies/{$section}")->assertOk();
        }

        $this->as($this->artist)->post(self::PORTAL.'/workspace/jungle-fairies/invitations', ['email' => 'x@example.com'])->assertForbidden();
        $this->as($this->artist)->get(self::PORTAL.'/workspace/super-ninja')->assertForbidden();
        $this->as($this->artist)->post(self::PORTAL.'/workspace/super-ninja/media')->assertForbidden();
    }

    public function test_an_owner_of_another_workspace_has_no_access(): void
    {
        $stranger = User::factory()->create();
        Organization::factory()->ownedBy($stranger)->create();

        $this->as($stranger)->get(self::PORTAL.'/workspace/jungle-fairies')->assertForbidden();
    }

    public function test_one_original_serves_two_brands_without_a_copy(): void
    {
        $asset = $this->upload($this->owner, $this->fairies);
        $this->as($this->owner)->post(self::PORTAL."/workspace/super-ninja/media/{$asset->id}")->assertSessionHasNoErrors();

        $this->assertSame([$asset->id], $this->publicGallery('jungle-fairies'));
        $this->assertSame([$asset->id], $this->publicGallery('super-ninja'));
        $this->assertCount(1, Storage::disk('local')->allFiles('originals'));
        $this->assertSame(1, MediaAsset::query()->count());
    }

    public function test_a_brand_owner_cannot_reuse_an_artists_own_work(): void
    {
        $this->join($this->artist, $this->fairies);
        $asset = $this->upload($this->artist, $this->fairies);

        $this->as($this->owner)->post(self::PORTAL."/workspace/super-ninja/media/{$asset->id}")->assertForbidden();
    }

    public function test_a_departed_artists_work_stays_until_they_remove_it(): void
    {
        $this->join($this->artist, $this->fairies);
        $this->join($this->artist, $this->ninja);
        $asset = $this->upload($this->artist, $this->fairies);
        $this->as($this->artist)->post(self::PORTAL."/workspace/super-ninja/media/{$asset->id}");

        $this->as($this->artist)->delete(self::PORTAL.'/artist/brands/jungle-fairies')->assertRedirect();
        $this->as($this->artist)->get(self::PORTAL.'/workspace/jungle-fairies')->assertForbidden();
        $this->assertSame([$asset->id], $this->publicGallery('jungle-fairies'));

        $this->as($this->artist)->delete(self::PORTAL.'/brand-media/'.$this->use($asset, $this->fairies)->id)->assertRedirect();

        $this->assertSame([], $this->publicGallery('jungle-fairies'));
        $this->assertSame([$asset->id], $this->publicGallery('super-ninja'));
        Storage::disk('public')->assertExists($asset->webPath(640));
        $this->assertSame('Robyn', MediaCredit::query()->sole()->name);
        $this->assertSame($this->artist->id, $this->use($asset, $this->fairies)->removed_by_user_id);

        $this->as($this->owner)->post(self::PORTAL."/workspace/jungle-fairies/media/{$asset->id}")->assertForbidden();
    }

    public function test_removing_the_last_use_deletes_public_copies_but_not_the_original(): void
    {
        $asset = $this->upload($this->owner, $this->fairies);
        $this->as($this->owner)->delete(self::PORTAL.'/brand-media/'.$this->use($asset, $this->fairies)->id);

        Storage::disk('public')->assertMissing($asset->webPath(640));
        Storage::disk('local')->assertExists($asset->path);

        $this->as($this->owner)->post(self::PORTAL."/workspace/jungle-fairies/media/{$asset->id}");
        Storage::disk('public')->assertExists($asset->webPath(640));
    }

    public function test_a_contributor_cannot_remove_the_work_of_others(): void
    {
        $this->join($this->artist, $this->fairies);
        $asset = $this->upload($this->owner, $this->fairies);

        $this->as($this->artist)->delete(self::PORTAL.'/brand-media/'.$this->use($asset, $this->fairies)->id)->assertForbidden();
    }

    public function test_public_copies_are_resized_and_carry_no_metadata(): void
    {
        $image = new Imagick;
        $image->newImage(3000, 2000, 'purple', 'jpeg');
        $image->setImageProperty('comment', 'secret-location');
        $image->commentImage('secret-location');
        $file = UploadedFile::fake()->createWithContent('photo.jpg', $image->getImageBlob());
        $this->assertStringContainsString('secret-location', $image->getImageBlob());

        $this->as($this->owner)->post(self::PORTAL.'/workspace/jungle-fairies/media', [
            'image' => $file, 'alt_text' => 'x', 'credit_name' => 'Ruben', 'credit_role' => 'Artist',
        ])->assertSessionHasNoErrors();

        $asset = MediaAsset::query()->sole();
        $copy = Storage::disk('public')->get($asset->webPath(1920));
        $this->assertStringNotContainsString('secret-location', $copy);
        $this->assertSame(1920, getimagesizefromstring($copy)[0]);
        $this->assertStringContainsString('secret-location', Storage::disk('local')->get($asset->path));
        $this->assertNull($asset->credits()->sole()->artist_profile_id);
    }

    public function test_only_images_are_accepted(): void
    {
        $this->as($this->owner)->post(self::PORTAL.'/workspace/jungle-fairies/media', [
            'image' => UploadedFile::fake()->createWithContent('x.jpg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            'alt_text' => 'x', 'credit_name' => 'x', 'credit_role' => 'x',
        ])->assertSessionHasErrors('image');
    }

    public function test_each_brand_has_its_own_sitemap_and_robots_file(): void
    {
        $this->join($this->artist, $this->fairies);
        $this->upload($this->artist, $this->fairies);

        $this->get('http://jungle-fairies.localhost/sitemap.xml')->assertOk()->assertSee('http://jungle-fairies.localhost/artists/robyn', false);
        $this->get('http://super-ninja.localhost/sitemap.xml')->assertOk()->assertDontSee('robyn');
        $this->get('http://super-ninja.localhost/robots.txt')->assertSee('Sitemap: http://super-ninja.localhost/sitemap.xml');
    }

    public function test_public_pages_expose_no_private_data(): void
    {
        $this->join($this->artist, $this->fairies);
        $this->upload($this->artist, $this->fairies);

        $content = $this->get('http://jungle-fairies.localhost/')->assertOk()->getContent();

        $this->assertStringNotContainsString('robyn@example.com', $content);
        $this->assertStringNotContainsString('originals\/', $content);
        $this->assertStringNotContainsString('oidc_client', $content);
    }
}
