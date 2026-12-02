<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class VideoSettings extends Settings
{
    /** @var list<int> */
    public const ALLOWED_PER_PAGE = [6, 9, 12, 18, 24, 36, 48];

    public string $youtube_api_key;

    /** @var array<string, string> */
    public array $index_seo_title;

    /** @var array<string, string> */
    public array $index_seo_description;

    public int $per_page;

    public bool $show_shorts;

    public bool $show_subscriber_count;

    public static function group(): string
    {
        return 'videos';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return [
            'youtube_api_key',
        ];
    }

    public function hasApiKey(): bool
    {
        return trim($this->youtube_api_key) !== '';
    }

    public function resolvedPerPage(): int
    {
        return in_array($this->per_page, self::ALLOWED_PER_PAGE, true) ? $this->per_page : 12;
    }

    /**
     * @param  array<string, string>  $translations
     */
    public function localizedValue(array $translations, string $locale): string
    {
        $value = trim((string) ($translations[$locale] ?? ''));

        if ($value !== '') {
            return $value;
        }

        $fallback = trim((string) ($translations['ar'] ?? ''));

        if ($fallback !== '') {
            return $fallback;
        }

        foreach ($translations as $candidate) {
            $trimmed = trim((string) $candidate);

            if ($trimmed !== '') {
                return $trimmed;
            }
        }

        return '';
    }
}
