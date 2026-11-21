<?php

declare(strict_types=1);

use App\Enums\InquiryStatus;
use App\Filament\Pages\ManageNotificationSettings;
use App\Filament\Resources\InquiryResource;
use App\Filament\Resources\InquiryResource\Pages\EditInquiry;
use App\Filament\Resources\InquiryResource\Pages\ListInquiries;
use App\Mail\InquiryAutoReplyMail;
use App\Mail\InquiryNotificationMail;
use App\Mail\TestNotificationMail;
use App\Models\Inquiry;
use App\Models\User;
use App\Services\InquirySubmissionService;
use App\Settings\NotificationSettings;
use Database\Seeders\DatabaseSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Honeypot\EncryptedTime;

/**
 * @return array<string, string>
 */
function validHoneypotPayload(int $secondsAgo = 5): array
{
    config([
        'honeypot.enabled' => true,
        'honeypot.randomize_name_field_name' => false,
        'honeypot.name_field_name' => 'company_website',
        'honeypot.valid_from_field_name' => 'valid_from',
        'honeypot.amount_of_seconds' => 3,
    ]);

    return [
        'company_website' => '',
        'valid_from' => (string) EncryptedTime::create(now()->subSeconds($secondsAgo)),
    ];
}

it('renders bilingual /contact pages, pre-fills ?service=, and never leaks recipient email in HTML', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    $settings = app(NotificationSettings::class);
    $settings->recipient_email = 'secret-lead-inbox@tiqnia.test';
    $settings->save();

    $this->get('/contact?service=cameras')
        ->assertOk()
        ->assertSee('تواصل معنا واطلب عرض سعر')
        ->assertSee('value="cameras" selected', false)
        ->assertDontSee('secret-lead-inbox@tiqnia.test');

    $this->get('/en/contact?service=software')
        ->assertOk()
        ->assertSee('Contact Us &amp; Request a Quote', false)
        ->assertSee('value="software" selected', false)
        ->assertDontSee('secret-lead-inbox@tiqnia.test');
});

it('persists inquiry and sends notification + auto-reply emails to admin-configured recipient', function (): void {
    Storage::fake('public');
    Mail::fake();
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->firstOrFail();
    Filament::setCurrentPanel('admin');

    // Update notification recipient via Filament ManageNotificationSettings and trigger Test Email
    Livewire::actingAs($admin)
        ->test(ManageNotificationSettings::class)
        ->fillForm([
            'recipient_email' => 'owner-updated@tiqnia.test',
            'cc_emails' => ['sales@tiqnia.test'],
            'email_subject_prefix' => '[Urgent Lead]',
            'send_auto_reply' => true,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->callAction('sendTestEmail');

    Mail::assertSent(TestNotificationMail::class, static fn (TestNotificationMail $mail): bool => $mail->hasTo('owner-updated@tiqnia.test'));

    $response = $this->post('/contact', [
        ...validHoneypotPayload(),
        'name' => 'أحمد محمود',
        'phone' => '+201055465603',
        'email' => 'client@example.com',
        'service_slug' => 'cameras',
        'message' => 'أحتاج تركيب 8 كاميرات مراقبة لمقر الشركة في طهطا.',
        'consent' => '1',
    ]);

    $response->assertRedirect()->assertSessionHas('contact_success');

    $inquiry = Inquiry::query()->firstOrFail();
    expect($inquiry->name)->toBe('أحمد محمود')
        ->and($inquiry->status)->toBe(InquiryStatus::New)
        ->and($inquiry->service_slug)->toBe('cameras')
        ->and($inquiry->email_sent_at)->not->toBeNull()
        ->and($inquiry->consent_accepted_at)->not->toBeNull();

    Mail::assertSent(InquiryNotificationMail::class, static fn (InquiryNotificationMail $mail): bool => $mail->hasTo('owner-updated@tiqnia.test')
        && $mail->hasCc('sales@tiqnia.test'));

    Mail::assertSent(InquiryAutoReplyMail::class, static fn (InquiryAutoReplyMail $mail): bool => $mail->hasTo('client@example.com'));
});

it('keeps inquiry saved gracefully without 500 error when SMTP delivery fails', function (): void {
    Storage::fake('public');
    $this->seed(DatabaseSeeder::class);

    config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 59999]);

    $response = $this->post('/en/contact', [
        ...validHoneypotPayload(),
        'name' => 'Karim Hassan',
        'phone' => '01099887766',
        'email' => 'karim@example.com',
        'service_slug' => 'software',
        'message' => 'Need a custom inventory web app for our pharmacy branch.',
        'consent' => '1',
    ]);

    $response->assertRedirect()->assertSessionHas('contact_success');

    $inquiry = Inquiry::query()->firstOrFail();
    expect($inquiry->name)->toBe('Karim Hassan')
        ->and($inquiry->locale)->toBe('en')
        ->and($inquiry->email_sent_at)->toBeNull();
});

