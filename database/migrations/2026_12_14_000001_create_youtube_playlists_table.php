<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_playlists', static function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->boolean('is_published')->default(true)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('youtube_playlist_video', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('playlist_id')
                ->constrained('youtube_playlists')
                ->cascadeOnDelete();
            $table->foreignId('video_id')
                ->constrained('youtube_videos')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamps();

            $table->unique(['playlist_id', 'video_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_playlist_video');
        Schema::dropIfExists('youtube_playlists');
    }
};
