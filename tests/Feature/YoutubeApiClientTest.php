<?php

declare(strict_types=1);

use App\Services\Youtube\YoutubeApiClient;
use App\Services\Youtube\YoutubeApiException;
use App\Settings\VideoSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('reports RSS mode when no API key is configured and tests API connection safely with Http fake', function (): void {
    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = '';
    $settings->save();

    $client = app(YoutubeApiClient::class);
    $rssStatus = $client->testConnection();

    expect($rssStatus['ok'])->toBeTrue()
        ->and($rssStatus['mode'])->toBe('rss');

    $settings->youtube_api_key = 'AIzaSecretTestKey12345';
    $settings->save();

    Http::fake([
        'https://www.googleapis.com/youtube/v3/channels*' => Http::sequence()
            ->push(['items' => [['id' => 'UC_x5XG1OV2P6uZZ5FSM9Ttw']]], 200)
            ->push(['error' => ['errors' => [['reason' => 'quotaExceeded']]]], 403),
    ]);

    $okStatus = app(YoutubeApiClient::class)->testConnection();
    expect($okStatus['ok'])->toBeTrue()
        ->and($okStatus['mode'])->toBe('api');

    $quotaStatus = app(YoutubeApiClient::class)->testConnection();
    expect($quotaStatus['ok'])->toBeFalse()
        ->and($quotaStatus['message'])->not->toContain('AIzaSecretTestKey12345')
        ->and($quotaStatus['message'])->toBe(__('ui.youtube_error_quota_exceeded'));
});

it('fetches channel metadata and paginated videos via YouTube Data API v3 including Shorts detection', function (): void {
    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = 'AIzaTestKeyForChannels';
    $settings->save();

    Http::fake(static function (Request $request) {
        $url = $request->url();

        if (str_contains($url, '/youtube/v3/channels')) {
            return Http::response([
                'items' => [[
                    'id' => 'UC1234567890123456789012',
                    'snippet' => [
                        'title' => 'قناة تقنية الرسمية',
                        'description' => 'شروحات كاميرات المراقبة والأنظمة',
                        'customUrl' => '@TiqniaOfficial',
                        'thumbnails' => [
                            'high' => ['url' => 'https://yt3.ggpht.com/avatar-high.jpg'],
                        ],
                    ],
                    'contentDetails' => [
                        'relatedPlaylists' => ['uploads' => 'UU1234567890123456789012'],
                    ],
                    'statistics' => [
                        'subscriberCount' => '4500',
                        'videoCount' => '2',
                    ],
                    'brandingSettings' => [
                        'image' => ['bannerExternalUrl' => 'https://yt3.googleusercontent.com/banner.jpg'],
                    ],
                ]],
            ], 200);
        }

        if (str_contains($url, '/youtube/v3/playlistItems')) {
            if (($request['pageToken'] ?? null) === 'PAGE2') {
                return Http::response([
                    'items' => [
                        ['contentDetails' => ['videoId' => 'shortVid002']],
                    ],
                ], 200);
            }

            return Http::response([
                'nextPageToken' => 'PAGE2',
                'items' => [
                    ['contentDetails' => ['videoId' => 'longVid0001']],
                ],
            ], 200);
        }

        if (str_contains($url, '/youtube/v3/videos')) {
            return Http::response([
                'items' => [
                    [
                        'id' => 'longVid0001',
                        'snippet' => [
                            'channelId' => 'UC1234567890123456789012',
                            'title' => 'شرح تركيب كاميرات Hikvision',
                            'description' => 'تفاصيل التوصيل والبرمجة كاملة.',
                            'publishedAt' => '2026-11-15T10:00:00Z',
                            'thumbnails' => [
                                'maxres' => ['url' => 'https://i.ytimg.com/vi/longVid0001/maxresdefault.jpg'],
                            ],
                        ],
                        'contentDetails' => ['duration' => 'PT12M30S'],
                    ],
                    [
                        'id' => 'shortVid002',
                        'snippet' => [
                            'channelId' => 'UC1234567890123456789012',
                            'title' => 'لقطة سريعة #shorts',
                            'description' => 'فيديو قصير',
                            'publishedAt' => '2026-11-20T12:00:00Z',
                            'thumbnails' => [
                                'high' => ['url' => 'https://i.ytimg.com/vi/shortVid002/hqdefault.jpg'],
                            ],
                        ],
                        'contentDetails' => ['duration' => 'PT45S'],
                    ],
                ],
            ], 200);
        }

        return Http::response([], 404);
    });

    $client = app(YoutubeApiClient::class);
    $channel = $client->fetchChannel('https://www.youtube.com/@TiqniaOfficial');

    expect($channel->channelId)->toBe('UC1234567890123456789012')
        ->and($channel->title)->toBe('قناة تقنية الرسمية')
        ->and($channel->handle)->toBe('@TiqniaOfficial')
        ->and($channel->subscriberCount)->toBe(4500)
        ->and($channel->uploadsPlaylistId)->toBe('UU1234567890123456789012');

    $result = $client->fetchChannelVideos($channel->channelId, $channel->uploadsPlaylistId, forceRefresh: true);

    expect($result->source)->toBe('api')
        ->and($result->truncated)->toBeFalse()
        ->and(count($result->videos))->toBe(2)
        ->and($result->videos[0]->videoId)->toBe('longVid0001')
        ->and($result->videos[0]->durationSeconds)->toBe(750)
        ->and($result->videos[0]->isShort)->toBeFalse()
        ->and($result->videos[1]->videoId)->toBe('shortVid002')
        ->and($result->videos[1]->durationSeconds)->toBe(45)
        ->and($result->videos[1]->isShort)->toBeTrue();
});

