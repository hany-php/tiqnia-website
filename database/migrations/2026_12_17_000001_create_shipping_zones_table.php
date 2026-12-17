<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_zones', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->json('name');
            $table->json('estimated_delivery')->nullable();
            $table->unsignedInteger('fee')->default(0);
            $table->unsignedInteger('free_shipping_threshold')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('shipping_zone_id')
                ->nullable()
                ->after('fulfilment')
                ->constrained('shipping_zones')
                ->nullOnDelete();
            $table->string('shipping_zone_name', 160)
                ->nullable()
                ->after('shipping_zone_id');
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'tahta',
                'name' => json_encode(['ar' => 'طهطا', 'en' => 'Tahta'], JSON_UNESCAPED_UNICODE),
                'estimated_delivery' => json_encode(['ar' => 'نفس اليوم أو خلال 24 ساعة', 'en' => 'Same day or within 24 hours'], JSON_UNESCAPED_UNICODE),
                'fee' => 0,
                'free_shipping_threshold' => null,
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'sohag-centers',
                'name' => json_encode(['ar' => 'مراكز محافظة سوهاج', 'en' => 'Sohag Governorate Centers'], JSON_UNESCAPED_UNICODE),
                'estimated_delivery' => json_encode(['ar' => '1 – 2 يوم عمل', 'en' => '1–2 business days'], JSON_UNESCAPED_UNICODE),
                'fee' => 5000,
                'free_shipping_threshold' => 200000,
                'is_active' => true,
                'sort_order' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'other-governorates',
                'name' => json_encode(['ar' => 'باقي المحافظات', 'en' => 'Other Governorates'], JSON_UNESCAPED_UNICODE),
                'estimated_delivery' => json_encode(['ar' => '2 – 4 أيام عمل', 'en' => '2–4 business days'], JSON_UNESCAPED_UNICODE),
                'fee' => 9500,
                'free_shipping_threshold' => 500000,
                'is_active' => true,
                'sort_order' => 30,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ];

        DB::table('shipping_zones')->insert($defaults);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('shipping_zone_id');
            $table->dropColumn('shipping_zone_name');
        });

        Schema::dropIfExists('shipping_zones');
    }
};
