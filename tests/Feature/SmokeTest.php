<?php

declare(strict_types=1);

use App\Models\NavigationItem;
use App\Models\User;
use App\Support\TiqniaConfig;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;

it('renders Arabic RTL root cleanly with seeded navigation and shell controls', function (): void {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('تقنية')
        ->assertSee('data-testid="whatsapp-fab"', false)
        ->assertSee('data-testid="mobile-action-bar"', false)
        ->assertDontSee('<meta name="color-scheme"', false);
});

it('renders English LTR route cleanly with seeded navigation', function (): void {
    $this->seed(DatabaseSeeder::class);

    $response = $this->get('/en');

    $response->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('Tiqnia')
        ->assertSee('Services');
});

it('responds healthy on /up', function (): void {
    $this->get('/up')->assertOk();
});

it('redirects unauthenticated visitors from /admin to login and serves /admin/login', function (): void {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk();
});

it('seeds initial admin user and navigation items idempotently', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    expect(User::query()->where('email', TiqniaConfig::adminEmail())->count())->toBe(1)
        ->and(NavigationItem::query()->count())->toBe(14);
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

it('renders allowlisted Google Material Symbols SVGs safely with RTL mirroring only on directional icons', function (): void {
    $arrow = Blade::render('<x-ui.material-icon name="arrow_forward" />');
    $call = Blade::render('<x-ui.material-icon name="call" />');
    $unknown = trim(Blade::render('<x-ui.material-icon name="not_in_allowlist" />'));

    expect($arrow)
        ->toContain('viewBox="0 -960 960 960"')
        ->toContain('aria-hidden="true"')
        ->toContain('rtl:-scale-x-100')
        ->and($call)
        ->toContain('viewBox="0 -960 960 960"')
        ->not->toContain('rtl:-scale-x-100')
        ->and($unknown)->toBe('');
});