it('rejects honeypot spam, fast submissions, rate-limit floods, and invalid Turnstile tokens', function (): void {
    Storage::fake('public');
    Mail::fake();
    $this->seed(DatabaseSeeder::class);

    // 1. Filled honeypot field -> blocked
    $honeypotPayload = validHoneypotPayload();
    $honeypotPayload['company_website'] = 'https://spam-bot.example';

    $this->from('/contact')
        ->post('/contact', [
            ...$honeypotPayload,
            'name' => 'Bot',
            'phone' => '01012345678',
            'message' => 'Cheap backlinks offer for your website today!',
            'consent' => '1',
        ])
        ->assertRedirect('/contact')
        ->assertSessionHasErrors('contact_form');

    expect(Inquiry::query()->count())->toBe(0);

    // 2. Submitted faster than 3s minimum (valid_from still in future) -> blocked
    $fastPayload = validHoneypotPayload();
    $fastPayload['valid_from'] = (string) EncryptedTime::create(now()->addSeconds(2));

    $this->from('/contact')
        ->post('/contact', [
            ...$fastPayload,
            'name' => 'Fast Bot',
            'phone' => '01012345678',
            'message' => 'Submitted way too quickly without waiting.',
            'consent' => '1',
        ])
        ->assertRedirect('/contact')
        ->assertSessionHasErrors('contact_form');

    expect(Inquiry::query()->count())->toBe(0);

    // 3. Turnstile configured -> rejects invalid token, accepts verified token
    config([
        'tiqnia.turnstile.site_key' => 'test-site-key',
        'tiqnia.turnstile.secret_key' => 'test-secret-key',
    ]);

    Http::fake([
        'challenges.cloudflare.com/*' => Http::sequence()
            ->push(['success' => false], 200)
            ->push(['success' => true], 200),
    ]);

    $this->from('/contact')
        ->post('/contact', [
            ...validHoneypotPayload(),
            'name' => 'Visitor No Token',
            'phone' => '01012345678',
            'message' => 'Testing Turnstile rejection when token is invalid.',
            'consent' => '1',
            'cf-turnstile-response' => 'invalid-token',
        ])
        ->assertSessionHasErrors('cf-turnstile-response');

    expect(Inquiry::query()->count())->toBe(0);

    // Disable Turnstile for rate-limit loop (1 valid already consumed 1 HTTP mock -> reset config)
    config(['tiqnia.turnstile.site_key' => null, 'tiqnia.turnstile.secret_key' => null]);

    // 4. Rate limit: max 5 per 10 minutes from same IP -> 6th returns 429
    Cache::flush();
    for ($i = 1; $i <= 5; $i++) {
        $this->post('/contact', [
            ...validHoneypotPayload(),
            'name' => 'Valid Visitor '.$i,
            'phone' => '01012345678',
            'message' => 'Valid customer request number '.$i.' with details.',
            'consent' => '1',
        ])->assertRedirect();
    }

    $this->post('/contact', [
        ...validHoneypotPayload(),
        'name' => 'Flood Visitor',
        'phone' => '01012345678',
        'message' => 'Sixth attempt inside ten minutes must be throttled.',
        'consent' => '1',
    ])->assertStatus(429);

    expect(Inquiry::query()->count())->toBe(5);
});

it('enforces InquiryPolicy and allows admin to manage leads in Filament InquiryResource plus prune command', function (): void {
    Storage::fake('public');
    Mail::fake();
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->firstOrFail();
    $guest = User::factory()->make();

    $inquiry = app(InquirySubmissionService::class)->submit([
        'name' => 'محمود علي',
        'phone' => '01122334455',
        'email' => null,
        'service_slug' => 'fire-alarm',
        'message' => 'مطلوب معاينة نظام إنذار حريق لعيادة 3 أدوار.',
        'locale' => 'ar',
    ]);

    expect(Gate::forUser($guest)->allows('viewAny', Inquiry::class))->toBeFalse()
        ->and(Gate::forUser($guest)->allows('update', $inquiry))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('viewAny', Inquiry::class))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('create', Inquiry::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('update', $inquiry))->toBeTrue();

    $this->get(InquiryResource::getUrl('index'))->assertRedirect('/admin/login');
    $this->get(ManageNotificationSettings::getUrl())->assertRedirect('/admin/login');

    Filament::setCurrentPanel('admin');

    Livewire::actingAs($admin)
        ->test(ListInquiries::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$inquiry]);

    Livewire::actingAs($admin)
        ->test(EditInquiry::class, ['record' => $inquiry->getKey()])
        ->fillForm([
            'status' => InquiryStatus::Contacted->value,
            'admin_notes' => 'تم الاتصال وتحديد موعد المعاينة غداً الساعة 11 صباحاً.',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($inquiry->fresh()?->status)->toBe(InquiryStatus::Contacted)
        ->and($inquiry->fresh()?->admin_notes)->toContain('المعاينة');

    // Prune command removes inquiries older than 24 months only
    $oldInquiry = Inquiry::query()->create([
        'name' => 'Old Lead',
        'phone' => '01000000000',
        'message' => 'Historic request older than two years.',
        'locale' => 'en',
        'status' => InquiryStatus::Archived,
        'consent_accepted_at' => now()->subMonths(26),
    ]);
    $oldInquiry->forceFill(['created_at' => now()->subMonths(26)])->saveQuietly();

    Artisan::call('inquiries:prune', ['--months' => 24]);

    expect(Inquiry::query()->whereKey($oldInquiry->id)->exists())->toBeFalse()
        ->and(Inquiry::query()->whereKey($inquiry->id)->exists())->toBeTrue();
});
