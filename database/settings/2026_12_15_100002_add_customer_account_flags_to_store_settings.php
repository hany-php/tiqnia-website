<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.enable_customer_accounts', true);
        $this->migrator->add('store.allow_guest_checkout', true);
    }

    public function down(): void
    {
        $this->migrator->delete('store.enable_customer_accounts');
        $this->migrator->delete('store.allow_guest_checkout');
    }
};
