<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\TiqniaConfig;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::query()->firstOrCreate(
            ['email' => TiqniaConfig::adminEmail()],
            [
                'name' => TiqniaConfig::adminName(),
                'password' => TiqniaConfig::adminPassword(),
                'email_verified_at' => now(),
                'is_active' => true,
                'is_super_admin' => true,
                'permissions' => [],
            ],
        );

        if (! $admin->is_super_admin || ! $admin->is_active) {
            $admin->forceFill([
                'is_active' => true,
                'is_super_admin' => true,
            ])->save();
        }

        $this->call([
            NavigationItemSeeder::class,
            PageSeeder::class,
            CatalogSeeder::class,
            ShippingZoneSeeder::class,
        ]);
    }
}
