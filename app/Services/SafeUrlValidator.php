<?php

declare(strict_types=1);

namespace App\Services;

final class SafeUrlValidator
{
    public function isSafeNavigationUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s<>"\']/', $trimmed) === 1) {
            return false;
        }

        // Allow empty no-navigation link (#) or same-page anchors like #services or #contact
        if (str_starts_with($trimmed, '#')) {
            return $trimmed === '#' || preg_match('/^#[A-Za-z0-9_-]+$/', $trimmed) === 1;
        }

        // Allow root-relative internal paths like /services or /#about, rejecting protocol-relative //evil.com
        if (str_starts_with($trimmed, '/')) {
            return ! str_starts_with($trimmed, '//');
        }

        return $this->isSafeExternalUrl($trimmed);
    }

    public function isSafeExternalUrl(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);

        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s<>"\']/', $trimmed) === 1) {
            return false;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        return in_array($scheme, ['https', 'http'], true);
    }
}
