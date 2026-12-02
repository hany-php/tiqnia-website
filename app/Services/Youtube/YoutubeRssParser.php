<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Services\Youtube\Data\YoutubeChannelData;
use App\Services\Youtube\Data\YoutubeVideoData;
use Carbon\CarbonImmutable;
use SimpleXMLElement;
use Throwable;

final class YoutubeRssParser
{
    public function __construct(
        private readonly YoutubeUrlParser $urlParser,
    ) {}

    /**
     * Parses a YouTube channel Atom RSS feed into channel metadata and up to 15 video DTOs.
     *
     * @return array{channel: YoutubeChannelData, videos: list<YoutubeVideoData>}
     */
    public function parse(string $xmlBody, string $expectedChannelId): array
    {
        $previousErrors = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlBody, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } catch (Throwable) {
            $xml = false;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
        }

        if (! $xml instanceof SimpleXMLElement) {
            throw YoutubeApiException::notFound();
        }

        $ytNs = 'http://www.youtube.com/xml/schemas/2015';
        $mediaNs = 'http://search.yahoo.com/mrss/';

        $ytRoot = $xml->children($ytNs);
        $channelId = trim((string) ($ytRoot->channelId ?? $expectedChannelId));
        if (! $this->urlParser->isValidChannelId($channelId)) {
            $channelId = $expectedChannelId;
        }

        $channelTitle = trim((string) ($xml->title ?? ''));
        if ($channelTitle === '') {
            $channelTitle = $channelId;
        }

        $channel = new YoutubeChannelData(
            channelId: $channelId,
            title: $channelTitle,
            description: '',
            handle: null,
            url: $this->urlParser->canonicalChannelUrl($channelId),
            avatarUrl: null,
            bannerUrl: null,
            uploadsPlaylistId: null,
            subscriberCount: null,
            videoCount: null,
        );

        $videos = [];
        foreach ($xml->entry as $entry) {
            $ytEntry = $entry->children($ytNs);
            $videoId = trim((string) ($ytEntry->videoId ?? ''));

            if (! $this->urlParser->isValidVideoId($videoId)) {
                continue;
            }

            $title = trim((string) ($entry->title ?? ''));
            $publishedRaw = trim((string) ($entry->published ?? ''));
            $publishedAt = $this->parseDate($publishedRaw);

            $mediaGroup = $entry->children($mediaNs)->group ?? null;
            $description = $mediaGroup instanceof SimpleXMLElement
                ? trim((string) ($mediaGroup->description ?? ''))
                : '';

            $thumbUrl = null;
            if ($mediaGroup instanceof SimpleXMLElement && isset($mediaGroup->thumbnail)) {
                $attrs = $mediaGroup->thumbnail->attributes();
                $candidateThumb = is_object($attrs) ? trim((string) ($attrs['url'] ?? '')) : '';
                if ($this->urlParser->isAllowedImageUrl($candidateThumb)) {
                    $thumbUrl = $candidateThumb;
                }
            }

            if ($thumbUrl === null) {
                $thumbUrl = 'https://i.ytimg.com/vi/'.$videoId.'/hqdefault.jpg';
            }

            $isShort = str_contains(strtolower($title.' '.$description), '#short');

            $videos[] = new YoutubeVideoData(
                videoId: $videoId,
                channelId: $channelId,
                title: $title !== '' ? $title : $videoId,
                description: $description,
                thumbnailUrl: $thumbUrl,
                publishedAt: $publishedAt,
                durationSeconds: null,
                isShort: $isShort,
            );
        }

        return [
            'channel' => $channel,
            'videos' => $videos,
        ];
    }

    private function parseDate(string $raw): ?CarbonImmutable
    {
        if ($raw === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($raw);
        } catch (Throwable) {
            return null;
        }
    }
}
