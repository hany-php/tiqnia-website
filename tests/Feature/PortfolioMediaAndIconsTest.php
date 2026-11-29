<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Service;
use Illuminate\Support\Facades\Storage;

it('renders Material Symbol icon placeholder on portfolio index and show when a project has no image', function (): void {
    $category = ProjectCategory::query()->create([
        'slug' => 'fire-safety-test',
        'placeholder_icon' => 'local_fire_department',
        'name' => ['ar' => 'أنظمة السلامة والحريق', 'en' => 'Fire & Safety'],
        'sort_order' => 10,
        'is_active' => true,
    ]);

    $project = Project::query()->create([
        'project_category_id' => $category->id,
        'slug' => 'fire-alarm-icon-only',
        'title' => ['ar' => 'منظومة إنذار حريق', 'en' => 'Fire Alarm System'],
        'summary' => ['ar' => 'ملخص تجريبي للمشروع', 'en' => 'Sample summary'],
        'is_published' => true,
        'is_featured' => false,
        'is_sample' => false,
        'sort_order' => 10,
    ]);

    expect($project->resolvedCover('card'))->toBe(['url' => null, 'isCategoryFallback' => false]);
    expect($project->resolvedIcon())->toBe('local_fire_department');

    $this->get('/portfolio')
        ->assertOk()
        ->assertSee('data-portfolio-placeholder="local_fire_department"', false);

    $this->get('/portfolio/fire-alarm-icon-only')
        ->assertOk()
        ->assertSee('data-portfolio-placeholder="local_fire_department"', false);
});

it('keeps cover and gallery distinct, renders interactive hero thumbnails, and flushes cache on media save', function (): void {
    Storage::fake('public');

    $makePng = static function (string $prefix): string {
        $tmp = tempnam(sys_get_temp_dir(), $prefix);
        expect($tmp)->toBeString();
        $pngPath = $tmp.'.png';
        $image = imagecreatetruecolor(24, 24);
        imagepng($image, $pngPath);
        imagedestroy($image);
        @unlink((string) $tmp);

        return $pngPath;
    };

    $coverPng = $makePng('tiqnia_cover_');
    $galleryPng = $makePng('tiqnia_gallery_');

    try {
        $category = ProjectCategory::query()->create([
            'slug' => 'security-cameras-test',
            'name' => ['ar' => 'أنظمة أمن ومراقبة', 'en' => 'Security & CCTV'],
            'sort_order' => 10,
            'is_active' => true,
        ]);

        expect($category->resolvedIcon())->toBe('videocam');

        $project = Project::query()->create([
            'project_category_id' => $category->id,
            'slug' => 'cctv-gallery-test',
            'title' => ['ar' => 'مشروع كاميرات', 'en' => 'CCTV Project'],
            'summary' => ['ar' => 'ملخص', 'en' => 'Summary'],
            'is_published' => true,
            'sort_order' => 10,
        ]);

        // Warm the show cache before attaching media
        $this->get('/portfolio/cctv-gallery-test')->assertOk();

        // Attach cover + gallery media; Media::saved observer must flush cache automatically
        $project->addMedia($coverPng)->preservingOriginal()->toMediaCollection('cover');
        $project->addMedia($galleryPng)->preservingOriginal()->toMediaCollection('gallery');

        $project->refresh()->load(['category.media', 'media']);
        expect($project->coverUrl('card'))->not->toBeNull();
        expect($project->galleryUrls('hero'))->toHaveCount(1);

        $this->get('/portfolio/cctv-gallery-test')
            ->assertOk()
            ->assertSee('data-product-gallery', false)
            ->assertSee('data-gallery-lightbox', false)
            ->assertSee('data-testid="portfolio-hero-thumbnails"', false);
    } finally {
        @unlink($coverPng);
        @unlink($galleryPng);
    }
});

it('allows overriding project placeholder icon independently of category', function (): void {
    $category = ProjectCategory::query()->create([
        'slug' => 'software-web-test',
        'placeholder_icon' => 'code',
        'name' => ['ar' => 'البرمجيات والمواقع', 'en' => 'Software & Web'],
        'sort_order' => 10,
        'is_active' => true,
    ]);

    $project = Project::query()->create([
        'project_category_id' => $category->id,
        'slug' => 'pos-custom-icon-project',
        'placeholder_icon' => 'point_of_sale',
        'title' => ['ar' => 'نظام كاشير', 'en' => 'POS System'],
        'summary' => ['ar' => 'ملخص', 'en' => 'Summary'],
        'is_published' => true,
        'sort_order' => 10,
    ]);

    expect($category->resolvedIcon())->toBe('code');
    expect($project->resolvedIcon())->toBe('point_of_sale');
});

it('renders Service Material Symbol fallback and interactive gallery with lightbox when images are attached', function (): void {
    Storage::fake('public');

    $service = Service::query()->create([
        'slug' => 'fire-service-gallery-test',
        'title' => ['ar' => 'أنظمة إنذار الحريق', 'en' => 'Fire Alarm Systems'],
        'short_description' => ['ar' => 'وصف مختصر', 'en' => 'Short description'],
        'full_description' => ['ar' => 'وصف تفصيلي', 'en' => 'Full description'],
        'icon' => 'local_fire_department',
        'is_published' => true,
        'sort_order' => 10,
    ]);

    $this->get('/services')
        ->assertOk()
        ->assertSee('data-portfolio-placeholder="local_fire_department"', false);

    $this->get('/services/fire-service-gallery-test')
        ->assertOk()
        ->assertSee('data-portfolio-placeholder="local_fire_department"', false);

    $makePng = static function (string $prefix): string {
        $tmp = tempnam(sys_get_temp_dir(), $prefix);
        $pngPath = $tmp.'.png';
        $image = imagecreatetruecolor(24, 24);
        imagepng($image, $pngPath);
        imagedestroy($image);
        @unlink((string) $tmp);

        return $pngPath;
    };

    $coverPng = $makePng('tiqnia_srv_cover_');
    $galleryPng = $makePng('tiqnia_srv_gal_');

    try {
        $service->addMedia($coverPng)->preservingOriginal()->toMediaCollection('cover');
        $service->addMedia($galleryPng)->preservingOriginal()->toMediaCollection('gallery');

        $this->get('/services/fire-service-gallery-test')
            ->assertOk()
            ->assertSee('data-product-gallery', false)
            ->assertSee('data-gallery-lightbox', false)
            ->assertSee('data-testid="service-hero-thumbnails"', false);
    } finally {
        @unlink($coverPng);
        @unlink($galleryPng);
    }
});
