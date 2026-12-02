<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_channels', function (Blueprint $table): void {
            $table->id();
            $table->string('youtube_channel_id', 24)->unique();
            $table->string('handle', 64)->nullable();
            $table->string('url', 255);
            $table->string('slug', 120)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->string('uploads_playlist_id', 40)->nullable();
            $table->unsignedBigInteger('subscriber_count')->nullable();
            $table->unsignedBigInteger('video_count')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_channels');
    }
};
