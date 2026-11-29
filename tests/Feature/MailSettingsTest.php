<?php

declare(strict_types=1);

use App\Filament\Pages\ManageNotificationSettings;
use App\Mail\TestNotificationMail;
use App\Models\User;
use App\Services\MailConfigManager;
use App\Settings\NotificationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('saves encrypted SMTP settings in Filament, preserves password on blank re-save, and applies runtime mail config', function (): void {
    Mail::fake();
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    Livewire::actingAs($admin)
        ->test(ManageNotificationSettings::class)
        ->fillForm([
            'smtp_enabled' => true,
            'smtp_host' => 'smtp.tiqnia.test',
            'smtp_port' => 465,
            'smtp_encryption' => 'ssl',
            'smtp_username' => 'noreply@tiqnia.test',
            'smtp_password' => 'super-secret-smtp-pass',
            'mail_from_address' => 'no-reply@tiqnia.test',
            'mail_from_name' => 'Tiqnia Mailer',
            'recipient_email' => 'owner@tiqnia.test',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    // Password must be encrypted at rest in the settings table (never stored in plaintext)
    $rawPayload = (string) DB::table('settings')
        ->where('group', 'notifications')
        ->where('name', 'smtp_password')
        ->value('payload');

    expect($rawPayload)->not->toContain('super-secret-smtp-pass');

    app()->forgetInstance(NotificationSettings::class);
    $settings = app(NotificationSettings::class);

    expect($settings->smtp_enabled)->toBeTrue()
        ->and($settings->smtp_host)->toBe('smtp.tiqnia.test')
        ->and($settings->smtp_port)->toBe(465)
        ->and($settings->smtp_encryption)->toBe('ssl')
        ->and($settings->smtp_username)->toBe('noreply@tiqnia.test')
        ->and($settings->smtp_password)->toBe('super-secret-smtp-pass')
        ->and($settings->mail_from_address)->toBe('no-reply@tiqnia.test')
        ->and($settings->mail_from_name)->toBe('Tiqnia Mailer');

    // Runtime Laravel mail config should reflect the saved SMTP configuration
    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('smtp.tiqnia.test')
        ->and(config('mail.mailers.smtp.port'))->toBe(465)
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtps')
        ->and(config('mail.mailers.smtp.username'))->toBe('noreply@tiqnia.test')
        ->and(config('mail.mailers.smtp.password'))->toBe('super-secret-smtp-pass')
        ->and(config('mail.from.address'))->toBe('no-reply@tiqnia.test')
        ->and(config('mail.from.name'))->toBe('Tiqnia Mailer');

    // Reloading the form must NOT expose the decrypted password, and saving with blank password keeps the saved one
    Livewire::actingAs($admin)
        ->test(ManageNotificationSettings::class)
        ->assertFormSet(['smtp_password' => ''])
        ->fillForm([
            'smtp_port' => 587,
            'smtp_encryption' => 'tls',
            'smtp_password' => '',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction('sendTestEmail', data: [
            'test_recipient_email' => 'custom-inbox@tiqnia.test',
        ]);

    app()->forgetInstance(NotificationSettings::class);
    $settings = app(NotificationSettings::class);
    expect($settings->smtp_port)->toBe(587)
        ->and($settings->smtp_encryption)->toBe('tls')
        ->and($settings->smtp_password)->toBe('super-secret-smtp-pass')
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.port'))->toBe(587);

    Mail::assertSent(TestNotificationMail::class, static fn (TestNotificationMail $mail): bool => $mail->hasTo('custom-inbox@tiqnia.test'));
});

it('leaves default mail config untouched when SMTP toggle is disabled', function (): void {
    $this->seed(DatabaseSeeder::class);

    config(['mail.default' => 'log', 'mail.mailers.smtp.host' => '127.0.0.1']);

    $applied = app(MailConfigManager::class)->apply();

    expect($applied)->toBeFalse()
        ->and(config('mail.default'))->toBe('log')
        ->and(config('mail.mailers.smtp.host'))->toBe('127.0.0.1');
});
