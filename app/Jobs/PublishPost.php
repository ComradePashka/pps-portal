<?php

namespace App\Jobs;

use App\Enums\PostStatus;
use App\Models\DistributionPost;
use App\Services\Distribution\PublishingFailed;
use App\Services\Distribution\ShareContent;
use App\Services\Distribution\SocialNetworks;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Sends one post. It never repeats itself, because a network may have accepted
 * a post whose answer was lost; the owner decides whether to post again.
 */
class PublishPost implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 600;

    public bool $failOnTimeout = true;

    public function __construct(private readonly int $postId) {}

    public function handle(SocialNetworks $networks): void
    {
        $claimed = DistributionPost::query()->whereKey($this->postId)->where('status', PostStatus::Queued)
            ->increment('attempts', 1, ['status' => PostStatus::Publishing, 'error' => null]);

        if ($claimed === 0) {
            return;
        }

        $post = DistributionPost::query()->with(['channel', 'shareable'])->findOrFail($this->postId);

        try {
            if ($post->channel === null || $post->shareable === null || ! ShareContent::isPublic($post->shareable)) {
                throw new PublishingFailed('The content or the account is no longer available.');
            }

            $result = $networks->get($post->channel->network)->publish($post->channel->credentials, ShareContent::from($post->shareable, $post->text));
        } catch (PublishingFailed $e) {
            $post->update(['status' => PostStatus::Failed, 'error' => Str::limit($e->getMessage(), 480)]);

            return;
        }

        $post->update(['status' => PostStatus::Published, 'external_id' => $result->id, 'external_url' => $result->url, 'published_at' => now()]);
    }

    /**
     * An unexpected error may contain a token, so only the log gets its details.
     */
    public function failed(?Throwable $e): void
    {
        DistributionPost::query()->whereKey($this->postId)->where('status', PostStatus::Publishing)
            ->update(['status' => PostStatus::Failed, 'error' => 'Unexpected error. Check the account before posting again.']);
    }
}
