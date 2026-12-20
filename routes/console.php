<?php

declare(strict_types=1);

use App\Settings\VideoSettings;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function (): void {
    /** @var Command $this */
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated PDPL Law 151/2020 24-month inquiry retention pruning.
Schedule::command('inquiries:prune')
    ->dailyAt('03:00')
    ->withoutOverlapping();

// Automated PDPL Law 151/2020 36-month PII anonymization on closed store orders (preserves accounting totals).
Schedule::command('orders:anonymize-old')
    ->monthlyOn(1, '03:30')
    ->withoutOverlapping();

// Automated daily security advisory scan for the Admin Security Center.
Schedule::command('security:audit')
    ->dailyAt('04:00')
    ->withoutOverlapping();

// Automated daily YouTube channel check for newly uploaded videos (alerts admins; never auto-publishes).
$videoSyncHour = '05:00';
try {
    if (Schema::hasTable('settings')) {
        $videoSyncHour = app(VideoSettings::class)->resolvedAutoSyncHour();
    }
} catch (Throwable) {
    $videoSyncHour = '05:00';
}

Schedule::command('videos:discover-new')
    ->dailyAt($videoSyncHour)
    ->withoutOverlapping();

// Prune TechZone-POS sync audit logs and idempotency movement history older than 90 days.
Schedule::command('pos-sync:prune')
    ->dailyAt('04:30')
    ->withoutOverlapping();

// Automated privacy-first analytics retention pruning (12m detailed paths, 36m traffic/events).
Schedule::command('analytics:prune')
    ->dailyAt('04:45')
    ->withoutOverlapping();

// Hourly sweep for any pending back-in-stock product alerts.
Schedule::command('stock-alerts:dispatch')
    ->hourly()
    ->withoutOverlapping();

// Hourly sweep for post-delivery review request emails (sent once per delivered order).
Schedule::command('reviews:request')
    ->hourly()
    ->withoutOverlapping();

// Daily cleanup of expired opt-in abandoned cart reminders (30-day PDPL retention).
Schedule::command('abandoned-carts:prune')
    ->dailyAt('04:50')
    ->withoutOverlapping();
