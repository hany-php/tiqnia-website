<?php

declare(strict_types=1);

use App\Services\ProductPlaceholderResolver;
use App\Services\StoreCatalogFilterService;

it('resolves category-specific placeholder archetypes for every store domain', function (string $slug, string $categoryName, string $productName, string $expectedArchetype): void {
    $resolver = new ProductPlaceholderResolver;
    $resolved = $resolver->resolve($slug, $categoryName, $productName);

    expect($resolved['archetype'])->toBe($expectedArchetype)
        ->and($resolved['icon'])->toBeString()->not->toBeEmpty()
        ->and($resolved['tone'])->toBeIn(['primary', 'secondary', 'accent']);
})->with([
    'cctv cameras' => ['cctv-cameras', 'كاميرات مراقبة', 'كاميرا 2 ميجا داهوا', 'cctv'],
    'dvr recorder' => ['dvr', 'دفي ار', 'XVR 4 CAM Dahua', 'dvr'],
    'laptops' => ['laptops', 'الابتوب', 'لابتوب ديل كوار اي 7', 'laptop'],
    'desktop pcs' => ['desktop-pcs', 'جهاز مكتبي', 'جهاز كمبيوتر مكتبي', 'desktop'],
    'monitors' => ['monitors', 'شاشات', 'شاشة 24 بوصة', 'monitor'],
    'mice and keyboards' => ['mice-keyboards', 'فارة ولوحة مفاتيح', 'Mouse Logitech M-90', 'peripherals'],
    'hard disks' => ['desktop-hard-disks', 'هارددسيك مكتبي', 'SSD 480 GB', 'storage'],
    'flash drives' => ['flash-drives', 'فلاشات', 'USB FLASH 32 GB', 'usb_flash'],
    'memory cards' => ['memory-cards', 'كارت مموري SDC', 'كارت مموري SDC / 64 GB', 'memory_card'],
    'desktop ram' => ['ram-desktop', 'RAM DESKTOP', 'RAM 4 G DDR4 DESKTOP', 'ram'],
    'pos cashier' => ['kashyr', 'كاشير', 'طابعة كاشير', 'pos'],
    'accessory audio' => ['computer-accessories', 'اكسسورات كمبيوتر منوعة', 'Headphone 360 Gaming', 'gaming'],
    'accessory speaker' => ['computer-accessories', 'اكسسورات كمبيوتر منوعة', 'Speaker 213 Gamma', 'audio'],
    'accessory network' => ['computer-accessories', 'اكسسورات كمبيوتر منوعة', 'card wifi receiver Alfa', 'network'],
    'accessory cable' => ['computer-accessories', 'اكسسورات كمبيوتر منوعة', 'Cable HDMI 1.5', 'cable_power'],
    'accessory default' => ['computer-accessories', 'اكسسورات كمبيوتر منوعة', 'لاب شيرت', 'accessories'],
    'unknown fallback' => ['other-items', 'متنوع', 'صنف خاص', 'generic'],
]);

it('detects brands across English, Arabic, and POS spelling variants', function (string $text, ?string $expectedSlug): void {
    $service = new StoreCatalogFilterService;

    expect($service->detectBrandSlug($text))->toBe($expectedSlug);
})->with([
    'Dahua Arabic/English' => ['كاميرا 2 ميجا خارجي داهوا Dahua camera 2mp Bullet', 'dahua'],
    'Hikvision Arabic' => ['كاميرا 3K خارجي هيكفيجن DS-2CE16K0T-EXLPF', 'hikvision'],
    'Uniview POS variant' => ['كاميرا خارجي2 ميجا ينيفيو UNV camera 2 mp Bullet', 'unv'],
    'HiLook model' => ['كاميرا 2 ميجا داخلي هاي لوك THC-T120-PC', 'hilook'],
    'Dell SKU' => ['لابتوب ديل كوار اي 7 DELL 6540', 'dell'],
    'Lenovo POS typo' => ['لابتوب لينفوفو كوار اي 7 Lenovo x 220', 'lenovo'],
    'ASUS POS typo' => ['لابتوب اسيوس كوار اي 5 ASUS X52J', 'asus'],
    'HP gaming mouse' => ['hp gaming mouse m100', 'hp'],
    'Logitech mouse' => ['Mouse Logitech M-90', 'logitech'],
    'No brand' => ['مشترك 4 عيون هايبر 1.5 متر', null],
]);
