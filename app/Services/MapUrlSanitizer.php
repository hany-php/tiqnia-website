<?php

declare(strict_types=1);

namespace App\Services;

final class MapUrlSanitizer
{
    private const ALLOWED_HOST = 'www.google.com';

    private const ALLOWED_PATH_PREFIX = '/maps/embed';

    public function isValid(?string $url): bool
    {
        return $this->sanitize($url) !== null;
    }

    public function sanitize(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);

        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/[\x00-\x1F\x7F\s<>"\']/', $trimmed) === 1) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($trimmed);

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($scheme !== 'https' || $host !== self::ALLOWED_HOST) {
            return null;
        }

        if ($path !== self::ALLOWED_PATH_PREFIX
            && ! str_starts_with($path, self::ALLOWED_PATH_PREFIX.'/')
            && ! str_starts_with($path, self::ALLOWED_PATH_PREFIX.'?')
        ) {
            return null;
        }

        return $trimmed;
    }
}
