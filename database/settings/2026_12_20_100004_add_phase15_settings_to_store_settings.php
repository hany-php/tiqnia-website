<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.return_window_days', 14);
        $this->migrator->add('store.status_emails_enabled', true);
        $this->migrator->add('store.review_request_enabled', true);
        $this->migrator->add('store.review_request_days', 3);
    }

    public function down(): void
    {
        $this->migrator->delete('store.return_window_days');
        $this->migrator->delete('store.status_emails_enabled');
        $this->migrator->delete('store.review_request_enabled');
        $this->migrator->delete('store.review_request_days');
    }
};
