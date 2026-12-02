<?php

declare(strict_types=1);

use App\Settings\GeneralSettings;
use App\Settings\NotificationSettings;
use App\Settings\PwaSettings;
use App\Settings\StoreSettings;
use App\Settings\ThemeSettings;
use App\Settings\VideoSettings;
use Spatie\LaravelSettings\SettingsCasts\DateTimeInterfaceCast;
use Spatie\LaravelSettings\SettingsCasts\DateTimeZoneCast;
use Spatie\LaravelSettings\SettingsRepositories\DatabaseSettingsRepository;

return [
    /*
     * Registered Spatie Settings classes used by Tiqnia CMS.
     */
    'settings' => [
        GeneralSettings::class,
        ThemeSettings::class,
        NotificationSettings::class,
        StoreSettings::class,
        PwaSettings::class,
        VideoSettings::class,
    ],

    'setting_class_path' => app_path('Settings'),

    'migrations_paths' => [
        database_path('settings'),
    ],

    'default_repository' => 'database',

    'repositories' => [
        'database' => [
            'type' => DatabaseSettingsRepository::class,
            'model' => null,
            'table' => null,
            'connection' => null,
        ],
    ],

    'encoder' => null,
    'decoder' => null,

    'cache' => [
        'enabled' => false,
        'store' => null,
        'prefix' => null,
        'ttl' => null,
        'memo' => false,
    ],

    'global_casts' => [
        DateTimeInterface::class => DateTimeInterfaceCast::class,
        DateTimeZone::class => DateTimeZoneCast::class,
    ],

    'auto_discover_settings' => [
        app_path('Settings'),
    ],

    'discovered_settings_cache_path' => base_path('bootstrap/cache'),
];
