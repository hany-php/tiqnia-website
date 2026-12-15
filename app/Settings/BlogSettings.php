<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class BlogSettings extends Settings
{
    /** @var list<int> */
    public const ALLOWED_PER_PAGE = [6, 9, 12, 18, 24];

    public bool $enabled;

    public int $per_page;

    public bool $show_author_name;

    public bool $show_toc;

    public bool $show_reading_time;

    /** @var array<string, string> */
    public array $index_seo_title;

    /** @var array<string, string> */
    public array $index_seo_description;

    public static function group(): string
    {
        return 'blog';
    }

    public function resolvedPerPage(): int
    {
        return in_array($this->per_page, self::ALLOWED_PER_PAGE, true) ? $this->per_page : 9;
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
