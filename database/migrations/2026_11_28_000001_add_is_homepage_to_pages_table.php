<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', static function (Blueprint $table): void {
            $table->boolean('is_homepage')->default(false)->after('is_system');
            $table->index('is_homepage');
        });

        DB::table('pages')
            ->where('slug', 'home')
            ->update(['is_homepage' => true]);
    }

    public function down(): void
    {
        Schema::table('pages', static function (Blueprint $table): void {
            $table->dropIndex(['is_homepage']);
            $table->dropColumn('is_homepage');
        });
    }
};
