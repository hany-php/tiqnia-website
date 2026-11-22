<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target path in repo: database/migrations/2026_11_22_000003_create_orders_table.php
// Pattern copied from 2026_11_21_000011_create_inquiries_table.php
// (inquiries store consent_accepted_at the same way).
//
// fulfilment: 'pickup' (from the shop) or 'tahta_delivery' (Tahta delivery).
// status: see App\Enums\OrderStatus (new -> confirmed -> preparing ->
// out_for_delivery -> delivered | cancelled).
// Money: integer piasters. delivery_fee defaults to 0 (free) until Hany
// decides a Tahta delivery fee; the value is editable in StoreSettings.

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->string('reference')->unique(); // e.g. TQ-XXXXXX.
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('delivery_address')->nullable();
            $table->string('fulfilment')->default('pickup');
            $table->string('status')->default('new');
            $table->unsignedInteger('subtotal'); // Piasters.
            $table->unsignedInteger('delivery_fee')->default(0); // Piasters.
            $table->unsignedInteger('total'); // Piasters.
            $table->text('admin_notes')->nullable();
            $table->string('locale', 2)->default('ar');
            $table->timestamp('consent_accepted_at')->nullable();
            // Set once, by OrderPlacementService::cancel(), the first time
            // a cancelled order's stock is restored. Null = stock was
            // never restored. This is the double-cancel guard: cancel()
            // restores only while this column is null.
            $table->timestamp('stock_restored_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['customer_phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
