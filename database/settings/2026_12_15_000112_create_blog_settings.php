<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('blog.enabled', true);
        $this->migrator->add('blog.per_page', 9);
        $this->migrator->add('blog.show_author_name', false);
        $this->migrator->add('blog.show_toc', true);
        $this->migrator->add('blog.show_reading_time', true);
        $this->migrator->add('blog.index_seo_title', [
            'ar' => 'المدونة التقنية والشروحات | تقنية',
            'en' => 'Tech Blog & Tutorials | Tiqnia',
        ]);
        $this->migrator->add('blog.index_seo_description', [
            'ar' => 'مقالات وشروحات عملية في كاميرات المراقبة، أنظمة إنذار الحريق، الشبكات، وصيانة الكمبيوتر من فريق تقنية.',
            'en' => 'Practical tutorials and guides on CCTV, fire alarm systems, networking, and computer hardware from Tiqnia.',
        ]);
    }
};
