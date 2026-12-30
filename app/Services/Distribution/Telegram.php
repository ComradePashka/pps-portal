<?php

namespace App\Services\Distribution;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Posts through a bot that is an administrator of the channel. The image is
 * uploaded, so this also works before the site is public.
 */
class Telegram implements SocialNetwork
{
    public function label(): string
    {
        return 'Telegram channel';
    }

    public function credentialFields(): array
    {
        return ['chat_id' => 'Channel, such as @my_channel or its numeric ID', 'bot_token' => 'Bot token from @BotFather'];
    }

    public function check(array $credentials): string
    {
        return (string) ($this->send($credentials, 'getChat', [])['title'] ?? '');
    }

    public function publish(array $credentials, ShareContent $content): PublishedPost
    {
        $jpeg = $content->firstJpeg();
        $message = $jpeg === null
            ? $this->send($credentials, 'sendMessage', ['text' => $content->message(4000, withUrl: true)])
            : $this->send($credentials, 'sendPhoto', ['caption' => $content->message(1000, withUrl: true)], $jpeg);
        $username = $message['chat']['username'] ?? null;

        return new PublishedPost((string) $message['message_id'], $username === null ? null : "https://t.me/{$username}/{$message['message_id']}");
    }

    /**
     * @param  array<string, string>  $credentials
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    private function send(array $credentials, string $method, array $data, ?string $photo = null): array
    {
        $request = Http::connectTimeout(5)->timeout(40)->acceptJson();
        $request = $photo === null ? $request->asForm() : $request->attach('photo', $photo, 'photo.jpg');

        try {
            // The token is part of the address, so never pass on this exception's message.
            $response = $request->post("https://api.telegram.org/bot{$credentials['bot_token']}/{$method}", ['chat_id' => $credentials['chat_id'], ...$data]);
        } catch (ConnectionException) {
            throw new PublishingFailed('Telegram did not answer. Check the channel before posting again, because the post may have gone through.');
        }

        if ($response->json('ok') !== true) {
            throw new PublishingFailed('Telegram: '.($response->json('description') ?? "error {$response->status()}"));
        }

        return $response->json('result');
    }
}
