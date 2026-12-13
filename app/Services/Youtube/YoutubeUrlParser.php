<?php

declare(strict_types=1);

namespace App\Services\Youtube;

final class YoutubeUrlParser
{
    public const VIDEO_ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    public const CHANNEL_ID_PATTERN = '/^UC[A-Za-z0-9_-]{22}$/';

    public const HANDLE_PATTERN = '/^@[A-Za-z0-9._-]{3,50}$/';

    public const LEGACY_NAME_PATTERN = '/^[A-Za-z0-9._-]{2,80}$/';

    /** @var list<string> */
    private const ALLOWED_VIDEO_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'music.youtube.com',
        'youtu.be',
        'www.youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    /** @var list<string> */
    private const ALLOWED_CHANNEL_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
    ];

    /** @var list<string> */
    private const ALLOWED_IMAGE_HOSTS = [
        'i.ytimg.com',
        'i1.ytimg.com',
        'i2.ytimg.com',
        'i3.ytimg.com',
        'i4.ytimg.com',
        'i9.ytimg.com',
        'yt3.ggpht.com',
        'yt3.googleusercontent.com',
    ];

    /** @var list<string> */
    private const RESERVED_SEGMENTS = [
        'watch',
        'shorts',
        'embed',
        'live',
        'playlist',
        'feed',
        'results',
        'channel',
        'c',
        'user',
        'v',
        'clip',
    ];

    public function extractVideoId(?string $input): ?string
    {
        $trimmed = trim((string) $input);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s<>"\']/', $trimmed) === 1) {
            return null;
        }

        if (preg_match(self::VIDEO_ID_PATTERN, $trimmed) === 1) {
            return $trimmed;
        }

        $normalized = $this->prependHttpsIfBareYoutubeHost($trimmed);
        $parts = parse_url($normalized);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, self::ALLOWED_VIDEO_HOSTS, true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        $segments = $path === '' ? [] : array_values(array_filter(explode('/', $path), static fn (string $s): bool => $s !== ''));

        if ($host === 'youtu.be' || $host === 'www.youtu.be') {
            $candidate = $segments[0] ?? '';

            return $this->isValidVideoId($candidate) ? $candidate : null;
        }

        if ($segments === [] || $segments[0] === 'watch') {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $v = is_string($query['v'] ?? null) ? trim($query['v']) : '';

            return $this->isValidVideoId($v) ? $v : null;
        }

        if (in_array($segments[0], ['shorts', 'embed', 'live', 'v'], true) && isset($segments[1])) {
            return $this->isValidVideoId($segments[1]) ? $segments[1] : null;
        }

        return null;
    }

    /**
     * @return array{type: 'id'|'handle'|'custom'|'username', value: string}|null
     */
    public function parseChannel(?string $input): ?array
    {
        $trimmed = trim((string) $input);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s<>"\']/', $trimmed) === 1) {
            return null;
        }

        if ($this->isValidChannelId($trimmed)) {
            return ['type' => 'id', 'value' => $trimmed];
        }

        if ($this->isValidHandle($trimmed)) {
            return ['type' => 'handle', 'value' => $trimmed];
        }

        $normalized = $this->prependHttpsIfBareYoutubeHost($trimmed);
        $parts = parse_url($normalized);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, self::ALLOWED_CHANNEL_HOSTS, true)) {
            return null;
        }

        $path = trim((string) ($parts['path'] ?? ''), '/');
        if ($path === '') {
            return null;
        }

        $segments = array_values(array_filter(explode('/', $path), static fn (string $s): bool => $s !== ''));
        if ($segments === []) {
            return null;
        }

        $first = rawurldecode($segments[0]);

        if (str_starts_with($first, '@')) {
            return $this->isValidHandle($first) ? ['type' => 'handle', 'value' => $first] : null;
        }

        if ($first === 'channel' && isset($segments[1])) {
            $channelId = rawurldecode($segments[1]);

            return $this->isValidChannelId($channelId) ? ['type' => 'id', 'value' => $channelId] : null;
        }

        if ($first === 'c' && isset($segments[1])) {
            $custom = rawurldecode($segments[1]);

            return $this->isValidLegacyName($custom) ? ['type' => 'custom', 'value' => $custom] : null;
        }

        if ($first === 'user' && isset($segments[1])) {
            $username = rawurldecode($segments[1]);

            return $this->isValidLegacyName($username) ? ['type' => 'username', 'value' => $username] : null;
        }

        if (! in_array(strtolower($first), self::RESERVED_SEGMENTS, true) && $this->isValidLegacyName($first)) {
            return ['type' => 'custom', 'value' => $first];
        }

        return null;
    }

    public function isValidVideoId(string $videoId): bool
    {
        return preg_match(self::VIDEO_ID_PATTERN, $videoId) === 1;
    }

    public function isValidChannelId(string $channelId): bool
    {
        return preg_match(self::CHANNEL_ID_PATTERN, $channelId) === 1;
    }

    public function isValidHandle(string $handle): bool
    {
        return preg_match(self::HANDLE_PATTERN, $handle) === 1;
    }

    public function isAllowedImageUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));

        return $scheme === 'https' && in_array($host, self::ALLOWED_IMAGE_HOSTS, true);
    }

    public function canonicalVideoUrl(string $videoId): string
    {
        return 'https://www.youtube.com/watch?v='.$videoId;
    }

    public function embedVideoUrl(string $videoId): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$videoId;
    }

    public function canonicalChannelUrl(string $channelId, ?string $handle = null): string
    {
        if ($handle !== null && $this->isValidHandle($handle)) {
            return 'https://www.youtube.com/'.$handle;
        }

        return 'https://www.youtube.com/channel/'.$channelId;
    }

    private function isValidLegacyName(string $name): bool
    {
        return preg_match(self::LEGACY_NAME_PATTERN, $name) === 1;
    }

    private function prependHttpsIfBareYoutubeHost(string $input): string
    {
        if (str_contains($input, '://')) {
            return $input;
        }

        $lower = strtolower($input);
        foreach (self::ALLOWED_VIDEO_HOSTS as $host) {
            if (str_starts_with($lower, $host.'/') || $lower === $host) {
                return 'https://'.$input;
            }
        }

        return $input;
    }
}
