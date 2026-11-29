<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', static function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'seo_title')) {
                $table->json('seo_title')->nullable()->after('description');
            }

            if (! Schema::hasColumn('products', 'seo_description')) {
                $table->json('seo_description')->nullable()->after('seo_title');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        Schema::table('products', static function (Blueprint $table): void {
            $drop = [];

            if (Schema::hasColumn('products', 'seo_description')) {
                $drop[] = 'seo_description';
            }

            if (Schema::hasColumn('products', 'seo_title')) {
                $drop[] = 'seo_title';
            }

            if ($drop !== []) {
                $table->dropColumn($drop);
            }
        });
    }
};
