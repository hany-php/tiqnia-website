<?php

declare(strict_types=1);

use App\Models\User;
use App\Support\TiqniaConfig;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Auth;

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

it('runs tests against isolated in-memory SQLite instead of dev database', function (): void {
    expect(config('app.env'))->toBe('testing')
        ->and(config('database.connections.sqlite.database'))->toBe(':memory:');
});

it('allows the seeded admin user to authenticate and access /admin', function (): void {
    $this->seed(DatabaseSeeder::class);

    $authenticated = Auth::attempt([
        'email' => TiqniaConfig::adminEmail(),
        'password' => TiqniaConfig::adminPassword(),
    ]);

    expect($authenticated)->toBeTrue();

    $this->get('/admin')->assertOk();
});
