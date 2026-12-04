<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class YouTubeFeedService
{
    /** Return the newest public uploads from YouTube's channel RSS feed. */
    public function latest(string $channelId, int $limit = 3): array
    {
        $channelId = trim($channelId);
        if (! preg_match('/^UC[a-zA-Z0-9_-]{20,}$/', $channelId)) {
            return [];
        }

        return Cache::remember('youtube-channel-feed:'.sha1($channelId), now()->addMinutes(30), function () use ($channelId, $limit) {
            try {
                $response = Http::accept('application/atom+xml, application/xml, text/xml')
                    ->timeout(5)
                    ->get('https://www.youtube.com/feeds/videos.xml', ['channel_id' => $channelId]);
                if (! $response->successful()) {
                    return [];
                }

                $xml = @simplexml_load_string($response->body(), \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
                if (! $xml) {
                    return [];
                }

                $ytNamespace = 'http://www.youtube.com/xml/schemas/2015';
                $videos = [];
                foreach ($xml->entry ?? [] as $entry) {
                    $videoId = trim((string) ($entry->children($ytNamespace)->videoId ?? ''));
                    if ($videoId === '') {
                        continue;
                    }
                    $published = trim((string) ($entry->published ?? ''));
                    $videos[] = [
                        'title' => trim((string) ($entry->title ?? 'Latest video')),
                        'url' => 'https://www.youtube.com/watch?v='.$videoId,
                        'thumbnail' => 'https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg',
                        'views' => '',
                        'when' => $published !== '' ? \Illuminate\Support\Carbon::parse($published)->diffForHumans() : '',
                    ];
                    if (count($videos) >= $limit) {
                        break;
                    }
                }

                return $videos;
            } catch (\Throwable $e) {
                report($e);
                return [];
            }
        });
    }
}
