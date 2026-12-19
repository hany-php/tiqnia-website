<?php

declare(strict_types=1);

use App\Enums\FulfilmentMethod;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\InquirySubmissionService;
use App\Services\OrderPlacementService;
use App\Settings\NotificationSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

it('redacts sensitive mail exception messages from inquiry and order logs while keeping records persisted', function (): void {
    $this->seed(DatabaseSeeder::class);

    $notificationSettings = app(NotificationSettings::class);
    $notificationSettings->recipient_email = 'owner-alerts@example.com';
    $notificationSettings->save();

    $warnings = [];
    Log::listen(static function ($message) use (&$warnings): void {
        $warnings[] = [
            'message' => $message->message,
            'context' => $message->context,
        ];
    });

    Mail::shouldReceive('to')
        ->andThrow(new RuntimeException('Failed authenticating user=smtp-secret@example.com pass=TopSecret! against smtp.example.com:465'));
    Mail::shouldReceive('mailer')
        ->andThrow(new RuntimeException('Failed authenticating user=smtp-secret@example.com pass=TopSecret! against smtp.example.com:465'));

    // 1. InquirySubmissionService must persist inquiry and log only class/code/id.
    $inquiry = app(InquirySubmissionService::class)->submit([
        'name' => 'عميل تجربة',
        'phone' => '01012345678',
        'email' => 'customer-pii@example.com',
        'message' => 'استفسار فني',
        'locale' => 'ar',
    ]);

    expect(Inquiry::query()->whereKey($inquiry->id)->exists())->toBeTrue();

    // 2. OrderPlacementService must persist order and log only class/code/id.
    $category = ProductCategory::query()->create([
        'slug' => 'sec-log-cat-'.uniqid(),
        'name' => ['ar' => 'قسم', 'en' => 'Cat'],
        'is_active' => true,
    ]);
    $product = Product::query()->create([
        'product_category_id' => $category->id,
        'slug' => 'sec-log-prod-'.uniqid(),
        'name' => ['ar' => 'منتج', 'en' => 'Prod'],
        'sale_price' => 25000,
        'stock_quantity' => 5,
        'is_published' => true,
    ]);

    $order = app(OrderPlacementService::class)->place([
        'name' => 'سارة علي',
        'phone' => '01087654321',
        'fulfilment' => FulfilmentMethod::Pickup,
        'locale' => 'ar',
    ], [$product->id => 1]);

    expect(Order::query()->whereKey($order->id)->exists())->toBeTrue()
        ->and($warnings)->not->toBeEmpty();

    $serializedWarnings = json_encode($warnings);
    expect($serializedWarnings)
        ->toContain('RuntimeException')
        ->not->toContain('TopSecret!')
        ->not->toContain('smtp-secret@example.com')
        ->not->toContain('smtp.example.com')
        ->not->toContain('customer-pii@example.com');
});

it('enforces safe default session cookie flags for production and https environments', function (): void {
    $sessionPath = config_path('session.php');
    $prevEnv = [
        'APP_ENV' => getenv('APP_ENV'),
        'APP_URL' => getenv('APP_URL'),
        'SESSION_SECURE_COOKIE' => getenv('SESSION_SECURE_COOKIE'),
    ];

    try {
        putenv('APP_ENV=production');
        putenv('APP_URL=https://tiqniacom.com');
        putenv('SESSION_SECURE_COOKIE');
        unset($_ENV['SESSION_SECURE_COOKIE'], $_SERVER['SESSION_SECURE_COOKIE']);
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'production';
        $_ENV['APP_URL'] = $_SERVER['APP_URL'] = 'https://tiqniacom.com';

        /** @var array<string, mixed> $prodConfig */
        $prodConfig = require $sessionPath;

        expect($prodConfig['secure'])->toBeTrue()
            ->and($prodConfig['http_only'])->toBeTrue()
            ->and($prodConfig['same_site'])->toBe('lax');

        putenv('APP_ENV=local');
        putenv('APP_URL=http://localhost:8080');
        $_ENV['APP_ENV'] = $_SERVER['APP_ENV'] = 'local';
        $_ENV['APP_URL'] = $_SERVER['APP_URL'] = 'http://localhost:8080';

        /** @var array<string, mixed> $localConfig */
        $localConfig = require $sessionPath;

        expect($localConfig['secure'])->toBeFalse();
    } finally {
        foreach ($prevEnv as $key => $val) {
            if ($val === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv($key.'='.$val);
                $_ENV[$key] = $_SERVER[$key] = $val;
            }
        }
    }
});
