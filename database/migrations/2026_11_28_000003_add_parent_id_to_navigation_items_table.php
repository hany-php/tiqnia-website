<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('navigation_items', static function (Blueprint $table): void {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('location')
                ->constrained('navigation_items')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('navigation_items', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
