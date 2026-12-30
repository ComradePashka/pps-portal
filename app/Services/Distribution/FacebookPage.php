<?php

namespace App\Services\Distribution;

/**
 * Posts a link; Facebook builds the preview from the page's Open Graph tags.
 */
class FacebookPage implements SocialNetwork
{
    public function __construct(private readonly MetaGraph $graph) {}

    public function label(): string
    {
        return 'Facebook Page';
    }

    public function credentialFields(): array
    {
        return ['page_id' => 'Page ID', 'access_token' => 'Page access token'];
    }

    public function check(array $credentials): string
    {
        return (string) ($this->graph->send('get', '/'.rawurlencode($credentials['page_id']), $credentials['access_token'], ['fields' => 'name'])['name'] ?? '');
    }

    public function publish(array $credentials, ShareContent $content): PublishedPost
    {
        $content->requirePublicAddress();
        $post = $this->graph->send('post', '/'.rawurlencode($credentials['page_id']).'/feed', $credentials['access_token'], [
            'message' => $content->message(5000, withUrl: false),
            'link' => $content->url,
        ]);

        return new PublishedPost($post['id'], "https://www.facebook.com/{$post['id']}");
    }
}
