<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_item_serials', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('serial_number', 100)->unique();
            $table->unsignedSmallInteger('warranty_months')->default(12);
            $table->date('warranty_starts_at');
            $table->date('warranty_ends_at');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index('warranty_ends_at', 'order_item_serials_ends_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_serials');
    }
};
