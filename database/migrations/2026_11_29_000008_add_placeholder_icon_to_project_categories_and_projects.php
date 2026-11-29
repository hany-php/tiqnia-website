<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('project_categories', 'placeholder_icon')) {
            Schema::table('project_categories', static function (Blueprint $table): void {
                $table->string('placeholder_icon', 64)->nullable()->after('slug');
            });
        }

        if (! Schema::hasColumn('projects', 'placeholder_icon')) {
            Schema::table('projects', static function (Blueprint $table): void {
                $table->string('placeholder_icon', 64)->nullable()->after('slug');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('project_categories', 'placeholder_icon')) {
            Schema::table('project_categories', static function (Blueprint $table): void {
                $table->dropColumn('placeholder_icon');
            });
        }

        if (Schema::hasColumn('projects', 'placeholder_icon')) {
            Schema::table('projects', static function (Blueprint $table): void {
                $table->dropColumn('placeholder_icon');
            });
        }
    }
};
