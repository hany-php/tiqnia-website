<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class VideoSettings extends Settings
{
    /** @var list<int> */
    public const ALLOWED_PER_PAGE = [6, 9, 12, 18, 24, 36, 48];

    /** @var list<string> */
    public const ALLOWED_SYNC_HOURS = [
        '00:00', '01:00', '02:00', '03:00', '04:00', '05:00',
        '06:00', '07:00', '08:00', '09:00', '10:00', '11:00',
        '12:00', '13:00', '14:00', '15:00', '16:00', '17:00',
        '18:00', '19:00', '20:00', '21:00', '22:00', '23:00',
    ];

    public string $youtube_api_key;

    /** @var array<string, string> */
    public array $index_seo_title;

    /** @var array<string, string> */
    public array $index_seo_description;

    public int $per_page;

    public bool $show_shorts;

    public bool $show_subscriber_count;

    public bool $auto_sync_enabled;

    public string $auto_sync_hour;

    public bool $auto_sync_include_shorts;

    public string $last_auto_sync_at;

    /** @var array<string, int> */
    public array $last_auto_sync_summary;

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

    public function resolvedAutoSyncHour(): string
    {
        return in_array($this->auto_sync_hour, self::ALLOWED_SYNC_HOURS, true) ? $this->auto_sync_hour : '05:00';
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
