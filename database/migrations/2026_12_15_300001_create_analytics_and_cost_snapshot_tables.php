<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', static function (Blueprint $table): void {
            $table->unsignedInteger('unit_cost_snapshot')
                ->nullable()
                ->after('unit_price');
        });

        Schema::create('analytics_daily_traffic', static function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('locale', 5);
            $table->string('device_type', 12);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('unique_visitors_count')->default(0);

            $table->unique(['date', 'locale', 'device_type']);
        });

        Schema::create('analytics_daily_pages', static function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('entity_type', 20)->index();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('path', 200);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('unique_visitors_count')->default(0);

            $table->unique(['date', 'path']);
            $table->index(['date', 'entity_type']);
        });

        Schema::create('analytics_daily_referrers', static function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('source_category', 20)->index();
            $table->string('source_host', 120);
            $table->unsignedInteger('visits_count')->default(0);

            $table->unique(['date', 'source_host']);
        });

        Schema::create('analytics_daily_events', static function (Blueprint $table): void {
            $table->id();
            $table->date('date');
            $table->string('event_name', 40);
            $table->string('locale', 5);
            $table->unsignedInteger('events_count')->default(0);

            $table->unique(['date', 'event_name', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_daily_events');
        Schema::dropIfExists('analytics_daily_referrers');
        Schema::dropIfExists('analytics_daily_pages');
        Schema::dropIfExists('analytics_daily_traffic');

        Schema::table('order_items', static function (Blueprint $table): void {
            $table->dropColumn('unit_cost_snapshot');
        });
    }
};
