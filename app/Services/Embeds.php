<?php

namespace App\Services;

/**
 * Turns the address of a post or video into a frame from a known service.
 * Anything else is refused, so a page cannot load arbitrary foreign code.
 */
class Embeds
{
    /**
     * @return array{src: string, title: string, shape: string}|null
     */
    public static function resolve(string $url): ?array
    {
        $parts = parse_url(trim($url));
        $host = preg_replace('/^(www|m)\./', '', strtolower($parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }

        $video = match (true) {
            $host === 'youtu.be' => ltrim($path, '/'),
            $host === 'youtube.com' && $path === '/watch' => $query['v'] ?? '',
            in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) && preg_match('~^/(?:shorts|embed|live)/([^/]+)~', $path, $m) === 1 => $m[1],
            default => '',
        };

        if (is_string($video) && preg_match('/^[\w-]{6,20}$/', $video) === 1) {
            return self::frame("https://www.youtube-nocookie.com/embed/{$video}", 'YouTube video', str_starts_with($path, '/shorts/') ? 'tall' : 'wide');
        }

        return match (true) {
            $host === 'vimeo.com' && preg_match('~^/(\d+)~', $path, $m) === 1 => self::frame("https://player.vimeo.com/video/{$m[1]}", 'Vimeo video', 'wide'),
            $host === 'open.spotify.com' && preg_match('~^/(?:intl-\w+/)?(track|album|playlist|artist|episode|show)/(\w+)~', $path, $m) === 1 => self::frame("https://open.spotify.com/embed/{$m[1]}/{$m[2]}", 'Spotify player', 'audio'),
            $host === 'soundcloud.com' && preg_match('~^/[\w-]+/[\w/-]+$~', $path) === 1 => self::frame('https://w.soundcloud.com/player/?url='.rawurlencode("https://soundcloud.com{$path}"), 'SoundCloud player', 'audio'),
            $host === 'instagram.com' && preg_match('~^/(?:[\w.]+/)?(p|reel)/([\w-]+)~', $path, $m) === 1 => self::frame("https://www.instagram.com/{$m[1]}/{$m[2]}/embed", 'Instagram post', 'tall'),
            $host === 'tiktok.com' && preg_match('~^/@[\w.]+/video/(\d+)~', $path, $m) === 1 => self::frame("https://www.tiktok.com/embed/v2/{$m[1]}", 'TikTok video', 'tall'),
            $host === 'google.com' && $path === '/maps/embed' && is_string($query['pb'] ?? null) => self::frame('https://www.google.com/maps/embed?pb='.rawurlencode($query['pb']), 'Map', 'wide'),
            default => null,
        };
    }

    /**
     * @return array{src: string, title: string, shape: string}
     */
    private static function frame(string $src, string $title, string $shape): array
    {
        return ['src' => $src, 'title' => $title, 'shape' => $shape];
    }
}
