<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('abandoned_carts', static function (Blueprint $table): void {
            $table->id();
            $table->string('customer_name', 100)->nullable();
            $table->string('contact_phone', 30)->nullable()->index();
            $table->string('contact_email', 150)->nullable()->index();
            $table->json('cart_items'); // product_id => quantity ONLY (never prices).
            $table->json('bundle_items')->nullable(); // bundle_id => quantity ONLY.
            $table->string('locale', 2)->default('ar');
            $table->timestamp('consent_accepted_at');
            $table->timestamp('contacted_at')->nullable();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('abandoned_carts');
    }
};
