<?php

namespace Tests\Support;

use App\Actions\PublishMedia;
use App\Actions\StoreMediaAsset;
use App\Enums\BrandRole;
use App\Models\Brand;
use App\Models\BrandMedia;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Two Brands of one owner, and an artist who works with the first.
 */
trait BrandWorkspace
{
    protected const ADMIN = self::PORTAL.'/workspace/jungle-fairies';

    protected const SITE = 'http://jungle-fairies.localhost';

    protected User $owner;

    protected User $artist;

    protected Brand $brand;

    protected Brand $otherBrand;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');

        $this->owner = User::factory()->create(['email' => 'owner@example.com']);
        $organization = Organization::factory()->ownedBy($this->owner)->create();
        $this->brand = Brand::factory()->for($organization)->create(['name' => 'Jungle Fairies', 'slug' => 'jungle-fairies']);
        $this->otherBrand = Brand::factory()->for($organization)->create(['name' => 'Super-Ninja', 'slug' => 'super-ninja']);
        $this->brandDomain('jungle-fairies.localhost', $this->brand);
        $this->brandDomain('super-ninja.localhost', $this->otherBrand);

        $this->artist = User::factory()->create(['name' => 'Robyn']);
        $this->artist->artistProfile()->create(['name' => 'Robyn']);
        $this->brand->members()->create(['user_id' => $this->artist->id, 'role' => BrandRole::Contributor, 'agreement_version' => 'test', 'agreement_accepted_at' => now()]);
    }

    protected function as(User $user): static
    {
        return $this->actingAs($user)->withSession(['site' => 'portal', 'auth.session_epoch' => $user->session_epoch]);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    protected function image(string $title = 'Glowing fairy', ?User $by = null, ?Brand $brand = null, array $details = []): BrandMedia
    {
        $user = $by ?? $this->owner;
        $brand ??= $this->brand;
        $asset = app(StoreMediaAsset::class)->handle($user, $brand, UploadedFile::fake()->image('photo.jpg', 600, 750), [
            'title' => $title, 'alt_text' => $title, 'credit_name' => $user->artistProfile->name ?? $user->name, 'credit_role' => 'Artist',
        ]);

        return app(PublishMedia::class)->publish($user, $brand, $asset, ['title' => $title, ...$details]);
    }

    /** @return array<string, mixed> */
    protected function props(string $path): array
    {
        return $this->get(self::SITE.$path)->assertOk()->viewData('page')['props'];
    }
}
