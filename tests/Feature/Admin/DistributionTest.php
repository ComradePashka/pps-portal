<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Jobs\PublishPost;
use App\Models\DistributionChannel;
use App\Models\DistributionPost;
use App\Services\Distribution\ChannelRules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Tests\Support\BrandWorkspace;
use Tests\TestCase;

class DistributionTest extends TestCase
{
    use BrandWorkspace, RefreshDatabase;

    private function channel(string $network, bool $default = false): DistributionChannel
    {
        $credentials = [
            'facebook_page' => ['page_id' => '111', 'access_token' => 'fb-token'],
            'instagram' => ['account_id' => '222', 'access_token' => 'ig-token'],
            'telegram' => ['chat_id' => '@fairies', 'bot_token' => '5:tg-token'],
        ][$network];
        $this->as($this->owner)->post(self::ADMIN.'/channels', ['network' => $network, 'name' => $network, 'credentials' => $credentials, ...($default ? ['is_default' => '1'] : [])])->assertSessionHasNoErrors();

        return $this->brand->channels()->latest('id')->firstOrFail();
    }

    /** Brand sites get a public HTTPS address, as Meta requires. */
    private function goPublic(): void
    {
        config(['app.url' => 'https://portal.test']);
        $this->brand->domains()->update(['host' => 'fairies.test']);
    }

    private function publish(string $type, int $id, DistributionChannel $channel, string $text = 'Hello'): DistributionPost
    {
        Queue::fake();
        $this->as($this->owner)->post(self::ADMIN."/share/{$type}/{$id}", ['channels' => [$channel->id], 'text' => $text])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $post = DistributionPost::query()->latest('id')->firstOrFail();
        Queue::assertPushed(PublishPost::class);

        return $post;
    }

    private function work(DistributionPost $post): DistributionPost
    {
        app()->call([new PublishPost($post->id), 'handle']);

        return $post->refresh();
    }

    public function test_the_nearest_rule_chooses_the_accounts(): void
    {
        $facebook = $this->channel('facebook_page', default: true);
        $instagram = $this->channel('instagram');
        $gallery = $this->brand->galleries()->create(['title' => 'A', 'slug' => 'a']);
        $parent = $this->brand->pages()->create(['title' => 'P', 'slug' => 'p', 'is_published' => true]);
        $child = $this->brand->pages()->create(['title' => 'C', 'slug' => 'c', 'parent_id' => $parent->id, 'is_published' => true]);
        $rule = fn (array $values) => $this->as($this->owner)->put(self::ADMIN.'/channel-rules', $values)->assertSessionHasNoErrors()->assertRedirect();
        $chosen = fn ($item): array => ChannelRules::for($item->fresh());

        $this->assertSame([[$facebook->id], [$facebook->id]], [$chosen($gallery), $chosen($child)]);

        $rule(['type' => 'gallery', 'custom' => '1', 'channels' => [$instagram->id]]);
        $rule(['type' => 'page', 'id' => $parent->id, 'custom' => '1']);
        $this->assertSame([[$instagram->id], []], [$chosen($gallery), $chosen($child)]);

        $rule(['type' => 'gallery', 'id' => $gallery->id, 'custom' => '1', 'channels' => [$facebook->id]]);
        $this->assertSame([$facebook->id], $chosen($gallery));

        $rule(['type' => 'gallery', 'id' => $gallery->id]);
        $rule(['type' => 'gallery']);
        $this->assertSame([$facebook->id], $chosen($gallery));
    }

    public function test_facebook_gets_a_link_whose_preview_it_builds_itself(): void
    {
        $channel = $this->channel('facebook_page');
        $image = $this->image('Forest Queen');
        $post = $this->publish('image', $image->id, $channel);
        $this->goPublic();
        Http::fake(['graph.facebook.com/*/111/feed' => Http::response(['id' => '111_9'])]);

        $this->work($post);
        $this->assertSame([PostStatus::Published, 'https://www.facebook.com/111_9', 1], [$post->status, $post->external_url, $post->attempts]);
        Http::assertSent(fn (Request $request): bool => $request['link'] === 'https://fairies.test/photos/forest-queen' && $request['message'] === 'Hello' && $request->hasHeader('Authorization', 'Bearer fb-token') && ! str_contains($request->url(), 'token'));

        $this->work($post);
        Http::assertSentCount(1);
    }

