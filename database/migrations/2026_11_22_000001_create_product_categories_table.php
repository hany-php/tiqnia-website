<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target path in repo: database/migrations/2026_11_22_000001_create_product_categories_table.php
// NOTE: confirm the timestamp prefix against the latest migration at build
// time (last verified: 2026_11_21_000011_create_inquiries_table.php).
// Pattern copied from 2026_11_21_000007_create_project_categories_table.php.

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->json('name'); // Translatable (spatie/laravel-translatable).
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
