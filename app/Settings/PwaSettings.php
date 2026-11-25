<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class PwaSettings extends Settings
{
    public bool $enabled = true;

    /** @phpstan-var array<string, string> */
    public array $app_name;

    /** @phpstan-var array<string, string> */
    public array $short_name;

    /** @phpstan-var array<string, string> */
    public array $description;

    public string $display = 'standalone';

    public ?string $theme_color = null;

    public ?string $background_color = null;

    public bool $enable_install_button = true;

    public bool $enable_admin_pwa = true;

    public static function group(): string
    {
        return 'pwa';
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
