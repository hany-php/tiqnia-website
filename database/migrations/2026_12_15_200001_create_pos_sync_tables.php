<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', static function (Blueprint $table): void {
            $table->timestamp('pos_deducted_at')
                ->nullable()
                ->after('customer_archived_at')
                ->index();
        });

        Schema::create('pos_stock_movements', static function (Blueprint $table): void {
            $table->id();
            $table->string('external_movement_id', 100)->unique();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('barcode', 100)->index();
            $table->integer('delta');
            $table->integer('before_qty');
            $table->integer('after_qty');
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('pos_sync_logs', static function (Blueprint $table): void {
            $table->id();
            $table->string('mode', 32)->index();
            $table->string('source_ip_hash', 64);
            $table->string('status', 20)->index();
            $table->unsignedInteger('total_items')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('unmatched_count')->default(0);
            $table->json('unmatched_barcodes_sample')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_sync_logs');
        Schema::dropIfExists('pos_stock_movements');

        Schema::table('orders', static function (Blueprint $table): void {
            $table->dropColumn('pos_deducted_at');
        });
    }
};
