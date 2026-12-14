<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('videos.auto_sync_enabled', true);
        $this->migrator->add('videos.auto_sync_hour', '05:00');
        $this->migrator->add('videos.auto_sync_include_shorts', true);
        $this->migrator->add('videos.last_auto_sync_at', '');
        $this->migrator->add('videos.last_auto_sync_summary', []);
    }
};
