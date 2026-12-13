<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('exposes optional per-admin TOTP 2FA on /admin/profile without forcing existing admins', function (): void {
    $admin = User::factory()->create([
        'is_active' => true,
        'is_super_admin' => true,
    ]);

    $panel = Filament::getPanel('admin');

    expect($panel->hasMultiFactorAuthentication())->toBeTrue()
        ->and($panel->isMultiFactorAuthenticationRequired())->toBeFalse()
        ->and($panel->hasProfile())->toBeTrue();

    // Existing admin without 2FA enabled can still access /admin directly (optional per user).
    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();

    // Admin can open their profile page to configure TOTP 2FA & recovery codes.
    $this->actingAs($admin)
        ->get('/admin/profile')
        ->assertOk();
});

it('stores TOTP secrets and recovery codes encrypted at rest, hides them from arrays, and verifies codes', function (): void {
    $admin = User::factory()->create([
        'is_active' => true,
        'is_super_admin' => false,
    ]);

    /** @var AppAuthentication $provider */
    $provider = app(AppAuthentication::class)->recoverable();

    expect($provider->isEnabled($admin))->toBeFalse();

    $secret = $provider->generateSecret();
    $plainRecoveryCodes = ['ABCD-1234', 'EFGH-5678'];
    $hashedRecoveryCodes = array_map(
        static fn (string $code): string => Hash::make($code),
        $plainRecoveryCodes,
    );

    $admin->saveAppAuthenticationSecret($secret);
    $admin->saveAppAuthenticationRecoveryCodes($hashedRecoveryCodes);
    $admin->refresh();

    // Stored encrypted in SQLite (raw column value must never equal plaintext secret).
    $rawRow = DB::table('users')->where('id', $admin->id)->first();
    expect($rawRow)->not->toBeNull()
        ->and((string) $rawRow->app_authentication_secret)->not->toBe($secret)
        ->and((string) $rawRow->app_authentication_recovery_codes)->not->toContain('ABCD-1234');

    // Hidden from model array/JSON serialization.
    $serialized = $admin->toArray();
    expect($serialized)
        ->not->toHaveKey('app_authentication_secret')
        ->not->toHaveKey('app_authentication_recovery_codes');

    // Decrypted round-trip & TOTP verification works cleanly.
    expect($provider->isEnabled($admin))->toBeTrue()
        ->and($admin->getAppAuthenticationSecret())->toBe($secret)
        ->and($provider->verifyCode('000000', $secret))->toBeFalse();

    // Recovery code verifies and is consumed (single-use).
    expect($provider->verifyRecoveryCode('ABCD-1234', $admin))->toBeTrue();
    $admin->refresh();
    expect($provider->verifyRecoveryCode('ABCD-1234', $admin))->toBeFalse()
        ->and($provider->verifyRecoveryCode('EFGH-5678', $admin))->toBeTrue();
});

it('blocks inactive users from accessing /admin/profile', function (): void {
    $inactive = User::factory()->create([
        'is_active' => false,
        'is_super_admin' => false,
    ]);

    $this->actingAs($inactive)
        ->get('/admin/profile')
        ->assertForbidden();
});
