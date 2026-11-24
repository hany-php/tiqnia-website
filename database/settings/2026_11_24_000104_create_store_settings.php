<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.tahta_delivery_fee', 0);
        $this->migrator->add('store.low_stock_threshold', 3);
    }
};
