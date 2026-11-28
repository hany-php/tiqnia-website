<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_blocks', static function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->json('name');
            $table->string('layout', 40)->default('text_only');
            $table->json('eyebrow')->nullable();
            $table->json('heading')->nullable();
            $table->json('subheading')->nullable();
            $table->json('body')->nullable();
            $table->json('cta_label')->nullable();
            $table->string('cta_url', 255)->nullable();
            $table->json('secondary_cta_label')->nullable();
            $table->string('secondary_cta_url', 255)->nullable();
            $table->json('items')->nullable();
            $table->string('image', 255)->nullable();
            $table->string('default_background', 30)->default('default');
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_blocks');
    }
};
