<?php

declare(strict_types=1);

return [
    'domain' => (string) env('TIQNIA_DOMAIN', 'tiqniacom.com'),
    'timezone' => (string) env('APP_TIMEZONE', 'Africa/Cairo'),
    'default_locale' => (string) env('APP_LOCALE', 'ar'),
    'locales' => ['ar', 'en'],
    'admin' => [
        'name' => (string) env('ADMIN_NAME', 'Admin'),
        'email' => (string) env('ADMIN_EMAIL', 'admin@example.com'),
        'password' => (string) env('ADMIN_PASSWORD', 'change-me-on-first-login'),
    ],
    'notifications' => [
        'recipient_email' => (string) env('ADMIN_NOTIFICATION_EMAIL', 'notifications@example.com'),
    ],
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],
];
