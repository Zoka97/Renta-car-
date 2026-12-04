<?php

namespace App\Services\Ai;

use App\Models\VideoEmbed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Official video embeds (2.7.0). Videos are never downloaded: a URL proposed by the AI is checked through the
 * provider's public oEmbed endpoint (the video must exist and allow embedding), the channel is compared with
 * the artist and with the list of official channels, and only then the official embed player is used.
 */
class VideoEmbeds
{
    /** Channels of labels and broadcasters that publish their own archive (editable in the agent settings). */
    public const OFFICIAL_CHANNELS = "Croatia Records\nPGP RTS\nRTS\nRTS Zvanični kanal\nHRT\nHRT Glazba\nCity Records\nDallas Records\nMenart\nRTV Slovenija\nZKP RTV Slovenija\nGold Music\nJugoton\nIn Takt Records\nAquarius Records\nMascom\nRTCG\nMRT\nBHRT\nTV Sarajevo\nRTV BN\nHayat Production";

    /** Provider and id of a video URL, or null when it is not a supported provider. */
    public static function parse(string $url): ?array
    {
        $url = trim($url);
        if (preg_match('~^https://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return ['provider' => 'youtube', 'id' => $m[1], 'url' => 'https://www.youtube.com/watch?v='.$m[1]];
        }
        if (preg_match('~^https://(?:www\.)?vimeo\.com/(\d{5,12})~', $url, $m)) {
            return ['provider' => 'vimeo', 'id' => $m[1], 'url' => 'https://vimeo.com/'.$m[1]];
        }

        return null;
    }

    /**
     * Checks a video through oEmbed. Returns [title, channel, official] or null when the video does not exist,
     * is private or does not allow embedding.
     */
    public function check(string $url, array $artistNames = [], ?string $officialList = null): ?array
    {
        $p = self::parse($url);
        if (! $p) {
            return null;
        }
        $endpoint = $p['provider'] === 'youtube' ? 'https://www.youtube.com/oembed' : 'https://vimeo.com/api/oembed.json';
        try {
            $res = Http::timeout(10)->acceptJson()->withHeaders(['User-Agent' => 'ExYuRadio-CMS/'.config('exyu.version').' (video check)'])
                ->get($endpoint, ['url' => $p['url'], 'format' => 'json']);
        } catch (\Throwable) {
            return null;
        }
        if (! $res->successful() || ! $res->json('title')) {
            return null;
        }
        $channel = Str::limit(trim((string) $res->json('author_name')), 150, '');

        return ['provider' => $p['provider'], 'id' => $p['id'], 'url' => $p['url'], 'title' => Str::limit(trim((string) $res->json('title')), 250, ''),
            'channel' => $channel, 'official' => self::isOfficial($channel, $artistNames, $officialList ?? self::OFFICIAL_CHANNELS)];
    }

    /** Official = the artist's own channel, a "VEVO"/"- Topic" channel or a label / broadcaster from the list. */
    public static function isOfficial(string $channel, array $artistNames, string $officialList): bool
    {
        $key = EncyclopediaCurator::nameKey($channel);
        if ($key === '') {
            return false;
        }
        if (preg_match('/vevo$|\s-\stopic$|official|zvanicni|zvanični/i', $channel)) {
            return true;
        }
        foreach ($artistNames as $n) {
            $nk = EncyclopediaCurator::nameKey((string) $n);
            if ($nk !== '' && ($key === $nk || str_starts_with($key, $nk.' ') || str_ends_with($key, ' '.$nk))) {
                return true;
            }
        }
        foreach (preg_split('/\R/', $officialList) as $o) {
            if (($ok = EncyclopediaCurator::nameKey($o)) !== '' && ($key === $ok || str_starts_with($key, $ok.' '))) {
                return true;
            }
        }

        return false;
    }

    /** Stores a checked video for an owner (draft / article). */
    public function store(array $v, ?Model $owner, ?int $artistId = null): VideoEmbed
    {
        return VideoEmbed::updateOrCreate(
            ['provider' => $v['provider'], 'video_id' => $v['id'], 'owner_type' => $owner?->getMorphClass(), 'owner_id' => $owner?->getKey()],
            ['url' => $v['url'], 'title' => $v['title'], 'channel' => $v['channel'], 'is_official' => $v['official'], 'status' => 'verified', 'checked_at' => now(), 'artist_id' => $artistId],
        );
    }

    /** The official player, wrapped like the article photos (responsive 16:9 frame, caption with channel). */
    public static function figureHtml(VideoEmbed $v, string $loc): string
    {
        $cap = e($v->title).($v->channel ? ' <span class="exyu-credit">'.e(($loc === 'sr' ? 'Video: ' : 'Video: ').$v->channel).'</span>' : '');

        return '<figure class="exyu-video"><iframe src="'.e($v->embedUrl()).'" title="'.e($v->title).'" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>'
            .'<figcaption>'.$cap.'</figcaption></figure>';
    }
}
