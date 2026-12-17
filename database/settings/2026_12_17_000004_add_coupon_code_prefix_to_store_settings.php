<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.coupon_code_prefix', 'TQ-');
    }

    public function down(): void
    {
        $this->migrator->delete('store.coupon_code_prefix');
    }
};
