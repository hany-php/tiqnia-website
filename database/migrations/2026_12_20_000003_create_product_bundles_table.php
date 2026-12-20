<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_bundles', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedInteger('bundle_price');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort_order', 'id'], 'product_bundles_published_sort_index');
        });

        Schema::create('product_bundle_items', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_bundle_id')->constrained('product_bundles')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['product_bundle_id', 'product_id'], 'product_bundle_items_unique');
        });

        Schema::table('order_items', static function (Blueprint $table): void {
            $table->foreignId('product_bundle_id')
                ->nullable()
                ->after('product_id')
                ->constrained('product_bundles')
                ->nullOnDelete();
            $table->string('bundle_name', 200)->nullable()->after('product_bundle_id');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('product_bundle_id');
            $table->dropColumn('bundle_name');
        });

        Schema::dropIfExists('product_bundle_items');
        Schema::dropIfExists('product_bundles');
    }
};
