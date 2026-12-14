<?php

declare(strict_types=1);

use App\Enums\NavigationLocation;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

it('returns permanent 301 redirects for all 5 legacy html routes and trailing slashes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $htmlRedirects = [
        '/index.html' => '/',
        '/about.html' => '/about',
        '/services.html' => '/services',
        '/portfolio.html' => '/portfolio',
        '/contact.html' => '/contact',
        '/en/index.html' => '/en',
        '/en/about.html' => '/en/about',
        '/en/services.html' => '/en/services',
        '/en/portfolio.html' => '/en/portfolio',
        '/en/contact.html' => '/en/contact',
    ];

    foreach ($htmlRedirects as $source => $destination) {
        $this->get($source)
            ->assertStatus(301)
            ->assertRedirect($destination);
    }

    // Trailing slash normalization tested via raw Request (Laravel's $this->get() trims trailing slashes pre-dispatch)
    $trailingSlashCases = [
        '/about/' => '/about',
        '/en/' => '/en',
        '/services/cameras/' => '/services/cameras',
        '/portfolio/?category=security-cameras' => '/portfolio?category=security-cameras',
    ];

    /** @var Kernel $kernel */
    $kernel = app(Kernel::class);

    foreach ($trailingSlashCases as $source => $destination) {
        $response = $kernel->handle(Request::create($source, 'GET'));
        expect($response->getStatusCode())->toBe(301)
            ->and($response->headers->get('Location'))->toEndWith($destination);
    }
});

it('renders SEO meta tags, canonical, hreflang, Open Graph, and valid JSON-LD across all public routes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $routes = [
        '/',
        '/en',
        '/about',
        '/en/about',
        '/privacy',
        '/en/privacy',
        '/services',
        '/en/services',
        '/services/cameras',
        '/en/services/cameras',
        '/portfolio',
        '/en/portfolio',
        '/portfolio/retail-cctv-network',
        '/en/portfolio/retail-cctv-network',
        '/contact',
        '/en/contact',
    ];

    foreach ($routes as $route) {
        $response = $this->get($route);
        $response->assertOk();

        $html = $response->getContent();
        expect($html)->toBeString();

        // Exactly one <h1>
        preg_match_all('/<h1\b/i', $html, $h1Matches);
        expect(count($h1Matches[0]))->toBe(1, "Route {$route} must contain exactly one <h1>");

        // Core meta tags & hreflang
        expect($html)
            ->toContain('<title>')
            ->toContain('<meta name="description"')
            ->toContain('<link rel="canonical"')
            ->toContain('rel="alternate" hreflang="ar"')
            ->toContain('rel="alternate" hreflang="en"')
            ->toContain('rel="alternate" hreflang="x-default"')
            ->toContain('property="og:image"')
            ->toContain('name="twitter:card"')
            ->toContain('type="application/ld+json"');

        // Every JSON-LD block must decode cleanly and contain LocalBusiness
        preg_match_all('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $jsonLdMatches);
        expect(count($jsonLdMatches[1]))->toBeGreaterThanOrEqual(1);

        $types = [];
        foreach ($jsonLdMatches[1] as $rawJson) {
            $decoded = json_decode($rawJson, true);
            expect($decoded)->toBeArray("Invalid JSON-LD on {$route}");
            $type = $decoded['@type'] ?? null;
            if (is_array($type)) {
                foreach ($type as $item) {
                    $types[] = $item;
                }
            } elseif (is_string($type)) {
                $types[] = $type;
            }
        }

        expect($types)->toContain('LocalBusiness');

        if (str_contains($route, '/services/cameras')) {
            expect($types)->toContain('Service')
                ->and($types)->toContain('BreadcrumbList')
                ->and($types)->toContain('FAQPage');
        }

        if ($route === '/' || $route === '/contact' || $route === '/en/contact') {
            expect($types)->toContain('FAQPage');
        }
    }
});

