<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $table->unsignedInteger('compare_at_price')->nullable()->after('sale_price');
            $table->timestamp('sale_ends_at')->nullable()->after('compare_at_price');
            $table->json('specs')->nullable()->after('description');
            $table->unsignedSmallInteger('warranty_months')->nullable()->after('track_serial');
            $table->unsignedInteger('approved_reviews_count')->default(0)->after('is_featured');
            $table->decimal('approved_reviews_avg', 3, 2)->default(0)->after('approved_reviews_count');
        });
    }

    public function down(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $table->dropColumn([
                'compare_at_price',
                'sale_ends_at',
                'specs',
                'warranty_months',
                'approved_reviews_count',
                'approved_reviews_avg',
            ]);
        });
    }
};
