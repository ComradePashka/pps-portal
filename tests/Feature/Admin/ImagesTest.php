<?php

namespace Tests\Feature\Admin;

use App\Models\BrandMedia;
use App\Models\Tag;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Imagick;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class ImagesTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    public function test_new_images_get_default_tags_that_can_be_changed_or_removed(): void
    {
        $this->as($this->owner)->put(self::ADMIN.'/default-tags', ['tags' => 'UV,  Body  art'])->assertSessionHasNoErrors();
        $this->as($this->owner)->post(self::ADMIN.'/media', [
            'image' => UploadedFile::fake()->image('a.jpg', 600, 600), 'title' => 'Forest Queen', 'alt_text' => 'x', 'credit_name' => 'x', 'credit_role' => 'x',
        ])->assertSessionHasNoErrors();
        $image = BrandMedia::query()->sole();
        $this->assertSame(['Body art', 'UV'], $image->tags->pluck('name')->all());

        $url = self::ADMIN."/media/{$image->id}";
        $this->as($this->owner)->put($url, ['alt_text' => 'x', 'tags' => 'neon, ຜີ', 'in_gallery' => '1'])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['neon', 'ຜີ'], $image->fresh()->tags->pluck('name')->all());

        $this->as($this->owner)->put($url, ['alt_text' => 'x', 'tags' => ''])->assertSessionHasNoErrors();
        $this->assertCount(0, $image->fresh()->tags);
        $this->assertSame(2, Tag::query()->where('is_default', true)->count());
    }

    public function test_an_image_keeps_its_address_when_it_moves_between_galleries_or_is_renamed(): void
    {
        $image = $this->image('Forest Queen');
        $path = $image->path();
        $file = $image->asset->webUrl(1920);
        $this->assertSame('/photos/forest-queen', $path);
        $this->assertStringContainsString('forest-queen-1920.webp', $file);

        $this->as($this->owner)->post(self::ADMIN.'/galleries', ['title' => 'Season 2026', 'is_published' => '1'])->assertSessionHasNoErrors();
        $gallery = $this->brand->galleries()->sole();
        $this->as($this->owner)->put(self::ADMIN."/media/{$image->id}", ['title' => 'New name', 'alt_text' => 'x', 'galleries' => [$gallery->id], 'in_gallery' => '1'])->assertSessionHasNoErrors();

        $this->assertSame($path, $image->fresh()->path());
        $this->assertSame($file, $image->fresh()->asset->webUrl(1920));
        $this->assertSame([$path], array_column($this->props('/gallery/season-2026')['gallery'], 'path'));
        $this->assertSame('New name', $this->props($path)['photo']['title']);

        $this->as($this->owner)->delete(self::ADMIN."/galleries/{$gallery->id}");
        $this->get(self::SITE.'/gallery/season-2026')->assertNotFound();
        $this->get(self::SITE.$path)->assertOk();
    }

    /** @return array<string, array{string, bool}> */
    public static function searches(): array
    {
        return [
            'title' => ['forest', true],
            'description' => ['waterfall', true],
            'tag' => ['neon', true],
            'words from different places' => ['NEON waterfall forest', true],
            'one word missing' => ['forest beach', false],
            'wildcard is plain text' => ['%', false],
        ];
    }

    #[DataProvider('searches')]
    public function test_search_covers_name_description_and_tags(string $query, bool $found): void
    {
        $image = $this->image('Forest Queen');
        $image->update(['description' => 'Painted at the waterfall']);
        $image->syncTags($this->brand, 'neon');
        $this->image('Something else');

        $expected = $found ? [$image->id] : [];
        $this->assertSame($expected, array_column($this->props('/gallery?q='.urlencode($query))['gallery'], 'useId'));
        $this->as($this->owner)->get(self::ADMIN.'/media?q='.urlencode($query))->assertInertia(fn ($page) => $page->count('images', count($expected)));
        $this->as($this->owner)->getJson(self::ADMIN.'/media/picker?q='.urlencode($query))->assertJsonCount(count($expected), 'images');
    }

    public function test_the_public_gallery_filters_by_tag_and_leaves_out_hidden_images(): void
    {
        $tagged = $this->image('Tagged');
        $tagged->syncTags($this->brand, 'neon');
        $this->image('Untagged');
        $this->image('Product photo', details: ['in_gallery' => false]);

        $this->assertCount(2, $this->props('/gallery')['gallery']);
        $props = $this->props('/gallery?tag=neon');
        $this->assertSame([$tagged->id], array_column($props['gallery'], 'useId'));
        $this->assertTrue($props['seo']['noindex']);
    }

    public function test_an_artist_edits_only_their_own_images(): void
    {
        $own = $this->image('Mine', $this->artist);
        $other = $this->image('Not mine');
        $foreign = $this->image('Elsewhere', brand: $this->otherBrand);

        $this->as($this->artist)->put(self::ADMIN."/media/{$own->id}", ['alt_text' => 'better'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('better', $own->fresh()->alt_text);
        $this->as($this->artist)->put(self::ADMIN."/media/{$other->id}", ['alt_text' => 'x'])->assertForbidden();
        $this->as($this->owner)->put(self::ADMIN."/media/{$foreign->id}", ['alt_text' => 'x'])->assertNotFound();
        $this->as($this->artist)->put(self::ADMIN.'/default-tags', ['tags' => 'x'])->assertForbidden();
    }

    public function test_a_page_carries_link_preview_and_search_data_without_server_rendering(): void
    {
        $image = $this->image('Queen & "King" </script>');
        $html = $this->get(self::SITE.$image->path())->assertOk()->getContent();

        $this->assertStringContainsString('<meta data-inertia="og:title" property="og:title" content="Queen &amp; &quot;King&quot; &lt;/script&gt; | Jungle Fairies">', $html);
        $this->assertStringContainsString('content="'.self::SITE.$image->asset->shareUrl('preview').'"', $html);
        $this->assertStringContainsString('content="summary_large_image"', $html);
        $this->assertMatchesRegularExpression('~<script data-inertia="schema" type="application/ld\+json">(\{[^<]+\})</script>~', $html);
        $this->assertStringContainsString('<image:loc>'.self::SITE, $this->get(self::SITE.'/sitemap.xml')->getContent());
    }

    /** @return array<string, array{int, int}> */
    public static function shapes(): array
    {
        return ['portrait' => [600, 1800], 'landscape' => [1800, 600], 'square' => [900, 900], 'preview shape' => [1200, 640]];
    }

    #[DataProvider('shapes')]
    public function test_share_images_have_the_shapes_that_networks_accept(int $width, int $height): void
    {
        $picture = new Imagick;
        $picture->newImage($width, $height, 'purple', 'png');
        $this->as($this->owner)->post(self::ADMIN.'/media', [
            'image' => UploadedFile::fake()->createWithContent('x.png', $picture->getImageBlob()), 'alt_text' => 'x', 'credit_name' => 'x', 'credit_role' => 'x',
        ])->assertSessionHasNoErrors();
        $asset = BrandMedia::query()->sole()->asset;

        $preview = getimagesizefromstring(Storage::disk('public')->get($asset->sharePath('preview')));
        $this->assertSame([1200, 630, IMAGETYPE_JPEG], array_slice($preview, 0, 3));

        $social = getimagesizefromstring(Storage::disk('public')->get($asset->sharePath('social')));
        $this->assertSame(IMAGETYPE_JPEG, $social[2]);
        $this->assertGreaterThanOrEqual(0.8, $social[0] / $social[1]);
        $this->assertLessThanOrEqual(1.91, $social[0] / $social[1]);
        $this->assertLessThanOrEqual(1440, $social[0]);
    }
}
