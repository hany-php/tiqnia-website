<?php

declare(strict_types=1);

use App\Support\TiqniaConfig;

it('reads typed application settings from config without env calls', function (): void {
    config()->set('tiqnia.domain', 'tiqniacom.com');
    config()->set('tiqnia.timezone', 'Africa/Cairo');
    config()->set('tiqnia.default_locale', 'ar');
    config()->set('tiqnia.locales', ['ar', 'en']);
    config()->set('tiqnia.notifications.recipient_email', 'notifications@example.com');

    expect(TiqniaConfig::domain())->toBe('tiqniacom.com')
        ->and(TiqniaConfig::timezone())->toBe('Africa/Cairo')
        ->and(TiqniaConfig::defaultLocale())->toBe('ar')
        ->and(TiqniaConfig::locales())->toBe(['ar', 'en'])
        ->and(TiqniaConfig::notificationRecipientEmail())->toBe('notifications@example.com');
});

it('falls back safely when config values are empty or unexpected types', function (): void {
    config()->set('tiqnia.domain', '');
    config()->set('tiqnia.locales', 'invalid');
    config()->set('tiqnia.turnstile.site_key', '');

    expect(TiqniaConfig::domain())->toBe('tiqniacom.com')
        ->and(TiqniaConfig::locales())->toBe(['ar', 'en'])
        ->and(TiqniaConfig::turnstileSiteKey())->toBeNull();
});
