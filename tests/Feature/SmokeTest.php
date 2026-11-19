<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\TiqniaConfig;
use Database\Seeders\DatabaseSeeder;

it('renders Arabic RTL root cleanly', function (): void {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('تقنية');
});

it('renders English LTR route cleanly', function (): void {
    $response = $this->get('/en');

    $response->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('Tiqnia');
});

it('responds healthy on /up', function (): void {
    $this->get('/up')->assertOk();
});

it('redirects unauthenticated visitors from /admin to login and serves /admin/login', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
});

it('seeds the initial admin user idempotently via TiqniaConfig', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', TiqniaConfig::adminEmail())->count())->toBe(1);
});
