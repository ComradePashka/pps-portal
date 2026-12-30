<?php

namespace App\Services\Distribution;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Calls to Meta's Graph API with a Page access token.
 */
class MetaGraph
{
    /**
     * @param  'get'|'post'  $method
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws PublishingFailed
     */
    public function send(string $method, string $path, string $token, array $data = []): array
    {
        try {
            $response = Http::baseUrl('https://graph.facebook.com/'.config('portal.meta_graph_version'))
                ->connectTimeout(5)->timeout(30)->acceptJson()->asForm()
                // In a header, so the token never appears in an address or a log.
                ->withToken($token)
                ->{$method}($path, $data);
        } catch (ConnectionException) {
            throw new PublishingFailed('Meta did not answer. Check the account before posting again, because the post may have gone through.');
        }

        if ($response->failed() || $response->json('error') !== null) {
            throw new PublishingFailed('Meta: '.($response->json('error.error_user_msg') ?? $response->json('error.message') ?? "error {$response->status()}"));
        }

        return $response->json() ?? [];
    }
}
