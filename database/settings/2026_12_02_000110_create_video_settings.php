<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->addEncrypted('videos.youtube_api_key', '');
        $this->migrator->add('videos.index_seo_title', [
            'ar' => 'مكتبة الفيديو | تقنية',
            'en' => 'Video Library | Tiqnia',
        ]);
        $this->migrator->add('videos.index_seo_description', [
            'ar' => 'شروحات وعروض تقنية من قنوات شركة تقنية للحلول التقنية في طهطا وسوهاج.',
            'en' => 'Technical tutorials and showcases from Tiqnia Technology Solutions in Tahta, Sohag.',
        ]);
        $this->migrator->add('videos.per_page', 12);
        $this->migrator->add('videos.show_shorts', true);
        $this->migrator->add('videos.show_subscriber_count', false);
    }
};
