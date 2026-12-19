<?php

declare(strict_types=1);

namespace App\Services\PageBlocks;

use App\Services\SafeUrlValidator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Shared scalar/URL/ID/image sanitization helpers for page-builder and flexible section blocks.
 */
final class BlockValueSanitizer
{
    public function __construct(
        private readonly SafeUrlValidator $urlValidator,
    ) {}

    public function str(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /**
     * @param  list<string>  $allowed
     */
    public function allowlistedOption(mixed $value, array $allowed, string $default): string
    {
        $trimmed = $this->str($value);

        return in_array($trimmed, $allowed, true) ? $trimmed : $default;
    }

    /**
     * @return list<int>
     */
    public function extractIntIds(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $item) {
            if (is_numeric($item) && (int) $item > 0) {
                $ids[] = (int) $item;
            }
        }

        return array_values(array_unique($ids));
    }

    public function sanitizeHexColor(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $trimmed) === 1 ? strtoupper($trimmed) : null;
    }

    public function youtubeEmbedUrl(mixed $rawUrl): ?string
    {
        $url = $this->str($rawUrl);
        if ($url === '') {
            return null;
        }

        $pattern = '/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/';
        if (preg_match($pattern, $url, $matches) !== 1) {
            return null;
        }

        return 'https://www.youtube-nocookie.com/embed/'.$matches[1];
    }

    public function sanitizeHtmlFragment(mixed $rawHtml): string
    {
        if (! is_string($rawHtml) || trim($rawHtml) === '') {
            return '';
        }

        return trim(Str::sanitizeHtml($rawHtml));
    }

    public function safeUrl(mixed $url, string $locale): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $trimmed = trim($url);

        if (! $this->urlValidator->isSafeNavigationUrl($trimmed)) {
            return null;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '/en') && $locale === 'en') {
            return $trimmed === '/' ? '/en' : '/en'.$trimmed;
        }

        return $trimmed;
    }

    public function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (preg_match('/[\x00-\x1F\x7F<>"\']/', $trimmed) === 1) {
            return null;
        }

        if (str_starts_with($trimmed, '/images/') || str_starts_with($trimmed, '/storage/')) {
            return $trimmed;
        }

        $clean = ltrim($trimmed, '/');

        if (Storage::disk('public')->exists($clean)) {
            $storageUrl = Storage::disk('public')->url($clean);
            $parsedPath = parse_url($storageUrl, PHP_URL_PATH);

            return is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : '/storage/'.$clean;
        }

        if (file_exists(public_path($clean))) {
            return '/'.$clean;
        }

        return '/storage/'.$clean;
    }
}
