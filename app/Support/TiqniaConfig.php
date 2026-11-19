<?php

declare(strict_types=1);

namespace App\Support;

final readonly class TiqniaConfig
{
    public static function domain(): string
    {
        return self::stringValue('tiqnia.domain', 'tiqniacom.com');
    }

    public static function timezone(): string
    {
        return self::stringValue('tiqnia.timezone', 'Africa/Cairo');
    }

    public static function defaultLocale(): string
    {
        return self::stringValue('tiqnia.default_locale', 'ar');
    }

    /**
     * @return list<string>
     */
    public static function locales(): array
    {
        $locales = config('tiqnia.locales', ['ar', 'en']);
        if (! is_array($locales)) {
            return ['ar', 'en'];
        }

        $result = [];
        foreach ($locales as $locale) {
            if (is_string($locale) && $locale !== '') {
                $result[] = $locale;
            }
        }

        return $result !== [] ? $result : ['ar', 'en'];
    }

    public static function adminName(): string
    {
        return self::stringValue('tiqnia.admin.name', 'Admin');
    }

    public static function adminEmail(): string
    {
        return self::stringValue('tiqnia.admin.email', 'admin@example.com');
    }

    public static function adminPassword(): string
    {
        return self::stringValue('tiqnia.admin.password', 'change-me-on-first-login');
    }

    public static function notificationRecipientEmail(): string
    {
        return self::stringValue('tiqnia.notifications.recipient_email', 'notifications@example.com');
    }

    public static function turnstileSiteKey(): ?string
    {
        return self::nullableStringValue('tiqnia.turnstile.site_key');
    }

    public static function turnstileSecretKey(): ?string
    {
        return self::nullableStringValue('tiqnia.turnstile.secret_key');
    }

    private static function stringValue(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private static function nullableStringValue(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