it('falls back to channel RSS and oEmbed when no API key is configured, and rejects @handle without key', function (): void {
    $settings = app(VideoSettings::class);
    $settings->youtube_api_key = '';
    $settings->save();

    $rssXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/" xmlns="http://www.w3.org/2005/Atom">
  <yt:channelId>UC1234567890123456789012</yt:channelId>
  <title>Tiqnia RSS Channel</title>
  <entry>
    <yt:videoId>rssVideo001</yt:videoId>
    <title>فيديو من RSS</title>
    <published>2026-11-28T09:00:00+00:00</published>
    <media:group>
      <media:description>وصف الفيديو من الخلاصة</media:description>
      <media:thumbnail url="https://i.ytimg.com/vi/rssVideo001/hqdefault.jpg" width="480" height="360"/>
    </media:group>
  </entry>
</feed>
XML;

    Http::fake([
        'https://www.youtube.com/feeds/videos.xml*' => Http::response($rssXml, 200),
        'https://www.youtube.com/oembed*' => Http::response([
            'title' => 'فيديو oEmbed',
            'thumbnail_url' => 'https://i.ytimg.com/vi/oembedVid01/hqdefault.jpg',
        ], 200),
    ]);

    $client = app(YoutubeApiClient::class);

    expect(fn () => $client->fetchChannel('https://www.youtube.com/@TiqniaTech'))
        ->toThrow(YoutubeApiException::class, __('ui.youtube_error_missing_key_handle'));

    $channel = $client->fetchChannel('https://www.youtube.com/channel/UC1234567890123456789012');
    expect($channel->title)->toBe('Tiqnia RSS Channel');

    $videosResult = $client->fetchChannelVideos('UC1234567890123456789012', forceRefresh: true);
    expect($videosResult->source)->toBe('rss')
        ->and($videosResult->truncated)->toBeTrue()
        ->and(count($videosResult->videos))->toBe(1)
        ->and($videosResult->videos[0]->videoId)->toBe('rssVideo001');

    $single = $client->fetchSingleVideo('https://youtu.be/oembedVid01');
    expect($single->videoId)->toBe('oembedVid01')
        ->and($single->title)->toBe('فيديو oEmbed');
});
