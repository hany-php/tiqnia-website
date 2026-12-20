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
            $table->timestamp('delivered_at')->nullable()->after('shipped_at');
            $table->timestamp('review_requested_at')->nullable()->after('delivered_at');
        });

        Schema::create('order_returns', static function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('status', 20)->default('requested')->index();
            $table->string('reason', 120);
            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->unsignedInteger('refund_amount')->default(0); // Piasters.
            $table->timestamp('stock_restored_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status'], 'order_returns_order_status_index');
        });

        Schema::create('order_return_items', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_return_id')->constrained('order_returns')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 200);
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price_snapshot');
            $table->unsignedInteger('unit_cost_snapshot')->nullable();
            $table->unsignedInteger('line_refund');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_return_items');
        Schema::dropIfExists('order_returns');

        Schema::table('orders', static function (Blueprint $table): void {
            $table->dropColumn(['delivered_at', 'review_requested_at']);
        });
    }
};
