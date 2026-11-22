<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreInquiryRequest;
use App\Models\Faq;
use App\Models\Service;
use App\Services\InquirySubmissionService;
use App\Services\JsonLdBuilder;
use App\Services\SeoMetaBuilder;
use App\Services\SiteShellData;
use App\Support\TiqniaConfig;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

final class ContactController extends Controller
{
    public function show(
        Request $request,
        SiteShellData $siteShellData,
        SeoMetaBuilder $seoMetaBuilder,
        JsonLdBuilder $jsonLdBuilder,
    ): View {
        $locale = $this->resolveLocale();
        $shell = $siteShellData->build($locale, $request->getPathInfo());
        $origin = $seoMetaBuilder->resolveOrigin();

        /**
         * @var array{
         *     services: list<array{slug: string, title: string}>,
         *     faqs: list<array{question: string, answer: string}>
         * } $contactData
         */
        $contactData = Cache::remember(
            'tiqnia.contact_data_dto.v'.SiteShellData::contentVersion().'.'.$locale,
            now()->addMinutes(30),
            static fn (): array => [
                'services' => Service::query()
                    ->published()
                    ->ordered()
                    ->get()
                    ->map(static fn (Service $service): array => [
                        'slug' => $service->slug,
                        'title' => (string) $service->getTranslation('title', $locale, true),
                    ])
                    ->values()
                    ->all(),
                'faqs' => Faq::query()
                    ->published()
                    ->ordered()
                    ->limit(8)
                    ->get()
                    ->map(static fn (Faq $faq): array => [
                        'question' => (string) $faq->getTranslation('question', $locale, true),
                        'answer' => (string) $faq->getTranslation('answer', $locale, true),
                    ])
                    ->values()
                    ->all(),
            ],
        );

        $services = $contactData['services'];
        $faqs = $contactData['faqs'];

        $allowedSlugs = array_column($services, 'slug');
        $allowedSlugs[] = 'consultation';
        $allowedSlugs[] = 'other';

        $selectedService = 'consultation';
        $requestedService = $request->query('service');

        if (is_string($requestedService)) {
            $cleaned = strtolower(trim($requestedService));

            if (preg_match('/^[a-z0-9-]+$/', $cleaned) === 1 && in_array($cleaned, $allowedSlugs, true)) {
                $selectedService = $cleaned;
            }
        }

        $contactPath = $locale === 'en' ? '/en/contact' : '/contact';
        $homeUrl = $origin.($locale === 'en' ? '/en' : '/');

        $seo = $seoMetaBuilder->build(
            shell: $shell,
            canonicalPath: $contactPath,
            baseUrl: $origin,
            pageTitle: (string) __('ui.contact_page_title', locale: $locale),
            description: (string) __('ui.contact_page_subtitle', locale: $locale),
            jsonLdSchemas: [
                $jsonLdBuilder->localBusiness($shell, $origin, $locale),
                $jsonLdBuilder->breadcrumbList([
                    ['name' => (string) __('ui.breadcrumb_home', locale: $locale), 'url' => $homeUrl],
                    ['name' => (string) __('ui.contact_page_title', locale: $locale), 'url' => $origin.$contactPath],
                ]),
                $jsonLdBuilder->faqPage($faqs),
            ],
        );

        return view('contact.show', [
            'shell' => $shell,
            'locale' => $locale,
            'services' => $services,
            'selectedService' => $selectedService,
            'faqs' => $faqs,
            'formAction' => $contactPath,
            'turnstileSiteKey' => TiqniaConfig::turnstileSiteKey(),
            'seo' => $seo,
        ]);
    }

    public function store(StoreInquiryRequest $request, InquirySubmissionService $submissionService): RedirectResponse
    {
        $locale = $this->resolveLocale();
        $validated = $request->validated();

        $submissionService->submit([
            'name' => trim((string) $validated['name']),
            'phone' => trim((string) $validated['phone']),
            'email' => isset($validated['email']) && is_string($validated['email']) && trim($validated['email']) !== ''
                ? trim($validated['email'])
                : null,
            'service_slug' => isset($validated['service_slug']) && is_string($validated['service_slug']) && trim($validated['service_slug']) !== ''
                ? trim($validated['service_slug'])
                : 'consultation',
            'message' => trim((string) $validated['message']),
            'locale' => $locale,
        ]);

        return redirect()
            ->back()
            ->with('contact_success', __('ui.contact_success_message'));
    }
}
