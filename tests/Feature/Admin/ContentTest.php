<?php

namespace Tests\Feature\Admin;

use App\Actions\PublishMedia;
use App\Models\Page;
use App\Services\Embeds;
use App\Services\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    /**
     * @param  array<string, mixed>  $values
     */
    private function newPage(string $title, array $values = []): Page
    {
        $this->as($this->owner)->post(self::ADMIN.'/pages', ['title' => $title, 'is_published' => '1', ...$values])->assertSessionHasNoErrors();

        return $this->brand->pages()->latest('id')->firstOrFail();
    }

    public function test_an_owner_builds_a_collection_of_pages(): void
    {
        $cover = $this->image('Robyn in blue');
        $fairies = $this->newPage('Fairies', ['in_menu' => '1']);
        $this->newPage('Robyn', ['parent_id' => $fairies->id, 'summary' => 'Blue fairy', 'body' => '<p>Hello</p>', 'cover_id' => $cover->id]);
        $this->newPage('Draft', ['parent_id' => $fairies->id, 'is_published' => null]);

        $collection = $this->props('/fairies');
        $this->assertSame(['/fairies/robyn'], array_column($collection['subpages'], 'path'));
        $this->assertContains(['label' => 'Fairies', 'path' => '/fairies'], $collection['menu']);

        $page = $this->props('/fairies/robyn');
        $this->assertSame('<p>Hello</p>', $page['body']);
        $this->assertSame('Blue fairy', $page['seo']['description']);
        $this->assertStringContainsString('robyn-in-blue-preview.jpg', $page['seo']['image']['url']);

        foreach (['/robyn', '/fairies/draft', '/fairies/robyn/more', '/nothing'] as $path) {
            $this->get(self::SITE.$path)->assertNotFound();
        }
        $this->get('http://super-ninja.localhost/fairies')->assertNotFound();
        $this->get(self::PORTAL.'/fairies')->assertNotFound();

        $fairies->update(['is_published' => false]);
        $this->get(self::SITE.'/fairies/robyn')->assertNotFound();
        $this->as($this->owner)->delete(self::ADMIN."/pages/{$fairies->id}")->assertSessionHasErrors('page');
    }

    public function test_page_addresses_are_checked(): void
    {
        $this->newPage('About');

        foreach (['about', 'gallery', 'shop', 'Not Valid', '../x'] as $slug) {
            $this->as($this->owner)->post(self::ADMIN.'/pages', ['title' => 'X', 'slug' => $slug])->assertSessionHasErrors('slug');
        }
        $this->assertSame(1, $this->brand->pages()->count());
    }

    public function test_an_artist_edits_only_the_content_of_their_own_page(): void
    {
        $own = $this->newPage('Robyn', ['editor_user_id' => $this->artist->id]);
        $other = $this->newPage('Price list');

        $this->as($this->artist)->put(self::ADMIN."/pages/{$own->id}", ['title' => 'Robyn B', 'body' => '<p>Mine</p>', 'slug' => 'stolen', 'is_published' => null, 'editor_user_id' => ''])->assertRedirect();
        $own->refresh();
        $this->assertSame(['Robyn B', '<p>Mine</p>', 'robyn', true, $this->artist->id], [$own->title, $own->body, $own->slug, $own->is_published, $own->editor_user_id]);

        $this->as($this->artist)->get(self::ADMIN.'/pages')->assertInertia(fn ($page) => $page->count('pages', 1));
        $this->as($this->artist)->put(self::ADMIN."/pages/{$other->id}", ['title' => 'x'])->assertForbidden();
        $this->as($this->artist)->post(self::ADMIN.'/pages', ['title' => 'x'])->assertForbidden();
        $this->as($this->artist)->delete(self::ADMIN."/pages/{$own->id}")->assertForbidden();

        $this->brand->members()->update(['left_at' => now()]);
        $this->as($this->artist)->put(self::ADMIN."/pages/{$own->id}", ['title' => 'x'])->assertForbidden();
    }

    public function test_dangerous_html_is_removed_and_normal_formatting_kept(): void
    {
        $clean = app(RichText::class)->clean('<h2 class="a">T</h2><p onclick="x()">Hi <a href="javascript:x()">a</a> <a href="https://x.test">b</a></p><script>x()</script><iframe src="https://evil.test"></iframe><img src="http://x.test/a.png" onerror="x()"><img src="https://x.test/a.png" alt="A"><table><tr><td>1</td></tr></table><style>p{}</style><form><input></form>');

        foreach (['onclick', 'javascript', '<script', '<iframe', 'onerror', '<style', '<form', '<input', 'http://x.test/a.png'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean);
        }
        foreach (['<h2 class="a">T</h2>', 'href="https://x.test"', 'src="https://x.test/a.png"', '<td>1</td>'] as $good) {
            $this->assertStringContainsString($good, $clean);
        }
        $this->assertNull(app(RichText::class)->clean('<p> &nbsp;</p>'));
    }

    public function test_gallery_images_and_embeds_are_filled_in_when_shown(): void
    {
        $image = $this->image('Forest Queen');
        $page = $this->newPage('Story', ['body' => "<p>One</p><img data-media=\"{$image->media_asset_id}\" src=\"/old.webp\"><div data-embed=\"https://youtu.be/dQw4w9WgXcQ\"></div><div data-embed=\"https://evil.test/x\"></div>"]);

        $body = $this->props('/story')['body'];
        $this->assertStringContainsString('src="'.$image->asset->webUrl(1920).'"', $body);
        $this->assertStringContainsString('alt="Forest Queen"', $body);
        $this->assertStringContainsString('src="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ"', $body);
        $this->assertStringNotContainsString('evil.test', $body);

        app(PublishMedia::class)->remove($this->owner, $image);
        $this->assertStringNotContainsString('<img', $this->props('/story')['body']);
        $this->assertStringContainsString($image->media_asset_id, $page->fresh()->body);
    }

    /** @return array<string, array{string, string|null}> */
    public static function embeds(): array
    {
        return [
            'youtube' => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'short' => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ'],
            'vimeo' => ['https://vimeo.com/123456', 'https://player.vimeo.com/video/123456'],
            'instagram' => ['https://www.instagram.com/p/Abc-123/', 'https://www.instagram.com/p/Abc-123/embed'],
            'lookalike host' => ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null],
            'bad id' => ['https://youtu.be/"onload="x', null],
            'script' => ['javascript:alert(1)', null],
        ];
    }

    #[DataProvider('embeds')]
    public function test_only_known_services_are_embedded(string $url, ?string $src): void
    {
        $this->assertSame($src, Embeds::resolve($url)['src'] ?? null);
    }

    public function test_an_owner_changes_text_logo_favicon_colours_and_css(): void
    {
        $this->as($this->owner)->put(self::ADMIN.'/settings', [
            'name' => 'Jungle Fairies', 'tagline' => 'Glow', 'home_body' => '<p>Welcome</p><script>x</script>',
            'links' => [['label' => 'Instagram', 'url' => 'https://instagram.com/x']],
        ])->assertSessionHasNoErrors();
        $this->as($this->owner)->post(self::ADMIN.'/style', [
            'theme' => ['accent' => '#c6ff3d', 'page' => ''], 'custom_css' => 'h1 { letter-spacing: 0 }',
            'logo' => UploadedFile::fake()->image('logo.png', 1600, 400), 'favicon' => UploadedFile::fake()->image('icon.png', 64, 32),
        ])->assertSessionHasNoErrors();

        $html = $this->get(self::SITE.'/')->assertOk()->getContent();
        $this->brand->refresh();
        $this->assertStringContainsString('<link rel="icon" type="image/png" href="/storage/'.$this->brand->favicon_path.'">', $html);
        $this->assertStringContainsString('/brand.css?v=', $html);
        $this->assertSame('<p>Welcome</p>', $this->props('/')['body']);
        $this->assertSame([180, 180], array_slice(getimagesizefromstring(Storage::disk('public')->get($this->brand->favicon_path)), 0, 2));

        $css = $this->get(self::SITE.'/brand.css')->assertHeader('Content-Type', 'text/css; charset=UTF-8')->getContent();
        $this->assertStringContainsString('--accent: #c6ff3d;', $css);
        $this->assertStringContainsString('letter-spacing: 0', $css);
        $this->assertStringNotContainsString('letter-spacing', $this->get('http://super-ninja.localhost/brand.css')->getContent());

        $this->as($this->owner)->post(self::ADMIN.'/style', ['theme' => ['page' => '#0d0a1f']]);
        $this->assertStringContainsString('color-scheme: dark', $this->get(self::SITE.'/brand.css')->getContent());

        $old = $this->brand->logo_path;
        $this->as($this->owner)->post(self::ADMIN.'/style', ['remove_logo' => '1', 'theme' => ['accent' => 'red;}']])->assertSessionHasErrors('theme.accent');
        $this->as($this->owner)->post(self::ADMIN.'/style', ['remove_logo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($this->brand->fresh()->logo_path);
        Storage::disk('public')->assertMissing($old);
    }

    public function test_an_artist_page_shows_contacts(): void
    {
        $this->image('Mine', $this->artist);
        $data = ['name' => 'Robyn', 'bio' => 'Painter'];
        $this->as($this->artist)->put(self::PORTAL.'/artist', [...$data, 'links' => [['label' => 'X', 'url' => 'javascript:x']]])->assertSessionHasErrors('links.0.url');
        $this->as($this->artist)->put(self::PORTAL.'/artist', [...$data, 'links' => [['label' => 'Email', 'url' => 'mailto:r@example.com']]])->assertSessionHasNoErrors();

        $this->assertSame([['label' => 'Email', 'url' => 'mailto:r@example.com']], $this->props('/artists/robyn')['artist']['links']);
    }
}
