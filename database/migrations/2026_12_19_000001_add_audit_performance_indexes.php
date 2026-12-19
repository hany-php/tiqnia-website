<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['created_at', 'status'], 'orders_created_at_status_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->index(['is_published', 'sort_order', 'id'], 'products_published_sort_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_created_at_status_index');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropIndex('products_published_sort_id_index');
        });
    }
};
