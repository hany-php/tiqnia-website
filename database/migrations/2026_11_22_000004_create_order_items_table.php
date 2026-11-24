<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target path in repo: database/migrations/2026_11_22_000004_create_order_items_table.php
//
// product_name is a snapshot of the product name (Arabic) at order time,
// so an order never changes when the product is renamed later.
// unit_price is a snapshot of the sale price (piasters) at order time.
// product_id is restrictOnDelete: a product with orders must be
// unpublished, never deleted, so order history stays intact.

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name');
            $table->string('product_slug');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price'); // Piasters, snapshot.
            $table->unsignedInteger('line_total'); // Piasters, unit_price x quantity.
            $table->timestamps();

            $table->index(['order_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
