<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target path in repo: database/migrations/2026_11_22_000002_create_products_table.php
// Pattern copied from 2026_11_21_000008_create_projects_table.php.
//
// Money: integer piasters (see App\Support\Money). No float columns.
// Stock: SIGNED integer — the current inventory file contains 3 items
// with negative stock (21 Nov 2026), so unsigned would reject the import.
// Barcode: NO unique() constraint yet. Verify the full 160-row inventory
// file has no duplicate/blank barcodes before adding one.
// cost_price is admin-only. It must never be exposed in a public DTO,
// Blade view, API response, or sitemap entry (see Product model + tests).

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('slug')->unique();
            $table->string('barcode')->nullable()->index();
            $table->json('name'); // Translatable.
            $table->json('description')->nullable(); // Translatable.
            $table->unsignedInteger('sale_price'); // Piasters (EGP x 100).
            $table->unsignedInteger('cost_price')->nullable(); // Piasters. Admin-only.
            $table->integer('stock_quantity')->default(0);
            $table->string('internal_note')->nullable(); // From the Excel "ملاحظة" column. Admin-only.
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'is_featured', 'sort_order']);
            $table->index(['product_category_id', 'is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
