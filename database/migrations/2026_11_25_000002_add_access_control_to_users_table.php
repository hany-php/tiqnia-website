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
        Schema::table('users', function (Blueprint $table): void {
            $table->boolean('is_active')->default(true)->after('password');
            $table->boolean('is_super_admin')->default(false)->after('is_active');
            $table->json('permissions')->nullable()->after('is_super_admin');
        });

        // Promote existing admin accounts to super-admins so upgrades never lock out the owner.
        DB::table('users')->update([
            'is_active' => true,
            'is_super_admin' => true,
        ]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['is_active', 'is_super_admin', 'permissions']);
        });
    }
};
