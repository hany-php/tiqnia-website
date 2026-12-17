<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $zones = [
            [
                'slug' => 'tahta',
                'name' => ['ar' => 'طهطا', 'en' => 'Tahta'],
                'estimated_delivery' => ['ar' => 'نفس اليوم أو خلال 24 ساعة', 'en' => 'Same day or within 24 hours'],
                'fee' => 0,
                'free_shipping_threshold' => null,
                'is_active' => true,
                'sort_order' => 10,
            ],
            [
                'slug' => 'sohag-centers',
                'name' => ['ar' => 'مراكز محافظة سوهاج', 'en' => 'Sohag Governorate Centers'],
                'estimated_delivery' => ['ar' => '1 – 2 يوم عمل', 'en' => '1–2 business days'],
                'fee' => 5000,
                'free_shipping_threshold' => 200000,
                'is_active' => true,
                'sort_order' => 20,
            ],
            [
                'slug' => 'other-governorates',
                'name' => ['ar' => 'باقي المحافظات', 'en' => 'Other Governorates'],
                'estimated_delivery' => ['ar' => '2 – 4 أيام عمل', 'en' => '2–4 business days'],
                'fee' => 9500,
                'free_shipping_threshold' => 500000,
                'is_active' => true,
                'sort_order' => 30,
            ],
        ];

        foreach ($zones as $zone) {
            ShippingZone::query()->firstOrCreate(
                ['slug' => $zone['slug']],
                $zone,
            );
        }
    }
}
