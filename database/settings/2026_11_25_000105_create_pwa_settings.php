<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('pwa.enabled', true);
        $this->migrator->add('pwa.app_name', [
            'ar' => 'تقنية للحلول التقنية',
            'en' => 'Tiqnia Technology',
        ]);
        $this->migrator->add('pwa.short_name', [
            'ar' => 'تقنية',
            'en' => 'Tiqnia',
        ]);
        $this->migrator->add('pwa.description', [
            'ar' => 'شركة تقنية للحلول التقنية والمتجر الإلكتروني — طهطا، سوهاج',
            'en' => 'Tiqnia Technology Solutions & Online Store — Tahta, Sohag',
        ]);
        $this->migrator->add('pwa.display', 'standalone');
        $this->migrator->add('pwa.theme_color', null);
        $this->migrator->add('pwa.background_color', null);
        $this->migrator->add('pwa.enable_install_button', true);
        $this->migrator->add('pwa.enable_admin_pwa', true);
    }
};
