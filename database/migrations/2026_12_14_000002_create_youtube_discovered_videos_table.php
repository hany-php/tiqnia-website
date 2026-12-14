<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_discovered_videos', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('channel_id')
                ->constrained('youtube_channels')
                ->cascadeOnDelete();
            $table->string('youtube_video_id', 11)->unique();
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('thumbnail_url', 500)->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_short')->default(false)->index();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('discovered_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_discovered_videos');
    }
};
