<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_categories', static function (Blueprint $table): void {
            $table->string('placeholder_icon', 40)->nullable()->after('is_active');
        });

        Schema::table('products', static function (Blueprint $table): void {
            $table->string('placeholder_icon', 40)->nullable()->after('is_featured');
        });
    }

    public function down(): void
    {
        Schema::table('products', static function (Blueprint $table): void {
            $table->dropColumn('placeholder_icon');
        });

        Schema::table('product_categories', static function (Blueprint $table): void {
            $table->dropColumn('placeholder_icon');
        });
    }
};
