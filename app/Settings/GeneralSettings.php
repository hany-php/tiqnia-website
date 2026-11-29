<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{
    /** @phpstan-var array<string, string> */
    public array $company_name;

    /** @phpstan-var array<string, string> */
    public array $tagline;

    public string $phone;

    public string $whatsapp_number;

    public string $public_email = '';

    /** @phpstan-var array<string, string> */
    public array $whatsapp_default_message;

    /** @phpstan-var array<string, string> */
    public array $address;

    /** @phpstan-var array<string, string> */
    public array $working_hours;

    public ?string $map_embed_url = null;

    /** @phpstan-var array<int, array<string, mixed>> */
    public array $social_links;

    public ?string $logo_path = null;

    public ?string $favicon_path = null;

    public bool $show_whatsapp_fab = true;

    public bool $show_mobile_action_bar = true;

    public static function group(): string
    {
        return 'general';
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