it('serves valid bilingual sitemap.xml excluding admin and unpublished drafts and invalidates cache on save', function (): void {
    $this->seed(DatabaseSeeder::class);

    $draftPage = Page::query()->create([
        'slug' => 'secret-draft-page',
        'title' => ['ar' => 'مسودة سرية', 'en' => 'Secret Draft'],
        'is_system' => false,
        'is_published' => false,
        'sections' => ['ar' => [], 'en' => []],
    ]);

    $draftService = Service::query()->create([
        'slug' => 'unpublished-service',
        'title' => ['ar' => 'خدمة مخفية', 'en' => 'Unpublished Service'],
        'short_description' => ['ar' => 'وصف', 'en' => 'Desc'],
        'full_description' => ['ar' => 'تفاصيل', 'en' => 'Full'],
        'icon' => 'devices',
        'is_published' => false,
        'sort_order' => 99,
    ]);

    $category = ProjectCategory::query()->firstOrFail();
    $draftProject = Project::query()->create([
        'project_category_id' => $category->id,
        'slug' => 'unpublished-project',
        'title' => ['ar' => 'مشروع مخفي', 'en' => 'Unpublished Project'],
        'summary' => ['ar' => 'ملخص', 'en' => 'Summary'],
        'is_sample' => false,
        'is_featured' => false,
        'is_published' => false,
        'sort_order' => 99,
    ]);

    $response = $this->get('/sitemap.xml');
    $response->assertOk();
    expect((string) $response->headers->get('Content-Type'))->toContain('application/xml')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('public')
        ->and($response->headers->getCookies())->toBe([]);

    $xml = $response->getContent();
    expect($xml)
        ->toContain('hreflang="ar"')
        ->toContain('hreflang="en"')
        ->toContain('hreflang="x-default"')
        ->toContain('/services/cameras')
        ->toContain('/en/services/cameras')
        ->toContain('/portfolio/retail-cctv-network')
        ->toContain('/privacy')
        ->toContain('/en/privacy')
        ->not->toContain('/admin')
        ->not->toContain('/livewire')
        ->not->toContain($draftPage->slug)
        ->not->toContain($draftService->slug)
        ->not->toContain($draftProject->slug);

    $parsed = @simplexml_load_string($xml);
    expect($parsed)->not->toBeFalse();

    // Publishing the draft page must automatically bust the sitemap cache
    $draftPage->update(['is_published' => true]);
    $refreshedXml = $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($refreshedXml)->toContain('/secret-draft-page');
});

it('serves robots.txt blocking admin and livewire and pointing to sitemap', function (): void {
    $response = $this->get('/robots.txt');
    $response->assertOk();

    expect((string) $response->headers->get('Content-Type'))->toContain('text/plain')
        ->and((string) $response->headers->get('Cache-Control'))->toContain('public')
        ->and($response->headers->getCookies())->toBe([])
        ->and($response->getContent())
        ->toContain('User-agent: *')
        ->toContain('Disallow: /admin')
        ->toContain('Disallow: /livewire')
        ->toContain('Sitemap:')
        ->toContain('/sitemap.xml');
});

it('renders PDPL Law 151/2020 privacy policy in both locales and links it from footer and contact form', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->get('/privacy')
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('151')
        ->assertSee('24');

    $this->get('/en/privacy')
        ->assertOk()
        ->assertSee('dir="ltr"', false)
        ->assertSee('151')
        ->assertSee('24');

    $this->get('/contact')
        ->assertOk()
        ->assertSee('href="/privacy"', false)
        ->assertSee('data-testid="contact-privacy-link"', false);

    $this->get('/en/contact')
        ->assertOk()
        ->assertSee('href="/en/privacy"', false)
        ->assertSee('data-testid="contact-privacy-link"', false);
});

it('renders custom bilingual 404 pages with noindex headers', function (): void {
    $this->seed(DatabaseSeeder::class);

    $ar404 = $this->get('/missing-arabic-route');
    $ar404->assertNotFound()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee(__('ui.error_404_title', locale: 'ar'));

    $en404 = $this->get('/en/missing-english-route');
    $en404->assertNotFound()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('lang="en"', false)
        ->assertSee('dir="ltr"', false)
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee(__('ui.error_404_title', locale: 'en'));
});

it('emits required HTTP security headers on public and admin routes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $public = $this->get('/');
    $public->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'geolocation=(), microphone=(), camera=()')
        ->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');

    expect((string) $public->headers->get('Content-Security-Policy'))
        ->toContain("default-src 'self'")
        ->toContain("object-src 'none'")
        ->toContain("frame-ancestors 'self'");

    $admin = $this->get('/admin/login');
    $admin->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    $httpsResponse = $this->withServerVariables([
        'REMOTE_ADDR' => '172.18.0.4',
        'HTTP_X_FORWARDED_PROTO' => 'https',
        'HTTP_X_FORWARDED_HOST' => 'tiqniacom.com',
        'HTTP_X_FORWARDED_PORT' => '443',
    ])->get('/');

    $httpsResponse->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
});

