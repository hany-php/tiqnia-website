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
        Schema::table('pages', function (Blueprint $table): void {
            $table->unsignedInteger('sort_order')->default(0)->after('published_at');
            $table->index('sort_order');
        });

        DB::table('pages')->orderBy('id')->get()->each(function (object $row, int $index): void {
            DB::table('pages')
                ->where('id', $row->id)
                ->update(['sort_order' => ($index + 1) * 10]);
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropIndex(['sort_order']);
            $table->dropColumn('sort_order');
        });
    }
};
