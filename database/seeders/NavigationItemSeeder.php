<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use Illuminate\Database\Seeder;

class NavigationItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            // Primary header navigation
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'الرئيسية', 'en' => 'Home'],
                'url' => '/',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 10,
            ],
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'من نحن', 'en' => 'About'],
                'url' => '/about',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 20,
            ],
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'خدماتنا', 'en' => 'Services'],
                'url' => '/services',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 30,
            ],
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'المتجر', 'en' => 'Store'],
                'url' => '/shop',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 35,
            ],
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'أعمالنا', 'en' => 'Portfolio'],
                'url' => '/portfolio',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 40,
            ],
            [
                'location' => NavigationLocation::Header,
                'label' => ['ar' => 'تواصل معنا', 'en' => 'Contact Us'],
                'url' => '/contact',
                'open_in_new_tab' => false,
                'is_cta' => true,
                'is_visible' => true,
                'sort_order' => 50,
            ],

            // Footer: Quick Links
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'الرئيسية', 'en' => 'Home'],
                'url' => '/',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 10,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'عن تقنية', 'en' => 'About Tiqnia'],
                'url' => '/about',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 20,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'المتجر', 'en' => 'Store'],
                'url' => '/shop',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 25,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'نماذج الأعمال', 'en' => 'Portfolio'],
                'url' => '/portfolio',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 30,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'اطلب عرض سعر', 'en' => 'Request a Quote'],
                'url' => '/contact',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 40,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'سياسة الخصوصية', 'en' => 'Privacy Policy'],
                'url' => '/privacy',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 50,
            ],
            [
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'سياسة الاسترجاع والضمان', 'en' => 'Return & Warranty Policy'],
                'url' => '/return-policy',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 55,
            ],

            // Footer: Core Services
            [
                'location' => NavigationLocation::FooterServices,
                'label' => ['ar' => 'التجهيزات والكمبيوتر', 'en' => 'Devices & IT Supply'],
                'url' => '/services/devices',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 10,
            ],
            [
                'location' => NavigationLocation::FooterServices,
                'label' => ['ar' => 'كاميرات المراقبة', 'en' => 'CCTV Surveillance'],
                'url' => '/services/cameras',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 20,
            ],
            [
                'location' => NavigationLocation::FooterServices,
                'label' => ['ar' => 'أنظمة الإنذار والحماية', 'en' => 'Fire & Safety Systems'],
                'url' => '/services/fire-alarm',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 30,
            ],
            [
                'location' => NavigationLocation::FooterServices,
                'label' => ['ar' => 'الحلول البرمجية والمواقع', 'en' => 'Software & Web Systems'],
                'url' => '/services/software',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 40,
            ],
            [
                'location' => NavigationLocation::FooterServices,
                'label' => ['ar' => 'التسويق الرقمي', 'en' => 'Digital Marketing'],
                'url' => '/services/social-media',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 50,
            ],
        ];

        foreach ($items as $item) {
            $location = $item['location']->value;
            $candidateUrls = array_values(array_unique(array_filter([
                $item['url'],
                $item['url'] === '/contact' ? '/#contact' : null,
            ])));

            $matches = NavigationItem::query()
                ->where('location', $location)
                ->orderBy('id')
                ->get()
                ->filter(function (NavigationItem $existing) use ($candidateUrls, $item): bool {
                    if (in_array($existing->url, $candidateUrls, true)) {
                        return true;
                    }

                    return $existing->getTranslation('label', 'ar') === $item['label']['ar']
                        || $existing->getTranslation('label', 'en') === $item['label']['en'];
                })
                ->values();

            /** @var NavigationItem|null $primary */
            $primary = $matches->first();

            if ($primary !== null) {
                $primary->update($item);

                if ($matches->count() > 1) {
                    $duplicateIds = $matches->slice(1)->pluck('id')->all();
                    NavigationItem::query()->whereIn('id', $duplicateIds)->delete();
                }

                continue;
            }

            NavigationItem::query()->create($item);
        }
    }
}
