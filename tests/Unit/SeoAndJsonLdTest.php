<?php

declare(strict_types=1);

use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Support\SiteShellViewModel;

function makeStubShell(string $locale = 'ar'): SiteShellViewModel
{
    return new SiteShellViewModel(
        locale: $locale,
        isRtl: $locale === 'ar',
        domain: 'tiqniacom.com',
        companyName: $locale === 'ar' ? 'تقنية' : 'Tiqnia',
        tagline: $locale === 'ar' ? 'شريكك التقني في طهطا وسوهاج' : 'Your Technology Partner in Tahta & Sohag',
        phone: '01055465603',
        phoneHref: 'tel:01055465603',
        whatsappHref: 'https://wa.me/201055465603',
        address: $locale === 'ar' ? 'سوهاج - طهطا' : 'Tahta, Sohag',
        workingHours: '10:00 - 22:00',
        mapEmbedUrl: null,
        socialLinks: [
            ['platform' => 'facebook', 'label' => 'Facebook', 'url' => 'https://facebook.com/tiqnia'],
        ],
        logoUrl: '/images/brand/logo.png',
        faviconUrl: '/images/brand/favicon.png',
        showWhatsappFab: true,
        showMobileActionBar: true,
        enableDarkModeToggle: false,
        themeCss: '',
        switchLocaleUrl: $locale === 'ar' ? '/en' : '/',
        headerLinks: [],
        footerQuickLinks: [],
        footerServiceLinks: [],
    );
}

it('builds bilingual canonical, hreflang, and Open Graph metadata cleanly', function (): void {
    $builder = new SeoMetaBuilder(new JsonLdBuilder);
    $arShell = makeStubShell('ar');

    $arSeo = $builder->build(
        shell: $arShell,
        canonicalPath: '/services/cameras',
        baseUrl: 'https://tiqniacom.com',
        pageTitle: 'كاميرات المراقبة',
        description: '  <strong>تركيب كاميرات</strong> مراقبة في طهطا   وسوهاج  ',
    );

    expect($arSeo->title)->toBe('كاميرات المراقبة | تقنية')
        ->and($arSeo->description)->toBe('تركيب كاميرات مراقبة في طهطا وسوهاج')
        ->and($arSeo->robots)->toBe('index, follow')
        ->and($arSeo->canonicalUrl)->toBe('https://tiqniacom.com/services/cameras')
        ->and($arSeo->alternateArUrl)->toBe('https://tiqniacom.com/services/cameras')
        ->and($arSeo->alternateEnUrl)->toBe('https://tiqniacom.com/en/services/cameras')
        ->and($arSeo->xDefaultUrl)->toBe('https://tiqniacom.com/services/cameras')
        ->and($arSeo->ogLocale)->toBe('ar_EG')
        ->and($arSeo->ogAlternateLocale)->toBe('en_US')
        ->and($arSeo->ogImageUrl)->toBe('https://tiqniacom.com/images/brand/og-default.png')
        ->and($arSeo->ogImageWidth)->toBe(1200)
        ->and($arSeo->ogImageHeight)->toBe(630);

    $enShell = makeStubShell('en');
    $enSeo = $builder->build(
        shell: $enShell,
        canonicalPath: '/en/services/cameras',
        baseUrl: 'https://tiqniacom.com',
        pageTitle: 'CCTV Surveillance',
        ogImagePath: '/storage/1/conversions/hero.webp',
    );

    expect($enSeo->canonicalUrl)->toBe('https://tiqniacom.com/en/services/cameras')
        ->and($enSeo->alternateArUrl)->toBe('https://tiqniacom.com/services/cameras')
        ->and($enSeo->alternateEnUrl)->toBe('https://tiqniacom.com/en/services/cameras')
        ->and($enSeo->ogLocale)->toBe('en_US')
        ->and($enSeo->ogImageUrl)->toBe('https://tiqniacom.com/storage/1/conversions/hero.webp');
});

it('suppresses indexing and canonical links for noindex pages', function (): void {
    $builder = new SeoMetaBuilder(new JsonLdBuilder);
    $seo = $builder->build(
        shell: makeStubShell('ar'),
        canonicalPath: '/draft-page',
        baseUrl: 'https://tiqniacom.com',
        pageTitle: 'مسودة',
        noIndex: true,
    );

    expect($seo->robots)->toBe('noindex, nofollow')
        ->and($seo->canonicalUrl)->toBeNull()
        ->and($seo->alternateArUrl)->toBeNull()
        ->and($seo->alternateEnUrl)->toBeNull()
        ->and($seo->xDefaultUrl)->toBeNull();
});

it('builds valid LocalBusiness, BreadcrumbList, and FAQPage JSON-LD and escapes script breakout characters', function (): void {
    $jsonLd = new JsonLdBuilder;
    $shell = makeStubShell('ar');

    $business = $jsonLd->localBusiness($shell, 'https://tiqniacom.com', 'ar');
    expect($business['@type'])->toBe(['LocalBusiness', 'ProfessionalService'])
        ->and($business['telephone'])->toBe('+201055465603')
        ->and($business['address']['addressCountry'])->toBe('EG')
        ->and($business['sameAs'])->toBe(['https://facebook.com/tiqnia']);

    expect($jsonLd->faqPage([]))->toBeNull();

    $faq = $jsonLd->faqPage([
        ['question' => 'هل يوجد </script><script>alert(1)</script>؟', 'answer' => 'نعم'],
    ]);
    expect($faq)->not->toBeNull();
    $encoded = $jsonLd->encode($faq);

    expect($encoded)->not->toContain('</script>')
        ->and(json_decode($encoded, true))->toBeArray();
});
