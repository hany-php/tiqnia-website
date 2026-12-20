<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('store.shipping_carriers', ['Bosta', 'Aramex', 'Egypt Post', 'Tiqnia Courier']);
    }

    public function down(): void
    {
        $this->migrator->delete('store.shipping_carriers');
    }
};
