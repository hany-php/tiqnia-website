<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pos_sync.pos_sync_enabled', false);
        $this->migrator->add('pos_sync.api_token_hash', '');
        $this->migrator->add('pos_sync.api_token_prefix', '');
        $this->migrator->add('pos_sync.hmac_secret_encrypted', '');
        $this->migrator->add('pos_sync.allowed_ips', []);
        $this->migrator->add('pos_sync.last_sync_at', '');
        $this->migrator->add('pos_sync.last_sync_status', '');
    }

    public function down(): void
    {
        $this->migrator->delete('pos_sync.pos_sync_enabled');
        $this->migrator->delete('pos_sync.api_token_hash');
        $this->migrator->delete('pos_sync.api_token_prefix');
        $this->migrator->delete('pos_sync.hmac_secret_encrypted');
        $this->migrator->delete('pos_sync.allowed_ips');
        $this->migrator->delete('pos_sync.last_sync_at');
        $this->migrator->delete('pos_sync.last_sync_status');
    }
};