it('serves warm public pages with zero database queries and invalidates cache on content changes', function (): void {
    $this->seed(DatabaseSeeder::class);

    $routes = ['/', '/about', '/privacy', '/services', '/services/cameras', '/portfolio', '/portfolio/retail-cctv-network', '/contact'];

    foreach ($routes as $route) {
        // Warm cache
        $this->get($route)->assertOk();

        // Measure SQL queries on second (warm) hit
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($route)->assertOk();
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        expect($queries)->toBe([], "Expected 0 SQL queries on warm cached hit for {$route}");
    }

    // Modifying a published page must immediately invalidate the cache
    $about = Page::query()->where('slug', 'about')->firstOrFail();
    $about->update(['title' => ['ar' => 'من نحن المحدّثة', 'en' => 'About Updated']]);

    $this->get('/en/about')
        ->assertOk()
        ->assertSee('About Updated');
});

it('persists page and catalog caches cleanly across the file cache store with serializable_classes disabled', function (): void {
    $this->seed(DatabaseSeeder::class);

    config()->set('cache.default', 'file');
    config()->set('cache.serializable_classes', false);
    Cache::setDefaultDriver('file');
    Cache::flush();

    foreach (['/', '/about', '/privacy', '/services', '/services/cameras', '/portfolio', '/portfolio/retail-cctv-network', '/contact'] as $route) {
        // First hit populates file cache; second hit deserializes from disk
        $this->get($route)->assertOk();
        $this->get($route)->assertOk();
    }
});

it('keeps all public Blade views free of Alpine eval directives and inline JS event handlers under strict CSP', function (): void {
    $viewsRoot = resource_path('views');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));
    $violations = [];

    $forbiddenPattern = '/\b(?:x-data|x-show|x-if|x-text|x-bind|x-on|x-init|x-model|x-cloak|onclick|onchange|onsubmit|onload|onerror)\s*=|@click(?:\.[a-z]+)?\b/i';

    /** @var SplFileInfo $file */
    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $relativePath = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsRoot) + 1));

        // Admin / Filament views intentionally run under the admin CSP where Livewire/Alpine eval is permitted.
        if (str_starts_with($relativePath, 'filament/')) {
            continue;
        }

        $contents = (string) file_get_contents($file->getPathname());
        if (preg_match($forbiddenPattern, $contents, $match) === 1) {
            $violations[] = "{$relativePath}: matched [{$match[0]}]";
        }
    }

    expect($violations)->toBe([]);
});

it('renders countdown_timer widget and placeholder "#" navigation links using CSP-safe data attributes', function (): void {
    $this->seed(DatabaseSeeder::class);

    NavigationItem::query()->create([
        'location' => NavigationLocation::Header,
        'label' => ['ar' => 'عنصر تجميعي', 'en' => 'Group Link'],
        'url' => '#',
        'open_in_new_tab' => false,
        'is_cta' => false,
        'is_visible' => true,
        'sort_order' => 99,
    ]);

    Page::query()->create([
        'slug' => 'csp-countdown-test',
        'title' => ['ar' => 'صفحة اختبار عداد', 'en' => 'Countdown Test Page'],
        'is_system' => false,
        'is_published' => true,
        'sections' => [
            'ar' => [
                [
                    'type' => 'flexible_section',
                    'data' => [
                        'layout' => '1_col',
                        'heading' => 'عرض محدود',
                        'widgets' => [
                            [
                                'column' => 1,
                                'type' => 'countdown_timer',
                                'data' => [
                                    'heading' => 'ينتهي العرض خلال',
                                    'target_at' => now()->addDays(3)->format('Y-m-d H:i:s'),
                                    'expired_text' => 'انتهى العرض',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'en' => [],
        ],
    ]);

    $response = $this->get('/csp-countdown-test');
    $response->assertOk()
        ->assertSee('data-tiqnia-countdown', false)
        ->assertSee('data-countdown-days', false)
        ->assertSee('data-noop-link="true"', false)
        ->assertDontSee('x-data=', false)
        ->assertDontSee('onclick=', false)
        ->assertDontSee('@click.prevent', false);
});
