<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.company_name', [
            'ar' => 'تقنية',
            'en' => 'Tiqnia',
        ]);
        $this->migrator->add('general.tagline', [
            'ar' => 'شريكك الموثوق في الحلول التقنية المتكاملة',
            'en' => 'Your Trusted Partner for Integrated Technology Solutions',
        ]);
        $this->migrator->add('general.phone', '01055465603');
        $this->migrator->add('general.whatsapp_number', '201055465603');
        $this->migrator->add('general.whatsapp_default_message', [
            'ar' => 'مرحباً تقنية، أود الاستفسار عن خدماتكم.',
            'en' => 'Hello Tiqnia, I would like to inquire about your services.',
        ]);
        $this->migrator->add('general.address', [
            'ar' => 'سوهاج - طهطا - خلف مستشفى دار الشفاء والمطافي',
            'en' => 'Tahta, Sohag — Behind Dar El-Shefaa Hospital & Fire Station',
        ]);
        $this->migrator->add('general.working_hours', [
            'ar' => '10:00 ص - 10:00 م (ما عدا الجمعة)',
            'en' => '10:00 AM - 10:00 PM (Except Friday)',
        ]);
        $this->migrator->add('general.map_embed_url', null);
        $this->migrator->add('general.social_links', []);
        $this->migrator->add('general.logo_path', null);
        $this->migrator->add('general.favicon_path', null);
        $this->migrator->add('general.show_whatsapp_fab', true);
        $this->migrator->add('general.show_mobile_action_bar', true);
    }
};
