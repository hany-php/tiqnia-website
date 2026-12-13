<?php

declare(strict_types=1);

use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Only run on already-seeded dev/production databases so fresh test
        // runs stay deterministic and defer to DatabaseSeeder.
        if (! Page::query()->where('slug', 'home')->exists()) {
            return;
        }

        if (! Page::query()->where('slug', 'return-policy')->exists()) {
            Page::query()->create(array_merge(
                ['slug' => 'return-policy'],
                PageSeeder::returnPolicyPageAttributes(),
            ));
        }

        $hasFooterQuick = NavigationItem::query()
            ->where('location', NavigationLocation::FooterQuick->value)
            ->exists();

        $hasReturnPolicyNav = NavigationItem::query()
            ->where('location', NavigationLocation::FooterQuick->value)
            ->where('url', '/return-policy')
            ->exists();

        if ($hasFooterQuick && ! $hasReturnPolicyNav) {
            NavigationItem::query()->create([
                'location' => NavigationLocation::FooterQuick,
                'label' => ['ar' => 'سياسة الاسترجاع والضمان', 'en' => 'Return & Warranty Policy'],
                'url' => '/return-policy',
                'open_in_new_tab' => false,
                'is_cta' => false,
                'is_visible' => true,
                'sort_order' => 55,
            ]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: never delete owner-editable CMS content on rollback.
    }
};
