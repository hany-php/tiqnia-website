<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_videos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')
                ->nullable()
                ->constrained('youtube_channels')
                ->cascadeOnDelete();
            $table->string('youtube_video_id', 11)->unique();
            $table->string('youtube_url', 255);
            $table->string('slug', 140)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_short')->default(false);
            $table->boolean('is_published')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();

            $table->index(['channel_id', 'is_published', 'published_at']);
            $table->index(['is_published', 'is_featured', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_videos');
    }
};