    public function test_a_gallery_becomes_an_instagram_carousel(): void
    {
        Sleep::fake();
        $channel = $this->channel('instagram');
        $gallery = $this->brand->galleries()->create(['title' => 'Season', 'slug' => 'season']);
        $gallery->images()->attach([$this->image('One')->id, $this->image('Two')->id]);
        $post = $this->publish('gallery', $gallery->id, $channel);
        $this->goPublic();
        $container = 0;
        Http::fake(function (Request $request) use (&$container) {
            return match (true) {
                str_ends_with($request->url(), '/222/media') => Http::response(['id' => 'c'.++$container]),
                str_ends_with($request->url(), '/222/media_publish') => Http::response(['id' => 'post-1']),
                str_contains($request->url(), 'permalink') => Http::response(['permalink' => 'https://www.instagram.com/p/x/']),
                default => Http::response(['status_code' => 'FINISHED']),
            };
        });

        $this->work($post);
        $this->assertSame([PostStatus::Published, 'https://www.instagram.com/p/x/'], [$post->status, $post->external_url]);
        Http::assertSent(fn (Request $request): bool => ($request['media_type'] ?? null) === 'CAROUSEL' && $request['children'] === 'c1,c2' && str_contains($request['caption'], 'https://fairies.test/gallery/season'));
        Http::assertSent(fn (Request $request): bool => str_ends_with($request['image_url'] ?? '', 'one-social.jpg') && ! isset($request['caption']));
        Http::assertSent(fn (Request $request): bool => ($request['creation_id'] ?? null) === 'c3');
    }

    public function test_telegram_gets_the_picture_itself(): void
    {
        $channel = $this->channel('telegram');
        $post = $this->publish('image', $this->image('Forest Queen')->id, $channel);
        Http::fake(['api.telegram.org/bot5:tg-token/sendPhoto' => Http::response(['ok' => true, 'result' => ['message_id' => 7, 'chat' => ['username' => 'fairies']]])]);

        $this->assertSame('https://t.me/fairies/7', $this->work($post)->external_url);
        Http::assertSent(fn (Request $request): bool => $request->hasFile('photo') && str_contains($request->body(), '/photos/forest-queen'));
    }

    public function test_a_failed_post_shows_why_and_can_be_sent_again(): void
    {
        $channel = $this->channel('telegram');
        $post = $this->publish('image', $this->image()->id, $channel);
        $attempt = 0;
        Http::fake(function () use (&$attempt) {
            return match (++$attempt) {
                1 => throw new ConnectionException('cURL error for https://api.telegram.org/bot5:tg-token/sendPhoto'),
                2 => Http::response(['ok' => false, 'description' => 'Forbidden: bot is not a member'], 403),
                default => Http::response(['ok' => true, 'result' => ['message_id' => 7, 'chat' => []]]),
            };
        });

        $this->work($post);
        $this->assertSame(PostStatus::Failed, $post->status);
        $this->assertStringNotContainsString('tg-token', $post->error);

        $retry = self::ADMIN."/posts/{$post->id}/retry";
        $this->as($this->owner)->post($retry)->assertRedirect();
        $this->assertSame([PostStatus::Failed, 'Telegram: Forbidden: bot is not a member'], [$this->work($post)->status, $post->error]);

        $this->as($this->owner)->post($retry)->assertRedirect();
        $this->as($this->owner)->post($retry)->assertConflict();
        $this->assertSame([PostStatus::Published, 3, null], [$this->work($post)->status, $post->attempts, $post->error]);
        $this->as($this->owner)->post($retry)->assertConflict();
        $this->as($this->artist)->post($retry)->assertForbidden();
    }

    public function test_meta_networks_explain_that_a_local_site_cannot_be_shared(): void
    {
        Http::preventStrayRequests();
        $post = $this->publish('image', $this->image()->id, $this->channel('facebook_page'));

        $this->assertStringContainsString('public HTTPS address', $this->work($post)->error);
    }

    public function test_drafts_and_other_brands_are_not_shared_and_tokens_stay_on_the_server(): void
    {
        $channel = $this->channel('telegram');
        $draft = $this->brand->pages()->create(['title' => 'P', 'slug' => 'p', 'is_published' => false]);
        $foreign = $this->image(brand: $this->otherBrand);

        $this->as($this->owner)->post(self::ADMIN."/share/page/{$draft->id}", ['channels' => [$channel->id]])->assertSessionHas('error');
        $this->as($this->owner)->post(self::ADMIN."/share/image/{$foreign->id}", ['channels' => [$channel->id]])->assertNotFound();
        $this->as($this->owner)->post(self::PORTAL."/workspace/super-ninja/share/image/{$foreign->id}", ['channels' => [$channel->id]])->assertSessionHasErrors('channels.0');
        $this->assertSame(0, DistributionPost::query()->count());

        $this->assertStringNotContainsString('tg-token', $this->as($this->owner)->get(self::ADMIN.'/channels')->assertOk()->getContent());
        $this->assertStringNotContainsString('tg-token', $channel->getRawOriginal('credentials'));
    }
}
