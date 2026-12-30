<?php

namespace App\Services\Distribution;

use Illuminate\Support\Sleep;

/**
 * Posts one image, or a carousel of up to 20. Links in captions are not
 * clickable on Instagram, but people can still read and copy them.
 */
class Instagram implements SocialNetwork
{
    public function __construct(private readonly MetaGraph $graph) {}

    public function label(): string
    {
        return 'Instagram (professional account)';
    }

    public function credentialFields(): array
    {
        return ['account_id' => 'Instagram account ID', 'access_token' => 'Access token of the connected Facebook Page'];
    }

    public function check(array $credentials): string
    {
        return (string) ($this->graph->send('get', '/'.rawurlencode($credentials['account_id']), $credentials['access_token'], ['fields' => 'username'])['username'] ?? '');
    }

    public function publish(array $credentials, ShareContent $content): PublishedPost
    {
        $images = $content->jpegs();

        if ($images === []) {
            throw new PublishingFailed('Instagram needs at least one image, and this content has none.');
        }

        $content->requirePublicAddress();
        $token = $credentials['access_token'];
        $account = '/'.rawurlencode($credentials['account_id']);
        $caption = $content->message(2200, withUrl: true);

        if (count($images) === 1) {
            $container = $this->container($account, $token, ['image_url' => $images[0]['url'], 'alt_text' => $images[0]['alt'], 'caption' => $caption]);
        } else {
            $children = array_map(fn (array $image): string => $this->container($account, $token, ['image_url' => $image['url'], 'alt_text' => $image['alt'], 'is_carousel_item' => 'true']), $images);
            $this->waitFor($children, $token);
            $container = $this->container($account, $token, ['media_type' => 'CAROUSEL', 'children' => implode(',', $children), 'caption' => $caption]);
        }

        $this->waitFor([$container], $token);
        $post = $this->graph->send('post', "{$account}/media_publish", $token, ['creation_id' => $container]);

        return new PublishedPost($post['id'], $this->permalink($post['id'], $token));
    }

    /**
     * @param  array<string, string>  $data
     */
    private function container(string $account, string $token, array $data): string
    {
        return $this->graph->send('post', "{$account}/media", $token, $data)['id'];
    }

    /**
     * Instagram downloads the images in the background.
     *
     * @param  list<string>  $containers
     */
    private function waitFor(array $containers, string $token): void
    {
        for ($i = 0; $i < 20; $i++) {
            foreach ($containers as $key => $container) {
                $status = $this->graph->send('get', "/{$container}", $token, ['fields' => 'status_code'])['status_code'] ?? null;

                if ($status === 'FINISHED') {
                    unset($containers[$key]);
                } elseif ($status !== 'IN_PROGRESS') {
                    throw new PublishingFailed('Instagram could not process an image.');
                }
            }

            if ($containers === []) {
                return;
            }

            Sleep::for(5)->seconds();
        }

        throw new PublishingFailed('Instagram is still processing the images. Nothing was posted; try again later.');
    }

    private function permalink(string $id, string $token): ?string
    {
        try {
            return $this->graph->send('get', "/{$id}", $token, ['fields' => 'permalink'])['permalink'] ?? null;
        } catch (PublishingFailed) {
            // The post is already online, so a missing link is not a failure.
            return null;
        }
    }
}
