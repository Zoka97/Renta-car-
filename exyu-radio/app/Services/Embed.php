<?php

namespace App\Services;

/** Converts URLs from whitelisted providers into safe embed iframe URLs. */
class Embed
{
    public const HOSTS = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'open.spotify.com', 'w.soundcloud.com', 'www.mixcloud.com', 'player.mixcloud.com'];

    public static function isAllowedUrl(string $url): bool
    {
        $p = parse_url($url);

        return ($p['scheme'] ?? '') === 'https' && in_array($p['host'] ?? '', self::HOSTS, true);
    }

    public static function toEmbedUrl(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }
        if (preg_match('~open\.spotify\.com/(?:embed/)?(track|album|playlist|episode|show|artist)/([A-Za-z0-9]+)~', $url, $m)) {
            return 'https://open.spotify.com/embed/'.$m[1].'/'.$m[2];
        }
        if (preg_match('~^https://soundcloud\.com/[^\s]+$~', $url)) {
            return 'https://w.soundcloud.com/player/?url='.rawurlencode($url);
        }
        if (preg_match('~^https://www\.mixcloud\.com(/[^\s?]+)~', $url, $m)) {
            return 'https://player.mixcloud.com/widget/iframe/?feed='.rawurlencode($m[1]);
        }

        return null;
    }
}
