<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Project;
use App\Models\Service;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class ServiceController extends Controller
{
    public function index(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $servicesUrl = $origin.($locale === 'en' ? '/en/services' : '/services');

        /** @var list<array{slug: string, icon: string, title: string, shortDescription: string, cover: ?string, url: string}> $services */
        $services = Cache::remember(
            'tiqnia.services_index_dto.v'.SiteShellData::contentVersion().'.'.$locale,
            now()->addMinutes(30),
            static fn (): array => Service::query()
                ->published()
                ->with('media')
                ->ordered()
                ->get()
                ->map(static fn (Service $service): array => [
                    'slug' => $service->slug,
                    'icon' => $service->icon !== '' ? $service->icon : 'devices',
                    'title' => (string) $service->getTranslation('title', $locale, true),
                    'shortDescription' => (string) $service->getTranslation('short_description', $locale, true),
                    'cover' => $service->coverUrl('card'),
                    'url' => $service->publicUrl($locale),
                ])
                ->values()
                ->all(),
        );

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $locale === 'en' ? '/en/services' : '/services',
            baseUrl: $origin,
            pageTitle: (string) __('ui.services_page_title', locale: $locale),
            description: (string) __('ui.services_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.services_links', locale: $locale), 'url' => $servicesUrl],
                ]),
            ],
        );

        return view('services.index', [
            'shell' => $shell,
            'locale' => $locale,
            'services' => $services,
            'seo' => $seo,
        ]);
    }

    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
        string $slug,
    ): View {
        $locale = $this->resolveLocale();
        $version = SiteShellData::contentVersion();

        /** @var list<string> $validSlugs */
        $validSlugs = Cache::remember(
            'tiqnia.service_slugs.v'.$version,
            now()->addMinutes(30),
            static fn (): array => Service::query()
                ->published()
                ->pluck('slug')
                ->values()
                ->all(),
        );

        if (! in_array($slug, $validSlugs, true)) {
            abort(404);
        }

        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        /**
         * @var array{
         *     slug: string,
         *     icon: string,
         *     title: string,
         *     seoTitle: string,
         *     seoDescription: string,
         *     shortDescription: string,
         *     fullDescription: string,
         *     ctaLabel: string,
         *     heroImage: ?string,
         *     publicUrl: string,
         *     features: list<string>,
         *     benefits: list<string>,
         *     processSteps: list<string>,
         *     projects: list<array{title: string, summary: string, cover: ?string, url: string, categoryName: string, isSample: bool}>,
         *     faqs: list<array{question: string, answer: string}>
         * } $detail
         */
        $detail = Cache::remember(
            'tiqnia.service_show_dto.v'.$version.'.'.$slug.'.'.$locale,
            now()->addMinutes(30),
            function () use ($slug, $locale): array {
                $service = Service::query()
                    ->published()
                    ->where('slug', $slug)
                    ->with([
                        'media',
                        'faqs' => static fn ($query) => $query->published()->ordered(),
                        'projects' => static fn ($query) => $query->published()->with(['category', 'media'])->ordered()->limit(3),
                    ])
                    ->firstOrFail();

                $title = (string) $service->getTranslation('title', $locale, true);
                $shortDescription = (string) $service->getTranslation('short_description', $locale, true);
                $seoTitle = trim((string) $service->getTranslation('seo_title', $locale, true));
                $seoDescription = trim((string) ($service->getTranslation('seo_description', $locale, true) ?: $shortDescription));

                return [
                    'slug' => $service->slug,
                    'icon' => $service->icon !== '' ? $service->icon : 'devices',
                    'title' => $title,
                    'seoTitle' => $seoTitle,
                    'seoDescription' => $seoDescription,
                    'shortDescription' => $shortDescription,
                    'fullDescription' => (string) $service->getTranslation('full_description', $locale, true),
                    'ctaLabel' => (string) ($service->getTranslation('cta_label', $locale, true) ?: __('ui.service_request_cta', locale: $locale)),
                    'heroImage' => $service->coverUrl('hero'),
                    'publicUrl' => $service->publicUrl($locale),
                    'features' => $this->splitLines($service->getTranslation('features', $locale, true)),
                    'benefits' => $this->splitLines($service->getTranslation('benefits', $locale, true)),
                    'processSteps' => $this->splitLines($service->getTranslation('process_steps', $locale, true)),
                    'projects' => $service->projects->map(static fn (Project $project): array => [
                        'title' => (string) $project->getTranslation('title', $locale, true),
                        'summary' => (string) $project->getTranslation('summary', $locale, true),
                        'cover' => $project->coverUrl('card'),
                        'url' => $project->publicUrl($locale),
                        'categoryName' => (string) ($project->category?->getTranslation('name', $locale, true) ?? ''),
                        'isSample' => $project->is_sample,
                    ])->values()->all(),
                    'faqs' => $service->faqs->map(static fn (Faq $faq): array => [
                        'question' => (string) $faq->getTranslation('question', $locale, true),
                        'answer' => (string) $faq->getTranslation('answer', $locale, true),
                    ])->values()->all(),
                ];
            },
        );

        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');
        $servicesUrl = $origin.($locale === 'en' ? '/en/services' : '/services');
        $serviceUrl = $origin.$detail['publicUrl'];

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $detail['publicUrl'],
            baseUrl: $origin,
            seoTitle: $detail['seoTitle'] !== '' ? $detail['seoTitle'] : null,
            pageTitle: $detail['title'],
            description: $detail['seoDescription'],
            ogImagePath: $detail['heroImage'],
            ogImageAlt: $detail['title'],
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->serviceData(
                    title: $detail['title'],
                    description: $detail['seoDescription'],
                    publicPath: $detail['publicUrl'],
                    coverPath: $detail['heroImage'],
                    shell: $shell,
                    baseUrl: $origin,
                ),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.services_links', locale: $locale), 'url' => $servicesUrl],
                    ['name' => $detail['title'], 'url' => $serviceUrl],
                ]),
                $jsonLdBuilder->faqPage($detail['faqs']),
            ],
        );

        return view('services.show', [
            'shell' => $shell,
            'locale' => $locale,
            'service' => $detail,
            'seo' => $seo,
            'features' => $detail['features'],
            'benefits' => $detail['benefits'],
            'processSteps' => $detail['processSteps'],
            'contactUrl' => ($locale === 'en' ? '/en' : '').'/contact?service='.$detail['slug'],
        ]);
    }

    /**
     * @return list<string>
     */
    private function splitLines(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [];
        }

        $lines = preg_split('/\r\n|\r|\n/', trim($value));

        if (! is_array($lines)) {
            return [];
        }

        return array_values(array_filter(
            array_map(static fn (string $line): string => trim($line), $lines),
            static fn (string $line): bool => $line !== '',
        ));
    }
}
